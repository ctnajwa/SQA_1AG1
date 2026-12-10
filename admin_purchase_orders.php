<?php
require_once __DIR__ . '/purchase_order_common.php';

$error = '';
$search = trim((string) ($_GET['search'] ?? ''));
$status = (string) ($_GET['status'] ?? '');
$dateFrom = (string) ($_GET['date_from'] ?? '');
$dateTo = (string) ($_GET['date_to'] ?? '');
$allowedStatuses = ['Pending', 'Processing', 'Ordered', 'Received', 'Cancelled'];
$page = max(1, (int) ($_GET['page'] ?? 1));
$pageSize = 10;

if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}
if (($dateFrom !== '' && !po_valid_date($dateFrom)) || ($dateTo !== '' && !po_valid_date($dateTo))) {
    $error = 'Enter valid dates to filter purchase orders.';
    $dateFrom = '';
    $dateTo = '';
}
if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
    $error = 'Start date must be on or before the end date.';
    $dateFrom = '';
    $dateTo = '';
}

$orders = [];
$totalRows = 0;
try {
    $searchLike = '%' . $search . '%';
    $count = $conn->prepare(
        "SELECT COUNT(*) AS total
         FROM purchase_orders po
         INNER JOIN supplier s ON s.supplier_id = po.supplier_id
         WHERE (? = '' OR CONCAT('PO-', LPAD(po.po_id, 7, '0')) LIKE ? OR s.supplier_name LIKE ?)
           AND (? = '' OR po.status = ?)
           AND (? = '' OR po.order_date >= ?)
           AND (? = '' OR po.order_date <= ?)"
    );
    $count->bind_param(
        'sssssssss',
        $search,
        $searchLike,
        $searchLike,
        $status,
        $status,
        $dateFrom,
        $dateFrom,
        $dateTo,
        $dateTo
    );
    $count->execute();
    $totalRows = (int) $count->get_result()->fetch_assoc()['total'];
    $count->close();

    $pageCount = max(1, (int) ceil($totalRows / $pageSize));
    $page = min($page, $pageCount);
    $offset = ($page - 1) * $pageSize;
    $stmt = $conn->prepare(
        "SELECT po.po_id, s.supplier_name, po.order_date, po.expected_date, po.status,
                COUNT(item.item_id) AS item_count,
                COALESCE(SUM(item.quantity * item.unit_price), 0) AS total_amount
         FROM purchase_orders po
         INNER JOIN supplier s ON s.supplier_id = po.supplier_id
         LEFT JOIN purchase_order_items item ON item.po_id = po.po_id
         WHERE (? = '' OR CONCAT('PO-', LPAD(po.po_id, 7, '0')) LIKE ? OR s.supplier_name LIKE ?)
           AND (? = '' OR po.status = ?)
           AND (? = '' OR po.order_date >= ?)
           AND (? = '' OR po.order_date <= ?)
         GROUP BY po.po_id, s.supplier_name, po.order_date, po.expected_date, po.status
         ORDER BY po.po_id DESC
         LIMIT ? OFFSET ?"
    );
    $stmt->bind_param(
        'ssssssssssii',
        $search,
        $searchLike,
        $searchLike,
        $status,
        $status,
        $dateFrom,
        $dateFrom,
        $dateTo,
        $dateTo,
        $pageSize,
        $offset
    );
    $stmt->execute();
    $orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} catch (Throwable $exception) {
    po_log_error($exception);
    $error = 'Purchase orders could not be loaded. Confirm the database tables are installed and try again.';
}

$pageCount = max(1, (int) ceil($totalRows / $pageSize));
$filters = ['search' => $search, 'status' => $status, 'date_from' => $dateFrom, 'date_to' => $dateTo];
po_render_header('Purchase Orders');
?>
    <div class="page-header">
      <div><h1>Purchase Order List</h1><p class="subtitle">View and manage purchase orders stored in the database.</p></div>
      <a class="btn btn-primary" href="admin_create_purchase_order.php">+ Create Purchase Order</a>
    </div>
    <?php if ($error !== ''): ?><div class="message" role="alert"><?= po_escape($error) ?></div><?php endif; ?>
    <section class="card" aria-label="Purchase order list">
      <form class="toolbar" method="get">
        <label class="filter-group">Search
          <input type="search" name="search" value="<?= po_escape($search) ?>" placeholder="Purchase order or supplier">
        </label>
        <label class="filter-group">Status
          <select name="status">
            <option value="">All statuses</option>
            <?php foreach ($allowedStatuses as $option): ?>
              <option value="<?= po_escape($option) ?>" <?= $status === $option ? 'selected' : '' ?>><?= po_escape($option) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <div class="filter-group"><span>Date range</span><div style="display:flex;gap:6px">
          <input type="date" name="date_from" aria-label="Start date" value="<?= po_escape($dateFrom) ?>">
          <input type="date" name="date_to" aria-label="End date" value="<?= po_escape($dateTo) ?>">
        </div></div>
        <div><button class="btn btn-primary" type="submit">Apply filters</button> <a class="btn btn-light" href="admin_purchase_orders.php">Clear</a></div>
      </form>
      <div class="table-wrap">
        <table>
          <thead><tr><th>PO No.</th><th>Supplier</th><th>Order Date</th><th>Expected Date</th><th>Total Items</th><th>Total (RM)</th><th>Status</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($orders as $order): ?>
            <tr>
              <td><strong><?= po_escape(po_order_number($order['po_id'])) ?></strong></td>
              <td><?= po_escape($order['supplier_name']) ?></td>
              <td><?= po_escape(date('d M Y', strtotime($order['order_date']))) ?></td>
              <td><?= po_escape(date('d M Y', strtotime($order['expected_date']))) ?></td>
              <td><?= (int) $order['item_count'] ?></td>
              <td><?= number_format((float) $order['total_amount'], 2) ?></td>
              <td><span class="status status-<?= po_escape(strtolower($order['status'])) ?>"><?= po_escape($order['status']) ?></span></td>
              <td class="actions">
                <a class="btn btn-light" href="admin_view_purchase_order.php?id=<?= (int) $order['po_id'] ?>">View</a>
                <a class="btn btn-light" href="admin_create_purchase_order.php?id=<?= (int) $order['po_id'] ?>">Edit</a>
                <a class="btn btn-danger" href="admin_delete_purchase_order.php?id=<?= (int) $order['po_id'] ?>">Delete</a>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$orders): ?><tr><td class="empty" colspan="8"><?= $error === '' ? 'No purchase orders found. Create an order to get started.' : 'Purchase orders are unavailable.' ?></td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
      <div class="pagination">
        <span>Showing <?= $totalRows ? ($page - 1) * $pageSize + 1 : 0 ?> to <?= min($page * $pageSize, $totalRows) ?> of <?= $totalRows ?> entries</span>
        <span>
          <?php if ($page > 1): ?><a href="?<?= po_escape(http_build_query($filters + ['page' => $page - 1])) ?>">&laquo; Previous</a><?php endif; ?>
          Page <?= $page ?> of <?= $pageCount ?>
          <?php if ($page < $pageCount): ?><a href="?<?= po_escape(http_build_query($filters + ['page' => $page + 1])) ?>">Next &raquo;</a><?php endif; ?>
        </span>
      </div>
    </section>
<?php po_render_footer(); ?>
