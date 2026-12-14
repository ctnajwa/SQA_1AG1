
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

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    min-height: 100vh;
    background: #f5f5f5;
    color: #333;
    font: 14px/1.4 "Segoe UI", Arial, sans-serif;
}

input,
select,
button {
    font: inherit;
}

:focus-visible {
    outline: 2px solid var(--plum);
    outline-offset: 2px;
}

/* HEADER */
.header {
    height: 58px;
    width: 100%;
    background: white;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 24px;
    border-bottom: 1px solid #eee;
    position: sticky;
    top: 0;
    z-index: 100;
}

.logo {
    display: flex;
    align-items: center;
    gap: 10px;
}

.logo-icon {
    width: 38px;
    height: 38px;
    background: var(--plum);
    color: white;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
}

.logo h3 {
    color: var(--heading);
    font-size: 15px;
}

.logo p {
    color: var(--muted);
    font-size: 10px;
}

.admin {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 12px;
}

.admin-avatar {
    width: 34px;
    height: 34px;
    background: var(--plum);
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
    top: 58px;
    left: 0;
    bottom: 0;
    width: 180px;
    background: white;
    border-right: 1px solid #eee;
    padding: 22px 0;
}

.sidebar a {
    display: block;
    padding: 12px 20px;
    border-left: 3px solid transparent;
    color: #666;
    text-decoration: none;
    font-size: 13px;
}

.sidebar a:hover {
    background: #faf5f7;
}

.sidebar a.active {
    border-color: var(--plum);
    background: var(--tint);
    color: var(--heading);
    font-weight: 600;
}

/* MAIN */
.main {
    margin-left: 180px;
    padding: 26px 32px 40px;
    min-height: calc(100vh - 58px);
}

.page-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-bottom: 22px;
}

.page-heading h2 {
    color: var(--heading);
    font-size: 22px;
    line-height: 1.25;
    margin-bottom: 4px;
}

.page-heading p {
    color: var(--muted);
    font-size: 12.5px;
}

.add-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 36px;
    background: var(--plum);
    color: white;
    padding: 7px 14px;
    border-radius: 6px;
    text-decoration: none;
    font-size: 12.5px;
    font-weight: 600;
    white-space: nowrap;
}

.add-btn:hover {
    background: var(--heading);
}

/* SUCCESS MESSAGE */
.success-message {
    background: #e5f3e7;
    color: #326742;
    border: 1px solid #cde8d5;
    padding: 12px 16px;
    border-radius: 6px;
    margin-bottom: 18px;
}

/* SUMMARY CARDS */
.summary-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 15px;
    margin-bottom: 18px;
}

.summary-card {
    background: white;
    border: 1px solid #eee;
    border-radius: 10px;
    box-shadow: 0 1px 3px #00000008;
    padding: 18px 20px;
}

.summary-card p {
    color: var(--muted);
    font-size: 12px;
    margin-bottom: 8px;
}

.summary-card h3 {
    color: var(--heading);
    font-size: 23px;
}

/* PANEL */
.panel {
    background: white;
    padding: 22px 24px;
    border-radius: 10px;
    border: 1px solid #eee;
    box-shadow: 0 1px 3px #00000008;
}

.panel-title {
    color: var(--heading);
    font-size: 16px;
    margin-bottom: 16px;
}

/* FILTERS */
.filters {
    display: flex;
    align-items: end;
    gap: 10px;
    margin-bottom: 18px;
    flex-wrap: wrap;
}

.filters input,
.filters select {
    min-height: 36px;
    padding: 8px 10px;
    border: 1px solid #dcdcdc;
    border-radius: 6px;
    background: #fafafa;
    color: #333;
    font: 400 13px "Segoe UI", Arial, sans-serif;
}

.filters input {
    flex: 1 1 190px;
    min-width: 0;
}

.filters select {
    min-width: 130px;
}

.filters input:focus,
.filters select:focus {
    border-color: var(--plum);
}

.filter-btn,
.clear-btn {
    min-height: 36px;
    padding: 7px 14px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 12.5px;
    font-weight: 600;
}

.filter-btn {
    background: var(--plum);
    color: white;
    border: 1px solid var(--plum);
}

.filter-btn:hover {
    background: var(--heading);
}

.clear-btn {
    background: white;
    color: var(--plum);
    border: 1px solid #dfd3d8;
}

.clear-btn:hover {
    background: var(--tint);
}

/* TABLE */
.table-container {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1050px;
    font-size: 12.5px;
}

thead {
    background: var(--tint);
}

th {
    text-align: left;
    color: var(--heading);
    font-size: 12px;
    padding: 12px 10px;
    white-space: nowrap;
}

td {
    padding: 12px 10px;
    border-bottom: 1px solid #eee;
    color: #555;
}

tbody tr:hover {
    background: #fcfafb;
}

/* STATUS */
.status {
    display: inline-block;
    padding: 4px 9px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
}

.active-status {
    background: #e5f3e7;
    color: #326742;
}

.inactive-status {
    background: #fae7e9;
    color: #923849;
}

/* ACTIONS */
.action-btn {
    display: inline-block;
    padding: 5px 9px;
    margin-right: 3px;
    border: 1px solid #dfd3d8;
    border-radius: 6px;
    background: white;
    color: var(--plum);
    text-decoration: none;
    font-size: 12px;
}

.delete-btn {
    border-color: transparent;
    background: #fae7e9;
    color: #a22636;
}

.action-btn:hover {
    background: var(--tint);
}

.delete-btn:hover {
    background: #f5d5da;
}

.empty {
    text-align: center;
    padding: 24px;
    color: var(--muted);
}

/* RESPONSIVE */
@media (max-width: 760px) {
    .header {
        padding: 0 16px;
    }

    .sidebar {
        position: static;
        display: flex;
        flex-wrap: wrap;
        width: 100%;
        padding: 4px 8px;
        border-right: 0;
        border-bottom: 1px solid #eee;
    }

    .sidebar a {
        padding: 8px 10px;
        border-left: 0;
        border-bottom: 2px solid transparent;
        font-size: 12px;
    }

    .sidebar a.active {
        border-bottom-color: var(--plum);
    }

    .main {
        margin-left: 0;
        padding: 20px 16px;
    }

    .panel {
        padding: 16px;
    }
}

@media (max-width: 560px) {
    .summary-grid {
        grid-template-columns: 1fr;
    }

    .page-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .filters {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .filters input {
        grid-column: 1 / -1;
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
    <a href="admin_dashboard.php"> Dashboard</a>
    <a href="admin_ingredient.php">Ingredient Stock</a>
    <a href="supplier.php" class="active">Supplier</a>
    <a href="admin_purchase_orders.php">Purchasing Order</a>
    <a href="admin_catalog.php"> Product Catalog</a>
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
                                <?php echo htmlspecialchars($supplier['contact_person'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($supplier['phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($supplier['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($supplier['address'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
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
