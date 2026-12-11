<?php
require_once __DIR__ . "/admin_purchase_orders.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
$editing = (($_GET["mode"] ?? "") === "edit");
$errors = [];
$suppliers = [];
$ingredients = [];
$stockUnits = [];
$order = [
    "supplier_id" => "",
    "order_date" => date("Y-m-d"),
    "expected_date" => date("Y-m-d", strtotime("+5 days")),
    "status" => "Pending",
    "remarks" => "",
    "items" => [],
];

if ($editing && (!$id || $id < 1)) {
    http_response_code(400);
    $errors[] = "A valid purchase order ID is required for editing.";
} elseif ($editing) {
    try {
        $loaded = po_load_order($conn, $id);
        if ($loaded === null) {
            http_response_code(404);
            $errors[] = "The requested purchase order was not found.";
        } else {
            $order = $loaded;
        }
    } catch (Throwable $exception) {
        http_response_code(500);
        $errors[] = $exception->getMessage();
    }
}

$supplierResult = $conn->query("SELECT supplier_id, supplier_name FROM supplier ORDER BY supplier_name");
if ($supplierResult) {
    $suppliers = $supplierResult->fetch_all(MYSQLI_ASSOC);
    if (!$suppliers) {
        $errors[] = "No suppliers are available. Add a supplier before creating a purchase order.";
    }
} else {
    $errors[] = "Could not load suppliers from the database.";
}
$ingredientResult = $conn->query(
    "SELECT names.ingredient_name, stock.ingredient_id, stock.unit
     FROM (SELECT ingredient_name FROM ingredients
           UNION SELECT ingredient_name FROM purchase_order_items) AS names
     LEFT JOIN ingredients stock ON stock.ingredient_name = names.ingredient_name
     ORDER BY names.ingredient_name"
);
if ($ingredientResult) {
    $prefill = !$editing && $_SERVER["REQUEST_METHOD"] === "GET" && isset($_GET["ingredient_id"]);
    $requestedId = filter_input(INPUT_GET, "ingredient_id", FILTER_VALIDATE_INT);
    while ($ingredient = $ingredientResult->fetch_assoc()) {
        $name = $ingredient["ingredient_name"];
        $ingredients[] = $name;
        if ($ingredient["ingredient_id"] === null) {
            continue;
        }
        $unit = strtoupper($ingredient["unit"]) === "L" ? "L" : strtolower($ingredient["unit"]);
        $stockUnits[$name] = $unit;
        if ($prefill && (int) $ingredient["ingredient_id"] === $requestedId) {
            $order["items"][] = ["ingredient_name" => $name, "unit" => $unit, "quantity" => "", "unit_price" => ""];
        }
    }
    if ($prefill && !$order["items"]) {
        $errors[] = "The selected stock ingredient could not be found. Select an ingredient below.";
    }
    if (!$ingredients) {
        $errors[] = "No ingredients are available. Add ingredients before creating a purchase order.";
    }
} else {
    $errors[] = "Could not load ingredients from the database.";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!po_check_csrf()) {
        $errors[] = "Your form session expired. Reload the page and submit again.";
    }

    $supplierId = filter_var($_POST["supplier_id"] ?? "", FILTER_VALIDATE_INT);
    $orderDate = trim((string) ($_POST["order_date"] ?? ""));
    $expectedDate = trim((string) ($_POST["expected_date"] ?? ""));
    $remarks = trim((string) ($_POST["remarks"] ?? ""));
    $status = $editing ? (string) ($_POST["status"] ?? "") : "Pending";

    if (!$supplierId || !in_array($supplierId, array_map("intval", array_column($suppliers, "supplier_id")), true)) {
        $errors[] = "Select a valid supplier.";
    }
    if (!po_valid_date($orderDate) || !po_valid_date($expectedDate)) {
        $errors[] = "Enter valid order and expected dates.";
    } elseif ($expectedDate < $orderDate) {
        $errors[] = "Expected date cannot be earlier than the order date.";
    }
    if ($editing && !in_array($status, po_statuses(), true)) {
        $errors[] = "Select a valid purchase-order status.";
    }
    if (strlen($remarks) > 65535) {
        $errors[] = "Remarks are too long.";
    }

    $names = $_POST["ingredient"] ?? [];
    $quantities = $_POST["quantity"] ?? [];
    $units = $_POST["unit"] ?? [];
    $prices = $_POST["unit_price"] ?? [];
    $postedItems = [];
    if (!is_array($names) || !is_array($quantities) || !is_array($units) || !is_array($prices)
        || count($names) !== count($quantities) || count($names) !== count($units) || count($names) !== count($prices)
        || count($names) < 1 || count($names) > 100) {
        $errors[] = "Add between 1 and 100 valid ingredient rows.";
    } else {
        $allowedUnits = ["kg", "g", "pcs", "L", "ml"];
        $seenIngredients = [];
        foreach ($names as $index => $name) {
            $name = trim((string) $name);
            $quantityValue = trim((string) $quantities[$index]);
            $unit = (string) $units[$index];
            $priceValue = trim((string) $prices[$index]);
            $quantity = is_numeric($quantityValue) ? (float) $quantityValue : 0;
            $price = is_numeric($priceValue) ? (float) $priceValue : -1;

            if (!in_array($name, $ingredients, true)) {
                $errors[] = "Select a valid ingredient for each row.";
                continue;
            }
            if (isset($seenIngredients[$name])) {
                $errors[] = "Each ingredient can only appear once in an order.";
                continue;
            }
            $seenIngredients[$name] = true;
            if ($quantity <= 0 || $quantity > 99999999.99 || $price < 0 || $price > 99999999.99) {
                $errors[] = "Quantities must be positive and prices must be zero or more.";
                continue;
            }
            if (!in_array($unit, $allowedUnits, true)) {
                $errors[] = "Select a valid measurement unit.";
                continue;
            }
            $postedItems[] = [
                "ingredient_name" => $name,
                "quantity" => $quantity,
                "unit" => $unit,
                "unit_price" => $price,
            ];
        }
    }

    $order["supplier_id"] = $supplierId ?: "";
    $order["order_date"] = $orderDate;
    $order["expected_date"] = $expectedDate;
    $order["status"] = $status;
    $order["remarks"] = $remarks;
    $order["items"] = $postedItems;

    if (!$errors) {
        try {
            $conn->begin_transaction();
            if ($editing) {
                $stmt = $conn->prepare(
                    "UPDATE purchase_orders
                     SET supplier_id = ?, order_date = ?, expected_date = ?, status = ?, remarks = ?
                     WHERE purchase_order_id = ?"
                );
                if (!$stmt) {
                    throw new RuntimeException("Could not prepare the purchase-order update.");
                }
                $stmt->bind_param("issssi", $supplierId, $orderDate, $expectedDate, $status, $remarks, $id);
                $ok = $stmt->execute();
                $stmt->close();
                if (!$ok) {
                    throw new RuntimeException("Could not update the purchase order.");
                }
                $purchaseOrderId = $id;
                $stmt = $conn->prepare("DELETE FROM purchase_order_items WHERE purchase_order_id = ?");
                if (!$stmt) {
                    throw new RuntimeException("Could not prepare the item update.");
                }
                $stmt->bind_param("i", $purchaseOrderId);
                $ok = $stmt->execute();
                $stmt->close();
                if (!$ok) {
                    throw new RuntimeException("Could not replace the purchase-order items.");
                }
            } else {
                $temporaryNumber = "TMP-" . bin2hex(random_bytes(8));
                $stmt = $conn->prepare(
                    "INSERT INTO purchase_orders (po_number, supplier_id, order_date, expected_date, status, remarks)
                     VALUES (?, ?, ?, ?, 'Pending', ?)"
                );
                if (!$stmt) {
                    throw new RuntimeException("Could not prepare the purchase-order insert.");
                }
                $stmt->bind_param("sisss", $temporaryNumber, $supplierId, $orderDate, $expectedDate, $remarks);
                $ok = $stmt->execute();
                $stmt->close();
                if (!$ok) {
                    throw new RuntimeException("Could not create the purchase order.");
                }
                $purchaseOrderId = (int) $conn->insert_id;
                $poNumber = "PO-" . date("Y") . "-" . str_pad((string) $purchaseOrderId, 6, "0", STR_PAD_LEFT);
                $stmt = $conn->prepare("UPDATE purchase_orders SET po_number = ? WHERE purchase_order_id = ?");
                if (!$stmt) {
                    throw new RuntimeException("Could not prepare the purchase-order number update.");
                }
                $stmt->bind_param("si", $poNumber, $purchaseOrderId);
                $ok = $stmt->execute();
                $stmt->close();
                if (!$ok) {
                    throw new RuntimeException("Could not assign a purchase-order number.");
                }
            }

            $stmt = $conn->prepare(
                "INSERT INTO purchase_order_items (purchase_order_id, ingredient_name, quantity, unit, unit_price)
                 VALUES (?, ?, ?, ?, ?)"
            );
            if (!$stmt) {
                throw new RuntimeException("Could not prepare the purchase-order items insert.");
            }
            foreach ($postedItems as $item) {
                $stmt->bind_param(
                    "isdsd",
                    $purchaseOrderId,
                    $item["ingredient_name"],
                    $item["quantity"],
                    $item["unit"],
                    $item["unit_price"]
                );
                if (!$stmt->execute()) {
                    $stmt->close();
                    throw new RuntimeException("Could not save an ingredient row. Check for duplicate ingredients.");
                }
            }
            $stmt->close();
            $conn->commit();
            header("Location: admin_purchase_orders.php?saved=1");
            exit;
        } catch (Throwable $exception) {
            $conn->rollback();
            $errors[] = $exception->getMessage();
        }
    }
}
po_page_header(($editing ? "Edit" : "Create") . " Purchase Order");
?>
  <main class="main">
    <a class="back" href="admin_purchase_orders.php">&larr; Back to Purchase Order List</a>
    <header class="page-header"><div><h1><?= $editing ? "Edit" : "Create" ?> Purchase Order</h1><p>Select a supplier, schedule delivery, and add ingredient quantities and prices.</p></div></header>
    <?php foreach ($errors as $formError): ?><div class="message visible" role="alert"><?= po_h($formError) ?></div><?php endforeach; ?>
    <?php if ((!$editing || isset($order["purchase_order_id"])) && $suppliers): ?>
    <form method="post" class="po-form">
      <input type="hidden" name="csrf_token" value="<?= po_h($_SESSION["purchase_order_csrf"]) ?>">
      <section class="card">
        <h2>Order Information</h2>
        <div class="form-grid">
          <label>Supplier <span class="required">*</span><select name="supplier_id" required>
            <option value="">Select a supplier</option>
            <?php foreach ($suppliers as $supplier): ?><option value="<?= (int) $supplier["supplier_id"] ?>" <?= (string) $order["supplier_id"] === (string) $supplier["supplier_id"] ? "selected" : "" ?>><?= po_h($supplier["supplier_name"]) ?></option><?php endforeach; ?>
          </select></label>
          <label>Order Date <span class="required">*</span><input type="date" name="order_date" required value="<?= po_h($order["order_date"]) ?>"></label>
          <label>Expected Date <span class="required">*</span><input type="date" name="expected_date" required value="<?= po_h($order["expected_date"]) ?>"></label>
          <?php if ($editing): ?><label>Status <span class="required">*</span><select name="status" required>
            <?php foreach (po_statuses() as $option): ?><option <?= $order["status"] === $option ? "selected" : "" ?>><?= po_h($option) ?></option><?php endforeach; ?>
          </select></label><?php endif; ?>
          <label class="wide">Remarks<textarea name="remarks" rows="3"><?= po_h($order["remarks"]) ?></textarea></label>
        </div>
      </section>
      <section class="card">
        <div class="po-section-heading"><h2>Ingredients</h2><button class="btn btn-light" type="button" id="addIngredient">+ Add Ingredient</button></div>
        <datalist id="ingredientOptions"><?php foreach ($ingredients as $ingredient): ?><option value="<?= po_h($ingredient) ?>" data-unit="<?= po_h($stockUnits[$ingredient] ?? "") ?>"></option><?php endforeach; ?></datalist>
        <div id="ingredientRows">
          <?php foreach ($order["items"] as $item): ?>
          <div class="po-item-row">
            <label>Ingredient<input name="ingredient[]" list="ingredientOptions" required value="<?= po_h($item["ingredient_name"]) ?>"></label>
            <label>Quantity<input name="quantity[]" type="number" min="0.01" step="0.01" required value="<?= po_h($item["quantity"]) ?>"></label>
            <label>Unit<select name="unit[]"><?php foreach (["kg", "g", "pcs", "L", "ml"] as $unit): ?><option value="<?= po_h($unit) ?>" <?= $item["unit"] === $unit ? "selected" : "" ?>><?= po_h($unit) ?></option><?php endforeach; ?></select></label>
            <label>Unit Price (RM)<input name="unit_price[]" type="number" min="0" step="0.01" required value="<?= po_h($item["unit_price"]) ?>"></label>
            <button type="button" class="btn btn-danger po-remove" aria-label="Remove ingredient">Remove</button>
          </div>
          <?php endforeach; ?>
          <?php if (!$order["items"]): ?>
          <div class="po-item-row">
            <label>Ingredient<input name="ingredient[]" list="ingredientOptions" required></label>
            <label>Quantity<input name="quantity[]" type="number" min="0.01" step="0.01" required></label>
            <label>Unit<select name="unit[]"><?php foreach (["kg", "g", "pcs", "L", "ml"] as $unit): ?><option value="<?= po_h($unit) ?>"><?= po_h($unit) ?></option><?php endforeach; ?></select></label>
            <label>Unit Price (RM)<input name="unit_price[]" type="number" min="0" step="0.01" required></label>
            <button type="button" class="btn btn-danger po-remove" aria-label="Remove ingredient">Remove</button>
          </div>
          <?php endif; ?>
        </div>
        <p class="order-total" id="draftTotal" hidden>Total amount <output></output></p>
      </section>
      <div class="form-actions"><a class="btn btn-light" href="admin_purchase_orders.php">Cancel</a><button type="submit" class="btn btn-primary"><?= $editing ? "Save Changes" : "Create Purchase Order" ?></button></div>
    </form>
    <?php endif; ?>
  </main>
