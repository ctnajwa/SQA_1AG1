
<?php

include "db.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $id = $_POST['supplier_id'];
    $supplier_name = trim($_POST['supplier_name']);
    $contact_person = trim($_POST['contact_person']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);
    $status = $_POST['status'];

    $sql = "UPDATE supplier SET
            supplier_name = ?,
            contact_person = ?,
            phone = ?,
            email = ?,
            address = ?,
            status = ?
            WHERE supplier_id = ?";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "ssssssi",
        $supplier_name,
        $contact_person,
        $phone,
        $email,
        $address,
        $status,
        $id
    );

    if ($stmt->execute()) {

        if ($stmt->affected_rows >= 0) {
            $success = true;
        } else {
            $success = false;
        }

    } else {
        $success = false;
    }

    $stmt->close();

} else {
    header("Location: supplier.php");
    exit();
}

$conn->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>SweetBites - Update Supplier</title>

    <style>
        :root {
            --plum: #6e2c4a;
            --heading: #4a1f33;
            --tint: #f7f0f3;
            --muted: #696569;
            font: 14px/1.4 "Segoe UI", Arial, sans-serif;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background: #f5f5f5;
            color: #333;
            font: 14px/1.4 "Segoe UI", Arial, sans-serif;
        }

        :focus-visible {
            outline: 2px solid var(--plum);
            outline-offset: 2px;
        }

        .header {
            height: 58px;
            padding: 0 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: white;
            border-bottom: 1px solid #eee;
        }

        .logo,
        .admin {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .logo-icon {
            width: 38px;
            height: 38px;
            display: grid;
            place-items: center;
            border-radius: 8px;
            background: var(--plum);
            color: white;
            font-size: 18px;
        }

        .logo h2 {
            margin: 0;
            color: var(--heading);
            font-size: 15px;
        }

        .logo p {
            margin: 0;
            color: var(--muted);
            font-size: 10px;
        }

        .admin {
            font-size: 12px;
        }

        .admin strong,
        .admin small {
            display: block;
        }

        .admin small {
            color: var(--muted);
        }

        .profile-circle {
            width: 34px;
            height: 34px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: var(--plum);
            color: white;
            font-weight: bold;
        }

        .sidebar {
            position: fixed;
            top: 58px;
            left: 0;
            bottom: 0;
            width: 180px;
            padding: 22px 0;
            background: white;
            border-right: 1px solid #eee;
        }

        .sidebar nav {
            display: flex;
            flex-direction: column;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 17px;
            border-left: 3px solid transparent;
            color: #666;
            font-size: 13px;
            text-decoration: none;
        }

        .nav-item span {
            width: 18px;
            text-align: center;
        }

        .nav-item:hover {
            background: #faf5f7;
        }

        .nav-item.active {
            border-left-color: var(--plum);
            background: var(--tint);
            color: var(--heading);
            font-weight: 600;
        }

        .main {
            min-height: calc(100vh - 58px);
            margin-left: 180px;
            padding: 26px 32px 40px;
        }

        .page-heading {
            margin-bottom: 22px;
        }

        .page-heading h1 {
            margin: 0 0 4px;
            color: var(--heading);
            font-size: 22px;
            line-height: 1.25;
        }

        .page-heading p,
        .page-header p {
            margin: 0;
            color: var(--muted);
            font-size: 12.5px;
        }

        .page-header {
            margin-bottom: 18px;
        }

        .page-header h2 {
            margin: 0 0 4px;
            color: var(--heading);
            font-size: 16px;
        }

        .form-card {
            max-width: 900px;
            padding: 32px;
            border: 1px solid #eee;
            border-radius: 10px;
            background: white;
            box-shadow: 0 1px 3px #00000008;
        }

        .result-card {
            text-align: center;
        }

        .result-icon {
            display: grid;
            place-items: center;
            width: 48px;
            height: 48px;
            margin: 0 auto 14px;
            border-radius: 50%;
            font-size: 24px;
            font-weight: bold;
        }

        .success-icon {
            background: #e4f3e9;
            color: #38794b;
        }

        .error-icon {
            background: #f8e6e8;
            color: #a04450;
        }

        .result-title {
            margin: 0 0 10px;
            color: #71354c;
            font-size: 20px;
        }

        .result-message {
            margin: 0;
            color: #777;
            font-size: 13px;
            line-height: 1.5;
        }

        .result-actions {
            display: flex;
            justify-content: center;
            margin-top: 22px;
        }

        .save-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 36px;
            padding: 7px 14px;
            border-radius: 6px;
            background: var(--plum);
            color: white;
            font-size: 12.5px;
            font-weight: 600;
            text-decoration: none;
        }

        .save-button:hover {
            background: var(--heading);
        }

        @media (max-width: 760px) {
            .sidebar {
                position: static;
                width: 100%;
                padding: 4px 8px;
                border-right: 0;
                border-bottom: 1px solid #eee;
            }

            .sidebar nav {
                flex-direction: row;
                flex-wrap: wrap;
            }

            .nav-item {
                padding: 8px 10px;
                border-left: 0;
                border-bottom: 2px solid transparent;
                font-size: 12px;
            }

            .nav-item.active {
                border-bottom-color: var(--plum);
            }

            .main {
                margin-left: 0;
                padding: 20px 16px;
            }

            .form-card {
                padding: 24px 18px;
            }
        }

        @media (max-width: 480px) {
            .header {
                padding: 0 14px;
            }

            .form-card {
                padding: 22px 14px;
            }
        }
    </style>

</head>

<body>

    <header class="header">
        <div class="logo">
            <div class="logo-icon">🎂</div>
            <div>
                <h2>SweetBites</h2>
                <p>Inventory System</p>
            </div>
        </div>
        <div class="admin">
            <div class="profile-circle">A</div>
            <div>
                <strong>Administrator</strong>
                <small>Admin</small>
            </div>
        </div>
    </header>

    <aside class="sidebar">
            <nav>

                <a href="admin_dashboard.php" class="nav-item">
                    
                    Dashboard
                </a>

                <a href="admin_ingredient.php" class="nav-item">
                    
                    Ingredient Stock
                </a>

                <a href="supplier.php" class="nav-item active">
                    
                    Supplier
                </a>

                <a href="admin_purchase_orders.php" class="nav-item">
                    
                    Purchasing Order
                </a>

                <a href="admin_catalog.php" class="nav-item">
                    
                    Product Catalog
                </a>

            </nav>
    </aside>

    <main class="main">
        <div class="page-heading">
            <h1>Update Supplier</h1>
            <p>SweetBites inventory management</p>
        </div>

        <section class="content">

                <div class="form-card result-card">

                    <?php if ($success) { ?>

                        <div class="result-icon success-icon">✓</div>

                        <h2 class="result-title">
                            Supplier Updated Successfully!
                        </h2>

                        <p class="result-message">
                            The supplier information has been saved.
                        </p>

                    <?php } else { ?>

                        <div class="result-icon error-icon">!</div>

                        <h2 class="result-title">
                            Update Failed
                        </h2>

                        <p class="result-message">
                            We couldn't update the supplier information.
                            Please return to the list and try again.
                        </p>

                    <?php } ?>


                    <div class="result-actions">

                        <a href="supplier.php" class="save-button">
                            Back to Supplier List
                        </a>

                    </div>

                </div>

        </section>
    </main>

</body>

</html>
