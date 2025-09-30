<?php
session_start();
// ini_set('display_errors', 1);
// ini_set('log_errors', 1);
header('Content-Type: application/json');
// print_r($_SESSION);
require_once('../../functions.php');

ob_start();
try {
    $action = $_POST['action'] ?? ($_GET['action'] ?? '');
    error_log('GRN Action: ' . $action);

    // -----------------------------
    // CREATE
    // -----------------------------
    if ($action === 'create') {
        $po_id          = intval($_POST['po_id'] ?? 0);
        $vendor_id      = intval($_POST['vendor_id'] ?? 0);
        $grn_date       = trim($_POST['grn_date'] ?? '');
        $invoice_date   = trim($_POST['invoice_date'] ?? '');
        $invoice_number = trim($_POST['invoice_number'] ?? '');
        $remarks        = isset($_POST['remarks']) ? trim($_POST['remarks']) : null;
         $totalAmount = floatval($_POST['total_amount'] ?? 0);
        $discountAmount = floatval($_POST['discount_amount'] ?? 0);
        $transportation = floatval($_POST['transportation'] ?? 0);

        // Items (JSON or array)
        $items_raw = $_POST['items'] ?? '[]';
        $items = is_array($items_raw) ? $items_raw : json_decode($items_raw, true);
        if (!is_array($items)) {
            throw new Exception('Invalid items JSON.');
        }

        // Validation parity with PO
        $validationErrors = [];

        if ($po_id <= 0) {
            $validationErrors[] = "Valid PO is required";
        } else {
            $poExists = getRowValues("purchase_orders", $po_id, "po_id");
            if (!$poExists) $validationErrors[] = "PO ID $po_id does not exist";
        }

        if ($vendor_id <= 0) {
            $validationErrors[] = "Valid Vendor is required";
        } else {
            $vendorExists = getRowValues("vendors", $vendor_id, "vendor_id");
            if (!$vendorExists) $validationErrors[] = "Vendor ID $vendor_id does not exist";
        }

        if (empty($grn_date)) {
            $validationErrors[] = "GRN Date is required";
        } else {
            $d = DateTime::createFromFormat('Y-m-d', $grn_date);
            if (!$d || $d->format('Y-m-d') !== $grn_date) {
                $validationErrors[] = "Invalid GRN Date format. Expected YYYY-MM-DD";
            }
        }

        if (empty($invoice_date)) {
            $validationErrors[] = "Invoice Date is required";
        } else {
            $d = DateTime::createFromFormat('Y-m-d', $invoice_date);
            if (!$d || $d->format('Y-m-d') !== $invoice_date) {
                $validationErrors[] = "Invalid Invoice Date format. Expected YYYY-MM-DD";
            }
        }

        if (empty($invoice_number)) {
            $validationErrors[] = "Invoice Number is required";
        }

        if (!isset($items) || !is_array($items) || count($items) === 0) {
            $validationErrors[] = "At least one item is required for the GRN";
        }

        if (!empty($validationErrors)) {
            throw new Exception('Validation failed: ' . implode('; ', $validationErrors));
        }

        // Optional user (audit)
        $received_by = isset($_SESSION['userId']) ? intval($_SESSION['userId']) : 0;
        $created_by  = $received_by ?: 0;

        // File upload (same style as your current code)
        $documentPath = null;
        if (isset($_FILES['document_upload']) && $_FILES['document_upload']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['document_upload'];

            if ($file['error'] !== UPLOAD_ERR_OK) {
                $errMap = [
                    UPLOAD_ERR_INI_SIZE   => 'File exceeds server upload_max_filesize.',
                    UPLOAD_ERR_FORM_SIZE  => 'File exceeds MAX_FILE_SIZE.',
                    UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded.',
                    UPLOAD_ERR_NO_FILE    => 'No file uploaded.',
                    UPLOAD_ERR_NO_TMP_DIR => 'Missing a temporary folder.',
                    UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
                    UPLOAD_ERR_EXTENSION  => 'A PHP extension stopped the upload.',
                ];
                $msg = $errMap[$file['error']] ?? 'Unknown upload error.';
                throw new Exception("Upload error: $msg");
            }

            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowedExt = ['png','jpg','jpeg','pdf'];
            if (!in_array($ext, $allowedExt, true)) {
                throw new Exception('Invalid file type. Only PNG, JPEG, or PDF allowed.');
            }

            $dirAbs = __DIR__ . '/../uploads/grn';
            if (!is_dir($dirAbs) && !mkdir($dirAbs, 0775, true)) {
                throw new Exception('Failed to create upload directory.');
            }

            $safeBase = bin2hex(random_bytes(8));
            $filename = sprintf('%s_%s.%s', date('YmdHis'), $safeBase, $ext);
            $target   = $dirAbs . '/' . $filename;

            if (!move_uploaded_file($file['tmp_name'], $target)) {
                throw new Exception('Failed to move uploaded file.');
            }

            $documentPath = 'uploads/grn/' . $filename;
        }

        // Compute total server-side
        // $grand_total = 0.0;
        // foreach ($items as $it) {
        //     $qty   = floatval($it['quantity'] ?? 0);
        //     $price = floatval($it['unit_price'] ?? 0);
        //     $grand_total += ($qty * $price);
        // }

        // GRN number: date-based like PO (GRN-YYYYMMDD-####)
        $datePart = date('Ymd', strtotime($grn_date));
        $countResult = getCount("goods_receipts", "grn_number LIKE 'GRN-$datePart%'");
        $sequence = str_pad($countResult + 1, 4, '0', STR_PAD_LEFT);
        $grn_number = "GRN-$datePart-$sequence";

        // Transaction
        excuteSql("START TRANSACTION");

        // Insert header
        $sql = "
            INSERT INTO goods_receipts
                (po_id, vendor_id, grn_number, grn_date, invoice_date, invoice_number,
                 total_amount, discount_amount, transportation, document_path, received_by, created_by, remarks, status, created_at)
            VALUES
                ($po_id, $vendor_id, '$grn_number', '$grn_date', '$invoice_date', '$invoice_number',
                 $totalAmount, $discountAmount, $transportation, " . ($documentPath ? "'$documentPath'" : "NULL") . ",
                 $received_by, $created_by,
                 " . ($remarks !== null && $remarks !== '' ? "'" . addslashes($remarks) . "'" : "NULL") . ",
                 'Draft', NOW())
        ";
        if (!excuteSql($sql)) {
            throw new Exception('Failed to insert GRN header');
        }

        $row = exeSql("SELECT LAST_INSERT_ID() AS grn_id");
        if (!$row || empty($row[0]['grn_id'])) {
            throw new Exception('Failed to retrieve GRN ID');
        }
        $grn_id = intval($row[0]['grn_id']);

        // Insert lines
        foreach ($items as $it) {
            $item_id     = intval($it['item_id'] ?? 0);
             $quantity = floatval($it['quantity'] ?? 0);
            $unitPrice = floatval($it['unit_price'] ?? 0);
            $discountPercentage = floatval($it['discount_percentage'] ?? 0);
            $discountAmount = floatval($it['discount_amount'] ?? 0);
            // $taxPercentage = floatval($it['tax_percentage'] ?? 0);
            $taxType = floatval($it['tax_type'] ?? 0);
            $gstSlab = floatval($it['gst_slab'] ?? 0);
            $taxAmount = floatval($it['tax_amount'] ?? 0);
            $subjectiveAmount = floatval($it['subjective_amount'] ?? 0);

            if ($item_id <= 0) {
                throw new Exception('Invalid item_id in items array');
            }

            // NOTE: fixed bug: use $it (not $item)
            $po_item_id  = intval($it['po_item_id'] ?? 0);
            $branch_id   = intval($it['branch_id'] ?? 0);

            $lineSql = "
                INSERT INTO goods_receipt_items
                    (grn_id, po_item_id, item_id, branch_id, qty_received, unit_price, discount_percentage, discount_amount, tax_amount, subjective_amount, tax_type_id, gst_slab_id, created_at)
                VALUES
                    ($grn_id, $po_item_id, $item_id, $branch_id, $quantity, $unitPrice, $discountPercentage, $discountAmount, $taxAmount, $subjectiveAmount, $taxType, $gstSlab, NOW())
            ";
            if (!excuteSql($lineSql)) {
                throw new Exception("Failed to insert line for item_id=$item_id");
            }
        }

        excuteSql("COMMIT");
        ob_end_clean();
        echo json_encode([
            'status'        => 'success',
            'message'       => 'GRN created successfully!',
            'grn_number'    => $grn_number,
            'grn_id'        => $grn_id,
            'document_path' => $documentPath
        ]);
        exit;
    }

  // -----------------------------
    // LIST (simple, with proper filters)
    // -----------------------------
    if ($action === 'list') {
        $draw   = intval($_POST['draw'] ?? 1);
        $start  = intval($_POST['start'] ?? 0);
        $length = intval($_POST['length'] ?? 10);
        $searchValue = $_POST['search']['value'] ?? '';

        // ---- normalize incoming names (work with both old & new keys) ----
        $grn_start = trim($_POST['start_date'] ?? $_POST['dateFrom'] ?? '');
        $grn_end   = trim($_POST['end_date']   ?? $_POST['dateTo']   ?? '');

        $inv_start = trim($_POST['invoice_from'] ?? '');
        $inv_end   = trim($_POST['invoice_to']   ?? '');

        $po_id       = isset($_POST['po_id']) ? intval($_POST['po_id']) : 0;
        $po_number   = isset($_POST['po_number']) ? trim($_POST['po_number']) : '';
        $grn_number  = isset($_POST['grn_number']) ? trim($_POST['grn_number']) : '';
        $branch_id   = isset($_POST['branch_id']) ? intval($_POST['branch_id']) : 0;
        $vendor_id   = isset($_POST['vendor_id']) ? intval($_POST['vendor_id']) : 0;
        $invoice_num = isset($_POST['invoice_number']) ? trim($_POST['invoice_number']) : '';

        // ---- small helpers ----
        $isDate = function($s){
            return (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $s);
        };
        $escLike = function($s){
            return addslashes($s);
        };

        // ---- WHERE builder ----
        $where = "WHERE 1=1";

        // Global search (regex on key columns)
        if ($searchValue !== '') {
            $sv = sanitize_regex($searchValue);
            $where .= " AND (
                gr.grn_number REGEXP '$sv'
                OR gr.invoice_number REGEXP '$sv'
                OR po.order_number REGEXP '$sv'
                OR v.vendor_name REGEXP '$sv'
                OR b.branch_name REGEXP '$sv'
            )";
        }

        // Specific filters
        if ($grn_number !== '') {
            $where .= " AND gr.grn_number LIKE '%".$escLike($grn_number)."%'";
        }
        if ($invoice_num !== '') {
            $where .= " AND gr.invoice_number LIKE '%".$escLike($invoice_num)."%'";
        }
        if ($po_id > 0) {
            $where .= " AND gr.po_id = $po_id";
        } elseif ($po_number !== '') { // only if no id
            $where .= " AND po.order_number LIKE '%".$escLike($po_number)."%'";
        }
        if ($branch_id > 0) {
            $where .= " AND po.branch_id = $branch_id";
        }
        if ($vendor_id > 0) {
            $where .= " AND gr.vendor_id = $vendor_id";
        }

        // GRN date range
        if ($isDate($grn_start) && $isDate($grn_end)) {
            $where .= " AND gr.grn_date BETWEEN '$grn_start' AND '$grn_end'";
        } elseif ($isDate($grn_start) && !$grn_end) {
            $where .= " AND DATE(gr.grn_date) = '$grn_start'";
        } elseif (!$grn_start && $isDate($grn_end)) {
            $where .= " AND DATE(gr.grn_date) <= '$grn_end'";
        }

        // Invoice date range
        if ($isDate($inv_start) && $isDate($inv_end)) {
            $where .= " AND gr.invoice_date BETWEEN '$inv_start' AND '$inv_end'";
        } elseif ($isDate($inv_start) && !$inv_end) {
            $where .= " AND DATE(gr.invoice_date) = '$inv_start'";
        } elseif (!$inv_start && $isDate($inv_end)) {
            $where .= " AND DATE(gr.invoice_date) <= '$inv_end'";
        }

        // ---- totals ----
        $recordsTotalRow = exeSql("SELECT COUNT(*) AS total FROM goods_receipts");
        $recordsTotal = intval($recordsTotalRow[0]['total'] ?? 0);

        // Use LEFT JOINs so orphaned refs don’t disappear
        $recordsFilteredRow = exeSql("
            SELECT COUNT(*) AS total
            FROM goods_receipts gr
            LEFT JOIN vendors v ON gr.vendor_id = v.vendor_id
            LEFT JOIN purchase_orders po ON gr.po_id = po.po_id
            LEFT JOIN branches b ON po.branch_id = b.branch_id
            $where
        ");
        $recordsFiltered = intval($recordsFilteredRow[0]['total'] ?? 0);

        // ---- data ----
        $dataSql = "
            SELECT
                gr.grn_id,
                gr.grn_number,
                gr.grn_date,
                gr.invoice_number,
                gr.invoice_date,
                COALESCE(gr.total_amount,0) AS total_amount,
                gr.status,
                v.vendor_name,
                b.branch_name,
                po.order_number AS po_number
            FROM goods_receipts gr
            LEFT JOIN vendors v ON gr.vendor_id = v.vendor_id
            LEFT JOIN purchase_orders po ON gr.po_id = po.po_id
            LEFT JOIN branches b ON po.branch_id = b.branch_id
            $where
            ORDER BY gr.grn_id DESC
            LIMIT $start, $length
        ";
        $rows = exeSql($dataSql);

        ob_end_clean();
        echo json_encode([
            "draw"            => $draw,
            "recordsTotal"    => $recordsTotal,
            "recordsFiltered" => $recordsFiltered,
            "status"          => "success",
            "data"            => $rows ?: []
        ]);
        exit;
    }



    // -----------------------------
    // GET (details header)
    // -----------------------------
        if ($action === 'get') {
        $grn_id = intval($_POST['grn_id'] ?? ($_GET['grn_id'] ?? 0));
        if ($grn_id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Valid GRN ID is required']); exit;
        }

        $res = exeSql("
            SELECT
                gr.*,
                v.vendor_name,
                b.branch_name,
                po.order_number AS po_number
            FROM goods_receipts gr
            LEFT JOIN vendors v ON gr.vendor_id = v.vendor_id
            LEFT JOIN purchase_orders po ON gr.po_id = po.po_id
            LEFT JOIN branches b ON po.branch_id = b.branch_id
            WHERE gr.grn_id = $grn_id
            ORDER BY gr.grn_id DESC
        ");

        if (!$res || empty($res)) {
            echo json_encode(['status' => 'error', 'message' => 'GRN not found']); exit;
        }

        echo json_encode(['status' => 'success', 'data' => $res[0]]);
        exit;
    }


    // -----------------------------
    // GET ITEMS (details lines)
    // -----------------------------
 if ($action === 'getItems') {
    $grn_id = intval($_POST['grn_id'] ?? ($_GET['grn_id'] ?? 0));
    if ($grn_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Valid GRN ID is required']); exit;
    }

    // Build SQL as a string (don’t echo it)
    $sql = "
        SELECT
            gri.*,            -- qty_received, unit_price, amount, item_id, etc.
            i.item_name
        FROM goods_receipt_items gri
        LEFT JOIN items i ON i.item_id = gri.item_id
        WHERE gri.grn_id = $grn_id
    ";

    // Execute and return JSON
    $rows = exeSql($sql);
    if ($rows === false || $rows === null) {
        echo json_encode(['status' => 'error', 'message' => 'Database error while fetching GRN items']); exit;
    }

    echo json_encode(['status' => 'success', 'data' => $rows]); exit;
}


    // -----------------------------
    // DELETE
    // -----------------------------
    if ($action === 'delete') {
        $grn_id = intval($_POST['grn_id'] ?? 0);
        if ($grn_id <= 0) throw new Exception('Valid GRN ID is required');

        try {
            excuteSql("START TRANSACTION");
            excuteSql("DELETE FROM goods_receipt_items WHERE grn_id = $grn_id");
            excuteSql("DELETE FROM goods_receipts WHERE grn_id = $grn_id");
            excuteSql("COMMIT");
            ob_end_clean();
            echo json_encode(['status' => 'success', 'message' => 'GRN deleted successfully']);
            exit;
        } catch (Exception $e) {
            excuteSql("ROLLBACK");
            throw $e;
        }
    }

    throw new Exception('Invalid or missing action parameter: ' . $action);

} catch (Exception $e) {
    ob_end_clean();
    error_log('GRN API Error: ' . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
        'code' => 'GRN-1001',
        'debug_info' => [
            'received_post' => $_POST,
            'received_get'  => $_GET,
            'timestamp'     => date('Y-m-d H:i:s'),
        ]
    ]);
}
