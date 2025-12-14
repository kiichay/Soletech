<?php
// CREATE COUPON
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/API/log_activity.php';
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

$seller_id = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);

$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    http_response_code(500);
    die(json_encode(["error" => "DB connection failed."]));
}

$coupon_type = $data['coupon_type'] ?? null;
$discount_value = (float)($data['discount_value'] ?? 0);
$discount_unit = $data['discount_unit'] ?? 'fixed';
$max_uses = (int)($data['max_uses'] ?? 1);
$expiry_date = $data['expiry_date'] ?? null;

if (!$coupon_type || !in_array($coupon_type, ['shipping_discount', 'pay_later', 'item_discount'])) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid coupon type"]);
    exit;
}

if ($discount_value <= 0) {
    http_response_code(400);
    echo json_encode(["error" => "Discount value must be greater than 0"]);
    exit;
}

$coupon_code = strtoupper(substr($coupon_type, 0, 3) . '-' . uniqid() . '-' . time());

$sql = "INSERT INTO coupons (seller_id, coupon_code, coupon_type, discount_value, discount_unit, max_uses, expiry_date, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, 'active')";

$stmt = $conn->prepare($sql);
$stmt->bind_param("issdsis", $seller_id, $coupon_code, $coupon_type, $discount_value, $discount_unit, $max_uses, $expiry_date);

if ($stmt->execute()) {
    $coupon_id = $stmt->insert_id;
    http_response_code(201);
    echo json_encode([
        "success" => true,
        "coupon_id" => $coupon_id,
        "coupon_code" => $coupon_code,
        "message" => "Coupon created successfully"
    ]);

    logActivity(
        $seller_id,
        'seller',
        $_SESSION['username'] ?? 'Unknown',
        'Create Coupon',
        'Created coupon code: ' . $coupon_code . ' of type: ' . $coupon_type,
        'Coupon Management',
        'success'
    );

} else {
    http_response_code(500);
    echo json_encode(["error" => "Failed to create coupon"]);
}

$stmt->close();
$conn->close();
