<?php
require_once __DIR__ . '/purchase_order_common.php';

$allowedStatuses = ['Pending', 'Processing', 'Ordered', 'Received', 'Cancelled'];
$hasId = isset($_GET['id']);
$id = $hasId ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : null;
$invalidId = $hasId && (!$id || $id < 1);
$id = $id && $id > 0 ? $id : null;
$isEdit = $id !== null;
$order = null;
$suppliers = [];
$error = '';

try {
    $suppliers = po_load_suppliers($conn);
    if ($invalidId) {
        http_response_code(400);
        $error = 'A valid purchase order number is required.';
    } elseif ($isEdit) {
        $order = po_load_order($conn, $id);
        if (!$order) {
            http_response_code(404);
            $error = 'The requested purchase order was not found.';
        } elseif (!array_filter($suppliers, function ($supplier) use ($order) {
            return (int) $supplier['supplier_id'] === (int) $order['supplier_id'];
        })) {
            $stmt = $conn->prepare('SELECT supplier_id, supplier_name FROM supplier WHERE supplier_id = ?');
            $stmt->bind_param('i', $order['supplier_id']);
            $stmt->execute();
            $currentSupplier = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($currentSupplier) {
                $suppliers[] = $currentSupplier;
            }
        }
    }
} catch (Throwable $exception) {
    po_log_error($exception);
    $error = 'Purchase order information could not be loaded. Confirm the database tables are installed and try again.';
}

