<?php
declare(strict_types=1);

// Called by ingredients_api.php after validating the request and connecting to MySQL.
function wastage_history(mysqli $conn, int $before): array
{
    $stmt = $conn->prepare(
        'SELECT wastage_id, ingredient_name, quantity_disposed, unit, expiry_date,
                disposal_date, reason, remarks FROM ingredient_wastage
         WHERE (? = 0 OR wastage_id < ?) ORDER BY wastage_id DESC LIMIT 26'
    );
    $stmt->bind_param('ii', $before, $before);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    return ['rows' => array_slice($rows, 0, 25), 'more' => count($rows) > 25];
}

function record_wastage(mysqli $conn, int $id, array $input): array
{
    $remarks = $input['remarks'] ?? '';
    if (!is_string($remarks) || !preg_match('/\A.{0,255}\z/us', $remarks)) {
        throw new IngredientValidationError('remarks', 'Remarks must be at most 255 characters.');
    }
    $remarks = trim($remarks);
    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare(
            'SELECT ingredient_name, quantity, unit, expiry_date
             FROM ingredients WHERE ingredient_id = ? FOR UPDATE'
        );
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kuala_Lumpur')))->format('Y-m-d');
        // Confirm the same stock the user saw. Always write the database values.
        if (!$row || !$row['expiry_date'] || $row['expiry_date'] >= $today ||
            (float)$row['quantity'] <= 0 ||
            ($input['quantity'] ?? null) !== $row['quantity'] ||
            ($input['name'] ?? null) !== $row['ingredient_name'] ||
            ($input['unit'] ?? null) !== $row['unit'] ||
            ($input['expiry'] ?? null) !== $row['expiry_date']) {
            throw new DomainException('Stock changed or is no longer eligible. Refresh the page and check the balance.');
        }
        $insert = $conn->prepare(
            'INSERT INTO ingredient_wastage
             (ingredient_id, ingredient_name, quantity_disposed, unit, expiry_date, disposal_date, remarks)
             SELECT ingredient_id, ingredient_name, quantity, unit, expiry_date, ?, ?
             FROM ingredients WHERE ingredient_id = ?'
        );
        $insert->bind_param('ssi', $today, $remarks, $id);
        $insert->execute();
        $update = $conn->prepare('UPDATE ingredients SET quantity = 0 WHERE ingredient_id = ? AND quantity > 0');
        $update->bind_param('i', $id);
        $update->execute();
        $saved = ingredient_find($conn, $id);
        if ($insert->affected_rows !== 1 || $update->affected_rows !== 1 || !$saved || $saved['quantity'] != 0) {
            throw new RuntimeException('Could not verify disposal.');
        }
        $conn->commit();
        return $saved;
    } catch (Throwable $error) {
        $conn->rollback();
        throw $error;
    }
}
