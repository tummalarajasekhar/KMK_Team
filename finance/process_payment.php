<?php
// process_payment.php

// Database connection setup
$host = 'localhost';
$dbname = 'kmk';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Connection failed']);
    exit;
}

// Get the form data
$vendorId = $_POST['vendor_id'] ?? null;
$itemId = $_POST['item_name'] ?? null;
$payAmount = $_POST['pay_amount'] ?? null;
$remarks = $_POST['remarks'] ?? '';

// Validate the inputs
if (!$vendorId || !$payAmount || !$itemId) {
    echo json_encode(['success' => false, 'message' => 'Invalid data']);
    exit;
}

// Start a transaction to ensure data integrity
try {
    $pdo->beginTransaction();

    // Update the total_paid and remarks in vendor_bills
    $stmt = $pdo->prepare("UPDATE vendor_bills SET total_paid = total_paid + :pay_amount, remarks = :remarks WHERE vendor_id = :vendor_id");
    $stmt->execute([':pay_amount' => $payAmount, ':remarks' => $remarks, ':vendor_id' => $vendorId]);

    // Update the amount_paid in vendor_items
    $stmt = $pdo->prepare("UPDATE vendor_items SET amount_paid = amount_paid + :pay_amount WHERE item_id = :item_id");
    $stmt->execute([':pay_amount' => $payAmount, ':item_id' => $itemId]);

    // Subtract the amount_paid from the total_amount in vendor_items
    $stmt = $pdo->prepare("UPDATE vendor_items SET total_amount = total_amount - amount_paid WHERE item_id = ?");
    $stmt->execute([$itemId]);

    // Commit the transaction
    $pdo->commit();

    // Return a success response
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    // Rollback in case of error
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Error processing payment']);
}
?>
