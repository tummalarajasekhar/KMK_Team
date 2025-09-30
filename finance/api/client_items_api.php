<?php
// api/client_items_api.php — BACKEND API (revised)
header('Content-Type: application/json');
ini_set('display_errors', 0); // avoid stray warnings in JSON
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

require_once __DIR__ . '/../../functions.php';

$action = $_POST['action'] ?? ($_GET['action'] ?? '');

function jsonOut($arr) {
    echo json_encode($arr);
    exit;
}

// 1) Dropdown: active items
if ($action === 'getActiveItems') {
    try {
        // No placeholders; exeSql() only accepts a SQL string.
        $rows = exeSql("SELECT item_id, item_name, item_code FROM items WHERE status='Active' ORDER BY item_name");
        jsonOut(['status' => 'success', 'data' => $rows ?: []]);
    } catch (Throwable $e) {
        jsonOut(['status' => 'error', 'message' => 'Failed to load items']);
    }
}

// 2) Recent items for client (match current DB schema)
if ($action === 'getClientItems') {
    $clientId = (int)($_GET['client_id'] ?? 0);
    if (!$clientId) jsonOut(['status' => 'error', 'message' => 'client_id required']);

    try {
        // Your client_items table (per dump) has: item_id (PK AI), client_id, item_name, item_code,
        // quantity, price, Tax_percentage, unit_price, amount_paid, total_amount (generated), balance_amount (generated).
        // No date_added column exists; we'll return empty string for Date.
        $sql = "
            SELECT
                item_id AS row_id,
                '' AS date_added,
                item_name,
                item_code,
                quantity,
                price,
                Tax_percentage,
                total_amount
            FROM client_items
            WHERE client_id = {$clientId}
            ORDER BY item_id DESC
            LIMIT 50
        ";
        $rows = exeSql($sql) ?: [];

        // Normalize field names for the frontend expected keys
        $out = array_map(function ($r) {
            return [
                'id'             => $r['row_id'] ?? null,
                'date_added'     => $r['date_added'] ?? '',
                'item_name'      => $r['item_name'] ?? '',
                'item_code'      => $r['item_code'] ?? '',
                'quantity'       => (int)($r['quantity'] ?? 0),
                'price'          => (float)($r['price'] ?? 0),
                // Frontend expects lowercase 'tax_percentage'
                'tax_percentage' => isset($r['Tax_percentage']) ? (float)$r['Tax_percentage'] : 0.0,
                'total_amount'   => isset($r['total_amount']) ? (float)$r['total_amount'] : 0.0,
            ];
        }, $rows);

        jsonOut(['status' => 'success', 'data' => $out]);
    } catch (Throwable $e) {
        jsonOut(['status' => 'error', 'message' => 'Failed to load client items']);
    }
}

// 3) Insert client item (align to current DB schema)
// NOTE:
// - Your form submits: client_id, item_id (from items table), quantity, unit_price, tax_percentage.
// - client_items table has no FK to items; it stores item_name/item_code directly.
// - We'll look up item_name/item_code (and default tax if needed) from items, then insert.
if ($action === 'create') {
    $client_id      = (int)($_POST['client_id'] ?? 0);
    $item_id_items  = (int)($_POST['item_id'] ?? 0);    // this is the items.item_id
    $qty            = (int)($_POST['quantity'] ?? 0);
    $unit_price_in  = $_POST['unit_price'] ?? null;
    $tax_in         = $_POST['tax_percentage'] ?? null;

    if (!$client_id || !$item_id_items || $qty < 1 || !is_numeric($unit_price_in) || !is_numeric($tax_in)) {
        jsonOut(['status' => 'error', 'message' => 'Invalid inputs']);
    }

    // Validate existence
    if (getCount('clients', "client_id='" . $client_id . "'") == 0) {
        jsonOut(['status' => 'error', 'message' => 'Client not found']);
    }
    if (getCount('items', "item_id='" . $item_id_items . "' AND status='Active'") == 0) {
        jsonOut(['status' => 'error', 'message' => 'Item not found or inactive']);
    }

    // Fetch item details
    $itemRow = exeSql("SELECT item_name, item_code, tax_percentage FROM items WHERE item_id=" . $item_id_items);
    $itemRow = $itemRow ? $itemRow[0] : null;
    if (!$itemRow) {
        jsonOut(['status' => 'error', 'message' => 'Item details not found']);
    }

    $item_name      = $itemRow['item_name'] ?? '';
    $item_code      = $itemRow['item_code'] ?? '';
    // Items table may or may not have tax_percentage; prefer POST value if provided
    $tax_percentage = number_format((float)($tax_in ?? ($itemRow['tax_percentage'] ?? 0)), 2, '.', '');
    $unit_price     = number_format((float)$unit_price_in, 2, '.', '');

    // In your schema, both `price` and `unit_price` exist; set both consistently
    $price          = $unit_price;

    // Build a safe INSERT using the helper that constructs an INSERT (insData)
    $ok = insData('client_items', [
        // item_id in client_items is AUTO_INCREMENT primary key, so DO NOT set it here.
        'client_id'      => $client_id,
        'item_name'      => $item_name,
        'item_code'      => $item_code,
        'quantity'       => $qty,
        'price'          => $price,
        'Tax_percentage' => $tax_percentage, // column name is capital T per schema
        'unit_price'     => $unit_price,
        'amount_paid'    => number_format(0, 2, '.', ''), // default 0
        // total_amount & balance_amount are generated columns; no need to set
    ]);

    jsonOut($ok ? ['status' => 'success'] : ['status' => 'error', 'message' => 'Insert failed']);
}

jsonOut(['status' => 'error', 'message' => 'Invalid action']);