</div>
<script>
const addIngredientButton = document.getElementById("addIngredient");
const ingredientRows = document.getElementById("ingredientRows");
if (addIngredientButton && ingredientRows) {
  const total = document.getElementById("draftTotal");
  const currency = new Intl.NumberFormat("en-MY", { style: "currency", currency: "MYR" });
  function updateTotal() {
    let amount = 0;
    for (const row of ingredientRows.children) {
      const quantity = row.querySelector('[name="quantity[]"]').valueAsNumber || 0;
      const price = row.querySelector('[name="unit_price[]"]').valueAsNumber || 0;
      amount += quantity * price;
    }
    total.querySelector("output").value = currency.format(amount);
  }
  updateTotal();
  total.hidden = false;
  ingredientRows.addEventListener("input", updateTotal);
  const ingredientUnits = new Map(Array.from(document.getElementById("ingredientOptions").options,
    option => [option.value, option.dataset.unit]));
  ingredientRows.addEventListener("change", function (event) {
    if (event.target.name === "ingredient[]") {
      const stockUnit = ingredientUnits.get(event.target.value);
      if (stockUnit) event.target.closest(".po-item-row").querySelector("select").value = stockUnit;
    }
  });
  addIngredientButton.addEventListener("click", function () {
    const row = document.querySelector(".po-item-row").cloneNode(true);
    row.querySelectorAll("input").forEach(function (input) { input.value = ""; });
    row.querySelector("select").selectedIndex = 0;
    ingredientRows.appendChild(row);
    row.querySelector("input").focus();
  });
  ingredientRows.addEventListener("click", function (event) {
    if (event.target.classList.contains("po-remove")) {
      const rows = document.querySelectorAll(".po-item-row");
      if (rows.length > 1) event.target.closest(".po-item-row").remove();
      else rows[0].querySelectorAll("input").forEach(function (input) { input.value = ""; });
      updateTotal();
    }
  });
}
</script>
</body>
</html>
