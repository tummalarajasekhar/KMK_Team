<?php
// api/vendor_pay_api.php — payments against vendor_items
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

// A. Dropdown
if ($action === 'getVendorItemsForPay') {
    $vendorId = (int)($_GET['vendor_id'] ?? 0);
    $includeZero = isset($_GET['include_zero']) ? (int)$_GET['include_zero'] : 0;
    if (!$vendorId) jsonFail(400, 'vendor_id required');

    $whereBal = $includeZero ? '' : 'AND balance_amount > 0';
    $rows = exeSql("
        SELECT item_id, item_name, balance_amount
        FROM vendor_items
        WHERE vendor_id = {$vendorId} {$whereBal}
        ORDER BY item_name
        LIMIT 200
    ") ?: [];
    $out = array_map(fn($r)=>[
        'item_id'=>(int)$r['item_id'],
        'item_name'=>(string)$r['item_name'],
        'balance_amount'=>(float)$r['balance_amount'],
    ],$rows);
    jsonOut(['status'=>'success','data'=>$out]);
}

// B. Fetch payable
if ($action === 'getItemPayable') {
    $vendorId = (int)($_GET['vendor_id'] ?? 0);
    $itemId   = (int)($_GET['item_id'] ?? 0);
    if(!$vendorId||!$itemId) jsonFail(400,'vendor_id and item_id required');

    $row = exeSql("
        SELECT item_id,item_name,quantity,total_amount,amount_paid,balance_amount,remark
        FROM vendor_items
        WHERE vendor_id={$vendorId} AND item_id={$itemId}
        LIMIT 1
    ");
    if(!$row) jsonFail(404,'Item not found');
    $r=$row[0];
    jsonOut(['status'=>'success','data'=>[
        'item_id'=>(int)$r['item_id'],
        'item_name'=>(string)$r['item_name'],
        'quantity'=>(int)$r['quantity'],
        'total_amount'=>(float)$r['total_amount'],
        'amount_paid'=>(float)$r['amount_paid'],
        'balance_amount'=>(float)$r['balance_amount'],
        'remark'=>(string)($r['remark']??'')
    ]]);
}

// C. Table
if ($action === 'listItemsSummary') {
    $vendorId = (int)($_GET['vendor_id'] ?? 0);
    if(!$vendorId) jsonFail(400,'vendor_id required');

    $rows = exeSql("
        SELECT item_name,quantity,total_amount,amount_paid,balance_amount,remark
        FROM vendor_items
        WHERE vendor_id={$vendorId}
        ORDER BY item_id DESC
        LIMIT 100
    ") ?: [];
    $out = array_map(fn($r)=>[
        'item_name'=>(string)$r['item_name'],
        'quantity'=>(int)$r['quantity'],
        'total_amount'=>(float)$r['total_amount'],
        'amount_paid'=>(float)$r['amount_paid'],
        'balance_amount'=>(float)$r['balance_amount'],
        'remark'=>(string)($r['remark']??'')
    ],$rows);
    jsonOut(['status'=>'success','data'=>$out]);
}

// D. Apply payment
if ($action === 'applyPayment') {
    $csrf = $_POST['csrf'] ?? '';
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $csrf)) {
        jsonFail(403,'Invalid CSRF token');
    }

    $vendor_id=(int)($_POST['vendor_id']??0);
    $item_id=(int)($_POST['item_id']??0);
    $amount_in=$_POST['amount']??null;
    $remark=trim((string)($_POST['remark']??''));

    if(!$vendor_id||!$item_id||!is_numeric($amount_in)) jsonFail(400,'Invalid inputs');
    $amount=(float)$amount_in;
    if($amount<0) jsonFail(422,'Amount cannot be negative');
    if(mb_strlen($remark)>255) jsonFail(422,'Remark too long');

    $row=exeSql("SELECT balance_amount FROM vendor_items WHERE vendor_id={$vendor_id} AND item_id={$item_id} LIMIT 1");
    if(!$row) jsonFail(404,'Item not found for this vendor');

    $balance=(float)$row[0]['balance_amount'];
    if($balance<=0) jsonFail(422,'No balance remaining for this item');
    if($amount>$balance) jsonFail(422,'Amount exceeds balance');

    $remark_sql=str_replace("'","''",$remark);
    $amount_nf=number_format($amount,2,'.','');

    exeSql("START TRANSACTION");
    $upd=exeSql("
        UPDATE vendor_items
        SET amount_paid=amount_paid+{$amount_nf},
            remark=CASE WHEN '{$remark_sql}'<>'' THEN '{$remark_sql}' ELSE remark END
        WHERE vendor_id={$vendor_id} AND item_id={$item_id}
        LIMIT 1
    ");
    if($upd===false){exeSql("ROLLBACK");jsonFail(500,'Failed to apply payment');}

    $agg=exeSql("
        SELECT COALESCE(SUM(total_amount),0) AS total_bill,COALESCE(SUM(amount_paid),0) AS total_paid
        FROM vendor_items
        WHERE vendor_id={$vendor_id}
    ");
    $tb=(float)$agg[0]['total_bill']; $tp=(float)$agg[0]['total_paid']; $bal=$tb-$tp;
    $tb_nf=number_format($tb,2,'.',''); $tp_nf=number_format($tp,2,'.',''); $bal_nf=number_format($bal,2,'.','');

    exeSql("
        INSERT INTO vendor_bills(vendor_id,vendor_name,total_bill,total_paid,balance)
        VALUES(
          {$vendor_id},
          (SELECT vendor_name FROM vendors WHERE vendor_id={$vendor_id}),
          {$tb_nf},{$tp_nf},{$bal_nf}
        )
        ON DUPLICATE KEY UPDATE
          total_bill=VALUES(total_bill),
          total_paid=VALUES(total_paid),
          balance=VALUES(balance)
    ");
    exeSql("COMMIT");
    jsonOut(['status'=>'success']);
}

jsonFail(400,'Invalid action');
