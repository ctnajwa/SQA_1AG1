
<?php
include "db.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
if (!$id) {
    header("Location: supplier.php");
    exit();
}

$stmt = $conn->prepare("SELECT * FROM supplier WHERE supplier_id = ?");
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
<title>Edit Supplier - SweetBites</title>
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
.panel{background:white;border-radius:8px;padding:22px;max-width:850px;box-shadow:0 2px 8px #00000008}
.panel h3{font-size:14px;color:#71364f;margin:0 0 20px}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:17px}
.field{display:flex;flex-direction:column;gap:7px}.field.full{grid-column:1/-1}
label{font-size:11px;color:#555;font-weight:bold}
input,textarea,select{width:100%;padding:11px;border:1px solid #ddd;border-radius:5px;font-size:11px;outline:none;background:white}
input:focus,textarea:focus,select:focus{border-color:#71364f}
textarea{height:80px;resize:vertical}
.buttons{display:flex;gap:9px;margin-top:22px}
button,.btn{border:0;border-radius:5px;padding:11px 18px;font-size:11px;cursor:pointer;text-decoration:none}
.primary{background:#71364f;color:white}.secondary{background:white;border:1px solid #ddd;color:#555}
@media(max-width:650px){.form-grid{grid-template-columns:1fr}.field.full{grid-column:auto}.sidebar{width:120px}.main{margin-left:120px}}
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
<div class="heading"><h2>Edit Supplier</h2><p>Update supplier information</p></div>
<section class="panel">
<h3>Supplier Information</h3>
<form action="update_supplier.php" method="POST">
<input type="hidden" name="supplier_id" value="<?php echo (int)$supplier['supplier_id']; ?>">
<div class="form-grid">
<div class="field">
<label>Supplier Name *</label>
<input type="text" name="supplier_name" required value="<?php echo htmlspecialchars($supplier['supplier_name']); ?>">
</div>
<div class="field">
<label>Contact Person *</label>
<input type="text" name="contact_person" required value="<?php echo htmlspecialchars($supplier['contact_person'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
</div>
<div class="field">
<label>Phone Number *</label>
<input type="text" name="phone" required value="<?php echo htmlspecialchars($supplier['phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
</div>
<div class="field">
<label>Email Address</label>
<input type="email" name="email" value="<?php echo htmlspecialchars($supplier['email'] ?? ''); ?>">
</div>
<div class="field full">
<label>Address</label>
<textarea name="address"><?php echo htmlspecialchars($supplier['address'] ?? ''); ?></textarea>
</div>
<div class="field">
<label>Status *</label>
<select name="status" required>
<option value="Active" <?php echo $supplier['status']==='Active'?'selected':''; ?>>Active</option>
<option value="Inactive" <?php echo $supplier['status']==='Inactive'?'selected':''; ?>>Inactive</option>
</select>
</div>
</div>
<div class="buttons">
<button type="submit" class="primary">Update Supplier</button>
<a href="supplier.php" class="btn secondary">Cancel</a>
</div>
</form>
</section>
</main>
</body>
</html>
