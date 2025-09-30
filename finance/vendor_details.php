<?php
// vendor_details.php
$host = 'localhost';
$dbname = 'kmk';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo 'Connection failed: ' . htmlspecialchars($e->getMessage());
    exit;
}

if (!isset($_GET['vendor_id']) || !ctype_digit($_GET['vendor_id'])) {
    http_response_code(400);
    echo 'Invalid vendor_id.';
    exit;
}
$vendorId = (int)$_GET['vendor_id'];

/* Fetch vendor */
$vendorStmt = $pdo->prepare("
    SELECT vendor_id, vendor_name, email, phone, status, account_number, ifsc
    FROM vendors
    WHERE vendor_id = :vendor_id
");
$vendorStmt->execute([':vendor_id' => $vendorId]);
$vendor = $vendorStmt->fetch(PDO::FETCH_ASSOC);
if (!$vendor) {
    http_response_code(404);
    echo 'Vendor not found.';
    exit;
}

/* Fetch items for this vendor (uses your vendor_items table) */
$itemStmt = $pdo->prepare("
    SELECT item_id, item_name, item_code, quantity, price, date_added
    FROM vendor_items
    WHERE vendor_id = :vendor_id
    ORDER BY date_added DESC, item_id DESC
");
$itemStmt->execute([':vendor_id' => $vendorId]);
$items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

// Render as partial (inner HTML only) for the modal,
// or as a full page if partial=0 or missing.
$partial = isset($_GET['partial']) && $_GET['partial'] == '1';

$cardInner = function() use ($vendor, $items) {
    ob_start(); ?>
    <div class="panel">
        <div class="panel-header">Details</div>
        <div class="panel-content">
            <!-- Top meta info grid (styled similar to your screenshot) -->
            <div class="info-grid">
                <div>
                    <div class="label">Vendor ID</div>
                    <div class="value"><?= (int)$vendor['vendor_id'] ?></div>
                </div>
                <div>
                    <div class="label">Vendor</div>
                    <div class="value"><?= htmlspecialchars($vendor['vendor_name']) ?></div>
                </div>
                <div>
                    <div class="label">Status</div>
                    <div class="value"><?= htmlspecialchars($vendor['status']) ?></div>
                </div>
                <div>
                    <div class="label">Email</div>
                    <div class="value"><?= htmlspecialchars($vendor['email']) ?></div>
                </div>
                <div>
                    <div class="label">Phone</div>
                    <div class="value"><?= htmlspecialchars($vendor['phone']) ?></div>
                </div>
                <div>
                    <div class="label">Account / IFSC</div>
                    <div class="value">
                        <?= htmlspecialchars($vendor['account_number']) ?>
                        <?php if (!empty($vendor['ifsc'])): ?>
                            &nbsp;|&nbsp;<?= htmlspecialchars($vendor['ifsc']) ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Remarks style block (to mimic the look; editable later) -->
            <div class="muted">Remarks:</div>
            <div class="remarks-box">No remarks</div>

            <!-- Items table -->
            <div class="muted" style="font-weight:700; margin-top:8px;">Items:</div>
            <table class="items-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Item Code</th>
                        <th class="right">Qty</th>
                        <th class="right">Unit Price</th>
                        <th class="right">Amount</th>
                        <th>Date Added</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $total = 0.0;
                if ($items):
                    foreach ($items as $row):
                        $qty = (int)$row['quantity'];
                        $price = (float)$row['price'];
                        $amount = $qty * $price;
                        $total += $amount;
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($row['item_name']) ?></td>
                            <td><?= htmlspecialchars($row['item_code']) ?></td>
                            <td class="right"><?= number_format($qty) ?></td>
                            <td class="right"><?= number_format($price, 2) ?></td>
                            <td class="right"><?= number_format($amount, 2) ?></td>
                            <td><?= htmlspecialchars($row['date_added']) ?></td>
                        </tr>
                    <?php
                    endforeach;
                else: ?>
                    <tr><td colspan="6">No items found for this vendor.</td></tr>
                <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4" class="right">Total Amount:</th>
                        <th class="right"><?= number_format($total, 2) ?></th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    <?php
    return ob_get_clean();
};

if ($partial) {
    // Only the inner card markup (for the modal)
    echo $cardInner();
    exit;
}

// Full fallback page if someone opens vendor_details.php directly
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Vendor Details - <?= htmlspecialchars($vendor['vendor_name']) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<style>
    body{font-family:Arial, sans-serif; margin:0; background:#f4f4f4;}
    .container{max-width:1100px; margin:24px auto; background:#fff; padding:24px; border-radius:8px; box-shadow:0 2px 10px rgba(0,0,0,0.06);}
    .back{display:inline-block; margin-bottom:12px; text-decoration:none; color:#333; background:#eee; padding:6px 10px; border-radius:6px;}
    /* Reuse styles from the modal version */
    .panel{border:1px solid #ddd; border-radius:6px; background:#f7f7f7;}
    .panel .panel-header{background:#efefef; padding:10px 12px; border-bottom:1px solid #ddd; font-weight:700;}
    .panel .panel-content{padding:12px;}
    .muted{color:#666;}
    .info-grid{display:grid; grid-template-columns: repeat(3, 1fr); gap:10px 16px; margin-bottom:12px;}
    .label{color:#666; font-size:12px;}
    .value{font-weight:600;}
    .remarks-box{background:#fff; border:1px solid #e6e6e6; border-radius:6px; padding:10px; margin:6px 0 12px;}
    .items-table{width:100%; border-collapse:collapse; background:#fff;}
    .items-table th, .items-table td{border:1px solid #e6e6e6; padding:8px;}
    .items-table th{background:#f5f5f5;}
    .right{text-align:right;}
</style>
</head>
<body>
<div class="container">
    <a href="javascript:history.back()" class="back">← Back</a>
    <?= $cardInner(); ?>
</div>
</body>
</html>
