<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not logged in']);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$buyer_id = (int) $_SESSION['user_id'];
$coupon_id = (int) $data['coupon_id'] ?? 0;
$order_id = (int) $data['order_id'] ?? 0;

$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

// Check if coupon is assigned and not used
$stmt = $conn->prepare("SELECT c.discount_value, c.discount_unit FROM coupon_assignments ca JOIN coupons c ON ca.coupon_id = c.coupon_id WHERE ca.buyer_id = ? AND ca.coupon_id = ? AND ca.is_used = 0");
$stmt->bind_param("ii", $buyer_id, $coupon_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['error' => 'Coupon not available or already used']);
    exit;
}

$coupon = $result->fetch_assoc();
$discount_amount = $coupon['discount_value']; // handle percentage in frontend if needed

// Mark coupon as used
$stmt = $conn->prepare("UPDATE coupon_assignments SET is_used = 1, used_at = NOW() WHERE buyer_id = ? AND coupon_id = ?");
$stmt->bind_param("ii", $buyer_id, $coupon_id);
$stmt->execute();

// Optionally record usage in coupon_usage table
$stmt = $conn->prepare("INSERT INTO coupon_usage (coupon_id, buyer_id, seller_id, order_id, discount_amount) VALUES (?, ?, (SELECT seller_id FROM coupons WHERE coupon_id = ?), ?, ?)");
$stmt->bind_param("iiiii", $coupon_id, $buyer_id, $coupon_id, $order_id, $discount_amount);
$stmt->execute();

echo json_encode(['success' => true, 'discount_amount' => $discount_amount]);

$conn->close();
?>
