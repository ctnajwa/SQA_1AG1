<?php
require_once __DIR__ . '/purchase_order_common.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$order = null;
$error = '';
if (!$id || $id < 1) {
    http_response_code(400);
    $error = 'A valid purchase order number is required.';
} else {
    try {
        $order = po_load_order($conn, $id);
        if (!$order) {
            http_response_code(404);
            $error = 'The requested purchase order was not found.';
        }
    } catch (Throwable $exception) {
        po_log_error($exception);
        $error = 'Purchase order details could not be loaded. Confirm the database tables are installed and try again.';
    }
}

po_render_header('Purchase Order Details');
?>
    <a class="btn btn-light" href="admin_purchase_orders.php">&larr; Back to Purchase Order List</a>
    <h1 style="margin-top:14px">Purchase Order Details</h1>
    <p class="subtitle">View supplier, delivery, and ingredient details.</p>
    <?php if ($error !== ''): ?>
      <div class="message" role="alert"><?= po_escape($error) ?></div>
    <?php elseif ($order): ?>
      <section class="card">
        <h2>Order Information</h2>
        <div class="form-grid">
          <div><span class="muted">PO No.</span><p><?= po_escape(po_order_number($order['po_id'])) ?></p></div>
          <div><span class="muted">Supplier</span><p><?= po_escape($order['supplier_name']) ?></p></div>
          <div><span class="muted">Order Date</span><p><?= po_escape(date('d M Y', strtotime($order['order_date']))) ?></p></div>
          <div><span class="muted">Expected Date</span><p><?= po_escape(date('d M Y', strtotime($order['expected_date']))) ?></p></div>
          <div><span class="muted">Status</span><p><span class="status status-<?= po_escape(strtolower($order['status'])) ?>"><?= po_escape($order['status']) ?></span></p></div>
          <div class="remarks-group"><span class="muted">Remarks</span><p><?= nl2br(po_escape($order['remarks'] ?: '—')) ?></p></div>
        </div>
      </section>
      <section class="card">
        <h2>Ingredients</h2>
        <div class="table-wrap">
          <table>
            <thead><tr><th>No.</th><th>Ingredient</th><th>Quantity</th><th>Unit</th><th>Unit Price (RM)</th><th>Total (RM)</th></tr></thead>
            <tbody>
              <?php $total = 0; foreach ($order['items'] as $index => $item):
                  $lineTotal = (float) $item['quantity'] * (float) $item['unit_price'];
                  $total += $lineTotal;
              ?>
                <tr>
                  <td><?= $index + 1 ?></td>
                  <td><?= po_escape($item['ingredient_name']) ?></td>
                  <td><?= po_escape($item['quantity']) ?></td>
                  <td><?= po_escape($item['unit']) ?></td>
                  <td><?= number_format((float) $item['unit_price'], 2) ?></td>
                  <td><?= number_format($lineTotal, 2) ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$order['items']): ?><tr><td class="empty" colspan="6">No ingredients recorded for this order.</td></tr><?php endif; ?>
            </tbody>
            <tfoot><tr><td colspan="5" class="total">Total Amount (RM)</td><td class="total"><?= number_format($total, 2) ?></td></tr></tfoot>
          </table>
        </div>
      </section>
      <div class="form-actions">
        <a class="btn btn-light" href="admin_purchase_orders.php">Back</a>
        <a class="btn btn-primary" href="admin_create_purchase_order.php?id=<?= (int) $order['po_id'] ?>">Edit Purchase Order</a>
        <a class="btn btn-danger" href="admin_delete_purchase_order.php?id=<?= (int) $order['po_id'] ?>">Delete Purchase Order</a>
      </div>
    <?php endif; ?>
<?php po_render_footer(); ?>
