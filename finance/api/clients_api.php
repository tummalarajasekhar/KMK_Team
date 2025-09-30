<?php
/**
 * api/clients_api.php — unified API for Clients
 * - Supports BOTH simple list (search) and DataTables list (draw/start/length).
 * - Accepts either `search` or `filter_search` for filtering.
 * - Returns response shape based on presence of DataTables params:
 *     * DataTables: { draw, recordsTotal, recordsFiltered, data }
 *     * Simple:     { status: 'success', data: [...] }
 */
header('Content-Type: application/json');
require_once('../../functions.php');

$action = $_POST['action'] ?? ($_GET['action'] ?? '');

// -----------------------------
// Helpers
// -----------------------------

/**
 * Very conservative regex sanitizer (letters, numbers, space, hyphen).
 * Suitable for MySQL REGEXP (not for LIKE).
 */
function sanitize_regex($input) {
    $input = (string)$input;
    $input = trim($input);
    return preg_replace('/[^a-zA-Z0-9\s\-]/', '', $input);
}

/** Quick quote escape if your helpers don't already parameterize. */
function q($s) {
    // If your `functions.php` has a DB escape helper, swap this out.
    return addslashes((string)$s);
}

/** Build WHERE for search — supports both REGEXP and LIKE fallback */
function build_search_where($searchRaw) {
    $where = "WHERE 1=1";
    if ($searchRaw === null || $searchRaw === '') {
        return $where;
    }
    // Prefer REGEXP with sanitized pattern; fallback to LIKE if becomes empty
    $pattern = sanitize_regex($searchRaw);
    if ($pattern !== '') {
        $pattern = q($pattern);
        $where .= " AND (
            client_name   REGEXP '{$pattern}'
            OR company_name REGEXP '{$pattern}'
            OR city         REGEXP '{$pattern}'
            OR state        REGEXP '{$pattern}'
            OR email        REGEXP '{$pattern}'
            OR mobile_number REGEXP '{$pattern}'
        )";
    } else {
        // Fallback LIKE with escaped %...%
        $s = '%' . q($searchRaw) . '%';
        $where .= " AND (
            client_name     LIKE '{$s}'
            OR company_name LIKE '{$s}'
            OR city         LIKE '{$s}'
            OR state        LIKE '{$s}'
            OR email        LIKE '{$s}'
            OR mobile_number LIKE '{$s}'
        )";
    }
    return $where;
}

// -----------------------------
// LIST (supports simple + DataTables)
// -----------------------------
if ($action === 'list') {
    // Detect DataTables mode
    $isDataTables = isset($_POST['draw']) || isset($_POST['start']) || isset($_POST['length']);

    // Normalized search value: support `search` (simple UI) or `filter_search` (existing DT UI)
    $searchValue = null;
    if (isset($_POST['search'])) {
        $searchValue = (string)$_POST['search'];
    } elseif (isset($_POST['filter_search'])) {
        $searchValue = (string)$_POST['filter_search'];
    }

    // Pagination defaults
    $draw   = intval($_POST['draw'] ?? 1);
    $start  = intval($_POST['start'] ?? 0);
    $length = intval($_POST['length'] ?? 10);
    if (!$isDataTables) {
        // Simple UI: return a reasonable number if not paginated
        $start  = 0;
        $length = intval($_POST['limit'] ?? 200); // cap to 200 by default
    }

    $where = build_search_where($searchValue);

    // Totals
    $totalRecords = (int) getCount("clients");
    $totalFilteredRow = exeSql("SELECT COUNT(*) AS total FROM clients {$where}");
    $totalFiltered = (int)($totalFilteredRow[0]['total'] ?? 0);

    // Data
    $sql = "
        SELECT client_id AS id,
               client_name,
               company_name,
               city,
               state,
               mobile_number,
               email
        FROM clients
        {$where}
        ORDER BY client_id DESC
        LIMIT {$start}, {$length}
    ";
    $rows = exeSql($sql) ?: [];

    // Add S.No
    $data = [];
    $sno = $start + 1;
    foreach ($rows as $row) {
        $row['sno'] = $sno++;
        $data[] = $row;
    }

    if ($isDataTables) {
        echo json_encode([
            "draw" => $draw,
            "recordsTotal" => $totalRecords,
            "recordsFiltered" => $totalFiltered,
            "data" => $data
        ]);
    } else {
        echo json_encode([
            "status" => "success",
            "data" => $data
        ]);
    }
    exit;
}

