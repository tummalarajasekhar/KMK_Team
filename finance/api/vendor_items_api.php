<?php
// api/vendor_items_api.php — BACKEND API
session_start();
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

require_once __DIR__ . '/../../functions.php';

$action = $_POST['action'] ?? ($_GET['action'] ?? '');

function jsonOut($arr){ echo json_encode($arr); exit; }

function requireCsrf() {
    $token = $_POST['csrf'] ?? '';
    if (!$token || !isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) {
        jsonOut(['status'=>'error','message'=>'Invalid CSRF token']);
    }
}

// 1) Dropdown: active items
if ($action === 'getActiveItems') {
    try {
        $rows = exeSql("SELECT item_id, item_name, item_code FROM items WHERE status='Active' ORDER BY item_name");
        jsonOut(['status'=>'success','data'=>$rows ?: []]);
    } catch (Throwable $e) {
        jsonOut(['status'=>'error','message'=>'Failed to load items']);
    }
}

// 2) Recent items for vendor
if ($action === 'getVendorItems') {
    $vendorId = (int)($_GET['vendor_id'] ?? 0);
    if (!$vendorId) jsonOut(['status'=>'error','message'=>'vendor_id required']);
    try {
        // vendor_items has date_added (per your earlier page)
        $sql = "
            SELECT
                item_id AS row_id,
                DATE_FORMAT(date_added, '%Y-%m-%d %H:%i:%s') AS date_added,
                item_name,
                item_code,
                quantity,
                price,
                tax_percentage,
                amount_paid,
                -- compute total and due for consistency
                (quantity * price * (1 + tax_percentage/100)) AS total_amount,
                COALESCE(balance_amount, (quantity * price * (1 + tax_percentage/100)) - amount_paid) AS due_amount
            FROM vendor_items
            WHERE vendor_id = {$vendorId}
            ORDER BY date_added DESC, item_id DESC
            LIMIT 50
        ";
        $rows = exeSql($sql) ?: [];
        jsonOut(['status'=>'success','data'=>$rows]);
    } catch (Throwable $e) {
        jsonOut(['status'=>'error','message'=>'Failed to load vendor items']);
    }
}

// 3) Insert vendor item
if ($action === 'create') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonOut(['status'=>'error','message'=>'Invalid method']);
    }
    requireCsrf();

    $vendor_id     = (int)($_POST['vendor_id'] ?? 0);
    $item_id_items = (int)($_POST['item_id'] ?? 0);
    $qty           = (int)($_POST['quantity'] ?? 0);
    $unit_price_in = $_POST['unit_price'] ?? null;
    $tax_in        = $_POST['tax_percentage'] ?? null;

    if ($vendor_id <= 0 || $item_id_items <= 0 || $qty < 1) {
        jsonOut(['status'=>'error','message'=>'Invalid inputs']);
    }
    if (!is_numeric($unit_price_in) || (float)$unit_price_in < 0) {
        jsonOut(['status'=>'error','message'=>'Invalid unit price']);
    }
    if (!is_numeric($tax_in) || (float)$tax_in < 0) {
        jsonOut(['status'=>'error','message'=>'Invalid tax']);
    }
    if ($qty > 1000000) jsonOut(['status'=>'error','message'=>'Quantity too large']);

    // Validate existence
    if (getCount('vendors', "vendor_id='". $vendor_id ."'") == 0) {
        jsonOut(['status'=>'error','message'=>'Vendor not found']);
    }
    if (getCount('items', "item_id='". $item_id_items ."' AND status='Active'") == 0) {
        jsonOut(['status'=>'error','message'=>'Item not found or inactive']);
    }

    // Fetch item details
    $itemRow = exeSql("SELECT item_name, item_code, tax_percentage FROM items WHERE item_id=" . $item_id_items);
    $itemRow = $itemRow ? $itemRow[0] : null;
    if (!$itemRow) jsonOut(['status'=>'error','message'=>'Item details not found']);

    $item_name      = $itemRow['item_name'] ?? '';
    $item_code      = $itemRow['item_code'] ?? '';
    $tax_percentage = number_format((float)($tax_in ?? ($itemRow['tax_percentage'] ?? 0)), 2, '.', '');
    $unit_price     = number_format((float)$unit_price_in, 2, '.', '');
    $price          = $unit_price;

    // Insert (amount_paid defaults 0). If your table has date_added with default NOW(), you can omit it.
    $ok = insData('vendor_items', [
        'vendor_id'      => $vendor_id,
        'item_name'      => $item_name,
        'item_code'      => $item_code,
        'quantity'       => $qty,
        'price'          => $price,
        'tax_percentage' => $tax_percentage,
        'amount_paid'    => number_format(0, 2, '.', ''),
        // total_amount / balance_amount likely computed later or via query; leave to DB logic if generated columns exist
        // 'date_added'   => date('Y-m-d H:i:s'), // uncomment if you don't have default on column
    ]);

    jsonOut($ok ? ['status'=>'success'] : ['status'=>'error','message'=>'Insert failed']);
}

jsonOut(['status'=>'error','message'=>'Invalid action']);
