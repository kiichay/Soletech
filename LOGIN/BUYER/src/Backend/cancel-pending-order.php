<?php
// cancel-pending-order.php
// Cancels a pending order and updates all related records

header('Content-Type: application/json');
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/API/log_activity.php';
// Database Configuration
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);
$checkoutId = $input['checkout_id'] ?? null;

if (!$checkoutId) {
    echo json_encode(['success' => false, 'message' => 'Checkout ID is required']);
    exit;
}

try {
    // Start transaction
    $pdo->beginTransaction();

    // 1. Update checkout status to Cancelled
    $updateCheckoutStmt = $pdo->prepare("
        UPDATE checkout 
        SET status = 'Cancelled', updated_at = NOW() 
        WHERE checkout_id = ?
    ");
    $updateCheckoutStmt->execute([$checkoutId]);

    // 2. Update payment_transactions status to CANCELLED
    $updatePaymentStmt = $pdo->prepare("
        UPDATE payment_transactions 
        SET status = 'EXPIRED', updated_at = NOW() 
        WHERE order_id = ?
    ");
    $updatePaymentStmt->execute([$checkoutId]);

    // 3. Update or create gcash_payment record as Cancelled
    $checkGcashStmt = $pdo->prepare("SELECT checkout_id FROM gcash_payment WHERE checkout_id = ?");
    $checkGcashStmt->execute([$checkoutId]);

    if ($checkGcashStmt->fetch()) {
        // Update existing
        $updateGcashStmt = $pdo->prepare("
            UPDATE gcash_payment 
            SET payment_status = 'Expired', updated_at = NOW() 
            WHERE checkout_id = ?
        ");
        $updateGcashStmt->execute([$checkoutId]);
    } else {
        // Insert new
        $insertGcashStmt = $pdo->prepare("
            INSERT INTO gcash_payment (checkout_id, payment_status, created_at) 
            VALUES (?, 'Expired', NOW())
        ");
        $insertGcashStmt->execute([$checkoutId]);
    }

    // Commit transaction
    $pdo->commit();

    logActivity(
        $_SESSION['user_id'],
        'buyer',
        $_SESSION['username'] ?? 'Unknown',
        'Cancelled Order',
        'Cancelled order with Checkout ID: ' . $checkoutId,
        'Cancel Order',
        'success'
    );

    error_log("✅ Order cancelled: $checkoutId");

    echo json_encode([
        'success' => true,
        'message' => 'Order cancelled successfully',
        'checkout_id' => $checkoutId
    ]);
} catch (Exception $e) {
    // Rollback on error
    $pdo->rollBack();
    error_log("❌ Error cancelling order: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to cancel order: ' . $e->getMessage()
    ]);
}
