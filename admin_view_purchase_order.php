<?php
require_once __DIR__ . "/admin_purchase_orders.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
$error = "";
$order = null;
if (!$id || $id < 1) {
    http_response_code(400);
    $error = "A valid purchase order ID is required.";
} else {
    try {
        $order = po_load_order($conn, $id);
        if ($order === null) {
            http_response_code(404);
            $error = "The requested purchase order was not found.";
        }
    } catch (Throwable $exception) {
        http_response_code(500);
        $error = $exception->getMessage();
    }
}
$total = 0.0;
if ($order) {
    foreach ($order["items"] as $item) {
        $total += (float) $item["quantity"] * (float) $item["unit_price"];
    }
}
po_page_header("Purchase Order Details");
?>
  <main class="main">
    <a class="back" href="admin_purchase_orders.php">&larr; Back to Purchase Order List</a>
    <header class="page-header"><div><h1>Purchase Order Details</h1><p>View supplier and ingredient order information.</p></div></header>
    <?php if ($error !== ""): ?><div class="message visible" role="alert"><?= po_h($error) ?></div><?php elseif ($order): ?>
    <section class="card"><h2>Order Information</h2><dl class="detail-grid">
      <div><dt>PO No.</dt><dd><?= po_h($order["po_number"]) ?></dd></div>
      <div><dt>Supplier</dt><dd><a href="edit_supplier.php?id=<?= (int) $order["supplier_id"] ?>"><?= po_h($order["supplier_name"]) ?></a></dd></div>
      <div><dt>Order Date</dt><dd><?= po_h($order["order_date"]) ?></dd></div>
      <div><dt>Expected Date</dt><dd><?= po_h($order["expected_date"]) ?></dd></div>
      <div><dt>Status</dt><dd><span class="status status-<?= po_h(strtolower($order["status"])) ?>"><?= po_h($order["status"]) ?></span></dd></div>
      <div class="wide"><dt>Remarks</dt><dd><?= nl2br(po_h($order["remarks"] ?: "—")) ?></dd></div>
    </dl></section>
    <section class="card"><h2>Ingredients</h2><div class="table-wrap"><table class="order-table">
      <thead><tr><th>No.</th><th>Ingredient</th><th>Quantity</th><th>Unit</th><th>Unit Price (RM)</th><th>Total (RM)</th></tr></thead>
      <tbody><?php foreach ($order["items"] as $index => $item): ?><tr>
        <td><?= $index + 1 ?></td><td><?= po_h($item["ingredient_name"]) ?></td><td><?= po_h($item["quantity"]) ?></td><td><?= po_h($item["unit"]) ?></td>
        <td><?= po_h(number_format((float) $item["unit_price"], 2)) ?></td><td><?= po_h(number_format((float) $item["quantity"] * (float) $item["unit_price"], 2)) ?></td>
      </tr><?php endforeach; ?></tbody>
      <tfoot><tr><td colspan="5">Total Amount</td><td><?= po_h(number_format($total, 2)) ?></td></tr></tfoot>
    </table></div></section>
    <div class="form-actions">
      <a class="btn btn-light" href="admin_purchase_orders.php">Back</a>
      <a class="btn btn-primary" href="admin_create_purchase_order.php?mode=edit&amp;id=<?= (int) $order["purchase_order_id"] ?>">Edit Purchase Order</a>
      <a class="btn btn-danger" href="admin_delete_purchase_order.php?id=<?= (int) $order["purchase_order_id"] ?>">Delete Purchase Order</a>
    </div>
    <?php endif; ?>
  </main>
</div>
</body>
</html>
