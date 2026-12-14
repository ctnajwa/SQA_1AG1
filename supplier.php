
<?php
include "db.php";

// Get all supplier records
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
    background: #fff7f5;
    color: #3d3030;
    font-size: 14px;
}

/* HEADER */
.header {
    height: 65px;
    width: 100%;
    background: white;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 25px;
    border-bottom: 1px solid #f0dfe3;
    position: fixed;
    top: 0;
    z-index: 100;
}

.logo {
    display: flex;
    align-items: center;
    gap: 12px;
}

.logo-icon {
    width: 40px;
    height: 40px;
    background: #f8dce4;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
}

.logo h3 {
    color: #71364f;
    font-size: 17px;
}

.logo p {
    color: #999;
    font-size: 10px;
    margin-top: 3px;
}

.admin {
    display: flex;
    align-items: center;
    gap: 10px;
}

.admin-avatar {
    width: 38px;
    height: 38px;
    background: #f8dce4;
    color: #71364f;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
}

/* SIDEBAR */
.sidebar {
    position: fixed;
    top: 65px;
    left: 0;
    width: 200px;
    height: calc(100vh - 65px);
    background: #71364f;
    padding: 25px 12px;
}

.sidebar a {
    display: block;
    padding: 14px 15px;
    margin-bottom: 8px;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    font-size: 13px;
}

.sidebar a:hover,
.sidebar a.active {
    background: white;
    color: #71364f;
    font-weight: bold;
}

/* MAIN */
.main {
    margin-left: 200px;
    padding: 90px 30px 35px;
    min-height: 100vh;
}

.page-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
}

.page-heading h2 {
    color: #71364f;
    font-size: 24px;
    margin-bottom: 6px;
}

.page-heading p {
    color: #999;
    font-size: 13px;
}

.add-btn {
    background: #c96b89;
    color: white;
    padding: 12px 18px;
    border-radius: 7px;
    text-decoration: none;
    font-size: 13px;
    font-weight: bold;
}

.add-btn:hover {
    background: #71364f;
}

/* SUCCESS MESSAGE */
.success-message {
    background: #e3f3e8;
    color: #287747;
    border: 1px solid #cde8d5;
    padding: 13px 16px;
    border-radius: 7px;
    margin-bottom: 20px;
}

/* SUMMARY CARDS */
.summary-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
    margin-bottom: 25px;
}

.summary-card {
    background: white;
    border: 1px solid #f0dfe3;
    border-radius: 10px;
    padding: 20px;
}

.summary-card p {
    color: #888;
    font-size: 12px;
    margin-bottom: 10px;
}

.summary-card h3 {
    color: #71364f;
    font-size: 25px;
}

/* PANEL */
.panel {
    background: white;
    padding: 22px;
    border-radius: 10px;
    border: 1px solid #f0dfe3;
}

.panel-title {
    color: #71364f;
    font-size: 18px;
    margin-bottom: 18px;
}

/* FILTERS */
.filters {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.filters input,
.filters select {
    padding: 11px 13px;
    border: 1px solid #ead6dc;
    border-radius: 7px;
    outline: none;
    font-size: 13px;
}

.filters input {
    flex: 1;
    min-width: 200px;
}

.filters input:focus,
.filters select:focus {
    border-color: #71364f;
}

.filter-btn,
.clear-btn {
    padding: 10px 18px;
    border-radius: 7px;
    cursor: pointer;
    font-size: 12px;
}

.filter-btn {
    background: #71364f;
    color: white;
    border: 1px solid #71364f;
}

.clear-btn {
    background: white;
    color: #71364f;
    border: 1px solid #ead6dc;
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
    background: #f8eff2;
}

th {
    text-align: left;
    color: #71364f;
    font-size: 12px;
    padding: 14px 10px;
}

td {
    padding: 14px 10px;
    border-bottom: 1px solid #f0e5e8;
    color: #555;
    font-size: 12px;
}

tbody tr:hover {
    background: #fffafa;
}

/* STATUS */
.status {
    display: inline-block;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 11px;
}

.active-status {
    background: #e3f3e8;
    color: #287747;
}

.inactive-status {
    background: #f8e5e7;
    color: #a13c4b;
}

/* ACTIONS */
.action-btn {
    display: inline-block;
    padding: 7px 12px;
    margin-right: 4px;
    border-radius: 5px;
    background: #c96b89;
    color: white;
    text-decoration: none;
    font-size: 11px;
}

.delete-btn {
    background: #f3b5c0;
    color: #71364f;
}

.action-btn:hover {
    opacity: 0.8;
}

.empty {
    text-align: center;
    padding: 30px;
    color: #999;
}

/* RESPONSIVE */
@media (max-width: 700px) {
    .sidebar {
        width: 145px;
    }

    .main {
        margin-left: 145px;
        padding: 85px 15px 25px;
    }

    .summary-grid {
        grid-template-columns: 1fr;
    }

    .page-heading {
        align-items: flex-start;
        flex-direction: column;
        gap: 15px;
    }
}
</style>
</head>

<body>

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
            <small>Admin</small>
        </div>
    </div>
</header>

<aside class="sidebar">
    <a href="admin_dashboard.php">⌂ Dashboard</a>
    <a href="admin_ingredient.php">🥣 Ingredient Stock</a>
    <a href="supplier.php" class="active">🚚 Supplier</a>
    <a href="admin_purchase_orders.php">📋 Purchasing Order</a>
    <a href="admin_catalog.php">🎂 Product Catalog</a>
</aside>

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
            Supplier added successfully!
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['success']) && $_GET['success'] === 'updated'): ?>
        <div class="success-message">
            Supplier updated successfully!
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['success']) && $_GET['success'] === 'deleted'): ?>
        <div class="success-message">
            Supplier deleted successfully!
        </div>
    <?php endif; ?>

    <div class="summary-grid">
        <div class="summary-card">
            <p>Total Suppliers</p>
            <h3><?php echo $totalSuppliers; ?></h3>
        </div>

        <div class="summary-card">
            <p>Active Suppliers</p>
            <h3><?php echo $activeSuppliers; ?></h3>
        </div>

        <div class="summary-card">
            <p>Inactive Suppliers</p>
            <h3><?php echo $inactiveSuppliers; ?></h3>
        </div>
    </div>

    <section class="panel">

        <h3 class="panel-title">Supplier List</h3>

        <div class="filters">
            <input
                type="text"
                id="searchInput"
                placeholder="Search supplier name, contact or phone..."
                oninput="filterSuppliers()">

            <select id="statusFilter" onchange="filterSuppliers()">
                <option value="">All Statuses</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>

            <button type="button" class="filter-btn" onclick="filterSuppliers()">
                Filter
            </button>

            <button type="button" class="clear-btn" onclick="clearFilters()">
                Clear
            </button>
        </div>

        <div class="table-container">
            <table id="supplierTable">
                <thead>
                    <tr>
                        <th>Supplier ID</th>
                        <th>Supplier Name</th>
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
                                <a class="action-btn"
                                   href="edit_supplier.php?id=<?php echo (int)$supplier['supplier_id']; ?>">
                                    Edit
                                </a>

                                <a class="action-btn delete-btn"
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

        row.style.display =
            (matchesSearch && matchesStatus) ? "" : "none";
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
