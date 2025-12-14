<?php
// create-new-invoice.php
// Creates a new Xendit invoice for expired payment

header('Content-Type: application/json');
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/API/log_activity.php';
// Xendit API Configuration
define('XENDIT_API_KEY', 'xnd_development_w8AU4OqqnXeTuL4x6BSAWpiiQHA2qe6N9VIzyaN60BloOZkXtpF4Z5DFQk0P2J');
define('XENDIT_BASE_URL', 'https://api.xendit.co/v2/invoices');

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

// Fetch order details
try {
    $stmt = $pdo->prepare("
        SELECT 
            c.*,
            b.BUYER_FIRSTNAME,
            b.BUYER_LASTNAME,
            b.BUYER_EMAIL,
            b.BUYER_CONTACTNUMBER,
            GROUP_CONCAT(DISTINCT COALESCE(i.shoe_name, ci.product_name) SEPARATOR ', ') AS product_names
        FROM checkout c
        LEFT JOIN buyer b ON c.buyer_id = b.BUYER_ID
        LEFT JOIN checkout_items ci ON c.checkout_id = ci.checkout_id
        LEFT JOIN items i ON ci.product_id = i.shoe_id
        WHERE c.checkout_id = ?
        GROUP BY c.checkout_id
    ");
    $stmt->execute([$checkoutId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        echo json_encode(['success' => false, 'message' => 'Order not found']);
        exit;
    }

    // Check if order is eligible for new invoice
    if ($order['status'] === 'Cancelled') {
        echo json_encode(['success' => false, 'message' => 'Cannot create invoice for cancelled order']);
        exit;
    }

    // Get order items for invoice
    $itemsStmt = $pdo->prepare("
        SELECT 
            ci.product_name,
            ci.quantity,
            ci.product_price
        FROM checkout_items ci
        WHERE ci.checkout_id = ?
    ");
    $itemsStmt->execute([$checkoutId]);
    $orderItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

    // Format phone number
    $phoneNumber = $order['BUYER_CONTACTNUMBER'] ?? $order['phone_number'] ?? '';
    if ($phoneNumber && substr($phoneNumber, 0, 2) === '09') {
        $phoneNumber = '+63' . substr($phoneNumber, 1);
    } elseif ($phoneNumber && substr($phoneNumber, 0, 1) !== '+') {
        $phoneNumber = '+63' . $phoneNumber;
    }
    if (!$phoneNumber) {
        $phoneNumber = '+639000000000';
    }

    // Prepare invoice data
    $invoiceData = [
        'external_id' => 'RETRY-ORDER-' . $checkoutId . '-' . time(),
        'amount' => floatval($order['total']),
        'payer_email' => $order['BUYER_EMAIL'],
        'description' => 'Retry Payment - Order #' . $checkoutId,
        'invoice_duration' => 86400, // 24 hours
        'currency' => 'PHP',
        'reminder_time' => 1,
        'payment_methods' => ['GCASH'],
        'success_redirect_url' => 'http://localhost:3000/LOGIN/BUYER/src/buyer-dashboard.php',
        'failure_redirect_url' => 'http://localhost:3000/LOGIN/BUYER/src/buyer-dashboard.php',
        'customer' => [
            'given_names' => $order['BUYER_FIRSTNAME'] . ' ' . $order['BUYER_LASTNAME'],
            'email' => $order['BUYER_EMAIL'],
            'mobile_number' => $phoneNumber
        ],
        'customer_notification_preference' => [
            'invoice_created' => ['email'],
            'invoice_reminder' => ['email'],
            'invoice_paid' => ['email']
        ],
        'items' => []
    ];

    // Add items
    foreach ($orderItems as $item) {
        $invoiceData['items'][] = [
            'name' => $item['product_name'],
            'quantity' => intval($item['quantity']),
            'price' => floatval($item['product_price']),
            'category' => 'Footwear'
        ];
    }

    // Create Xendit invoice
    $ch = curl_init(XENDIT_BASE_URL);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($invoiceData),
        CURLOPT_HTTPHEADER => [
            'Authorization: Basic ' . base64_encode(XENDIT_API_KEY . ':'),
            'Content-Type: application/json'
        ],
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_TIMEOUT => 30
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        echo json_encode(['success' => false, 'message' => 'Connection error: ' . $curlError]);
        exit;
    }

    $xenditResponse = json_decode($response, true);

    if ($httpCode >= 200 && $httpCode < 300 && !empty($xenditResponse['invoice_url'])) {
        // Update existing payment_transactions or create new one
        try {
            // Convert expiry date
            $expiryDate = null;
            if (!empty($xenditResponse['expiry_date'])) {
                $dateTime = new DateTime($xenditResponse['expiry_date']);
                $expiryDate = $dateTime->format('Y-m-d H:i:s');
            }

            // Check if payment transaction exists
            $checkStmt = $pdo->prepare("SELECT payment_id FROM payment_transactions WHERE order_id = ?");
            $checkStmt->execute([$checkoutId]);

            if ($checkStmt->fetch()) {
                // ✅ FIX: Update existing with PENDING status
                $updateStmt = $pdo->prepare("
                    UPDATE payment_transactions 
                    SET xendit_invoice_id = ?, 
                        invoice_url = ?, 
                        amount = ?, 
                        expiry_date = ?, 
                        status = 'PENDING',
                        updated_at = NOW()
                    WHERE order_id = ?
                ");
                $updateStmt->execute([
                    $xenditResponse['id'],
                    $xenditResponse['invoice_url'],
                    $xenditResponse['amount'],
                    $expiryDate,
                    $checkoutId
                ]);

                error_log("✅ Updated payment transaction for order: $checkoutId - Status: PENDING");
            } else {
                // ✅ FIX: Create new with PENDING status
                $insertStmt = $pdo->prepare("
                    INSERT INTO payment_transactions 
                    (order_id, xendit_invoice_id, invoice_url, amount, expiry_date, status, created_at) 
                    VALUES (?, ?, ?, ?, ?, 'PENDING', NOW())
                ");
                $insertStmt->execute([
                    $checkoutId,
                    $xenditResponse['id'],
                    $xenditResponse['invoice_url'],
                    $xenditResponse['amount'],
                    $expiryDate
                ]);

                error_log("✅ Created new payment transaction for order: $checkoutId - Status: PENDING");
            }
        } catch (PDOException $e) {
            error_log("❌ Failed to save payment transaction: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
            exit;
        }


        logActivity(
            $order['buyer_id'] ?? null,
            'buyer',
            $_SESSION['username'] ?? 'Unknown',
            'Create Payment Invoice',
            'Created new invoice for Order #' . $checkoutId . ' - Amount: ₱' . $xenditResponse['amount'],
            'Payment Invoice Creation',
            'success'
        );

        echo json_encode([
            'success' => true,
            'invoice_url' => $xenditResponse['invoice_url'],
            'invoice_id' => $xenditResponse['id'],
            'expiry_date' => $xenditResponse['expiry_date'],
            'checkout_id' => $checkoutId
        ]);
    } else {
        $errorMessage = $xenditResponse['message'] ?? 'Failed to create invoice';
        error_log("❌ Xendit API Error: " . json_encode($xenditResponse));
        echo json_encode(['success' => false, 'message' => $errorMessage]);
    }
} catch (Exception $e) {
    error_log("❌ Error creating new invoice: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
