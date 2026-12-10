<?php
require_once __DIR__ . '/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$conn->set_charset('utf8mb4');

function po_escape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function po_order_number($id)
{
    return 'PO-' . str_pad((string) $id, 7, '0', STR_PAD_LEFT);
}

function po_valid_date($value)
{
    $date = DateTime::createFromFormat('!Y-m-d', (string) $value);
    return $date && $date->format('Y-m-d') === $value;
}

function po_csrf_token()
{
    if (empty($_SESSION['purchase_order_csrf'])) {
        $_SESSION['purchase_order_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['purchase_order_csrf'];
}

function po_verify_csrf()
{
    return isset($_POST['csrf_token'], $_SESSION['purchase_order_csrf'])
        && hash_equals($_SESSION['purchase_order_csrf'], (string) $_POST['csrf_token']);
}

function po_load_suppliers($conn)
{
    $result = $conn->query(
        'SELECT supplier_id, supplier_name, status FROM supplier ORDER BY supplier_name'
    );
    return $result->fetch_all(MYSQLI_ASSOC);
}

function po_load_order($conn, $id)
{
    $stmt = $conn->prepare(
        'SELECT po.po_id, po.supplier_id, s.supplier_name, po.order_date, po.expected_date, po.status, po.remarks
         FROM purchase_orders po
         INNER JOIN supplier s ON s.supplier_id = po.supplier_id
         WHERE po.po_id = ?'
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$order) {
        return null;
    }

    $stmt = $conn->prepare(
        'SELECT ingredient_name, quantity, unit, unit_price
         FROM purchase_order_items WHERE po_id = ? ORDER BY item_id'
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $order['items'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $order;
}

function po_render_header($title)
{
    $safeTitle = po_escape($title);
    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$safeTitle} - SweetBites</title>
<style>
*{box-sizing:border-box;margin:0;padding:0;font-family:'Segoe UI',Arial,sans-serif}
body{background:#F5F5F5;color:#333}
.navbar{background:white;padding:12px 26px;display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #EEE}
.brand,.user{display:flex;align-items:center;gap:10px}
.logo-box,.avatar{width:38px;height:38px;background:#6E2C4A;border-radius:8px;display:flex;align-items:center;justify-content:center;color:white}
.avatar{width:34px;height:34px;border-radius:50%;font-weight:700}
.brand-text .name{font-size:15px;font-weight:700;color:#4A1F33}
.brand-text .sub,.user .name{font-size:10.5px;color:#999}
.user .info{text-align:right;font-size:12px}
.layout{display:flex;min-height:calc(100vh - 63px)}
.sidebar{width:190px;background:white;border-right:1px solid #EEE;padding:22px 0;flex-shrink:0}
.sidebar a{display:block;padding:12px 22px;color:#666;text-decoration:none;font-size:13.5px;border-left:3px solid transparent}
.sidebar a.active{color:#4A1F33;font-weight:600;border-left-color:#6E2C4A;background:#F7F0F3}
.main{flex:1;min-width:0;padding:24px 30px;max-width:1200px}
h1{color:#4A1F33;font-size:22px;margin-bottom:4px}
.subtitle{color:#999;font-size:12.5px;margin-bottom:18px}
.page-header{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;margin-bottom:18px;flex-wrap:wrap}
.card{background:white;border:1px solid #EEE;border-radius:10px;padding:18px 20px;margin-bottom:14px}
.card h2{color:#4A1F33;font-size:15px;margin-bottom:12px}
.toolbar,.form-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-bottom:14px}
.toolbar{grid-template-columns:minmax(180px,1fr) minmax(130px,.4fr) minmax(220px,.8fr);align-items:end}
.form-group,.filter-group{display:flex;flex-direction:column;gap:6px}
.form-group label,.filter-group{color:#666;font-size:12px}
input,select,textarea{width:100%;border:1px solid #DDD;border-radius:6px;padding:9px 10px;font-size:13px;background:white;color:#333}
textarea{min-height:65px;resize:vertical}
.remarks-group{grid-column:1/-1}
.table-wrap{overflow-x:auto}
table{width:100%;border-collapse:collapse;min-width:700px}
th,td{padding:9px 10px;border-bottom:1px solid #F0E8EC;text-align:left;font-size:12px}
th{color:#6E2C4A;background:#FCF5F8;font-size:11px}
.btn{display:inline-block;border:0;border-radius:6px;padding:9px 14px;cursor:pointer;font-size:12.5px;font-weight:600;text-decoration:none;text-align:center}
.btn-primary{background:#6E2C4A;color:white}.btn-light{background:#F7F0F3;color:#6E2C4A}.btn-danger{background:#B42318;color:white}
.actions,.form-actions{display:flex;gap:8px;align-items:center}
.form-actions{justify-content:flex-end;margin-top:12px}
.message{padding:12px 14px;margin-bottom:14px;background:#FCEDEC;color:#8B302D;border-radius:6px;font-size:13px}
.message.success{background:#E5F5E8;color:#256B38}
.status{display:inline-block;padding:4px 9px;border-radius:20px;font-size:10px;font-weight:700}
.status-pending{color:#765400;background:#FFF4CC}.status-processing,.status-ordered{color:#235B91;background:#E5F1FC}
.status-received{color:#256B38;background:#E5F5E8}.status-cancelled{color:#8B302D;background:#FCE9E8}
.muted{color:#888}.empty{text-align:center;padding:25px;color:#888}
.item-input{min-width:95px}.item-actions{white-space:nowrap}.total{text-align:right;font-weight:700}
.pagination{display:flex;justify-content:space-between;align-items:center;padding-top:14px;color:#777;font-size:12px}
.pagination a{margin-left:8px;color:#6E2C4A}
@media(max-width:900px){.sidebar{display:none}.main{padding:18px 20px}}
@media(max-width:600px){.main{padding:14px 12px}.user .info{display:none}.form-grid,.toolbar{grid-template-columns:1fr}.remarks-group{grid-column:auto}.navbar{padding:10px 14px}.card{padding:14px 12px}.pagination{align-items:flex-start;gap:10px;flex-direction:column}}
</style>
</head>
<body>
<div class="navbar">
  <div class="brand"><div class="logo-box">&#127874;</div><div class="brand-text"><div class="name">SweetBites</div><div class="sub">Inventory System</div></div></div>
  <div class="user"><div class="avatar">A</div><div class="info"><div><strong>Administrator</strong></div><div class="name">Admin</div></div></div>
</div>
<div class="layout">
  <aside class="sidebar">
    <a href="admin_dashboard.html">Dashboard</a><a href="admin_ingredient.html">Ingredient Stock</a>
    <a href="supplier.php">Supplier</a><a href="admin_purchase_orders.php" class="active" aria-current="page">Purchase Order</a>
    <a href="admin_catalog.html">Product Catalog</a>
  </aside>
  <main class="main">
HTML;
}

function po_render_footer()
{
    echo "  </main>\n</div>\n</body>\n</html>";
}

function po_log_error($exception)
{
    error_log('Purchase order module: ' . $exception->getMessage());
}
