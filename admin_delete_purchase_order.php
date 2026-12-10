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
        $error = 'Purchase order information could not be loaded. Confirm the database tables are installed and try again.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $order && $error === '') {
    if (!po_verify_csrf()) {
        $error = 'Your form session expired. Reload this page and try again.';
    } else {
        try {
            $stmt = $conn->prepare('DELETE FROM purchase_orders WHERE po_id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $deleted = $stmt->affected_rows;
            $stmt->close();
            if ($deleted !== 1) {
                $error = 'This purchase order no longer exists.';
            } else {
                header('Location: admin_purchase_orders.php');
                exit;
            }
        } catch (Throwable $exception) {
            po_log_error($exception);
            $error = 'The purchase order could not be deleted. Try again or check the database connection.';
        }
    }
}

po_render_header('Delete Purchase Order');
?>
    <a class="btn btn-light" href="admin_purchase_orders.php">&larr; Back to Purchase Order List</a>
    <h1 style="margin-top:14px">Delete Purchase Order</h1>
    <p class="subtitle">Confirm removal of this order.</p>
    <?php if ($error !== ''): ?><div class="message" role="alert"><?= po_escape($error) ?></div><?php endif; ?>
    <?php if ($order): ?>
      <section class="card" style="max-width:650px">
        <p style="color:#8B302D;line-height:1.6;margin-bottom:12px">Are you sure you want to delete this purchase order? This action cannot be undone.</p>
        <p class="subtitle">
          <?= po_escape(po_order_number($order['po_id'])) ?> |
          <?= po_escape($order['supplier_name']) ?> |
          <?= po_escape(date('d M Y', strtotime($order['order_date']))) ?>
        </p>
        <form method="post" class="form-actions">
          <input type="hidden" name="csrf_token" value="<?= po_escape(po_csrf_token()) ?>">
          <a class="btn btn-light" href="admin_purchase_orders.php">Cancel</a>
          <button class="btn btn-danger" type="submit">Delete Purchase Order</button>
        </form>
      </section>
    <?php endif; ?>
<?php po_render_footer(); ?>
