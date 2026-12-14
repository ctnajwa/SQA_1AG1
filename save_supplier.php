
<?php
ob_start();

include "db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: add_supplier.php");
    exit();
}

$supplier_name = trim($_POST['supplier_name'] ?? '');
$contact_person = trim($_POST['contact_person'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$email = trim($_POST['email'] ?? '');
$address = trim($_POST['address'] ?? '');
$status = $_POST['status'] ?? 'Active';

if ($supplier_name === '' || $contact_person === '' || $phone === '') {
    ob_end_clean();
    die("Please complete all required fields.");
}

if (!in_array($status, ['Active', 'Inactive'], true)) {
    ob_end_clean();
    die("Invalid supplier status.");
}

$stmt = $conn->prepare(
    "INSERT INTO supplier
    (supplier_name, contact_person, phone, email, address, status)
    VALUES (?, ?, ?, ?, ?, ?)"
);

if (!$stmt) {
    ob_end_clean();
    die("Database error: " . htmlspecialchars($conn->error));
}

$stmt->bind_param(
    "ssssss",
    $supplier_name,
    $contact_person,
    $phone,
    $email,
    $address,
    $status
);

if ($stmt->execute()) {
    $stmt->close();
    $conn->close();

    ob_end_clean();
    header("Location: supplier.php?success=added");
    exit();
}

$error = $stmt->error;
$stmt->close();
$conn->close();

ob_end_clean();
die("Unable to save supplier: " . htmlspecialchars($error));