$values = $order ?: [
    'supplier_id' => '',
    'order_date' => date('Y-m-d'),
    'expected_date' => date('Y-m-d', strtotime('+5 days')),
    'status' => 'Pending',
    'remarks' => '',
    'items' => [['ingredient_name' => '', 'quantity' => '', 'unit' => 'kg', 'unit_price' => '']]
];
if (empty($values['items'])) {
    $values['items'] = [['ingredient_name' => '', 'quantity' => '', 'unit' => 'kg', 'unit_price' => '']];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {
    $values['supplier_id'] = (string) ($_POST['supplier_id'] ?? '');
    $values['order_date'] = (string) ($_POST['order_date'] ?? '');
    $values['expected_date'] = (string) ($_POST['expected_date'] ?? '');
    $values['status'] = $isEdit ? (string) ($_POST['status'] ?? '') : 'Pending';
    $values['remarks'] = trim((string) ($_POST['remarks'] ?? ''));
    $ingredients = $_POST['ingredient_name'] ?? [];
    $quantities = $_POST['quantity'] ?? [];
    $units = $_POST['unit'] ?? [];
    $prices = $_POST['unit_price'] ?? [];
    $items = [];
    if (is_array($ingredients) && is_array($quantities) && is_array($units) && is_array($prices)) {
        $submittedItems = [];
        foreach ($ingredients as $index => $ingredient) {
            $submittedItems[] = [
                'ingredient_name' => is_scalar($ingredient) ? (string) $ingredient : '',
                'quantity' => isset($quantities[$index]) && is_scalar($quantities[$index]) ? (string) $quantities[$index] : '',
                'unit' => isset($units[$index]) && is_scalar($units[$index]) ? (string) $units[$index] : '',
                'unit_price' => isset($prices[$index]) && is_scalar($prices[$index]) ? (string) $prices[$index] : ''
            ];
        }
        if ($submittedItems) {
            $values['items'] = $submittedItems;
        }
    }

    if (!po_verify_csrf()) {
        $error = 'Your form session expired. Reload this page and submit again.';
    } elseif (!ctype_digit($values['supplier_id']) || !array_filter($suppliers, function ($supplier) use ($values) {
        return (int) $supplier['supplier_id'] === (int) $values['supplier_id'];
    })) {
        $error = 'Select a valid supplier.';
    } elseif (!po_valid_date($values['order_date']) || !po_valid_date($values['expected_date'])) {
        $error = 'Enter valid order and expected dates.';
    } elseif ($values['expected_date'] < $values['order_date']) {
        $error = 'Expected date cannot be earlier than the order date.';
    } elseif ($isEdit && !in_array($values['status'], $allowedStatuses, true)) {
        $error = 'Select a valid purchase order status.';
    } elseif (!is_array($ingredients) || !is_array($quantities) || !is_array($units) || !is_array($prices)
        || count($ingredients) !== count($quantities) || count($ingredients) !== count($units) || count($ingredients) !== count($prices)) {
        $error = 'Purchase order items are invalid. Please check the item rows and try again.';
    } else {
        foreach ($ingredients as $index => $ingredient) {
            if (!isset($quantities[$index], $units[$index], $prices[$index])
                || !is_scalar($ingredient) || !is_scalar($quantities[$index])
                || !is_scalar($units[$index]) || !is_scalar($prices[$index])) {
                $error = 'Purchase order items are invalid. Please check the item rows and try again.';
                break;
            }
            $ingredient = trim((string) $ingredient);
            $quantity = trim((string) $quantities[$index]);
            $unit = trim((string) $units[$index]);
            $price = trim((string) $prices[$index]);
            if ($ingredient === '' && $quantity === '' && $unit === '' && $price === '') {
                continue;
            }
            if ($ingredient === '' || strlen($ingredient) > 120 || $unit === '' || strlen($unit) > 20
                || !is_numeric($quantity) || (float) $quantity <= 0
                || !is_numeric($price) || (float) $price < 0) {
                $error = 'Each item needs an ingredient, unit, quantity above zero, and a valid non-negative unit price.';
                break;
            }
            $items[] = [
                'ingredient_name' => $ingredient,
                'quantity' => (float) $quantity,
                'unit' => $unit,
                'unit_price' => (float) $price
            ];
        }
        if ($error === '' && !$items) {
            $error = 'Add at least one ingredient before saving the purchase order.';
        }
    }

    if ($error === '') {
        $transactionStarted = false;
        try {
            $conn->begin_transaction();
            $transactionStarted = true;
            $supplierId = (int) $values['supplier_id'];
            $orderDate = $values['order_date'];
            $expectedDate = $values['expected_date'];
            $status = $values['status'];
            $remarks = $values['remarks'];
            if ($isEdit) {
                $stmt = $conn->prepare(
                    'UPDATE purchase_orders SET supplier_id = ?, order_date = ?, expected_date = ?, status = ?, remarks = ? WHERE po_id = ?'
                );
                $stmt->bind_param('issssi', $supplierId, $orderDate, $expectedDate, $status, $remarks, $id);
                $stmt->execute();
                $stmt->close();

                $stmt = $conn->prepare('DELETE FROM purchase_order_items WHERE po_id = ?');
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $stmt->close();
                $savedId = $id;
            } else {
                $stmt = $conn->prepare(
                    'INSERT INTO purchase_orders (supplier_id, order_date, expected_date, status, remarks) VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->bind_param('issss', $supplierId, $orderDate, $expectedDate, $status, $remarks);
                $stmt->execute();
                $savedId = (int) $conn->insert_id;
                $stmt->close();
            }

            $stmt = $conn->prepare(
                'INSERT INTO purchase_order_items (po_id, ingredient_name, quantity, unit, unit_price) VALUES (?, ?, ?, ?, ?)'
            );
            foreach ($items as $item) {
                $ingredientName = $item['ingredient_name'];
                $quantity = $item['quantity'];
                $unit = $item['unit'];
                $unitPrice = $item['unit_price'];
                $stmt->bind_param('isdsd', $savedId, $ingredientName, $quantity, $unit, $unitPrice);
                $stmt->execute();
            }
            $stmt->close();
            $conn->commit();
            $transactionStarted = false;
            header('Location: admin_purchase_orders.php');
            exit;
        } catch (Throwable $exception) {
            if ($transactionStarted) {
                try {
                    $conn->rollback();
                } catch (Throwable $rollbackException) {
                    po_log_error($rollbackException);
                }
            }
            po_log_error($exception);
            $error = 'The purchase order could not be saved. Check the database connection and try again.';
        }
    }
}

po_render_header($isEdit ? 'Edit Purchase Order' : 'Create Purchase Order');
?>
    <a class="btn btn-light" href="admin_purchase_orders.php">&larr; Back to Purchase Order List</a>
    <h1 style="margin-top:14px"><?= $isEdit ? 'Edit Purchase Order' : 'Create Purchase Order' ?></h1>
    <p class="subtitle">Enter the supplier, delivery dates, and ingredients for this order.</p>
    <?php if ($error !== ''): ?><div class="message" role="alert"><?= po_escape($error) ?></div><?php endif; ?>
    <?php if (!$suppliers): ?><div class="message" role="alert">No suppliers are available. Add a supplier before creating an order.</div><?php endif; ?>
    <?php if (!$invalidId && ($order || !$isEdit)): ?>
    <form method="post" id="purchaseOrderForm">
      <input type="hidden" name="csrf_token" value="<?= po_escape(po_csrf_token()) ?>">
      <section class="card">
        <h2>Order Information</h2>
        <div class="form-grid">
          <label class="form-group">Supplier <select name="supplier_id" required>
            <option value="">Select a supplier</option>
            <?php foreach ($suppliers as $supplier): ?>
              <option value="<?= (int) $supplier['supplier_id'] ?>" <?= (string) $values['supplier_id'] === (string) $supplier['supplier_id'] ? 'selected' : '' ?>><?= po_escape($supplier['supplier_name']) ?><?= strcasecmp((string) $supplier['status'], 'Active') === 0 ? '' : ' (' . po_escape($supplier['status']) . ')' ?></option>
            <?php endforeach; ?>
          </select></label>
          <label class="form-group">Order Date <input type="date" name="order_date" required value="<?= po_escape($values['order_date']) ?>"></label>
          <label class="form-group">Expected Date <input type="date" name="expected_date" required value="<?= po_escape($values['expected_date']) ?>"></label>
          <?php if ($isEdit): ?>
          <label class="form-group">Status <select name="status" required>
            <?php foreach ($allowedStatuses as $option): ?><option value="<?= po_escape($option) ?>" <?= $values['status'] === $option ? 'selected' : '' ?>><?= po_escape($option) ?></option><?php endforeach; ?>
          </select></label>
          <?php endif; ?>
          <label class="form-group remarks-group">Remarks <textarea name="remarks" placeholder="Enter remarks (optional)"><?= po_escape($values['remarks']) ?></textarea></label>
        </div>
      </section>
      <section class="card">
        <h2>Ingredients</h2>
        <div class="table-wrap">
          <table id="itemsTable">
            <thead><tr><th>Ingredient</th><th>Quantity</th><th>Unit</th><th>Unit Price (RM)</th><th>Total (RM)</th><th>Action</th></tr></thead>
            <tbody id="itemRows">
            <?php foreach ($values['items'] as $item): ?>
              <tr>
                <td><input class="item-input" name="ingredient_name[]" maxlength="120" required value="<?= po_escape($item['ingredient_name']) ?>" placeholder="Ingredient"></td>
                <td><input class="item-input quantity" name="quantity[]" type="number" min="0.001" step="0.001" required value="<?= po_escape($item['quantity']) ?>" placeholder="0"></td>
                <td><input class="item-input" name="unit[]" maxlength="20" required value="<?= po_escape($item['unit']) ?>" placeholder="kg"></td>
                <td><input class="item-input price" name="unit_price[]" type="number" min="0" step="0.01" required value="<?= po_escape($item['unit_price']) ?>" placeholder="0.00"></td>
                <td class="line-total">0.00</td>
                <td class="item-actions"><button class="btn btn-light remove-item" type="button" aria-label="Remove item">&times;</button></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot><tr><td colspan="4" class="total">Total Amount</td><td id="orderTotal" class="total">RM 0.00</td><td></td></tr></tfoot>
          </table>
        </div>
        <button class="btn btn-light" type="button" id="addItem" style="margin-top:12px">+ Add Ingredient</button>
      </section>
      <div class="form-actions">
        <a class="btn btn-light" href="admin_purchase_orders.php">Cancel</a>
        <button class="btn btn-primary" type="submit" <?= !$suppliers ? 'disabled' : '' ?>><?= $isEdit ? 'Save Changes' : 'Create Purchase Order' ?></button>
      </div>
    </form>
    <?php endif; ?>
<script>
(function () {
  const rows = document.getElementById('itemRows');
  if (!rows) return;
  function updateTotals() {
    let total = 0;
    rows.querySelectorAll('tr').forEach(function (row) {
      const quantity = Number(row.querySelector('.quantity').value) || 0;
      const price = Number(row.querySelector('.price').value) || 0;
      const lineTotal = quantity * price;
      row.querySelector('.line-total').textContent = lineTotal.toFixed(2);
      total += lineTotal;
    });
    document.getElementById('orderTotal').textContent = 'RM ' + total.toFixed(2);
  }
  function addRow() {
    const row = document.createElement('tr');
    row.innerHTML = '<td><input class="item-input" name="ingredient_name[]" maxlength="120" required placeholder="Ingredient"></td>' +
      '<td><input class="item-input quantity" name="quantity[]" type="number" min="0.001" step="0.001" required placeholder="0"></td>' +
      '<td><input class="item-input" name="unit[]" maxlength="20" required placeholder="kg"></td>' +
      '<td><input class="item-input price" name="unit_price[]" type="number" min="0" step="0.01" required placeholder="0.00"></td>' +
      '<td class="line-total">0.00</td><td class="item-actions"><button class="btn btn-light remove-item" type="button" aria-label="Remove item">&times;</button></td>';
    rows.appendChild(row);
    updateTotals();
  }
  rows.addEventListener('input', updateTotals);
  rows.addEventListener('click', function (event) {
    if (event.target.classList.contains('remove-item')) {
      if (rows.children.length > 1) event.target.closest('tr').remove();
      updateTotals();
    }
  });
  document.getElementById('addItem').addEventListener('click', addRow);
  updateTotals();
})();
</script>
<?php po_render_footer(); ?>