// -----------------------------
// CREATE
// -----------------------------
if ($action === 'create') {
    $client_name      = trim($_POST['client_name'] ?? '');
    $company_name     = trim($_POST['company_name'] ?? '');
    $city             = trim($_POST['city'] ?? '');
    $state            = trim($_POST['state'] ?? '');
    $address          = trim($_POST['address'] ?? '');
    $pin_code         = trim($_POST['pin_code'] ?? '');
    $mobile_number    = trim($_POST['mobile_number'] ?? '');
    $email            = trim($_POST['email'] ?? '');
    $billing_address  = trim($_POST['billing_address'] ?? '');
    $shipping_address = trim($_POST['shipping_address'] ?? '');

    if ($client_name === '' || $mobile_number === '' || $email === '') {
        echo json_encode(['status' => 'error', 'message' => 'Client name, mobile number, and email are required']);
        exit;
    }

    // Unique email
    $exists = getCount("clients", "email='" . q($email) . "'");
    if ($exists > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Email already exists']);
        exit;
    }

    $ok = insData("clients", [
        'client_name'      => $client_name,
        'company_name'     => $company_name,
        'city'             => $city,
        'state'            => $state,
        'address'          => $address,
        'pin_code'         => $pin_code,
        'mobile_number'    => $mobile_number,
        'email'            => $email,
        'billing_address'  => $billing_address,
        'shipping_address' => $shipping_address
    ]);

    echo json_encode($ok ? ['status' => 'success'] : ['status' => 'error', 'message' => 'Insert failed']);
    exit;
}

// -----------------------------
// EDIT (UPDATE)
// -----------------------------
if ($action === 'edit') {
    $id               = intval($_POST['id'] ?? 0);
    $client_name      = trim($_POST['client_name'] ?? '');
    $company_name     = trim($_POST['company_name'] ?? '');
    $city             = trim($_POST['city'] ?? '');
    $state            = trim($_POST['state'] ?? '');
    $address          = trim($_POST['address'] ?? '');
    $pin_code         = trim($_POST['pin_code'] ?? '');
    $mobile_number    = trim($_POST['mobile_number'] ?? '');
    $email            = trim($_POST['email'] ?? '');
    $billing_address  = trim($_POST['billing_address'] ?? '');
    $shipping_address = trim($_POST['shipping_address'] ?? '');

    if ($id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid ID']);
        exit;
    }

    // Unique email except current record
    $exists = getCount("clients", "email='" . q($email) . "' AND client_id!=" . $id);
    if ($exists > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Email already exists']);
        exit;
    }

    $ok = upData("clients", [
        'client_name'      => $client_name,
        'company_name'     => $company_name,
        'city'             => $city,
        'state'            => $state,
        'address'          => $address,
        'pin_code'         => $pin_code,
        'mobile_number'    => $mobile_number,
        'email'            => $email,
        'billing_address'  => $billing_address,
        'shipping_address' => $shipping_address
    ], ['client_id' => $id]);

    echo json_encode($ok ? ['status' => 'success'] : ['status' => 'error', 'message' => 'Update failed']);
    exit;
}

// -----------------------------
// DELETE
// -----------------------------
if ($action === 'delete') {
    $id = intval($_POST['id'] ?? 0);
    if ($id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'ID required']);
        exit;
    }

    // NOTE: keeping your existing helper name `excuteSql` if that's what you use.
    $ok = excuteSql("DELETE FROM clients WHERE client_id='" . $id . "'");
    echo json_encode($ok ? ['status' => 'success'] : ['status' => 'error', 'message' => 'Delete failed']);
    exit;
}

// -----------------------------
// GET single client
// -----------------------------
if ($action === 'getClient') {
    $id = intval($_POST['id'] ?? 0);
    if ($id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid ID']);
        exit;
    }
    $client = getRowValues('clients', $id, 'client_id');
    if ($client) {
        $client['id'] = $client['client_id'];
        echo json_encode(['status' => 'success', 'data' => $client]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Client not found']);
    }
    exit;
}

// -----------------------------
// FETCH all clients for dropdowns
// -----------------------------
if ($action === 'getActiveClients') {
    $clients = exeSql("SELECT client_id, client_name, company_name, city, state, mobile_number, email 
                       FROM clients ORDER BY client_name");
    echo json_encode(['status' => 'success', 'data' => ($clients ?: [])]);
    exit;
}

// -----------------------------
// Invalid action
// -----------------------------
echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
