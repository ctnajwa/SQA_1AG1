<?php
session_start();

if (empty($_SESSION["user_id"]) || ($_SESSION["role"] ?? null) !== "Admin") {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/db.php";

if (empty($_SESSION["purchase_order_csrf"])) {
    $_SESSION["purchase_order_csrf"] = bin2hex(random_bytes(32));
}

function po_h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function po_valid_date(string $value): bool
{
    $date = DateTime::createFromFormat("!Y-m-d", $value);
    return $date !== false && $date->format("Y-m-d") === $value;
}

function po_check_csrf(): bool
{
    return isset($_POST["csrf_token"], $_SESSION["purchase_order_csrf"])
        && hash_equals($_SESSION["purchase_order_csrf"], (string) $_POST["csrf_token"]);
}

function po_load_order(mysqli $conn, int $id): ?array
{
    $stmt = $conn->prepare(
        "SELECT po.purchase_order_id, po.po_number, po.supplier_id, s.supplier_name,
                po.order_date, po.expected_date, po.status, po.remarks
         FROM purchase_orders po
         JOIN supplier s ON s.supplier_id = po.supplier_id
         WHERE po.purchase_order_id = ?"
    );
    if (!$stmt) {
        throw new RuntimeException("Could not prepare the purchase-order query.");
    }
    $stmt->bind_param("i", $id);
    if (!$stmt->execute()) {
        $stmt->close();
        throw new RuntimeException("Could not load the purchase order.");
    }
    $result = $stmt->get_result();
    $order = $result->fetch_assoc() ?: null;
    $stmt->close();

    if ($order === null) {
        return null;
    }

    $stmt = $conn->prepare(
        "SELECT ingredient_name, quantity, unit, unit_price
         FROM purchase_order_items
         WHERE purchase_order_id = ?
         ORDER BY purchase_order_item_id"
    );
    if (!$stmt) {
        throw new RuntimeException("Could not prepare the purchase-order items query.");
    }
    $stmt->bind_param("i", $id);
    if (!$stmt->execute()) {
        $stmt->close();
        throw new RuntimeException("Could not load the purchase-order items.");
    }
    $result = $stmt->get_result();
    $order["items"] = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $order;
}

function po_statuses(): array
{
    return ["Pending", "Processing", "Ordered", "Received", "Cancelled"];
}

function po_money($amount): string
{
    return "RM " . number_format((float) $amount, 2);
}

function po_page_header(string $title): void
{
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= po_h($title) ?> - SweetBites</title>
<style>
/* SweetBites admin layout, shared by all purchase-order screens. */
:root {
  --plum: #6e2c4a;
  --heading: #4a1f33;
  --tint: #f7f0f3;
  --border: #e5e5e5;
  --muted: #696569;
  font: 14px/1.4 "Segoe UI", Arial, sans-serif;
  color: #333;
  background: #f5f5f5;
}
* { box-sizing: border-box; }
body, h1, h2, p, dl, dd { margin: 0; }
input, select, textarea, button { font: inherit; }
a { color: var(--plum); }
:focus-visible { outline: 2px solid var(--plum); outline-offset: 2px; }

.navbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  position: sticky;
  top: 0;
  z-index: 5;
  padding: 12px 26px;
  background: white;
  border-bottom: 1px solid #eee;
}
.brand, .user { display: flex; align-items: center; gap: 10px; }
.brand { text-decoration: none; }
.logo-box, .avatar { display: grid; place-items: center; background: var(--plum); color: white; }
.logo-box { width: 38px; height: 38px; border-radius: 8px; font-size: 18px; }
.avatar { width: 34px; height: 34px; border-radius: 50%; font-size: 13px; font-weight: 700; }
.brand-text .name { display: block; color: var(--heading); font-size: 15px; font-weight: 700; }
.brand-text .sub, .user .name { display: block; color: var(--muted); font-size: 11px; }
.user .info { text-align: right; font-size: 12px; }
.user .role { font-weight: 600; }
.user-menu { position: relative; }
.user-menu summary { cursor: pointer; list-style: none; }
.user-menu-dropdown { position: absolute; right: 0; min-width: 140px; padding: 10px; border: 1px solid var(--border); border-radius: 6px; background: white; }
.layout { display: flex; min-height: calc(100vh - 63px); }
.sidebar { flex: 0 0 190px; padding: 22px 0; background: white; border-right: 1px solid #eee; }
.sidebar a { display: block; padding: 12px 22px; border-left: 3px solid transparent; color: #666; font-size: 13.5px; text-decoration: none; }
.sidebar a:hover { background: #faf5f7; }
.sidebar a.active { border-color: var(--plum); background: var(--tint); color: var(--heading); font-weight: 600; }
.main { flex: 1; min-width: 0; padding: 26px 32px 40px; }
h1 { color: var(--heading); font-size: 22px; line-height: 1.25; }
h2 { margin-bottom: 16px; color: var(--heading); font-size: 16px; }
.page-header, .subtitle { margin-bottom: 22px; }
.page-header:has(> .btn), .po-section-heading, .pagination {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 12px;
}
.page-header p, .subtitle { margin-top: 4px; color: var(--muted); font-size: 12.5px; }
.back, .breadcrumb a { display: inline-block; margin-bottom: 14px; font-size: 13px; }
.card { margin-bottom: 18px; padding: 22px 24px; background: white; border: 1px solid #eee; border-radius: 10px; box-shadow: 0 1px 3px #00000008; }
.toolbar, .date-range, .form-actions, div.actions, .page-controls { display: flex; align-items: end; flex-wrap: wrap; gap: 10px; }
.toolbar { margin-bottom: 18px; }
.toolbar label:has(input[type="search"]), .toolbar > .search { flex: 1 1 190px; }
label, .filter-group, dt, .detail-label { color: #555; font-size: 12px; font-weight: 600; }
input:not([type="hidden"]), select, textarea {
  display: block;
  min-width: 0;
  width: 100%;
  margin-top: 5px;
  padding: 8px 10px;
  border: 1px solid #dcdcdc;
  border-radius: 6px;
  background: #fafafa;
  color: #333;
  font: 400 13px "Segoe UI", Arial, sans-serif;
}
input:not([type="hidden"]), select, .btn { min-height: 36px; }
.date-range input { width: auto; }
textarea { min-height: 72px; resize: vertical; }
.required, .warning { color: #992e44; }
.btn, .page-button, .remove-item {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 7px 14px;
  border: 1px solid transparent;
  border-radius: 6px;
  cursor: pointer;
  font-size: 12.5px;
  font-weight: 600;
  text-decoration: none;
}
.btn-primary, .page-button.active { background: var(--plum); color: white; }
.btn-primary:hover { background: var(--heading); }
.btn-light, .page-button { border-color: #dfd3d8; background: white; color: var(--plum); }
.btn-light:hover { background: var(--tint); }
.btn-danger, .remove-item { background: #fae7e9; color: #a22636; }
.btn-danger:hover, .remove-item:hover { background: #f5d5da; }
button:disabled { opacity: .5; cursor: default; }

.table-wrap { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
th, td { padding: 12px 10px; text-align: left; }
th { background: var(--tint); color: var(--heading); font-size: 12px; white-space: nowrap; }
td { border-bottom: 1px solid #eee; }
tbody tr:hover { background: #fcfafb; }
.order-id, td.actions, .order-table td:nth-child(3), .order-table td:nth-child(4) { white-space: nowrap; }
.order-id, tfoot { font-weight: 600; color: var(--heading); }
td.actions .btn { min-height: 30px; padding: 4px 8px; }
td.actions .btn + .btn { margin-left: 3px; }
.action-icon svg { width: 15px; height: 15px; fill: none; stroke: currentColor; stroke-width: 1.7; }
.status { display: inline-block; padding: 4px 9px; border-radius: 20px; font-size: 11px; font-weight: 600; }
.status-pending { background: #fff0d1; color: #805600; }
.status-processing { background: #e9f0fb; color: #37588a; }
.status-ordered { background: #f0e9f6; color: #694783; }
.status-received, .message.success { background: #e5f3e7; color: #326742; }
.status-cancelled, .message { background: #fae7e9; color: #923849; }
.empty, .item-empty { padding: 24px; text-align: center; color: var(--muted); }
.pagination { margin-top: 16px; font-size: 12px; color: var(--muted); }
.page-controls { gap: 4px; }
.page-button { min-width: 30px; padding: 5px 8px; }
.message { display: none; padding: 12px 16px; margin-bottom: 16px; border-radius: 6px; }
.message.visible { display: block; }
.form-grid, .detail-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(200px, 100%), 1fr)); gap: 16px; }
.wide, .remarks, .remarks-group { grid-column: 1 / -1; }
.detail-value, dd { display: block; margin-top: 4px; overflow-wrap: anywhere; }
.po-section-heading, .item-entry { margin-bottom: 16px; }
.po-section-heading h2 { margin: 0; }
.item-entry, .po-item-row { display: grid; grid-template-columns: minmax(145px, 2fr) repeat(3, minmax(75px, 1fr)) auto; align-items: end; gap: 12px; }
.po-item-row + .po-item-row, .order-total { border-top: 1px solid #eee; margin-top: 14px; padding-top: 14px; }
.form-actions, div.actions { justify-content: flex-end; }
.order-summary { margin: 14px 0 20px; overflow-wrap: anywhere; }
.order-total { text-align: right; }
.order-total output { margin-left: 12px; color: var(--heading); font-weight: 700; }

@media (max-width: 960px) {
  .item-entry, .po-item-row { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .item-entry > button, .po-item-row > button { justify-self: start; }
}
@media (max-width: 760px) {
  .navbar { padding: 10px 16px; }
  .layout { display: block; }
  .sidebar { display: flex; flex-wrap: wrap; padding: 4px 8px; border: 0; border-bottom: 1px solid #eee; }
  .sidebar a { padding: 8px 10px; border-left: 0; border-bottom: 2px solid transparent; font-size: 12px; }
  .main { padding: 20px 16px; }
  .card { padding: 16px; }
}
@media (max-width: 480px) {
  .toolbar { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .toolbar label:has(input[type="search"]), .toolbar > .search, .date-group { grid-column: 1 / -1; }
  .date-range { flex-wrap: nowrap; }
  .date-range input { flex: 1; width: 0; }
  .item-entry > :first-child, .po-item-row > :first-child { grid-column: 1 / -1; }
}
</style>
</head>
<body>
<header class="navbar">
  <a class="brand" href="admin_dashboard.php">
    <span class="logo-box" aria-hidden="true">🎂</span>
    <span class="brand-text"><strong class="name">SweetBites</strong><small class="sub">Inventory System</small></span>
  </a>
  <div class="user">
    <span class="avatar" aria-hidden="true">A</span>
    <span class="info"><strong class="role">Administrator</strong><small class="name"><?= po_h($_SESSION["username"] ?? "Admin") ?></small></span>
  </div>
</header>
<div class="layout">
  <nav class="sidebar" aria-label="Main navigation">
    <a href="admin_dashboard.php">Dashboard</a>
    <a href="admin_ingredient.php">Ingredient Stock</a>
    <a href="supplier.php">Supplier</a>
    <a class="active" href="admin_purchase_orders.php" aria-current="location">Purchase Order</a>
    <a href="admin_catalog.php">Product Catalog</a>
  </nav>
<?php
}

// The other three pages include this file for the shared setup and page header.
if (realpath($_SERVER["SCRIPT_FILENAME"]) !== __FILE__) {
    return;
}

$message = "";
$error = "";
$search = trim((string) ($_GET["search"] ?? ""));
$status = (string) ($_GET["status"] ?? "");
$dateFrom = (string) ($_GET["date_from"] ?? "");
$dateTo = (string) ($_GET["date_to"] ?? "");
$orders = [];

if (isset($_GET["saved"])) {
    $message = "Purchase order saved successfully.";
} elseif (isset($_GET["deleted"])) {
    $message = "Purchase order deleted successfully.";
}

if ($status !== "" && !in_array($status, po_statuses(), true)) {
    $status = "";
}
if (($dateFrom !== "" && !po_valid_date($dateFrom)) || ($dateTo !== "" && !po_valid_date($dateTo))) {
    $error = "Enter valid dates for the date range.";
} elseif ($dateFrom !== "" && $dateTo !== "" && $dateFrom > $dateTo) {
    $error = "Start date must be on or before the end date.";
}

if ($error === "") {
    $conditions = [];
    $types = "";
    $params = [];
    if ($search !== "") {
        $conditions[] = "(po.po_number LIKE ? OR s.supplier_name LIKE ?)";
        $types .= "ss";
        $term = "%" . $search . "%";
        $params[] = $term;
        $params[] = $term;
    }
    if ($status !== "") {
        $conditions[] = "po.status = ?";
        $types .= "s";
        $params[] = $status;
    }
    if ($dateFrom !== "") {
        $conditions[] = "po.order_date >= ?";
        $types .= "s";
        $params[] = $dateFrom;
    }
    if ($dateTo !== "") {
        $conditions[] = "po.order_date <= ?";
        $types .= "s";
        $params[] = $dateTo;
    }
    $where = $conditions ? "WHERE " . implode(" AND ", $conditions) : "";
    $sql = "SELECT po.purchase_order_id, po.po_number, s.supplier_name,
                   po.order_date, po.expected_date, po.status,
                   COUNT(item.purchase_order_item_id) AS total_items,
                   COALESCE(SUM(item.quantity * item.unit_price), 0) AS total_amount
            FROM purchase_orders po
            JOIN supplier s ON s.supplier_id = po.supplier_id
            LEFT JOIN purchase_order_items item ON item.purchase_order_id = po.purchase_order_id
            $where
            GROUP BY po.purchase_order_id, po.po_number, s.supplier_name,
                     po.order_date, po.expected_date, po.status
            ORDER BY po.order_date DESC, po.purchase_order_id DESC";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        $error = "Could not prepare the purchase-order list.";
    } else {
        if ($types !== "") {
            $bind = [$types];
            foreach ($params as $key => $value) {
                $bind[] = &$params[$key];
            }
            call_user_func_array([$stmt, "bind_param"], $bind);
        }
        if (!$stmt->execute()) {
            $error = "Could not load purchase orders from the database.";
        } else {
            $result = $stmt->get_result();
            $orders = $result->fetch_all(MYSQLI_ASSOC);
        }
        $stmt->close();
    }
}
po_page_header("Purchase Orders");
?>
  <main class="main">
    <header class="page-header">
      <div><h1>Purchase Order List</h1><p>View and manage purchase orders</p></div>
      <a class="btn btn-primary" href="admin_create_purchase_order.php">+ Create Purchase Order</a>
    </header>
    <?php if ($message !== ""): ?><div class="message visible success" role="status"><?= po_h($message) ?></div><?php endif; ?>
    <?php if ($error !== ""): ?><div class="message visible" role="alert"><?= po_h($error) ?></div><?php endif; ?>
    <section class="card" aria-label="Purchase order list">
      <form class="toolbar" method="get">
        <label>Search<input type="search" name="search" value="<?= po_h($search) ?>" placeholder="Order number or supplier"></label>
        <label>Status<select name="status"><option value="">All statuses</option>
          <?php foreach (po_statuses() as $option): ?><option value="<?= po_h($option) ?>" <?= $status === $option ? "selected" : "" ?>><?= po_h($option) ?></option><?php endforeach; ?>
        </select></label>
        <label>From<input type="date" name="date_from" value="<?= po_h($dateFrom) ?>"></label>
        <label>To<input type="date" name="date_to" value="<?= po_h($dateTo) ?>"></label>
        <button class="btn btn-primary" type="submit">Filter</button>
        <a class="btn btn-light" href="admin_purchase_orders.php">Clear</a>
      </form>
      <div class="table-wrap"><table class="order-table">
        <thead><tr><th>PO No.</th><th>Supplier</th><th>Order Date</th><th>Expected Date</th><th>Items</th><th>Total (RM)</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($orders as $order): ?>
          <tr>
            <td class="order-id"><?= po_h($order["po_number"]) ?></td>
            <td><?= po_h($order["supplier_name"]) ?></td>
            <td><?= po_h($order["order_date"]) ?></td>
            <td><?= po_h($order["expected_date"]) ?></td>
            <td><?= (int) $order["total_items"] ?></td>
            <td><?= po_h(number_format((float) $order["total_amount"], 2)) ?></td>
            <td><span class="status status-<?= po_h(strtolower($order["status"])) ?>"><?= po_h($order["status"]) ?></span></td>
            <td class="actions">
              <a class="btn btn-light" href="admin_view_purchase_order.php?id=<?= (int) $order["purchase_order_id"] ?>">View</a>
              <a class="btn btn-light" href="admin_create_purchase_order.php?mode=edit&amp;id=<?= (int) $order["purchase_order_id"] ?>">Edit</a>
              <a class="btn btn-danger" href="admin_delete_purchase_order.php?id=<?= (int) $order["purchase_order_id"] ?>">Delete</a>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$orders && $error === ""): ?>
          <tr><td class="empty" colspan="8">
            <?php if ($search !== "" || $status !== "" || $dateFrom !== "" || $dateTo !== ""): ?>
              No purchase orders match your filters. <a href="admin_purchase_orders.php">Clear filters</a>
            <?php else: ?>
              No purchase orders yet. <a href="admin_create_purchase_order.php">Create your first order</a>
            <?php endif; ?>
          </td></tr>
        <?php endif; ?>
        </tbody>
      </table></div>
    </section>
  </main>
</div>
</body>
</html>
