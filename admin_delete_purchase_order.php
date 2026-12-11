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

if ($_SERVER["REQUEST_METHOD"] === "POST" && $order && $error === "") {
    if (!po_check_csrf()) {
        $error = "Your form session expired. Reload the page and try again.";
    } else {
        $stmt = $conn->prepare("DELETE FROM purchase_orders WHERE purchase_order_id = ?");
        if (!$stmt) {
            $error = "Could not prepare the purchase-order deletion.";
        } else {
            $stmt->bind_param("i", $id);
            if ($stmt->execute() && $stmt->affected_rows === 1) {
                $stmt->close();
                header("Location: admin_purchase_orders.php?deleted=1");
                exit;
            }
            $stmt->close();
            $error = "Purchase order could not be deleted.";
        }
    }
}

$total = 0.0;
if ($order) {
    foreach ($order["items"] as $item) {
        $total += (float) $item["quantity"] * (float) $item["unit_price"];
    }
}
po_page_header("Delete Purchase Order");
?>
  <main class="main">
    <a class="back" href="admin_purchase_orders.php">&larr; Back to Purchase Order List</a>
    <header class="page-header"><div><h1>Delete Purchase Order</h1><p>Confirm removal of an incorrect or unneeded order.</p></div></header>
    <?php if ($error !== ""): ?><div class="message visible" role="alert"><?= po_h($error) ?></div><?php endif; ?>
    <?php if ($order): ?>
    <section class="card po-delete-card">
      <p class="warning">Are you sure you want to delete this purchase order? This action cannot be undone.</p>
      <p class="order-summary"><strong><?= po_h($order["po_number"]) ?></strong> &middot; <?= po_h($order["supplier_name"]) ?> &middot; <?= po_h($order["order_date"]) ?> &middot; <?= po_h(po_money($total)) ?></p>
      <form method="post" class="form-actions">
        <input type="hidden" name="csrf_token" value="<?= po_h($_SESSION["purchase_order_csrf"]) ?>">
        <a class="btn btn-light" href="admin_purchase_orders.php">Cancel</a>
        <button class="btn btn-danger" type="submit">Delete Purchase Order</button>
      </form>
    </section>
    <?php endif; ?>
  </main>
</div>
</body>
</html>
