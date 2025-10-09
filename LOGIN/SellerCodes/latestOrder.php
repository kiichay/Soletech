<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

// If this endpoint is called by AJAX, return JSON instead of redirecting.
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$seller_id = intval($_SESSION['user_id']); // normalize

$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

$mysqli = new mysqli($servername, $username, $password, $dbname);
if ($mysqli->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'DB connection failed']);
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

$stmt = $mysqli->prepare($sql);
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['error' => 'Prepare failed']);
    exit;
}

$stmt->bind_param('i', $seller_id);
$stmt->execute();
$result = $stmt->get_result();

$data = [];
$rowNum = 1;
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $row['rowNum'] = $rowNum++;
        $data[] = $row;
    }
}

$stmt->close();
$mysqli->close();

echo json_encode(['latestOrderData' => $data]);
