<?php
header('Content-Type: application/json; charset=utf-8');
error_reporting(0); // hide PHP warnings/notices

$input = json_decode(file_get_contents('php://input'), true);
$seller_id = isset($input['user_id']) ? intval($input['user_id']) : null;

if (!$seller_id) {
    http_response_code(400);
    echo json_encode(['latestOrderData' => [], 'error' => 'Missing user_id']);
    exit;
}

$mysqli = new mysqli("localhost", "root", "1234", "capstone");
$mysqli->set_charset("utf8");

if ($mysqli->connect_error) {
    http_response_code(500);
    echo json_encode(['latestOrderData' => [], 'error' => 'DB connection failed']);
    exit;
}

$sql = "SELECT 
          UPPER(ci.PRODUCT_NAME) AS NAME, 
          UPPER(ci.SELECTED_SIZE) AS SIZE, 
          UPPER(ci.SELECTED_COLOR) AS COLOR, 
          ci.QUANTITY, 
          UPPER(DATE_FORMAT(c.CREATED_AT, '%b %d, %Y')) AS ORDER_DATE, 
          UPPER(c.PAYMENT_METHOD) AS PAYMENT, 
          UPPER(c.FULL_NAME) AS BUYER
        FROM CHECKOUT c
        LEFT JOIN CHECKOUT_ITEMS ci ON ci.checkout_id = c.checkout_id
        LEFT JOIN items i ON ci.product_id = i.shoe_id
        WHERE i.seller_id = ? AND c.status = 'Pending'
        ORDER BY c.CREATED_AT DESC";

try {
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param('i', $seller_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $data = [];
    $rowNum = 1;
    while ($row = $result->fetch_assoc()) {
        $row['rowNum'] = $rowNum++;
        $data[] = $row;
    }

    $stmt->close();
    $mysqli->close();

    echo json_encode(['latestOrderData' => $data ?? []]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['latestOrderData' => [], 'error' => $e->getMessage()]);
}
