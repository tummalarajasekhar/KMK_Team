<?php
// get_vendor_items.php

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

// Get vendor_id from the query string
$vendorId = $_GET['vendor_id'] ?? null;

if (!$vendorId) {
    echo json_encode(['success' => false, 'message' => 'Invalid vendor_id']);
    exit;
}

// Fetch items for the vendor
$stmt = $pdo->prepare("SELECT item_id, item_name FROM vendor_items WHERE vendor_id = :vendor_id");
$stmt->execute([':vendor_id' => $vendorId]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Return the items as JSON
echo json_encode(['success' => true, 'items' => $items]);
?>
