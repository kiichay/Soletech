<?php
header('Content-Type: application/json; charset=utf-8');
error_reporting(0); // hide PHP warnings/notices

$input = json_decode(file_get_contents('php://input'), true);
$seller_id = isset($input['user_id']) ? intval($input['user_id']) : null;

if (!$seller_id) {
    http_response_code(400);
    echo json_encode(['pickupData' => [], 'error' => 'Missing user_id']);
    exit;
}

$mysqli = new mysqli("localhost", "root", "1234", "capstone");
$mysqli->set_charset("utf8");

if ($mysqli->connect_error) {
    http_response_code(500);
    echo json_encode(['pickupData' => [], 'error' => 'DB connection failed']);
    exit;
}

$sql = "SELECT 
          UPPER(DATE_FORMAT(c.PAYMETHOD_DATE, '%b %d, %Y')) AS PICKUP_DATE, 
          UPPER(c.FULL_NAME) AS BUYER,
          UPPER(ci.PRODUCT_NAME) AS ITEM,
          ci.QUANTITY
        FROM CHECKOUT c
        LEFT JOIN CHECKOUT_ITEMS ci ON ci.checkout_id = c.checkout_id
        LEFT JOIN items i ON ci.product_id = i.shoe_id
        WHERE i.seller_id = ? 
          AND c.status = 'Completed' 
          AND c.payment_method LIKE '%pickup'
        ORDER BY c.PAYMETHOD_DATE ASC";

try {
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param('i', $seller_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $data = [];
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }

    $stmt->close();
    $mysqli->close();

    echo json_encode(['pickupData' => $data ?? []]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['pickupData' => [], 'error' => $e->getMessage()]);
}
