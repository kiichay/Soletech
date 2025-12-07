<?php
// verify-payment-status.php
// Manually verify payment status from Xendit and update both tables

header('Content-Type: application/json');

// Xendit API Configuration
define('XENDIT_API_KEY', 'xnd_development_w8AU4OqqnXeTuL4x6BSAWpiiQHA2qe6N9VIzyaN60BloOZkXtpF4Z5DFQk0P2J');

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

// Get order_id or invoice_id
$orderId = $_GET['order_id'] ?? null;
$invoiceId = $_GET['invoice_id'] ?? null;

if (!$orderId && !$invoiceId) {
    echo json_encode(['success' => false, 'message' => 'Order ID or Invoice ID required']);
    exit;
}

try {
    // Get invoice ID from database if only order_id provided
    if ($orderId && !$invoiceId) {
        $stmt = $pdo->prepare("
            SELECT xendit_invoice_id FROM payment_transactions 
            WHERE order_id = ? 
            ORDER BY created_at DESC 
            LIMIT 1
        ");
        $stmt->execute([$orderId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$result) {
            echo json_encode(['success' => false, 'message' => 'Payment record not found']);
            exit;
        }

        $invoiceId = $result['xendit_invoice_id'];
    }

    // Get order_id if only invoice_id provided
    if (!$orderId && $invoiceId) {
        $stmt = $pdo->prepare("
            SELECT order_id FROM payment_transactions 
            WHERE xendit_invoice_id = ?
        ");
        $stmt->execute([$invoiceId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$result) {
            echo json_encode(['success' => false, 'message' => 'Payment record not found']);
            exit;
        }

        $orderId = $result['order_id'];
    }

    // Query Xendit API for invoice status
    $ch = curl_init("https://api.xendit.co/v2/invoices/$invoiceId");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Basic ' . base64_encode(XENDIT_API_KEY . ':')
        ],
        CURLOPT_TIMEOUT => 30
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
        echo json_encode(['success' => false, 'message' => 'Failed to verify payment with Xendit']);
        exit;
    }

    $invoiceData = json_decode($response, true);
    $status = strtoupper($invoiceData['status'] ?? '');
    $paidAt = $invoiceData['paid_at'] ?? null;
    $paymentMethod = $invoiceData['payment_method'] ?? null;
    $paymentChannel = $invoiceData['payment_channel'] ?? null;
    $amount = $invoiceData['amount'] ?? 0;

    // Start transaction
    $pdo->beginTransaction();

    // ================================================================
    // 1. UPDATE payment_transactions
    // ================================================================

    $paidAtDateTime = null;
    if ($paidAt) {
        $paidAtDateTime = date('Y-m-d H:i:s', strtotime($paidAt));
    }

    $updatePaymentStmt = $pdo->prepare("
        UPDATE payment_transactions 
        SET status = ?,
            payment_method = ?,
            payment_channel = ?,
            paid_at = ?,
            updated_at = NOW()
        WHERE xendit_invoice_id = ?
    ");
    $updatePaymentStmt->execute([
        $status,
        $paymentMethod,
        $paymentChannel,
        $paidAtDateTime,
        $invoiceId
    ]);

    // ================================================================
    // 2. UPDATE gcash_payment
    // ================================================================

    $gcashStatus = 'Pending';
    switch ($status) {
        case 'PAID':
            $gcashStatus = 'Paid';
            break;
        case 'EXPIRED':
            $gcashStatus = 'Expired';
            break;
        case 'FAILED':
            $gcashStatus = 'Failed';
            break;
    }

    // Check if gcash_payment exists
    $checkGcashStmt = $pdo->prepare("
        SELECT gcash_payment_id FROM gcash_payment WHERE checkout_id = ?
    ");
    $checkGcashStmt->execute([$orderId]);

    if ($checkGcashStmt->fetch()) {
        $updateGcashStmt = $pdo->prepare("
            UPDATE gcash_payment 
            SET payment_status = ?, updated_at = NOW()
            WHERE checkout_id = ?
        ");
        $updateGcashStmt->execute([$gcashStatus, $orderId]);
    } else {
        $insertGcashStmt = $pdo->prepare("
            INSERT INTO gcash_payment (checkout_id, payment_status, created_at, updated_at)
            VALUES (?, ?, NOW(), NOW())
        ");
        $insertGcashStmt->execute([$orderId, $gcashStatus]);
    }

    // ================================================================
    // 3. UPDATE checkout status if PAID
    // ================================================================

    if ($status === 'PAID') {
        $updateCheckoutStmt = $pdo->prepare("
            UPDATE checkout 
            SET status = 'To Receive', updated_at = NOW()
            WHERE checkout_id = ? AND status = 'Pending'
        ");
        $updateCheckoutStmt->execute([$orderId]);
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'order_id' => $orderId,
        'invoice_id' => $invoiceId,
        'status' => $status,
        'amount' => $amount,
        'paid_at' => $paidAt,
        'payment_method' => $paymentMethod,
        'payment_channel' => $paymentChannel
    ]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("Error verifying payment: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
