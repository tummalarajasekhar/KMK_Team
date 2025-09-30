<?php
// get_item_details.php — returns only item_code as JSON
header('Content-Type: application/json');

require_once __DIR__ . '/../functions.php';

$itemId = isset($_GET['item_id']) ? (int)$_GET['item_id'] : 0;
if ($itemId <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Bad item_id']);
    exit;
}

try {
    $rows = exeSql("
        SELECT item_code
        FROM items
        WHERE item_id = '$itemId' AND status = 'Active'
        LIMIT 1
    ");

    if (!$rows || count($rows) === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Not found']);
        exit;
    }

    echo json_encode([
        'item_code' => $rows[0]['item_code'] ?? ''
    ]);
    exit;

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error']);
    exit;
}
