<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

// If not logged in → JSON error
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['pickupData' => [], 'error' => 'Unauthorized']);
    exit;
}

$seller_id = intval($_SESSION['user_id']);

$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

$mysqli = new mysqli($servername, $username, $password, $dbname);
if ($mysqli->connect_error) {
    http_response_code(500);
    echo json_encode(['pickupData' => [], 'error' => 'DB connection failed']);
    exit;
}

$sql = "SELECT 
          UPPER(DATE_FORMAT(c.PAYMETHOD_DATE, '%b %d, %Y')) AS PICKUP_DATE, 
          UPPER(c.FULL_NAME) AS BUYER
        FROM CHECKOUT c
        LEFT JOIN CHECKOUT_ITEMS ci ON ci.checkout_id = c.checkout_id
        LEFT JOIN items i ON ci.product_id = i.shoe_id
        WHERE i.seller_id = ? AND c.status = 'Completed' AND c.payment_method LIKE '%pickup'
        ORDER BY c.PAYMETHOD_DATE ASC;";  // ✅ safer than alias in ORDER BY

$stmt = $mysqli->prepare($sql);
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['pickupData' => [], 'error' => 'Prepare failed']);
    exit;
}

$stmt->bind_param('i', $seller_id);
$stmt->execute();
$result = $stmt->get_result();

$data = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
}

$stmt->close();
$mysqli->close();

// ✅ Always return pickupData
echo json_encode(['pickupData' => $data]);
