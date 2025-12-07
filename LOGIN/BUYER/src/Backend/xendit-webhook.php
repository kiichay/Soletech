<!-- <php
// xendit-webhook.php
// Handles Xendit payment webhooks and updates both payment tables

header('Content-Type: application/json');

// Database Configuration
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    http_response_code(500);
    exit;
}

// Get webhook payload
$rawPayload = file_get_contents('php://input');
$payload = json_decode($rawPayload, true);

// Log webhook for debugging
error_log("=== XENDIT WEBHOOK RECEIVED ===");
error_log(json_encode($payload, JSON_PRETTY_PRINT));

if (!$payload) {
    error_log("Invalid webhook payload");
    http_response_code(400);
    exit;
}

// Extract payment data
$invoiceId = $payload['id'] ?? null;
$externalId = $payload['external_id'] ?? null;
$status = strtoupper($payload['status'] ?? '');
$amount = $payload['amount'] ?? 0;
$paidAt = $payload['paid_at'] ?? null;
$paymentMethod = $payload['payment_method'] ?? null;
$paymentChannel = $payload['payment_channel'] ?? null;

if (!$invoiceId || !$status) {
    error_log("Missing required webhook fields");
    http_response_code(400);
    exit;
}

try {
    $pdo->beginTransaction();

    // ================================================================
    // 1. UPDATE payment_transactions TABLE
    // ================================================================

    // Find order_id from payment_transactions
    $findStmt = $pdo->prepare("
        SELECT order_id FROM payment_transactions 
        WHERE xendit_invoice_id = ?
    ");
    $findStmt->execute([$invoiceId]);
    $paymentRecord = $findStmt->fetch(PDO::FETCH_ASSOC);

    if (!$paymentRecord) {
        error_log("Payment transaction not found for invoice: $invoiceId");
        $pdo->rollBack();
        http_response_code(404);
        exit;
    }

    $orderId = $paymentRecord['order_id'];

    // Convert paid_at timestamp
    $paidAtDateTime = null;
    if ($paidAt) {
        $paidAtDateTime = date('Y-m-d H:i:s', strtotime($paidAt));
    }

    // Update payment_transactions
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

    error_log("✅ Updated payment_transactions: Order $orderId, Status: $status");

    // ================================================================
    // 2. UPDATE gcash_payment TABLE
    // ================================================================

    // Map Xendit status to gcash_payment status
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

    // Check if gcash_payment record exists
    $checkGcashStmt = $pdo->prepare("
        SELECT gcash_payment_id FROM gcash_payment 
        WHERE checkout_id = ?
    ");
    $checkGcashStmt->execute([$orderId]);
    $gcashRecord = $checkGcashStmt->fetch(PDO::FETCH_ASSOC);

    if ($gcashRecord) {
        // Update existing record
        $updateGcashStmt = $pdo->prepare("
            UPDATE gcash_payment 
            SET payment_status = ?,
                updated_at = NOW()
            WHERE checkout_id = ?
        ");
        $updateGcashStmt->execute([$gcashStatus, $orderId]);
        error_log("✅ Updated gcash_payment: Order $orderId, Status: $gcashStatus");
    } else {
        // Create new record
        $insertGcashStmt = $pdo->prepare("
            INSERT INTO gcash_payment (checkout_id, payment_status, created_at, updated_at)
            VALUES (?, ?, NOW(), NOW())
        ");
        $insertGcashStmt->execute([$orderId, $gcashStatus]);
        error_log("✅ Created gcash_payment: Order $orderId, Status: $gcashStatus");
    }

    // ================================================================
    // 3. UPDATE checkout TABLE STATUS (IF PAID)
    // ================================================================

    if ($status === 'PAID') {
        // Update checkout status to 'To Receive' when payment is successful
        $updateCheckoutStmt = $pdo->prepare("
            UPDATE checkout 
            SET status = 'To Receive',
                updated_at = NOW()
            WHERE checkout_id = ? AND status = 'Pending'
        ");
        $updateCheckoutStmt->execute([$orderId]);

        error_log("✅ Updated checkout status: Order $orderId to 'To Receive'");

        // ================================================================
        // 4. CREATE BUYER NOTIFICATION
        // ================================================================

        try {
            // Get buyer_id from checkout
            $buyerStmt = $pdo->prepare("SELECT buyer_id FROM checkout WHERE checkout_id = ?");
            $buyerStmt->execute([$orderId]);
            $buyerData = $buyerStmt->fetch(PDO::FETCH_ASSOC);

            if ($buyerData) {
                // Check if notification already exists
                $checkNotifStmt = $pdo->prepare("
                    SELECT notif_id FROM buyer_notifications 
                    WHERE buyer_id = ? AND checkout_id = ? AND notif_type = 'payment_confirmed'
                ");
                $checkNotifStmt->execute([$buyerData['buyer_id'], $orderId]);

                if (!$checkNotifStmt->fetch()) {
                    $notifMessage = "Your payment of ₱" . number_format($amount, 2) . " has been confirmed! Your order is now being processed.";

                    $insertNotifStmt = $pdo->prepare("
                        INSERT INTO buyer_notifications 
                        (buyer_id, checkout_id, notif_message, notif_type, notif_status, created_at) 
                        VALUES (?, ?, ?, 'payment_confirmed', 'unread', NOW())
                    ");
                    $insertNotifStmt->execute([$buyerData['buyer_id'], $orderId, $notifMessage]);

                    error_log("✅ Created buyer notification for order: $orderId");
                }
            }
        } catch (Exception $e) {
            error_log("⚠️ Failed to create buyer notification: " . $e->getMessage());
            // Don't fail the entire webhook if notification fails
        }

        // ================================================================
        // 5. CREATE SELLER NOTIFICATION
        // ================================================================

        try {
            // Get seller_id from checkout items
            $sellerStmt = $pdo->prepare("
                SELECT DISTINCT i.seller_id 
                FROM checkout_items ci
                JOIN items i ON ci.product_id = i.shoe_id
                WHERE ci.checkout_id = ?
            ");
            $sellerStmt->execute([$orderId]);
            $sellers = $sellerStmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($sellers as $seller) {
                // Check if notification already exists
                $checkSellerNotifStmt = $pdo->prepare("
                    SELECT notif_id FROM notifications 
                    WHERE seller_id = ? AND checkout_id = ? AND notif_type = 'payment_received'
                ");
                $checkSellerNotifStmt->execute([$seller['seller_id'], $orderId]);

                if (!$checkSellerNotifStmt->fetch()) {
                    $sellerMessage = "Payment received for Order #$orderId! Amount: ₱" . number_format($amount, 2);

                    $insertSellerNotifStmt = $pdo->prepare("
                        INSERT INTO notifications 
                        (seller_id, checkout_id, notif_message, notif_type, notif_status, created_at) 
                        VALUES (?, ?, ?, 'payment_received', 'unread', NOW())
                    ");
                    $insertSellerNotifStmt->execute([$seller['seller_id'], $orderId, $sellerMessage]);

                    error_log("✅ Created seller notification for order: $orderId");
                }
            }
        } catch (Exception $e) {
            error_log("⚠️ Failed to create seller notification: " . $e->getMessage());
            // Don't fail the entire webhook if notification fails
        }
    }

    // ================================================================
    // 6. HANDLE EXPIRED/FAILED PAYMENTS
    // ================================================================

    if ($status === 'EXPIRED' || $status === 'FAILED') {
        // Optionally cancel the order or send notification
        error_log("⚠️ Payment $status for order: $orderId");

        // You can add logic here to notify buyer about failed/expired payment
    }

    $pdo->commit();

    error_log("✅ Webhook processed successfully for order: $orderId");

    // Return success response to Xendit
    echo json_encode([
        'success' => true,
        'message' => 'Webhook processed',
        'order_id' => $orderId,
        'status' => $status
    ]);
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("❌ Webhook processing error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Internal error'
    ]);
} -->
