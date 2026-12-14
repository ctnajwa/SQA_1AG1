
<?php
include "db.php";

// Get supplier records
$sql = "SELECT * FROM supplier ORDER BY supplier_id DESC";
$result = $conn->query($sql);

$suppliers = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $suppliers[] = $row;
    }
}

$totalSuppliers = count($suppliers);
$activeSuppliers = 0;
$inactiveSuppliers = 0;

foreach ($suppliers as $supplier) {
    if (strtolower($supplier['status']) === 'active') {
        $activeSuppliers++;
    } else {
        $inactiveSuppliers++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>SweetBites - Manage Supplier</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, Helvetica, sans-serif;
}

body {
    background: #f5f5f5;
    color: #333;
    font-size: 13px;
}

/* TOP HEADER */
.header {
    height: 46px;
    width: 100%;
    background: #fff;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 20px;
    border-bottom: 1px solid #e8e8e8;
    position: fixed;
    top: 0;
    left: 0;
    z-index: 100;
}

.logo {
    display: flex;
    align-items: center;
    gap: 9px;
}

.logo-icon {
    width: 29px;
    height: 29px;
    background: #71364f;
    color: white;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
}

.logo h3 {
    font-size: 13px;
    color: #71364f;
}

.logo p {
    font-size: 9px;
    color: #888;
    margin-top: 2px;
}

.admin {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 11px;
}

.admin-avatar {
    width: 27px;
    height: 27px;
    background: #71364f;
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
}

/* SIDEBAR */
.sidebar {
    position: fixed;
    top: 46px;
    left: 0;
    width: 143px;
    height: calc(100vh - 46px);
    background: white;
    border-right: 1px solid #e8e8e8;
    padding-top: 15px;
}

.sidebar a {
    display: block;
    padding: 12px 15px;
    color: #777;
    text-decoration: none;
    font-size: 11px;
    border-left: 3px solid transparent;
}

.sidebar a:hover {
    background: #f8f1f4;
    color: #71364f;
}

.sidebar a.active {
    background: #f8f1f4;
    color: #71364f;
    font-weight: bold;
    border-left-color: #71364f;
}

/* MAIN CONTENT */
.main {
    margin-left: 143px;
    padding: 65px 25px 30px;
    min-height: 100vh;
}

.page-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 17px;
}

.page-heading h2 {
    color: #71364f;
    font-size: 18px;
    margin-bottom: 5px;
}

.page-heading p {
    color: #888;
    font-size: 10px;
}

.add-btn {
    background: #71364f;
    color: white;
    border: none;
    border-radius: 5px;
    padding: 10px 15px;
    text-decoration: none;
    font-size: 10px;
    font-weight: bold;
}

.add-btn:hover {
    background: #54263b;
}

/* TABLE PANEL */
.panel {
    background: white;
    padding: 18px;
    border-radius: 8px;
    border: 1px solid #eeeeee;
    box-shadow: 0 2px 7px rgba(0,0,0,0.025);
}

.panel-title {
    color: #71364f;
    font-size: 14px;
    margin-bottom: 15px;
}

/* SEARCH AND FILTER */
.filters {
    display: grid;
    grid-template-columns: minmax(180px, 1fr) 145px auto auto;
    gap: 8px;
    align-items: end;
    margin-bottom: 16px;
}

.filter-group label {
    display: block;
    color: #555;
    font-size: 10px;
    margin-bottom: 6px;
}

.filters input,
.filters select {
    width: 100%;
    height: 34px;
    padding: 8px 10px;
    border: 1px solid #ddd;
    border-radius: 5px;
    background: white;
    outline: none;
    font-size: 10px;
}

.filters input:focus,
.filters select:focus {
    border-color: #71364f;
}

.filter-btn,
.clear-btn {
    height: 34px;
    padding: 0 15px;
    border-radius: 5px;
    font-size: 10px;
    cursor: pointer;
}

.filter-btn {
    background: #71364f;
    color: white;
    border: 1px solid #71364f;
}

.clear-btn {
    background: white;
    color: #555;
    border: 1px solid #ddd;
}

