<?php
// add_item.php

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// --- DB connection ---
$host = 'localhost';
$dbname = 'kmk';
$username = 'root';
$password = ''; // Your password here

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
} catch (PDOException $e) {
    echo 'Connection failed: ' . htmlspecialchars($e->getMessage());
    exit;
}

// Require vendor_id from the URL
if (!isset($_GET['vendor_id']) || !ctype_digit($_GET['vendor_id'])) {
    echo 'Invalid vendor_id.';
    exit;
}
$vendorId = (int)$_GET['vendor_id'];

// Fetch vendor details
$vendor = $pdo->prepare("SELECT vendor_name FROM vendors WHERE vendor_id = :id");
$vendor->execute([':id' => $vendorId]);
$vendorRow = $vendor->fetch(PDO::FETCH_ASSOC);
if (!$vendorRow) {
    echo 'Vendor not found.';
    exit;
}

// Fetch items from the `items` table for the dropdown
$itemsStmt = $pdo->query("SELECT item_id, item_name FROM items");
$items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

// Default values for the form
$item_id = $item_code = $quantity = $unit_price = $tax_percentage = '';
$errors = [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_id = isset($_POST['item_id']) && ctype_digit($_POST['item_id']) ? (int)$_POST['item_id'] : null;
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
    $unit_price = isset($_POST['unit_price']) ? (float)$_POST['unit_price'] : 0.00;
    $tax_percentage = isset($_POST['tax_percentage']) ? (float)$_POST['tax_percentage'] : 0.00;

    // Validate inputs
    if (!$item_id) $errors[] = 'Item is required.';
    if ($quantity < 1) $errors[] = 'Quantity must be at least 1.';
    if ($unit_price < 0) $errors[] = 'Unit Price cannot be negative.';

    if (!$errors) {
        // Fetch the item details (item_name and item_code) from the `items` table
        $itemStmt = $pdo->prepare("SELECT item_name, item_code FROM items WHERE item_id = :item_id");
        $itemStmt->execute([':item_id' => $item_id]);
        $item = $itemStmt->fetch(PDO::FETCH_ASSOC);

        if ($item) {
            // Insert into vendor_items table
            $stmt = $pdo->prepare("
                INSERT INTO vendor_items
                    (vendor_id, item_name, item_code, quantity, price, tax_percentage, total_amount, date_added)
                VALUES
                    (:vendor_id, :item_name, :item_code, :quantity, :price, :tax_percentage, :total_amount, NOW())
            ");

            $total_amount = $quantity * $unit_price * (1 + $tax_percentage / 100);

            $stmt->execute([
                ':vendor_id' => $vendorId,
                ':item_name' => $item['item_name'],
                ':item_code' => $item['item_code'],
                ':quantity' => $quantity,
                ':price' => $unit_price,
                ':tax_percentage' => $tax_percentage,
                ':total_amount' => $total_amount,
            ]);

            // Redirect to the vendor page after adding the item
            header("Location: vendors.php?vendor_id=$vendorId&added=1");
            exit;
        } else {
            $errors[] = 'Invalid item selected.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Item for Vendor: <?= htmlspecialchars($vendorRow['vendor_name']) ?></title>
<style>
    /* Basic form styling to match the structure in the image */
    body {
        font-family: Arial, sans-serif;
        background-color: #f4f4f4;
        padding: 20px;
    }
    .container {
        max-width: 600px;
        margin: 0 auto;
        background-color: #fff;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }
    .card-header {
        font-size: 20px;
        background-color: #007bff;
        color: #fff;
        padding: 10px;
        text-align: center;
        border-radius: 8px;
    }
    .form-group {
        margin-bottom: 20px;
    }
    .form-group label {
        font-weight: bold;
        display: block;
        margin-bottom: 5px;
    }
    .form-group select,
    .form-group input {
        width: 100%;
        padding: 10px;
        border-radius: 5px;
        border: 1px solid #ddd;
        font-size: 14px;
    }
    .form-group input:focus,
    .form-group select:focus {
        border-color: #007bff;
        outline: none;
    }
    .error {
        color: red;
        font-size: 14px;
        margin-bottom: 10px;
    }
    .btn {
        padding: 10px 20px;
        background-color: #ff9800;
        color: white;
        border: none;
        border-radius: 5px;
        cursor: pointer;
    }
    .btn:hover {
        background-color: #e68900;
    }
    .actions {
        display: flex;
        justify-content: space-between;
    }
</style>
</head>
<body>
<div class="container">
    <div class="card">
        <div class="card-header">Add Item for Vendor: <?= htmlspecialchars($vendorRow['vendor_name']) ?></div>
        <div class="card-body">
            <?php if ($errors): ?>
                <div class="error"><?= implode('<br>', $errors) ?></div>
            <?php endif; ?>
            <form action="add_item.php?vendor_id=<?= $vendorId ?>" method="post">
                <div class="form-group">
                    <label for="item_id">Select Item</label>
                    <select id="item_id" name="item_id" required>
                        <option value="">Select Item</option>
                        <?php foreach ($items as $item): ?>
                            <option value="<?= $item['item_id'] ?>" <?= ($item['item_id'] == $item_id) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($item['item_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="item_code">Item Code</label>
                    <input type="text" id="item_code" name="item_code" value="<?= htmlspecialchars($item_code) ?>" readonly />
                </div>

                <div class="form-group">
                    <label for="quantity">Quantity</label>
                    <input type="number" id="quantity" name="quantity" value="<?= htmlspecialchars($quantity) ?>" required min="1" />
                </div>

                <div class="form-group">
                    <label for="unit_price">Unit Price</label>
                    <input type="number" id="unit_price" name="unit_price" value="<?= htmlspecialchars($unit_price) ?>" required step="0.01" min="0" />
                </div>

                <div class="form-group">
                    <label for="tax_percentage">Tax Percentage</label>
                    <input type="number" id="tax_percentage" name="tax_percentage" value="<?= htmlspecialchars($tax_percentage) ?>" required step="0.01" min="0" />
                </div>

                <div class="actions">
                    <button type="submit" class="btn">Add Item</button>
                    <a href="vendors.php?vendor_id=<?= $vendorId ?>" class="btn">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // JavaScript to auto-update Item Code based on selected Item
    document.getElementById('item_id').addEventListener('change', function() {
        const itemId = this.value;
        if (itemId) {
            fetch('get_item_details.php?item_id=' + itemId)
                .then(response => response.json())
                .then(data => {
                    document.getElementById('item_code').value = data.item_code;
                });
        }
    });
</script>
</body>
</html>
