<?php
// api/client_pay_api.php — payments against client_items
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

require_once __DIR__ . '/../../functions.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$action = $_POST['action'] ?? ($_GET['action'] ?? '');

function jsonOut($arr){ echo json_encode($arr); exit; }
function jsonFail($httpCode, $msg){
    http_response_code($httpCode);
    jsonOut(['status'=>'error','message'=>$msg]);
}

// --- A. Dropdown: items for this client (default only with positive balance)
if ($action === 'getClientItemsForPay') {
    $clientId = (int)($_GET['client_id'] ?? 0);
    $includeZero = isset($_GET['include_zero']) ? (int)$_GET['include_zero'] : 0;
    if (!$clientId) jsonFail(400, 'client_id required');

    try {
        $whereBal = $includeZero ? '' : 'AND balance_amount > 0';
        $sql = "
            SELECT item_id, item_name, balance_amount
            FROM client_items
            WHERE client_id = {$clientId} {$whereBal}
            ORDER BY item_name
            LIMIT 200
        ";
        $rows = exeSql($sql) ?: [];
        $out = array_map(fn($r)=>[
            'item_id'        => (int)$r['item_id'],
            'item_name'      => (string)$r['item_name'],
            'balance_amount' => (float)$r['balance_amount'],
        ], $rows);
        jsonOut(['status'=>'success','data'=>$out]);
    } catch (Throwable $e) {
        jsonFail(500, 'Failed to load items');
    }
}

// --- B. Fetch payable + remark for a selected item
if ($action === 'getItemPayable') {
    $clientId = (int)($_GET['client_id'] ?? 0);
    $itemId   = (int)($_GET['item_id'] ?? 0);
    if (!$clientId || !$itemId) jsonFail(400, 'client_id and item_id required');

    try{
        $sql = "
            SELECT item_id, item_name, quantity, total_amount, amount_paid, balance_amount, remark
            FROM client_items
            WHERE client_id = {$clientId} AND item_id = {$itemId}
            LIMIT 1
        ";
        $row = exeSql($sql);
        if (!$row) jsonFail(404, 'Item not found');
        $r = $row[0];
        jsonOut(['status'=>'success','data'=>[
            'item_id'        => (int)$r['item_id'],
            'item_name'      => (string)$r['item_name'],
            'quantity'       => (int)$r['quantity'],
            'total_amount'   => (float)$r['total_amount'],
            'amount_paid'    => (float)$r['amount_paid'],
            'balance_amount' => (float)$r['balance_amount'],
            'remark'         => (string)($r['remark'] ?? ''),
        ]]);
    }catch(Throwable $e){
        jsonFail(500, 'Failed to fetch item');
    }
}

// --- C. Table: list items summary for this client
if ($action === 'listItemsSummary') {
    $clientId = (int)($_GET['client_id'] ?? 0);
    if (!$clientId) jsonFail(400, 'client_id required');

    try{
        $sql = "
            SELECT item_name, quantity, total_amount, amount_paid, balance_amount, remark
            FROM client_items
            WHERE client_id = {$clientId}
            ORDER BY item_id DESC
            LIMIT 100
        ";
        $rows = exeSql($sql) ?: [];
        $out = array_map(fn($r)=>[
            'item_name'      => (string)$r['item_name'],
            'quantity'       => (int)$r['quantity'],
            'total_amount'   => (float)$r['total_amount'],
            'amount_paid'    => (float)$r['amount_paid'],
            'balance_amount' => (float)$r['balance_amount'],
            'remark'         => (string)($r['remark'] ?? ''),
        ], $rows);
        jsonOut(['status'=>'success','data'=>$out]);
    }catch(Throwable $e){
        jsonFail(500, 'Failed to load summary');
    }
}

// --- D. Apply a payment: increment amount_paid and update remark (client_items)
if ($action === 'applyPayment') {
    // CSRF
    $csrf = $_POST['csrf'] ?? '';
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $csrf)) {
        jsonFail(403, 'Invalid CSRF token');
    }

    $client_id = (int)($_POST['client_id'] ?? 0);
    $item_id   = (int)($_POST['item_id'] ?? 0);
    $amount_in = $_POST['amount'] ?? null;
    $remark    = trim((string)($_POST['remark'] ?? ''));

    if (!$client_id || !$item_id || !is_numeric($amount_in)) {
        jsonFail(400, 'Invalid inputs');
    }
    $amount = (float)$amount_in;
    if ($amount < 0) {
        jsonFail(422, 'Amount cannot be negative');
    }
    if (mb_strlen($remark) > 255) {
        jsonFail(422, 'Remark too long');
    }

    // Load current row to get balance ceiling
    $row = exeSql("SELECT amount_paid, balance_amount FROM client_items WHERE client_id={$client_id} AND item_id={$item_id} LIMIT 1");
    if (!$row) jsonFail(404, 'Item not found for this client');

    $balance = (float)$row[0]['balance_amount'];
    if ($balance <= 0) {
        jsonFail(422, 'No balance remaining for this item');
    }
    if ($amount > $balance) {
        jsonFail(422, 'Amount exceeds balance');
    }

    // Apply payment (increment amount_paid; keep remark latest non-empty)
    $amount_nf = number_format($amount, 2, '.', '');
    $updOk = exeSql("
        UPDATE client_items
        SET amount_paid = amount_paid + {$amount_nf},
            remark = CASE WHEN '{$remark}' <> '' THEN '{$remark}' ELSE remark END
        WHERE client_id = {$client_id} AND item_id = {$item_id}
        LIMIT 1
    ");
    if ($updOk === false) {
        jsonFail(500, 'Failed to apply payment');
    }

    // Recompute client_bills from current data (since triggers don’t cover amount_paid updates)
    // total_bill = SUM(total_amount); total_paid = SUM(amount_paid); balance = total_bill - total_paid
    exeSql("
        INSERT INTO client_bills (client_id, client_name, total_bill, total_paid, balance)
        VALUES (
          {$client_id},
          (SELECT client_name FROM clients WHERE client_id={$client_id}),
          0,0,0
        )
        ON DUPLICATE KEY UPDATE client_id = client_id
    ");

    $agg = exeSql("
        SELECT
          COALESCE(SUM(total_amount),0) AS total_bill,
          COALESCE(SUM(amount_paid),0) AS total_paid
        FROM client_items
        WHERE client_id = {$client_id}
    ");
    $tb = (float)$agg[0]['total_bill'];
    $tp = (float)$agg[0]['total_paid'];
    $bal = $tb - $tp;

    exeSql("
        UPDATE client_bills
        SET total_bill = ".number_format($tb,2,'.','').",
            total_paid = ".number_format($tp,2,'.','').",
            balance    = ".number_format($bal,2,'.','')."
        WHERE client_id = {$client_id}
        LIMIT 1
    ");

    jsonOut(['status'=>'success']);
}

jsonFail(400, 'Invalid action');