/* TABLE */
.table-container {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

thead {
    background: #f5f0f2;
}

th {
    text-align: left;
    color: #71364f;
    font-size: 10px;
    padding: 12px 9px;
    white-space: nowrap;
}

td {
    padding: 12px 9px;
    border-bottom: 1px solid #eeeeee;
    color: #555;
    font-size: 10px;
    vertical-align: middle;
}

tbody tr:hover {
    background: #fcf9fa;
}

.status {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 9px;
    white-space: nowrap;
}

.active-status {
    background: #e3f3e8;
    color: #287747;
}

.inactive-status {
    background: #f8e5e7;
    color: #a13c4b;
}

/* ACTION BUTTONS */
.action-btn {
    display: inline-block;
    padding: 6px 9px;
    margin-right: 3px;
    border: 1px solid #ddd;
    border-radius: 4px;
    background: white;
    color: #71364f;
    font-size: 9px;
    text-decoration: none;
}

.action-btn:hover {
    background: #f8f1f4;
}

.delete-btn {
    background: #f9e9ec;
    border-color: #f3d9df;
    color: #9b4056;
}

.empty {
    text-align: center;
    padding: 30px;
    color: #999;
    font-size: 11px;
}

.success-message {
    background: #e3f3e8;
    color: #287747;
    border: 1px solid #cde8d5;
    padding: 10px 13px;
    border-radius: 5px;
    margin-bottom: 15px;
    font-size: 11px;
}

/* RESPONSIVE */
@media (max-width: 800px) {
    .filters {
        grid-template-columns: 1fr 1fr;
    }

    .main {
        padding-left: 15px;
        padding-right: 15px;
    }
}

@media (max-width: 550px) {
    .sidebar {
        width: 115px;
    }

    .main {
        margin-left: 115px;
    }

    .page-heading {
        align-items: flex-start;
        gap: 12px;
        flex-direction: column;
    }

    .filters {
        grid-template-columns: 1fr;
    }
}
</style>
</head>

<body>

<!-- HEADER -->
<header class="header">

    <div class="logo">
        <div class="logo-icon">🎂</div>
        <div>
            <h3>SweetBites</h3>
            <p>Inventory System</p>
        </div>
    </div>

    <div class="admin">
        <div class="admin-avatar">A</div>
        <div>
            <strong>Administrator</strong><br>
            <small>admin</small>
        </div>
    </div>

</header>

<!-- SIDEBAR -->
<aside class="sidebar">
    <a href="admin_dashboard.php">Dashboard</a>
    <a href="admin_ingredient.php">Ingredient Stock</a>
    <a href="supplier.php" class="active">Supplier</a>
    <a href="admin_purchase_orders.php">Purchase Order</a>
    <a href="admin_catalog.php">Product Catalog</a>
</aside>

<!-- MAIN CONTENT -->
<main class="main">

    <div class="page-heading">
        <div>
            <h2>Supplier</h2>
            <p>Manage your SweetBites suppliers</p>
        </div>

        <a href="add_supplier.php" class="add-btn">
            + Add New Supplier
        </a>
    </div>

    <?php if (isset($_GET['success']) && $_GET['success'] === 'added'): ?>
        <div class="success-message">
            Supplier added successfully.
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['success']) && $_GET['success'] === 'updated'): ?>
        <div class="success-message">
            Supplier updated successfully.
        </div>
    <?php endif; ?>

    <!-- SUPPLIER TABLE PANEL -->
    <section class="panel">

        <h3 class="panel-title">Supplier List</h3>

        <!-- FILTERS -->
        <div class="filters">

            <div class="filter-group">
                <label for="searchInput">Search</label>
                <input
                    type="text"
                    id="searchInput"
                    placeholder="Supplier name, contact or phone"
                    oninput="filterSuppliers()">
            </div>

            <div class="filter-group">
                <label for="statusFilter">Status</label>
                <select id="statusFilter" onchange="filterSuppliers()">
                    <option value="">All statuses</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>

            <button type="button" class="filter-btn" onclick="filterSuppliers()">
                Filter
            </button>

            <button type="button" class="clear-btn" onclick="clearFilters()">
                Clear
            </button>

        </div>

        <!-- SUPPLIER TABLE -->
        <div class="table-container">

            <table id="supplierTable">

                <thead>
                    <tr>
                        <th>Supplier ID</th>
                        <th>Supplier</th>
                        <th>Contact Person</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Address</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($totalSuppliers > 0): ?>

                    <?php foreach ($suppliers as $supplier): ?>

                        <tr class="supplier-row">

                            <td>
                                S<?php echo str_pad(
                                    $supplier['supplier_id'],
                                    3,
                                    '0',
                                    STR_PAD_LEFT
                                ); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($supplier['supplier_name']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($supplier['contact_person']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($supplier['phone']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($supplier['email']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($supplier['address']); ?>
                            </td>

                            <td>
                                <?php if (strtolower($supplier['status']) === 'active'): ?>
                                    <span class="status active-status">Active</span>
                                <?php else: ?>
                                    <span class="status inactive-status">Inactive</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <a
                                    class="action-btn"
                                    href="edit_supplier.php?id=<?php echo (int)$supplier['supplier_id']; ?>">
                                    Edit
                                </a>

                                <a
                                    class="action-btn delete-btn"
                                    href="delete_supplier.php?id=<?php echo (int)$supplier['supplier_id']; ?>">
                                    Delete
                                </a>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="empty">
                            No supplier records found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

<script>
function filterSuppliers() {
    const search = document.getElementById("searchInput").value.toLowerCase();
    const status = document.getElementById("statusFilter").value.toLowerCase();

    const rows = document.querySelectorAll(".supplier-row");

    rows.forEach(function(row) {
        const rowText = row.innerText.toLowerCase();
        const rowStatus = row.cells[6].innerText.toLowerCase();

        const matchesSearch = rowText.includes(search);
        const matchesStatus = status === "" || rowStatus.includes(status);

        row.style.display = (matchesSearch && matchesStatus) ? "" : "none";
    });
}

function clearFilters() {
    document.getElementById("searchInput").value = "";
    document.getElementById("statusFilter").value = "";

    filterSuppliers();
}
</script>

</body>
</html>
