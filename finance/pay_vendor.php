<?php
// pay_vendor.php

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
    echo 'Connection failed: ' . htmlspecialchars($e->getMessage());
    exit;
}

// Get the vendor_id from the URL
$vendorId = $_GET['vendor_id'] ?? null;

if (!$vendorId) {
    echo 'Vendor ID is missing!';
    exit;
}

// Fetch vendor details
$vendorStmt = $pdo->prepare("SELECT * FROM vendors WHERE vendor_id = :vendor_id");
$vendorStmt->execute([':vendor_id' => $vendorId]);
$vendor = $vendorStmt->fetch(PDO::FETCH_ASSOC);

// Fetch vendor items for the dropdown
$itemsStmt = $pdo->prepare("SELECT item_id, item_name FROM vendor_items WHERE vendor_id = :vendor_id");
$itemsStmt->execute([':vendor_id' => $vendorId]);
$items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch vendor billing summary
$billStmt = $pdo->prepare("SELECT * FROM vendor_bills WHERE vendor_id = :vendor_id");
$billStmt->execute([':vendor_id' => $vendorId]);
$bill = $billStmt->fetch(PDO::FETCH_ASSOC);

// Handle the form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $itemId = $_POST['item_name'];
    $payAmount = $_POST['pay_amount'];
    $remarks = $_POST['remarks'];

    // Update the total paid and remarks in vendor_bills
    $updateBillStmt = $pdo->prepare("UPDATE vendor_bills SET total_paid = total_paid + :pay_amount, remarks = :remarks WHERE vendor_id = :vendor_id");
    $updateBillStmt->execute([':pay_amount' => $payAmount, ':remarks' => $remarks, ':vendor_id' => $vendorId]);

    // Update the amount_paid for the selected item in vendor_items
    $updateItemStmt = $pdo->prepare("UPDATE vendor_items SET amount_paid = amount_paid + :pay_amount WHERE item_id = :item_id");
    $updateItemStmt->execute([':pay_amount' => $payAmount, ':item_id' => $itemId]);

    // Redirect to vendor page after payment is processed
    header('Location: vendors.php');
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pay Vendor</title>
    <style>
        /* Your existing styles */
        body { font-family: Arial, sans-serif; margin: 0; background: #f4f4f4; }
        .container { max-width: 800px; margin: 0 auto; padding: 20px; background: #fff; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 15px; }
        label { font-weight: bold; }
        input[type="number"], select, textarea { width: 100%; padding: 10px; font-size: 14px; }
        button { padding: 10px 20px; background: #4CAF50; color: white; border: none; cursor: pointer; font-size: 16px; }
        button:hover { background: #45a049; }
    </style>
</head>
<body>

<div class="container">
    <h2>Pay Vendor: <?= htmlspecialchars($vendor['vendor_name']) ?></h2>
    
    <form method="POST">
        <div class="form-group">
            <label for="item_name">Item Name</label>
            <select id="item_name" name="item_name" required>
                <option value="">Select Item</option>
                <?php foreach ($items as $item): ?>
                    <option value="<?= $item['item_id'] ?>"><?= htmlspecialchars($item['item_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="pay_amount">Amount Payable</label>
            <input type="number" id="pay_amount" name="pay_amount" required min="0" />
        </div>

        <div class="form-group">
            <label for="remarks">Remarks</label>
            <textarea id="remarks" name="remarks" required></textarea>
        </div>

        <input type="hidden" name="vendor_id" value="<?= $vendorId ?>">

        <button type="submit">Submit Payment</button>
    </form>
</div>

</body>
</html>
