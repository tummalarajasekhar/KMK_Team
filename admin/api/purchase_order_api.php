<?php
// Fixed purchase_order_api.php compatible with your functions (without insData)
ini_set('display_errors', 1);
ini_set('log_errors', 1);
// ini_set('error_log', __DIR__ . '/error_log.txt');

// Start output buffering to catch any unwanted output
ob_start();
try {
    header('Content-Type: application/json');
    require_once('../../functions.php');

    // --- Helper used by the 'list' action ---
    if (!function_exists('sanitize_regex')) {
        function sanitize_regex($input) {
            // allow letters, numbers, spaces, hyphen and slash
            return preg_replace('/[^a-zA-Z0-9\s\-\/]/', '', (string)$input);
        }
    }

    $action = $_POST['action'] ?? ($_GET['action'] ?? '');
    // error_log('Action: ' . $action);

    if ($action === 'create') {
        // Get and validate form data with detailed logging
        $poType = trim($_POST['po_type'] ?? '');
        $branchId = intval($_POST['branch_id'] ?? 0);
        $vendorId = intval($_POST['vendor_id'] ?? 0);
        $poDate = trim($_POST['po_date'] ?? '');
        $expectedDeliveryDate = trim($_POST['expected_delivery_date'] ?? '');
        $itemLocation = trim($_POST['item_location'] ?? 'Store');

        // delivery/billing are strings coming from dropdowns like "address, city, state"
        $deliveryAddress = trim($_POST['delivery_address'] ?? '');
        $venueLocationAddress = trim($_POST['venue_location_address'] ?? '');
        $billingAddress = trim($_POST['billing_address'] ?? '');

        $totalAmount = floatval($_POST['total_amount'] ?? 0);
        $discountAmount = floatval($_POST['discount_amount'] ?? 0);
        $transportation = floatval($_POST['transportation'] ?? 0);
        $remarks = trim($_POST['remarks'] ?? '');
        $indentNumber = trim($_POST['indent_number'] ?? '');

        // Detailed field logging
        // error_log('=== FIELD VALUES ===');
        // error_log("po_type: '$poType' (length: " . strlen($poType) . ")");
        // error_log("branch_id: '$branchId' (original: '" . ($_POST['branch_id'] ?? 'NOT_SET') . "')");
        // error_log("vendor_id: '$vendorId' (original: '" . ($_POST['vendor_id'] ?? 'NOT_SET') . "')");
        // error_log("po_date: '$poDate' (length: " . strlen($poDate) . ")");
        // error_log("item_location: '$itemLocation'");

        // Enhanced validation with specific error messages
        $validationErrors = [];

        if (empty($poType)) {
            $validationErrors[] = "PO Type is required (received: '" . ($_POST['po_type'] ?? 'NOT_PROVIDED') . "')";
        } else if (!in_array($poType, ['WITH INDENT', 'WITHOUT INDENT'])) {
            $validationErrors[] = "Invalid PO Type: '$poType'. Must be 'WITH INDENT' or 'WITHOUT INDENT'";
        }

        if ($branchId <= 0) {
            $validationErrors[] = "Valid Branch is required (received ID: $branchId, original: '" . ($_POST['branch_id'] ?? 'NOT_PROVIDED') . "')";
        } else {
            // Check if branch exists using your function
            try {
                $branchExists = getRowValues("branches", $branchId, "branch_id");
                if (!$branchExists) {
                    $validationErrors[] = "Branch ID $branchId does not exist in database";
                }
            } catch (Exception $e) {
                // error_log("Branch validation error: " . $e->getMessage());
                $validationErrors[] = "Error validating branch: " . $e->getMessage();
            }
        }

        if ($vendorId <= 0) {
            $validationErrors[] = "Valid Vendor is required (received ID: $vendorId, original: '" . ($_POST['vendor_id'] ?? 'NOT_PROVIDED') . "')";
        } else {
            // Check if vendor exists using your function
            try {
                $vendorExists = getRowValues("vendors", $vendorId, "vendor_id");
                if (!$vendorExists) {
                    $validationErrors[] = "Vendor ID $vendorId does not exist in database";
                }
            } catch (Exception $e) {
                // error_log("Vendor validation error: " . $e->getMessage());
                $validationErrors[] = "Error validating vendor: " . $e->getMessage();
            }
        }

        if (empty($poDate)) {
            $validationErrors[] = "PO Date is required (received: '" . ($_POST['po_date'] ?? 'NOT_PROVIDED') . "')";
        } else {
            // Validate date format
            $dateObj = DateTime::createFromFormat('Y-m-d', $poDate);
            if (!$dateObj || $dateObj->format('Y-m-d') !== $poDate) {
                $validationErrors[] = "Invalid PO Date format: '$poDate'. Expected format: YYYY-MM-DD";
            }
        }

        // Validate items
        if (!isset($_POST['items']) || !is_array($_POST['items']) || count($_POST['items']) === 0) {
            $validationErrors[] = "At least one item is required for the purchase order";
        }

        if (!empty($validationErrors)) {
            // error_log('Validation failed: ' . implode('; ', $validationErrors));
            throw new Exception('Validation failed: ' . implode('; ', $validationErrors));
        }

        // Generate PO number using your getCount function
        $datePart = date('Ymd', strtotime($poDate));
        $countResult = getCount("purchase_orders", "order_number LIKE 'PO-$datePart%'");
        $sequence = str_pad($countResult + 1, 4, '0', STR_PAD_LEFT);
        $poNumber = "PO-$datePart-$sequence";

        // error_log("Generated PO Number: $poNumber");

        // Build SQL for purchase order insertion
        $columns = [
            'po_type', 'branch_id', 'order_number', 'vendor_id', 'po_date',
            'item_location', 'total_amount', 'discount_amount', 'transportation'
        ];

        $values = [
            "'" . addslashes($poType) . "'",
            $branchId,
            "'" . addslashes($poNumber) . "'",
            $vendorId,
            "'" . addslashes($poDate) . "'",
            "'" . addslashes($itemLocation) . "'",
            $totalAmount,
            $discountAmount,
            $transportation
        ];

        // Add optional fields only if they have values
        if (!empty($expectedDeliveryDate)) {
            $columns[] = 'expected_delivery_date';
            $values[] = "'" . addslashes($expectedDeliveryDate) . "'";
        }
        if (!empty($deliveryAddress)) {
            $columns[] = 'delivery_address';
            $values[] = "'" . addslashes($deliveryAddress) . "'";
        }
        if (!empty($venueLocationAddress)) {
            $columns[] = 'venue_location_address';
            $values[] = "'" . addslashes($venueLocationAddress) . "'";
        }
        if (!empty($billingAddress)) {
            $columns[] = 'billing_address';
            $values[] = "'" . addslashes($billingAddress) . "'";
        }
        if (!empty($remarks)) {
            $columns[] = 'remarks';
            $values[] = "'" . addslashes($remarks) . "'";
        }

        $columnsStr = implode(', ', $columns);
        $valuesStr = implode(', ', $values);

        $sql = "INSERT INTO purchase_orders ($columnsStr) VALUES ($valuesStr)";
        // error_log('PO Insert SQL: ' . $sql);

        // Insert purchase order using your excuteSql function
        $result = excuteSql($sql);

        if (!$result) {
            // error_log('Failed to insert PO data - excuteSql returned false');
            throw new Exception('Failed to create purchase order - database insertion failed');
        }

        // error_log('PO inserted successfully');

        // Get the newly created PO ID
        $sql = "SELECT LAST_INSERT_ID() as po_id";
        $result = exeSql($sql);
        if (!$result || !isset($result[0]['po_id'])) {
            // error_log('Failed to retrieve newly created PO ID');
            throw new Exception('Failed to retrieve newly created purchase order ID');
        }
        $poId = $result[0]['po_id'];
        // error_log("New PO ID: $poId");

        // Process items
        $items = $_POST['items'];
        foreach ($items as $item) {
            $itemId = intval($item['item_id'] ?? 0);
            $quantity = floatval($item['quantity'] ?? 0);
            $unitPrice = floatval($item['unit_price'] ?? 0);
            $discountPercentage = floatval($item['discount_percentage'] ?? 0);
            $discountAmount = floatval($item['discount_amount'] ?? 0);
            // $taxPercentage = floatval($item['tax_percentage'] ?? 0);
            $taxType = floatval($item['tax_type'] ?? 0);
            $gstSlab = floatval($item['gst_slab'] ?? 0);
            $taxAmount = floatval($item['tax_amount'] ?? 0);
            $subjectiveAmount = floatval($item['subjective_amount'] ?? 0);

            // Validate item
            if ($itemId <= 0) {
                // error_log("Invalid item ID: $itemId");
                continue;
            }

            // Check if item exists
            $itemExists = getRowValues("items", $itemId, "item_id");
            if (!$itemExists) {
                // error_log("Item ID $itemId does not exist in database");
                continue;
            }

            // Build SQL for purchase order item insertion
            $itemColumns = [
                'po_id', 'item_id', 'quantity', 'unit_price',
                'discount_percentage', 'discount_amount', 'tax_type_id', 'gst_slab_id',
                'tax_amount', 'subjective_amount'
            ];

            $itemValues = [
                $poId,
                $itemId,
                $quantity,
                $unitPrice,
                $discountPercentage,
                $discountAmount,
                $taxType,
                $gstSlab,
                $taxAmount,
                $subjectiveAmount
            ];

            // Convert values to SQL format
            foreach ($itemValues as &$value) {
                if (is_string($value)) {
                    $value = "'" . addslashes($value) . "'";
                } elseif (is_null($value)) {
                    $value = "NULL";
                }
                // Numbers remain as is
            }

            $itemColumnsStr = implode(', ', $itemColumns);
            $itemValuesStr = implode(', ', $itemValues);

            $itemSql = "INSERT INTO purchase_order_items ($itemColumnsStr) VALUES ($itemValuesStr)";
            // error_log("Item Insert SQL: $itemSql");

            // Insert using your excuteSql function
            $itemResult = excuteSql($itemSql);

            if (!$itemResult) {
                // error_log("Failed to insert item: $itemId");
                throw new Exception('Failed to add item to purchase order');
            }

            // error_log("Successfully added item: $itemId");
        }

        // error_log('PO creation completed successfully');

        ob_end_clean();
        echo json_encode([
            'status' => 'success',
            'message' => 'Purchase Order created successfully',
            'po_id' => $poId,
            'po_number' => $poNumber
        ]);
        exit;
    }

    // Get purchase order details (supports GET or POST for po_id)
    if ($action === 'get') {
        $poId = intval($_POST['po_id'] ?? ($_GET['po_id'] ?? 0));
        if ($poId <= 0) {
            throw new Exception('Valid PO ID is required');
        }

        $po = exeSql("
            SELECT po.po_id, po.order_number, po.po_date, po.total_amount,
                   v.vendor_name, b.branch_name, po.po_type, po.expected_delivery_date
            FROM purchase_orders po
            JOIN vendors v  ON po.vendor_id  = v.vendor_id
            JOIN branches b ON po.branch_id = b.branch_id
            WHERE po.po_id = '$poId'
            ORDER BY po.po_id DESC
        ");

        if (!$po) {
            throw new Exception('Purchase Order not found');
        }

        // Get PO items
        $itemsSql = "
            SELECT poi.*, i.item_name
            FROM purchase_order_items poi
            JOIN items i ON poi.item_id = i.item_id
            WHERE poi.po_id = $poId
        ";
        $items = exeSql($itemsSql);

        ob_end_clean();
        echo json_encode([
            'status' => 'success',
            'data' => [
                'po' => $po,
                'items' => $items ?: []
            ]
        ]);
        exit;
    }

    // Update purchase order
    if ($action === 'update') {
        $poId = intval($_POST['po_id'] ?? 0);

        if ($poId <= 0) {
            throw new Exception('Valid PO ID is required');
        }

        // Get existing PO
        $existingPo = getRowValues("purchase_orders", $poId, "po_id");
        if (!$existingPo) {
            throw new Exception('Purchase Order not found');
        }

        // Get and validate form data
        $poType = trim($_POST['po_type'] ?? '');
        $branchId = intval($_POST['branch_id'] ?? 0);
        $vendorId = intval($_POST['vendor_id'] ?? 0);
        $poDate = trim($_POST['po_date'] ?? '');
        $expectedDeliveryDate = trim($_POST['expected_delivery_date'] ?? '');
        $itemLocation = trim($_POST['item_location'] ?? 'Store');

        $deliveryAddress = trim($_POST['delivery_address'] ?? '');
        $venueLocationAddress = trim($_POST['venue_location_address'] ?? '');
        $billingAddress = trim($_POST['billing_address'] ?? '');

        $totalAmount = floatval($_POST['total_amount'] ?? 0);
        $discountAmount = floatval($_POST['discount_amount'] ?? 0);
        $transportation = floatval($_POST['transportation'] ?? 0);
        $remarks = trim($_POST['remarks'] ?? '');

        // Validation (similar to create action)
        $validationErrors = [];

        if (empty($poType)) {
            $validationErrors[] = "PO Type is required";
        } else if (!in_array($poType, ['WITHOUT INDENT', 'WITH INDENT'])) { // <- fixed stray space
            $validationErrors[] = "Invalid PO Type: '$poType'. Must be 'WITH INDENT' or 'WITHOUT INDENT'";
        }

        if ($branchId <= 0) {
            $validationErrors[] = "Valid Branch is required";
        }

        if ($vendorId <= 0) {
            $validationErrors[] = "Valid Vendor is required";
        }

        if (empty($poDate)) {
            $validationErrors[] = "PO Date is required";
        }

        if (!isset($_POST['items']) || !is_array($_POST['items']) || count($_POST['items']) === 0) {
            $validationErrors[] = "At least one item is required for the purchase order";
        }

        if (!empty($validationErrors)) {
            throw new Exception('Validation failed: ' . implode('; ', $validationErrors));
        }

        // Build SQL for purchase order update
        $updateFields = [
            "po_type = '" . addslashes($poType) . "'",
            "branch_id = $branchId",
            "vendor_id = $vendorId",
            "po_date = '" . addslashes($poDate) . "'",
            "item_location = '" . addslashes($itemLocation) . "'",
            "total_amount = $totalAmount",
            "discount_amount = $discountAmount",
            "transportation = $transportation"
        ];

        // Optional fields
        if (!empty($expectedDeliveryDate)) {
            $updateFields[] = "expected_delivery_date = '" . addslashes($expectedDeliveryDate) . "'";
        }
        if (!empty($deliveryAddress)) {
            $updateFields[] = "delivery_address = '" . addslashes($deliveryAddress) . "'";
        } else {
            $updateFields[] = "delivery_address = NULL";
        }
        if (!empty($venueLocationAddress)) {
            $updateFields[] = "venue_location_address = '" . addslashes($venueLocationAddress) . "'";
        } else {
            $updateFields[] = "venue_location_address = NULL";
        }
        if (!empty($billingAddress)) {
            $updateFields[] = "billing_address = '" . addslashes($billingAddress) . "'";
        } else {
            $updateFields[] = "billing_address = NULL";
        }
        if (!empty($remarks)) {
            $updateFields[] = "remarks = '" . addslashes($remarks) . "'";
        } else {
            $updateFields[] = "remarks = NULL";
        }

        $updateFieldsStr = implode(', ', $updateFields);

        $sql = "UPDATE purchase_orders SET $updateFieldsStr WHERE po_id = $poId";
        // error_log('PO Update SQL: ' . $sql);

        // Update purchase order using your excuteSql function
        $result = excuteSql($sql);

        if (!$result) {
            // error_log('Failed to update PO data - excuteSql returned false');
            throw new Exception('Failed to update purchase order');
        }

        // error_log('PO updated successfully');

        // Delete existing items
        $deleteItemsSql = "DELETE FROM purchase_order_items WHERE po_id = $poId";
        excuteSql($deleteItemsSql);

        // Process items
        $items = $_POST['items'];
        foreach ($items as $item) {
            $itemId = intval($item['item_id'] ?? 0);
            $quantity = floatval($item['quantity'] ?? 0);
            $unitPrice = floatval($item['unit_price'] ?? 0);
            $discountPercentage = floatval($item['discount_percentage'] ?? 0);
            $discountAmount = floatval($item['discount_amount'] ?? 0);
            $taxPercentage = floatval($item['tax_percentage'] ?? 0);
            $taxAmount = floatval($item['tax_amount'] ?? 0);
            $subjectiveAmount = floatval($item['subjective_amount'] ?? 0);

            if ($itemId <= 0) {
                // error_log("Invalid item ID: $itemId");
                continue;
            }

            $itemExists = getRowValues("items", $itemId, "item_id");
            if (!$itemExists) {
                // error_log("Item ID $itemId does not exist in database");
                continue;
            }

            $itemColumns = [
                'po_id', 'item_id', 'quantity', 'unit_price',
                'discount_percentage', 'discount_amount', 'tax_percentage',
                'tax_amount', 'subjective_amount'
            ];

            $itemValues = [
                $poId,
                $itemId,
                $quantity,
                $unitPrice,
                $discountPercentage,
                $discountAmount,
                $taxPercentage,
                $taxAmount,
                $subjectiveAmount
            ];

            foreach ($itemValues as &$value) {
                if (is_string($value)) {
                    $value = "'" . addslashes($value) . "'";
                } elseif (is_null($value)) {
                    $value = "NULL";
                }
            }

            $itemColumnsStr = implode(', ', $itemColumns);
            $itemValuesStr = implode(', ', $itemValues);

            $itemSql = "INSERT INTO purchase_order_items ($itemColumnsStr) VALUES ($itemValuesStr)";
            // error_log("Item Insert SQL: $itemSql");

            $itemResult = excuteSql($itemSql);

            if (!$itemResult) {
                // error_log("Failed to insert item: $itemId");
                throw new Exception('Failed to add item to purchase order');
            }

            // error_log("Successfully added item: $itemId");
        }

        // error_log('PO update completed successfully');

        ob_end_clean();
        echo json_encode([
            'status' => 'success',
            'message' => 'Purchase Order updated successfully',
            'po_id' => $poId,
            'po_number' => $existingPo['order_number']
        ]);
        exit;
    }

    // Server-side DataTables list
    if ($action === 'list') {
    $draw   = intval($_POST['draw'] ?? 1);
    $start  = intval($_POST['start'] ?? 0);
    $length = intval($_POST['length'] ?? 10);
    $searchValue = $_POST['search']['value'] ?? '';

    $where = "WHERE 1=1";

    // Status filter
    if (!empty($_POST['status'])) {
        $statusFilter = addslashes($_POST['status']);
        $where .= " AND po.status = '$statusFilter'";
    }

    // Global search
    if (!empty($searchValue)) {
        $searchValue = addslashes($searchValue);
        $where .= " AND (po.order_number LIKE '%$searchValue%'
                     OR v.vendor_name LIKE '%$searchValue%'
                     OR b.branch_name LIKE '%$searchValue%')";
    }

    // Other filters
    if (!empty($_POST['po_number'])) {
        $poNum = addslashes($_POST['po_number']);
        $where .= " AND po.order_number LIKE '%$poNum%'";
    }
    if (!empty($_POST['po_type'])) {
        $poTypeF = addslashes($_POST['po_type']);
        $where .= " AND po.po_type = '$poTypeF'";
    }
    if (!empty($_POST['branch_id'])) {
        $where .= " AND po.branch_id = '" . intval($_POST['branch_id']) . "'";
    }
    if (!empty($_POST['vendor_id'])) {
        $where .= " AND po.vendor_id = '" . intval($_POST['vendor_id']) . "'";
    }
    if (!empty($_POST['start_date']) && !empty($_POST['end_date'])) {
        $sd = addslashes($_POST['start_date']);
        $ed = addslashes($_POST['end_date']);
        $where .= " AND po.po_date BETWEEN '$sd' AND '$ed'";
    } else if (!empty($_POST['start_date'])) {
        $sd = addslashes($_POST['start_date']);
        $where .= " AND DATE(po.po_date) = '$sd'";
    }

    // Total records
    $totalRow = exeSql("SELECT COUNT(*) AS total FROM purchase_orders");
    $totalRecords = $totalRow[0]['total'] ?? 0;

    // Filtered records
    $filteredRow = exeSql("SELECT COUNT(*) AS total
                           FROM purchase_orders po
                           JOIN vendors v  ON po.vendor_id = v.vendor_id
                           JOIN branches b ON po.branch_id = b.branch_id
                           $where");
    $filteredRecords = $filteredRow[0]['total'] ?? 0;

    // Fetch paginated data
    $sql = "SELECT po.po_id, po.order_number, po.po_date, po.total_amount, po.transportation, po.discount_amount,
                   v.vendor_name, b.branch_name, po.po_type, po.expected_delivery_date, po.status
            FROM purchase_orders po
            JOIN vendors v  ON po.vendor_id = v.vendor_id
            JOIN branches b ON po.branch_id = b.branch_id
            $where
            ORDER BY po.po_id DESC
            LIMIT $start, $length";
    $data = exeSql($sql);

    // Status counts (ignoring current filter)
    $countsSql = "SELECT po.status, COUNT(*) as cnt
                  FROM purchase_orders po
                  GROUP BY po.status";
    $countsData = exeSql($countsSql);
    $counts = ['Pending'=>0,'Approved'=>0,'Completed'=>0];
    foreach ($countsData as $row) {
        $counts[$row['status']] = intval($row['cnt']);
    }

    echo json_encode([
        "draw"            => $draw,
        "recordsTotal"    => intval($totalRecords),
        "recordsFiltered" => intval($filteredRecords),
        "data"            => $data,
        "counts"          => $counts
    ]);
    exit;
}

    // Return items by PO (supports GET/POST)
    if ($action === 'getByPO') {
        $poId = intval($_POST['po_id'] ?? ($_GET['po_id'] ?? 0));
        if ($poId <= 0) {
            throw new Exception('Invalid PO ID');
        }
        $sql = "SELECT poi.*, i.item_name FROM purchase_order_items poi INNER JOIN items i ON i.item_id = poi.item_id WHERE poi.po_id = $poId";
        // echo $sql;
        $items = exeSql($sql);
        echo json_encode(['status' => 'success', 'data' => $items]);
        exit;
    }

    // Get active POs (kept as-is)
    if ($action === 'getActivePOs') {
        $sql = "SELECT po.po_id, po.order_number, v.vendor_name, b.branch_name, po.po_date, po.total_amount
                FROM purchase_orders po
                JOIN vendors v  ON po.vendor_id = v.vendor_id
                JOIN branches b ON po.branch_id = b.branch_id
                WHERE po.status NOT IN ('Cancelled', 'Closed')
                ORDER BY po.po_date DESC";
        $result = exeSql($sql);

        ob_end_clean();
        echo json_encode([
            'status' => 'success',
            'data' => $result ?: []
        ]);
        exit;
    }

    // Get PO details (supports GET or POST)
    if ($action === 'getPODetails') {
        $poId = intval($_POST['po_id'] ?? ($_GET['po_id'] ?? 0));
        if ($poId <= 0) {
            throw new Exception('Valid PO ID is required');
        }

        $sql = "SELECT po.*, v.vendor_name, b.branch_name
                FROM purchase_orders po
                LEFT JOIN vendors v  ON po.vendor_id = v.vendor_id
                LEFT JOIN branches b ON po.branch_id = b.branch_id
                WHERE po.po_id = $poId";
        $result = exeSql($sql);

        if (!$result || empty($result)) {
            throw new Exception('PO not found');
        }

        ob_end_clean();
        echo json_encode(['status' => 'success', 'data' => $result[0]]);
        exit;
    }

    // Get PO items (supports GET or POST)
    if ($action === 'getPOItems') {
        $poId = intval($_POST['po_id'] ?? ($_GET['po_id'] ?? 0));
        if ($poId <= 0) {
            throw new Exception('Valid PO ID is required');
        }

        $sql = "SELECT poi.*, i.item_name
                FROM purchase_order_items poi
                LEFT JOIN items i ON poi.item_id = i.item_id
                WHERE poi.po_id = $poId";
        $result = exeSql($sql);

        ob_end_clean();
        echo json_encode(['status' => 'success', 'data' => $result]);
        exit;
    }

    throw new Exception('Invalid or missing action parameter: ' . $action);

} catch (Exception $e) {
    ob_end_clean();

    $errorMessage = $e->getMessage();
    // error_log('API Error: ' . $errorMessage);
    // error_log('Stack trace: ' . $e->getTraceAsString());

    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => $errorMessage,
        'code' => 'PO-1001',
        'debug_info' => [
            'received_post' => $_POST,
            'received_get' => $_GET,
            'timestamp' => date('Y-m-d H:i:s')
        ]
    ]);
}
?>
