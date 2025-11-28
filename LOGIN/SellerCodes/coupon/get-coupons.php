<?php
// GET COUPONS
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

$seller_id = $_SESSION['user_id'];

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
            coupon_id,
            coupon_code,
            coupon_type,
            discount_value,
            discount_unit,
            max_uses,
            used_count,
            expiry_date,
            status,
            created_at
        FROM coupons
        WHERE seller_id = ? AND status = 'active'
        ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $seller_id);
$stmt->execute();
$result = $stmt->get_result();

$coupons = [];
while ($row = $result->fetch_assoc()) {
    $coupons[] = $row;
}

echo json_encode(["coupons" => $coupons]);

$stmt->close();
$conn->close();
