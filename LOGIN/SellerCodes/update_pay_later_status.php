<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$checkout_id = $data['checkout_id'] ?? null;
$buyer_email = $data['buyer_email'] ?? null;

if (!$checkout_id || !$buyer_email) {
    echo json_encode(['success' => false, 'message' => 'Invalid data']);
    exit;
}

try {
    // --- DB CONNECT ---
$servername = "localhost";
$username   = "root";
$password   = "1234";
$dbname     = "capstone";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    echo json_encode(["error" => "DB connection failed"]);
    exit;
}

    // Update status to 'paid' for the Pay Later coupon
    $stmt = $conn->prepare("
        UPDATE coupon_usage cu
        JOIN buyer b ON cu.buyer_id = b.BUYER_ID
        JOIN coupons c ON cu.coupon_id = c.coupon_id
        SET cu.status = 'paid'
        WHERE cu.order_id = ? 
          AND b.BUYER_EMAIL = ?
          AND c.coupon_type = 'pay_later'
    ");
    $stmt->execute([$checkout_id, $buyer_email]);

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
