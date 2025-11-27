<?php
// GET BUYER COUPON
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

$seller_id = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);
$buyer_id = (int)($data['buyer_id'] ?? 0);

if (!$buyer_id) {
    http_response_code(400);
    echo json_encode(["error" => "Missing buyer_id"]);
    exit;
}

$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    http_response_code(500);
    die(json_encode(["error" => "DB connection failed."]));
}

$sql = "SELECT 
            c.coupon_id,
            c.coupon_code,
            c.coupon_type,
            c.discount_value,
            c.discount_unit,
            c.expiry_date,
            ca.is_used,
            ca.used_at,
            ca.assigned_at
        FROM coupon_assignments ca
        JOIN coupons c ON ca.coupon_id = c.coupon_id
        WHERE ca.buyer_id = ? AND ca.seller_id = ? AND c.status = 'active'
        ORDER BY ca.assigned_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $buyer_id, $seller_id);
$stmt->execute();
$result = $stmt->get_result();

$coupons = [];
while ($row = $result->fetch_assoc()) {
    $coupons[] = $row;
}

echo json_encode(["coupons" => $coupons]);

$stmt->close();
$conn->close();

