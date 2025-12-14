<?php
// TEMPORARILY enable errors to see what's wrong
ini_set('display_errors', 1);
ini_set('log_errors', 1);
error_reporting(E_ALL);

session_start();
header("Content-Type: application/json");
require_once $_SERVER['DOCUMENT_ROOT'] . '/API/log_activity.php';
// Database connection
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        throw new Exception("Database connection failed: " . $conn->connect_error);
    }
    
    // Authentication check
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(["success" => false, "message" => "Unauthorized"]);
        exit;
    }
    
    $buyer_id = intval($_SESSION['user_id']);
    
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';
    
    // Validate action
    if (empty($action)) {
        echo json_encode(["success" => false, "message" => "No action specified"]);
        exit;
    }
    
    // ============================================
    // ACTION: CREATE XENDIT INVOICE FOR PAY LATER
    // ============================================
    if ($action === 'create_paylater_invoice') {
        $checkout_id = intval($input['checkout_id'] ?? 0);
        
        if (!$checkout_id) {
            echo json_encode(["success" => false, "message" => "Invalid checkout ID"]);
            exit;
        }
        
        // Fetch order details
        $orderSql = "
            SELECT 
                ct.checkout_id,
                ct.buyer_id,
                ct.total,
                ct.payment_method,
                CONCAT(b.buyer_firstname, ' ', b.buyer_lastname) AS buyer_name,
                b.buyer_email,
                b.buyer_contactnumber,
                cu.usage_id,
                cu.due_date,
                cu.status AS payment_status
            FROM checkout ct
            JOIN buyer b ON ct.buyer_id = b.BUYER_ID
            LEFT JOIN coupon_usage cu ON cu.order_id = ct.checkout_id
            WHERE ct.checkout_id = ? AND ct.buyer_id = ?
            LIMIT 1
        ";
        
        $stmt = $conn->prepare($orderSql);
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $stmt->bind_param("ii", $checkout_id, $buyer_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $order = $result->fetch_assoc();
        $stmt->close();
        
        if (!$order) {
            echo json_encode(["success" => false, "message" => "Order not found"]);
            exit;
        }
        
        // Check if already paid
        if ($order['payment_status'] === 'paid') {
            echo json_encode(["success" => false, "message" => "This order has already been paid"]);
            exit;
        }
        
        // Prepare Xendit API request
        $xenditApiKey = "xnd_development_w8AU4OqqnXeTuL4x6BSAWpiiQHA2qe6N9VIzyaN60BloOZkXtpF4Z5DFQk0P2J";
        $externalId = "PAYLATER-{$checkout_id}-" . time();
        $amount = floatval($order['total']);
        
        $invoiceData = [
            'external_id' => $externalId,
            'amount' => $amount,
            'payer_email' => $order['buyer_email'] ?: 'buyer@example.com',
            'description' => "Pay Later Payment for Order #{$checkout_id}",
            'invoice_duration' => 86400,
            'success_redirect_url' => 'http://localhost:3000/LOGIN/BUYER/src/Backend/payment-success.php?checkout_id=' . $checkout_id,
            'failure_redirect_url' => 'http://localhost:3000/LOGIN/BUYER/src/Backend/payment-failed.php?checkout_id=' . $checkout_id,
            'payment_methods' => ['GCASH'],
            'customer' => [
                'given_names' => $order['buyer_name'],
                'email' => $order['buyer_email'],
                'mobile_number' => $order['buyer_contactnumber']
            ]
        ];
        
        // Call Xendit API
        $ch = curl_init('https://api.xendit.co/v2/invoices');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($invoiceData));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode($xenditApiKey . ':')
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        if ($curlError) {
            throw new Exception("cURL Error: " . $curlError);
        }
        
        if ($httpCode !== 200 && $httpCode !== 201) {
            error_log("Xendit API Error (HTTP {$httpCode}): " . $response);
            echo json_encode([
                "success" => false, 
                "message" => "Failed to create payment invoice",
                "debug" => json_decode($response, true)
            ]);
            exit;
        }
        
        $xenditResponse = json_decode($response, true);
        
        // Store invoice details in database
        $invoiceId = $xenditResponse['id'];
        $invoiceUrl = $xenditResponse['invoice_url'];
        
        // Check if xendit_invoices table exists
        $tableCheck = $conn->query("SHOW TABLES LIKE 'xendit_invoices'");
        if ($tableCheck->num_rows === 0) {
            throw new Exception("Table 'xendit_invoices' does not exist. Please create it first.");
        }
        
        $insertSql = "
            INSERT INTO xendit_invoices 
            (external_id, invoice_id, checkout_id, buyer_id, amount, invoice_url, status, created_at)
            VALUES (?, ?, ?, ?, ?, ?, 'PENDING', NOW())
        ";
        
        $stmt = $conn->prepare($insertSql);
        if (!$stmt) {
            throw new Exception("Prepare insert failed: " . $conn->error);
        }
        
        $stmt->bind_param("ssiids", $externalId, $invoiceId, $checkout_id, $buyer_id, $amount, $invoiceUrl);
        
        if (!$stmt->execute()) {
            throw new Exception("Execute insert failed: " . $stmt->error . " | SQL: " . $insertSql);
        }
        
        $stmt->close();
        
        echo json_encode([
            "success" => true,
            "invoice_id" => $invoiceId,
            "invoice_url" => $invoiceUrl,
            "external_id" => $externalId,
            "amount" => $amount
        ]);
        exit;
    }
    
    // ============================================
    // ACTION: VERIFY PAYMENT STATUS
    // ============================================
    if ($action === 'verify_payment') {
        $checkout_id = intval($input['checkout_id'] ?? 0);
        
        if (!$checkout_id) {
            echo json_encode(["success" => false, "message" => "Invalid checkout ID"]);
            exit;
        }
        
        // Check if xendit_invoices table exists
        $tableCheck = $conn->query("SHOW TABLES LIKE 'xendit_invoices'");
        if ($tableCheck->num_rows === 0) {
            echo json_encode(["success" => false, "message" => "xendit_invoices table does not exist"]);
            exit;
        }
        
        // Get invoice from database
        $sql = "SELECT invoice_id, status FROM xendit_invoices WHERE checkout_id = ? ORDER BY created_at DESC LIMIT 1";
        $stmt = $conn->prepare($sql);
        
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $stmt->bind_param("i", $checkout_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $invoice = $result->fetch_assoc();
        $stmt->close();
        
        if (!$invoice) {
            echo json_encode(["success" => false, "message" => "Invoice not found"]);
            exit;
        }
        
        // Check Xendit for latest status
        $xenditApiKey = "xnd_development_w8AU4OqqnXeTuL4x6BSAWpiiQHA2qe6N9VIzyaN60BloOZkXtpF4Z5DFQk0P2J";
        
        $ch = curl_init('https://api.xendit.co/v2/invoices/' . $invoice['invoice_id']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Basic ' . base64_encode($xenditApiKey . ':')
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        if ($curlError) {
            throw new Exception("cURL Error: " . $curlError);
        }
        
        if ($httpCode !== 200) {
            echo json_encode([
                "success" => false, 
                "message" => "Failed to verify payment",
                "http_code" => $httpCode
            ]);
            exit;
        }
        
        $xenditData = json_decode($response, true);
        $status = $xenditData['status'];
        
        error_log("Verify Payment - Checkout ID: {$checkout_id}, Status: {$status}, Invoice ID: " . $invoice['invoice_id']);
        
        // Update database
        $updateSql = "UPDATE xendit_invoices SET status = ?, updated_at = NOW() WHERE invoice_id = ?";
        $stmt = $conn->prepare($updateSql);
        
        if (!$stmt) {
            throw new Exception("Prepare update failed: " . $conn->error);
        }
        
        $stmt->bind_param("ss", $status, $invoice['invoice_id']);
        $stmt->execute();
        $stmt->close();
        
        // If paid, update coupon_usage status to 'paid'
        if ($status === 'PAID') {
            // Check if coupon_usage record exists first
            $checkUsageSql = "SELECT usage_id, status FROM coupon_usage WHERE order_id = ? LIMIT 1";
            $checkStmt = $conn->prepare($checkUsageSql);
            
            if ($checkStmt) {
                $checkStmt->bind_param("i", $checkout_id);
                $checkStmt->execute();
                $checkResult = $checkStmt->get_result();
                $usageExists = $checkResult->fetch_assoc();
                $checkStmt->close();
                
                if ($usageExists) {
                    // Only update if currently 'unpaid'
                    if ($usageExists['status'] === 'unpaid') {
                        $updateUsageSql = "UPDATE coupon_usage SET status = 'paid', paid_at = NOW() WHERE order_id = ?";
                        $stmt = $conn->prepare($updateUsageSql);
                        
                        if ($stmt) {
                            $stmt->bind_param("i", $checkout_id);
                            if (!$stmt->execute()) {
                                error_log("Failed to update coupon_usage: " . $stmt->error);
                            } else {
                                error_log("Successfully updated coupon_usage for checkout_id: {$checkout_id}");
                            }
                            $stmt->close();
                        }

                        logActivity(
                            $buyer_id,
                            'buyer',
                            $_SESSION['username'] ?? 'Unknown',
                            'Process Paylater Payment',
                            'Paylater Payment verifying for checkout ID: ' . $checkout_id,
                            'Payment Verification',
                            'success'
                        );
                    } else {
                        error_log("coupon_usage already has status: " . $usageExists['status']);
                    }
                } else {
                    error_log("No coupon_usage record found for checkout_id: {$checkout_id}");
                }
            }
        }
        
        echo json_encode([
            "success" => true,
            "status" => $status,
            "is_paid" => $status === 'PAID'
        ]);
        exit;
    }
    
    // ============================================
    // XENDIT WEBHOOK HANDLER
    // ============================================
    if ($action === 'webhook') {
        $rawPayload = file_get_contents('php://input');
        $payload = json_decode($rawPayload, true);
        
        error_log("Xendit Webhook: " . $rawPayload);
        
        $invoiceId = $payload['id'] ?? '';
        $status = $payload['status'] ?? '';
        $externalId = $payload['external_id'] ?? '';
        
        if (!$invoiceId) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid webhook payload"]);
            exit;
        }
        
        // Update invoice status
        $updateSql = "UPDATE xendit_invoices SET status = ?, updated_at = NOW() WHERE invoice_id = ?";
        $stmt = $conn->prepare($updateSql);
        
        if ($stmt) {
            $stmt->bind_param("ss", $status, $invoiceId);
            $stmt->execute();
            $stmt->close();
        }
        
        // // If paid, update coupon_usage to 'paid'
        // if ($status === 'PAID' || $status === 'SETTLED') {
        //     if (preg_match('/PAYLATER-(\d+)-/', $externalId, $matches)) {
        //         $checkout_id = intval($matches[1]);
                
        //         // Check if coupon_usage record exists first
        //         $checkUsageSql = "SELECT usage_id, status FROM coupon_usage WHERE order_id = ? LIMIT 1";
        //         $checkStmt = $conn->prepare($checkUsageSql);
                
        //         if ($checkStmt) {
        //             $checkStmt->bind_param("i", $checkout_id);
        //             $checkStmt->execute();
        //             $checkResult = $checkStmt->get_result();
        //             $usageExists = $checkResult->fetch_assoc();
        //             $checkStmt->close();
                    
        //             if ($usageExists) {
        //                 // Only update if currently 'unpaid'
        //                 if ($usageExists['status'] === 'unpaid') {
        //                     $updateUsageSql = "UPDATE coupon_usage SET status = 'paid', paid_at = NOW() WHERE order_id = ?";
        //                     $stmt = $conn->prepare($updateUsageSql);
                            
        //                     if ($stmt) {
        //                         $stmt->bind_param("i", $checkout_id);
        //                         if (!$stmt->execute()) {
        //                             error_log("Webhook: Failed to update coupon_usage: " . $stmt->error);
        //                         } else {
        //                             error_log("Webhook: Successfully updated coupon_usage for checkout_id: {$checkout_id}");
        //                         }
        //                         $stmt->close();
        //                     }
        //                 } else {
        //                     error_log("Webhook: coupon_usage already has status: " . $usageExists['status']);
        //                 }
        //             } else {
        //                 error_log("Webhook: No coupon_usage record found for checkout_id: {$checkout_id}");
        //             }
        //         }
        //     }
        // }
        
        http_response_code(200);
        echo json_encode(["success" => true]);
        exit;
    }
    
    echo json_encode(["success" => false, "message" => "Invalid action"]);
    
} catch (Exception $e) {
    error_log("PayLater Error: " . $e->getMessage());
    echo json_encode([
        "success" => false, 
        "message" => $e->getMessage(),
        "trace" => $e->getTraceAsString()
    ]);
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>