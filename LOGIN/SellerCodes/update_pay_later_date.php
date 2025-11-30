<?php
session_start();
header('Content-Type: application/json');

// Make sure the user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Get seller ID from session
$seller_id = $_SESSION['user_id'];

// Read JSON input
$input = json_decode(file_get_contents('php://input'), true);
$checkout_id = $input['checkout_id'] ?? null;
$pay_later_date = $input['pay_later_date'] ?? null;

if (!$checkout_id || !$pay_later_date) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

try {
    // Connect to DB (use your own credentials)
    $conn = new PDO("mysql:host=localhost;dbname=capstone;charset=utf8mb4", "root", "1234");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Update coupon_usage for Pay Later
    $stmt = $conn->prepare("
        UPDATE coupon_usage cu
        JOIN coupons c ON cu.coupon_id = c.coupon_id
        SET 
            cu.due_date = :due_date,
            cu.status = 'unpaid'
        WHERE cu.order_id = :checkout_id
          AND cu.seller_id = :seller_id
          AND c.coupon_type = 'pay_later'
    ");

    $stmt->execute([
        ':due_date' => $pay_later_date,
        ':checkout_id' => $checkout_id,
        ':seller_id' => $seller_id
    ]);

    echo json_encode(['success' => true, 'message' => 'Pay Later date updated successfully']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
