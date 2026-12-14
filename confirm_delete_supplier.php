
<?php
include "db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: supplier.php");
    exit();
}

$id = filter_input(INPUT_POST, "supplier_id", FILTER_VALIDATE_INT);

if (!$id) {
    header("Location: supplier.php");
    exit();
}

$stmt = $conn->prepare("DELETE FROM supplier WHERE supplier_id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    $deleted = $stmt->affected_rows;
    $stmt->close();
    $conn->close();

    if ($deleted > 0) {
        header("Location: supplier.php?success=deleted");
    } else {
        header("Location: supplier.php?error=notfound");
    }
    exit();
}

echo "Error deleting supplier: " . htmlspecialchars($stmt->error);
$stmt->close();
$conn->close();
?>
