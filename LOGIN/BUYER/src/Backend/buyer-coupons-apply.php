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
$checkout_id = (int) ($data['order_id'] ?? 0);

$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

// Fetch order total
$order_total = 0;
if ($checkout_id > 0) {
    $stmt = $conn->prepare("SELECT total FROM checkout WHERE checkout_id = ? AND buyer_id = ? LIMIT 1");
    $stmt->bind_param("ii", $checkout_id, $buyer_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        $order_total = floatval($row['total']);
    }
    $stmt->close();
}

if ($order_total <= 0) {
    echo json_encode(['error' => 'Invalid order total']);
    exit;
}

// Fetch coupon info and check if it's assigned & unused
$stmt = $conn->prepare("
    SELECT c.discount_value, c.discount_unit, c.coupon_type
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
$coupon_type = $coupon['coupon_type'];

// -----------------------
// Calculate discount
// -----------------------
$discount_amount = 0;

if ($coupon_type === 'pay_later') {
    // For Pay Later, ensure total <= coupon value
    if ($order_total > $discount_value) {
        echo json_encode(['error' => 'Pay Later coupon not eligible for this order']);
        exit;
    }
    $discount_amount = $discount_value; // can be full or capped
} else {
    // Regular coupon
    if ($discount_unit === 'percentage') {
        $discount_amount = round($order_total * ($discount_value / 100), 2);
    } else {
        $discount_amount = $discount_value;
    }
    // Ensure discount does not exceed order total
    $discount_amount = min($discount_amount, $order_total);
}

// -----------------------
// Mark coupon as used
// -----------------------
$stmt = $conn->prepare("
    UPDATE coupon_assignments 
    SET is_used = 1, used_at = NOW()
    WHERE buyer_id = ? AND coupon_id = ?
");
$stmt->bind_param("ii", $buyer_id, $coupon_id);
$stmt->execute();

// -----------------------
// Record usage in coupon_usage
// -----------------------
$stmt = $conn->prepare("
    INSERT INTO coupon_usage (coupon_id, buyer_id, seller_id, order_id, discount_amount)
    VALUES (?, ?, (SELECT seller_id FROM coupons WHERE coupon_id = ?), ?, ?)
");
$stmt->bind_param("iiiii", $coupon_id, $buyer_id, $coupon_id, $checkout_id, $discount_amount);
$stmt->execute();

echo json_encode([
    'success' => true,
    'discount_amount' => $discount_amount,
    'order_id' => $checkout_id,
    'coupon_type' => $coupon_type
]);

$conn->close();
