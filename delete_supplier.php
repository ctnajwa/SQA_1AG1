
<?php
include "db.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
if (!$id) {
    header("Location: supplier.php");
    exit();
}

$stmt = $conn->prepare("SELECT supplier_id, supplier_name, contact_person, phone FROM supplier WHERE supplier_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$supplier = $result->fetch_assoc();
$stmt->close();

if (!$supplier) {
    header("Location: supplier.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Delete Supplier - SweetBites</title>
<style>
*{box-sizing:border-box;font-family:Arial,sans-serif}
body{margin:0;background:#f5f5f5;color:#333}
.header{height:45px;background:white;display:flex;justify-content:space-between;align-items:center;padding:0 22px;border-bottom:1px solid #eee;position:fixed;top:0;width:100%;z-index:2}
.logo{display:flex;align-items:center;gap:9px;color:#71364f}.logo-icon{background:#71364f;color:white;padding:8px;border-radius:7px}
.logo h3{font-size:14px;margin:0}.logo p{font-size:9px;color:#888;margin:2px 0}
.admin{display:flex;align-items:center;gap:8px;font-size:11px}.avatar{background:#71364f;color:white;width:27px;height:27px;border-radius:50%;display:grid;place-items:center}
.sidebar{position:fixed;top:45px;left:0;width:143px;height:calc(100vh - 45px);background:white;border-right:1px solid #eee;padding-top:15px}
.sidebar a{display:block;padding:12px 18px;text-decoration:none;color:#777;font-size:11px;border-left:3px solid transparent}
.sidebar a:hover,.sidebar a.active{background:#f8f1f4;color:#71364f}.sidebar a.active{font-weight:bold;border-left-color:#71364f}
.main{margin-left:143px;padding:70px 25px 30px}
.heading{margin-bottom:20px}.heading h2{font-size:18px;color:#71364f;margin:0}.heading p{font-size:10px;color:#888;margin-top:5px}
.panel{background:white;border-radius:8px;padding:22px;max-width:650px;box-shadow:0 2px 8px #00000008}
.panel h3{font-size:14px;color:#71364f;margin:0 0 15px}
.warning{background:#fff4e5;border:1px solid #f1dfbd;padding:13px;border-radius:5px;font-size:11px;color:#795a27;margin-bottom:18px}
.details{border:1px solid #eee;border-radius:5px;margin-bottom:20px}
.details div{padding:12px;border-bottom:1px solid #eee;font-size:11px}
.details div:last-child{border-bottom:0}
.details strong{display:inline-block;width:125px;color:#71364f}
.buttons{display:flex;gap:9px}
button,.btn{border:0;border-radius:5px;padding:11px 18px;font-size:11px;cursor:pointer;text-decoration:none}
.danger{background:#9b4056;color:white}.secondary{background:white;border:1px solid #ddd;color:#555}
@media(max-width:650px){.sidebar{width:120px}.main{margin-left:120px}}
</style>
</head>
<body>
<header class="header">
<div class="logo"><div class="logo-icon">🎂</div><div><h3>SweetBites</h3><p>Inventory System</p></div></div>
<div class="admin"><div class="avatar">A</div><div><strong>Administrator</strong><br><small>admin</small></div></div>
</header>
<aside class="sidebar">
<a href="admin_dashboard.php">Dashboard</a>
<a href="admin_ingredient.php">Ingredient Stock</a>
<a href="supplier.php" class="active">Supplier</a>
<a href="admin_purchase_orders.php">Purchase Order</a>
<a href="admin_catalog.php">Product Catalog</a>
</aside>
<main class="main">
<div class="heading"><h2>Delete Supplier</h2><p>Confirm supplier deletion</p></div>
<section class="panel">
<h3>Delete Confirmation</h3>
<div class="warning">Are you sure you want to delete this supplier? This action cannot be undone.</div>
<div class="details">
<div><strong>Supplier ID</strong>S<?php echo str_pad($supplier['supplier_id'],3,'0',STR_PAD_LEFT); ?></div>
<div><strong>Supplier Name</strong><?php echo htmlspecialchars($supplier['supplier_name']); ?></div>
<div><strong>Contact Person</strong><?php echo htmlspecialchars($supplier['contact_person']); ?></div>
<div><strong>Phone</strong><?php echo htmlspecialchars($supplier['phone']); ?></div>
</div>
<form action="confirm_delete_supplier.php" method="POST">
<input type="hidden" name="supplier_id" value="<?php echo (int)$supplier['supplier_id']; ?>">
<div class="buttons">
<button type="submit" class="danger">Yes, Delete Supplier</button>
<a href="supplier.php" class="btn secondary">Cancel</a>
</div>
</form>
</section>
</main>
</body>
</html>
