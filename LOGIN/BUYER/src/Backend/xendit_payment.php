<?php
// xendit-payment.php
// Handle Xendit payment invoice creation
session_start();
header('Content-Type: application/json');

// Xendit API Configuration
define('XENDIT_API_KEY', 'xnd_development_w8AU4OqqnXeTuL4x6BSAWpiiQHA2qe6N9VIzyaN60BloOZkXtpF4Z5DFQk0P2J');
define('XENDIT_BASE_URL', 'https://api.xendit.co/v2/invoices');
include '../../../../API/log_activity.php';
// Database Configuration
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}

// Handle different actions
$action = $_GET['action'] ?? '';

if ($action === 'get_invoice_status') {
    handleGetInvoiceStatus($pdo);
} elseif ($action === 'create_invoice') {
    handleCreateInvoice($pdo);
} elseif ($action === 'create_invoice_no_order') {
    handleCreateInvoiceNoOrder($pdo);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

// ==========================================
// CREATE INVOICE WITHOUT ORDER (NEW - PAYMENT BEFORE ORDER)
// ==========================================
function handleCreateInvoiceNoOrder($pdo)
{
    // Get POST data
    $input = json_decode(file_get_contents('php://input'), true);

    // Validate required fields
    if (empty($input['amount']) || empty($input['buyer_name']) || empty($input['buyer_email'])) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit;
    }

    // Generate a temporary external ID
    $externalId = 'TEMP-ORDER-' . time() . '-' . rand(1000, 9999);

    // Prepare invoice data for Xendit
    $invoiceData = [
        'external_id' => $externalId,
        'amount' => floatval($input['amount']),
        'payer_email' => $input['buyer_email'],
        'description' => 'Order Payment - Pending Order Creation',
        'invoice_duration' => 86400, // 24 hours expiry
        'currency' => 'PHP',
        'reminder_time' => 1,
        'success_redirect_url' => 'http://localhost:3000/LOGIN/BUYER/src/buyer-dashboard.php',
        'failure_redirect_url' => 'http://localhost:3000/LOGIN/BUYER/src/buyer-dashboard.php',
        'customer' => [
            'given_names' => $input['buyer_name'],
            'email' => $input['buyer_email'],
            'mobile_number' => $input['phone_number'] ?? '+639000000000'
        ],
        'customer_notification_preference' => [
            'invoice_created' => ['email'],
            'invoice_reminder' => ['email'],
            'invoice_paid' => ['email']
        ],
        'items' => []
    ];

    // Add order items to invoice
    if (!empty($input['items'])) {
        foreach ($input['items'] as $item) {
            $invoiceData['items'][] = [
                'name' => $item['product_name'] ?? 'Product',
                'quantity' => intval($item['quantity']),
                'price' => floatval($item['product_price']),
                'category' => 'Footwear'
            ];
        }
    }

    // Initialize cURL
    $ch = curl_init(XENDIT_BASE_URL);

    // Set cURL options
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

    // Execute request
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    // Handle cURL errors
    if ($curlError) {
        echo json_encode([
            'success' => false,
            'message' => 'Connection error: ' . $curlError
        ]);
        exit;
    }

    // Parse Xendit response
    $xenditResponse = json_decode($response, true);

    // Check if invoice was created successfully
    if ($httpCode >= 200 && $httpCode < 300 && !empty($xenditResponse['invoice_url'])) {

        // ✅ Save invoice to payment_transactions table (WITHOUT order_id yet)
        try {
            // Convert ISO 8601 datetime to MySQL format
            $expiryDate = null;
            if (!empty($xenditResponse['expiry_date'])) {
                $dateTime = new DateTime($xenditResponse['expiry_date']);
                $expiryDate = $dateTime->format('Y-m-d H:i:s');
            }

            $paymentStmt = $pdo->prepare("
                INSERT INTO payment_transactions 
                (order_id, xendit_invoice_id, invoice_url, amount, expiry_date, status, created_at) 
                VALUES (NULL, ?, ?, ?, ?, 'PENDING', NOW())
            ");

            $paymentStmt->execute([
                $xenditResponse['id'],
                $xenditResponse['invoice_url'],
                $xenditResponse['amount'],
                $expiryDate
            ]);

            $transactionId = $pdo->lastInsertId();

            error_log("✅ Invoice created without order - Transaction ID: " . $transactionId . " - Invoice ID: " . $xenditResponse['id']);
        } catch (PDOException $e) {
            error_log("❌ Failed to save payment_transactions record: " . $e->getMessage());
            // Continue anyway - we can still process payment
        }

        echo json_encode([
            'success' => true,
            'invoice_url' => $xenditResponse['invoice_url'],
            'invoice_id' => $xenditResponse['id'],
            'external_id' => $xenditResponse['external_id'],
            'expiry_date' => $xenditResponse['expiry_date']
        ]);
    } else {
        $errorMessage = $xenditResponse['message'] ?? 'Failed to create payment invoice';

        echo json_encode([
            'success' => false,
            'message' => $errorMessage,
            'error_code' => $xenditResponse['error_code'] ?? null
        ]);
    }
}

// ==========================================
// CREATE INVOICE HANDLER (LEGACY - ORDER BEFORE PAYMENT)
// ==========================================
function handleCreateInvoice($pdo)
{
    // Get POST data
    $input = json_decode(file_get_contents('php://input'), true);

    // Validate required fields
    $required_fields = ['order_id', 'amount', 'buyer_name', 'buyer_email', 'phone_number'];
    foreach ($required_fields as $field) {
        if (empty($input[$field])) {
            echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
            exit;
        }
    }

    $checkoutId = $input['order_id'];

    // Verify checkout exists in database
    try {
        $stmt = $pdo->prepare("SELECT checkout_id, total FROM checkout WHERE checkout_id = ?");
        $stmt->execute([$checkoutId]);
        $checkout = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$checkout) {
            echo json_encode(['success' => false, 'message' => 'Checkout order not found']);
            exit;
        }

        // Create or update gcash_payment record with Pending status
        $gcashCheckStmt = $pdo->prepare("SELECT checkout_id FROM gcash_payment WHERE checkout_id = ?");
        $gcashCheckStmt->execute([$checkoutId]);

        if (!$gcashCheckStmt->fetch()) {
            // Insert new gcash_payment record with PENDING status
            $gcashStmt = $pdo->prepare("
                INSERT INTO gcash_payment (checkout_id, payment_status, created_at) 
                VALUES (?, 'Pending', NOW())
            ");
            $gcashStmt->execute([$checkoutId]);
        } else {
            // Update existing record to PENDING
            $gcashUpdateStmt = $pdo->prepare("
                UPDATE gcash_payment 
                SET payment_status = 'Pending', created_at = NOW() 
                WHERE checkout_id = ?
            ");
            $gcashUpdateStmt->execute([$checkoutId]);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }

    // Prepare invoice data for Xendit
    $invoiceData = [
        'external_id' => 'ORDER-' . $checkoutId . '-' . time(),
        'amount' => floatval($input['amount']),
        'payer_email' => $input['buyer_email'],
        'description' => 'Order Payment - Checkout #' . $checkoutId,
        'invoice_duration' => 86400, // 24 hours expiry
        'currency' => 'PHP',
        'reminder_time' => 1,
        'payment_methods' => ['GCASH'],
        'success_redirect_url' => 'http://localhost:3000/LOGIN/BUYER/src/Backend/paymentSuccess.php?checkout_id=' . $checkoutId,
        'failure_redirect_url' => 'http://localhost:3000/LOGIN/BUYER/src/Backend/paymentFailed.php?checkout_id=' . $checkoutId,
        'customer' => [
            'given_names' => $input['buyer_name'],
            'email' => $input['buyer_email'],
            'mobile_number' => $input['phone_number']
        ],
        'customer_notification_preference' => [
            'invoice_created' => ['email', 'sms'],
            'invoice_reminder' => ['email', 'sms'],
            'invoice_paid' => ['email', 'sms']
        ],
        'items' => []
    ];

    // Add order items to invoice
    if (!empty($input['items'])) {
        foreach ($input['items'] as $item) {
            $invoiceData['items'][] = [
                'name' => $item['product_name'] ?? 'Product',
                'quantity' => intval($item['quantity']),
                'price' => floatval($item['product_price']),
                'category' => 'Footwear'
            ];
        }
    }

    // Initialize cURL
    $ch = curl_init(XENDIT_BASE_URL);

    // Set cURL options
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

    // Execute request
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    // Handle cURL errors
    if ($curlError) {
        echo json_encode([
            'success' => false,
            'message' => 'Connection error: ' . $curlError
        ]);
        exit;
    }

    // Parse Xendit response
    $xenditResponse = json_decode($response, true);

    // Check if invoice was created successfully
    if ($httpCode >= 200 && $httpCode < 300 && !empty($xenditResponse['invoice_url'])) {
        // Save to payment_transactions table
        try {
            // Convert ISO 8601 datetime to MySQL format
            $expiryDate = null;
            if (!empty($xenditResponse['expiry_date'])) {
                $dateTime = new DateTime($xenditResponse['expiry_date']);
                $expiryDate = $dateTime->format('Y-m-d H:i:s');
            }

            $paymentStmt = $pdo->prepare("
                INSERT INTO payment_transactions 
                (order_id, xendit_invoice_id, invoice_url, amount, expiry_date, status, created_at) 
                VALUES (?, ?, ?, ?, ?, 'PENDING', NOW())
            ");

            $paymentStmt->execute([
                (string)$checkoutId,
                $xenditResponse['id'],
                $xenditResponse['invoice_url'],
                $xenditResponse['amount'],
                $expiryDate
            ]);
        } catch (PDOException $e) {
            error_log("Failed to save payment_transactions record: " . $e->getMessage());
        }

        echo json_encode([
            'success' => true,
            'checkout_id' => $checkoutId,
            'invoice_url' => $xenditResponse['invoice_url'],
            'invoice_id' => $xenditResponse['id'],
            'external_id' => $xenditResponse['external_id'],
            'expiry_date' => $xenditResponse['expiry_date']
        ]);
    } else {
        $errorMessage = $xenditResponse['message'] ?? 'Failed to create payment invoice';

        echo json_encode([
            'success' => false,
            'message' => $errorMessage,
            'error_code' => $xenditResponse['error_code'] ?? null,
            'xendit_response' => $xenditResponse
        ]);
    }
}

// ==========================================
// GET INVOICE STATUS HANDLER
// ==========================================
function handleGetInvoiceStatus($pdo)
{
    $invoiceId = $_GET['invoice_id'] ?? '';

    if (empty($invoiceId)) {
        echo json_encode(['success' => false, 'message' => 'Invoice ID is required']);
        exit;
    }

    // Initialize cURL
    $ch = curl_init(XENDIT_BASE_URL . '/' . $invoiceId);

    // Set cURL options
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Basic ' . base64_encode(XENDIT_API_KEY . ':')
        ],
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_TIMEOUT => 30
    ]);

    // Execute request
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    // Handle cURL errors
    if ($curlError) {
        echo json_encode([
            'success' => false,
            'message' => 'Connection error: ' . $curlError
        ]);
        exit;
    }

    // Parse Xendit response
    $xenditResponse = json_decode($response, true);

    if ($httpCode >= 200 && $httpCode < 300) {
        $status = $xenditResponse['status'];

        // Update payment_transactions table with current status
        try {
            $stmt = $pdo->prepare("
                UPDATE payment_transactions 
                SET status = ?, updated_at = NOW()
                WHERE xendit_invoice_id = ?
            ");
            $stmt->execute([$status, $invoiceId]);

            // Get the order_id associated with this invoice (if it exists)
            $orderStmt = $pdo->prepare("
                SELECT order_id FROM payment_transactions WHERE xendit_invoice_id = ?
            ");
            $orderStmt->execute([$invoiceId]);
            $orderData = $orderStmt->fetch(PDO::FETCH_ASSOC);

            // Update gcash_payment table based on payment status
            if ($orderData && $orderData['order_id']) {
                $checkoutId = $orderData['order_id'];

                // Map Xendit status to gcash_payment status
                $gcashStatus = 'Pending';
                if ($status === 'PAID') {
                    $gcashStatus = 'Paid';
                } elseif ($status === 'EXPIRED') {
                    $gcashStatus = 'Cancelled';
                } elseif ($status === 'CANCELLED') {
                    $gcashStatus = 'Cancelled';
                }

                // Update or insert gcash_payment record
                $gcashCheckStmt = $pdo->prepare("SELECT checkout_id FROM gcash_payment WHERE checkout_id = ?");
                $gcashCheckStmt->execute([$checkoutId]);

                if ($gcashCheckStmt->fetch()) {
                    // Update existing record
                    $gcashUpdateStmt = $pdo->prepare("
                        UPDATE gcash_payment 
                        SET payment_status = ?, updated_at = NOW() 
                        WHERE checkout_id = ?
                    ");
                    $gcashUpdateStmt->execute([$gcashStatus, $checkoutId]);
                    error_log("✅ Updated gcash_payment for checkout_id: $checkoutId to status: $gcashStatus");
                } else {
                    // Insert new record
                    $gcashInsertStmt = $pdo->prepare("
                        INSERT INTO gcash_payment (checkout_id, payment_status, created_at) 
                        VALUES (?, ?, NOW())
                    ");
                    $gcashInsertStmt->execute([$checkoutId, $gcashStatus]);
                    error_log("✅ Created gcash_payment for checkout_id: $checkoutId with status: $gcashStatus");
                }
            }
        } catch (PDOException $e) {
            error_log("❌ Failed to update payment status: " . $e->getMessage());
        }

        logActivity(
            $orderData['order_id'] ?? null,
            'buyer',
            $_SESSION['username'] ?? 'Unknown',
            'Payment Status Check',
            'Checked payment status for Invoice ID: ' . $invoiceId . ' - Status: ' . $status,
            'Payment Status Check',
            'success'
            );

        echo json_encode([
            'success' => true,
            'status' => $status,
            'amount' => $xenditResponse['amount'],
            'paid_at' => $xenditResponse['paid_at'] ?? null
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to retrieve invoice status',
            'error_code' => $xenditResponse['error_code'] ?? null
        ]);
    }
}
