<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not logged in']);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$buyer_id = (int) $_SESSION['user_id'];
$coupon_id = (int) ($data['coupon_id'] ?? 0);
$checkout_id = (int) ($data['order_id'] ?? 0); // frontend should send checkout_id

$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

// Fetch order total from checkout table
$order_total = 0;
if ($checkout_id > 0) {
    $stmt_total = $conn->prepare("SELECT total FROM checkout WHERE checkout_id = ? AND buyer_id = ? LIMIT 1");
    $stmt_total->bind_param("ii", $checkout_id, $buyer_id);
    $stmt_total->execute();
    $res_total = $stmt_total->get_result();
    if ($row = $res_total->fetch_assoc()) {
        $order_total = floatval($row['total']);
    }
    $stmt_total->close();
}

if ($order_total <= 0) {
    echo json_encode(['error' => 'Invalid order total']);
    exit;
}

// Check if coupon is assigned and not used
$stmt = $conn->prepare("
    SELECT c.discount_value, c.discount_unit 
    FROM coupon_assignments ca 
    JOIN coupons c ON ca.coupon_id = c.coupon_id 
    WHERE ca.buyer_id = ? AND ca.coupon_id = ? AND ca.is_used = 0
");
$stmt->bind_param("ii", $buyer_id, $coupon_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['error' => 'Coupon not available or already used']);
    exit;
}

$coupon = $result->fetch_assoc();
$discount_value = floatval($coupon['discount_value']);
$discount_unit = $coupon['discount_unit'];

// Calculate discount amount
if ($discount_unit === 'percentage') {
    $discount_amount = round($order_total * ($discount_value / 100), 2);
} else {
    $discount_amount = $discount_value;
}

// Mark coupon as used
$stmt = $conn->prepare("UPDATE coupon_assignments SET is_used = 1, used_at = NOW() WHERE buyer_id = ? AND coupon_id = ?");
$stmt->bind_param("ii", $buyer_id, $coupon_id);
$stmt->execute();

// Record usage in coupon_usage table
$stmt = $conn->prepare("
    INSERT INTO coupon_usage (coupon_id, buyer_id, seller_id, order_id, discount_amount) 
    VALUES (?, ?, (SELECT seller_id FROM coupons WHERE coupon_id = ?), ?, ?)
");
$stmt->bind_param("iiiii", $coupon_id, $buyer_id, $coupon_id, $checkout_id, $discount_amount);
$stmt->execute();

echo json_encode([
    'success' => true,
    'discount_amount' => $discount_amount,
    'order_id' => $checkout_id
]);

$conn->close();
