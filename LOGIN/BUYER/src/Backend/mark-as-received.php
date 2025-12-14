<?php
ini_set('display_errors', 1);
ini_set('log_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/API/log_activity.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not authenticated']);
    exit;
}

$buyer_id = $_SESSION['user_id'];
$buyer_username = $_SESSION['username'] ?? 'Unknown';

$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4");

$input = json_decode(file_get_contents('php://input'), true);
if (!isset($input['checkout_id'])) {
    logActivity(
        $buyer_id,
        'buyer',
        $buyer_username,
        'Mark as Received Failed',
        'Checkout ID is required',
        'Checkout Received Validation',
        'error'
    );
    echo json_encode(['success' => false, 'message' => 'Checkout ID is required']);
    exit;
}

$checkout_id = (int)$input['checkout_id'];

/**********************
 STEP 1: Validate Order
 **********************/
$verify = $conn->prepare("
    SELECT c.status AS checkout_status, c.payment_method, d.delivery_status, d.seller_id
    FROM checkout c
    LEFT JOIN deliveries d ON c.checkout_id = d.checkout_id
    WHERE c.checkout_id = ? AND c.buyer_id = ?
");
$verify->bind_param("ii", $checkout_id, $buyer_id);
$verify->execute();
$result = $verify->get_result();

if ($result->num_rows === 0) {
    logActivity(
        $buyer_id,
        'buyer',
        $buyer_username,
        'Mark as Received Failed',
        'Order not found - Checkout ID: ' . $checkout_id,
        'Checkout Status Validation',
        'error'
    );
    echo json_encode(['success' => false, 'message' => 'Order not found']);
    exit;
}

$order = $result->fetch_assoc();
$seller_id = (int)$order['seller_id'];
$checkout_status = strtolower($order['checkout_status']);
$payment_method = strtolower($order['payment_method']);
$delivery_status = strtolower($order['delivery_status']);

/***********************************************
 STEP 2: Apply Business Rules to Determine Update
 ***********************************************/
$update_delivery = "";
$new_delivery_status = "";
$valid_action = false;

// PICKUP PAYMENT METHOD
if (
    in_array($payment_method, ['gcash-pickup', 'cash-pickup']) &&
    $checkout_status === 'completed'
) {
    $new_delivery_status = "Picked Up";
    $valid_action = true;
}

// DELIVERY PAYMENT METHOD
elseif (
    in_array($payment_method, ['gcash-delivery', 'cash-delivery']) &&
    $checkout_status === 'completed' &&
    $delivery_status === 'in transit'
) {
    $new_delivery_status = "Delivered";
    $valid_action = true;
}

// If neither rule applies
if (!$valid_action) {
    logActivity(
        $buyer_id,
        'buyer',
        $buyer_username,
        'Mark as Received Failed',
        'Order cannot be marked as received - Status: ' . $checkout_status . ', Payment: ' . $payment_method,
        'Checkout Status Validation',
        'error'
    );
    echo json_encode([
        'success' => false,
        'message' => 'Order cannot be marked as received based on its current status.',
        'debug' => $order
    ]);
    exit;
}

/************************************
 STEP 3: Update checkout and delivery
 ************************************/
$conn->begin_transaction();

try {
    $update_checkout = $conn->prepare("
        UPDATE checkout SET status = 'Completed-order', updated_at = NOW()
        WHERE checkout_id = ? AND buyer_id = ?
    ");
    $update_checkout->bind_param("ii", $checkout_id, $buyer_id);
    $update_checkout->execute();

    $update_delivery = $conn->prepare("
        UPDATE deliveries SET delivery_status = ?
        WHERE checkout_id = ?
    ");
    $update_delivery->bind_param("si", $new_delivery_status, $checkout_id);
    $update_delivery->execute();

    $conn->commit();

    // Log successful mark as received
    logActivity(
        $buyer_id,
        'buyer',
        $buyer_username,
        'Received Order',
        'Order marked as received - Checkout ID: ' . $checkout_id . ', Delivery Status: ' . $new_delivery_status,
        'Checkout Received',
        'success'
    );

    echo json_encode([
        'success' => true,
        'message' => 'Order successfully marked as received.',
        'checkout_id' => $checkout_id,
        'new_checkout_status' => "Completed-order",
        'new_delivery_status' => $new_delivery_status
    ]);
} catch (Exception $e) {
    $conn->rollback();
    
    logActivity(
        $buyer_id,
        'buyer',
        $buyer_username,
        'Mark as Received Failed',
        'Exception: ' . $e->getMessage() . ', Checkout ID: ' . $checkout_id,
        'Checkout Status Validation',
        'error'
    );
    
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

// ✅ Fetch ordered items (ensure correct seller)
$itemsQuery = $conn->prepare("
                    SELECT 
                        ci.product_id,
                        ci.quantity,
                        i.shoe_price,
                        c.buyer_id
                    FROM checkout_items ci
                    JOIN items i ON ci.product_id = i.shoe_id
                    JOIN checkout c ON ci.checkout_id = c.checkout_id
                    WHERE ci.checkout_id = ? 
                    AND i.seller_id = ?
                ");
$itemsQuery->bind_param("ii", $checkout_id, $seller_id);
$itemsQuery->execute();
$itemsResult = $itemsQuery->get_result();

$total_items = 0;
$total_spent = 0;
$buyer_id = null;

while ($row = $itemsResult->fetch_assoc()) {
    $shoe_id = (int)$row['product_id'];
    $quantity = (int)$row['quantity'];
    $sale_price = (float)$row['shoe_price'];
    $buyer_id = (int)$row['buyer_id'];

    $total_items += $quantity;
    $total_spent += ($quantity * $sale_price);
}
$itemsQuery->close();


if ($buyer_id !== null) {

    // ✅ Loyalty Points Earned
    $earned_points = (int)$total_spent + 10;


    // ✅ Count Completed Orders for Seller
    $countOrders = $conn->prepare("
                        SELECT COUNT(DISTINCT c.checkout_id) AS total_orders
                        FROM checkout c
                        JOIN checkout_items ci ON c.checkout_id = ci.checkout_id
                        JOIN items i ON ci.product_id = i.shoe_id
                        WHERE c.buyer_id = ?
                        AND i.seller_id = ?
                        AND c.status = 'Completed-order'
                    ");
    $countOrders->bind_param("ii", $buyer_id, $seller_id);
    $countOrders->execute();
    $orderCount = (int)$countOrders->get_result()->fetch_assoc()['total_orders'];
    $countOrders->close();


    // ✅ Loyalty Level Function
    function getLoyaltyLevel($points)
    {
        return match (true) {
            $points >= 1500 => 'Platinum',
            $points >= 700 => 'Gold',
            $points >= 300 => 'Silver',
            $points >= 100 => 'Bronze',
            default => 'New',
        };
    }


    // ✅ Update or Insert loyalty data
    $loyalQuery = $conn->prepare("
                        SELECT loyalty_id, points 
                        FROM loyal_customers 
                        WHERE seller_id = ? AND buyer_id = ?
                    ");
    $loyalQuery->bind_param("ii", $seller_id, $buyer_id);
    $loyalQuery->execute();
    $result = $loyalQuery->get_result();

    if ($result->num_rows > 0) {
        // ✅ Update existing
        $data = $result->fetch_assoc();
        $new_points = $data['points'] + $earned_points;
        $loyalty_level = getLoyaltyLevel($new_points);

        $updateLoyal = $conn->prepare("
                            UPDATE loyal_customers
                            SET total_orders = ?,
                                total_items_bought = total_items_bought + ?,
                                total_spent = total_spent + ?,
                                points = ?,
                                loyalty_level = ?,
                                last_purchase_date = NOW()
                            WHERE seller_id = ? AND buyer_id = ?
                        ");
        $updateLoyal->bind_param(
            "iidisii",
            $orderCount,
            $total_items,
            $total_spent,
            $new_points,
            $loyalty_level,
            $seller_id,
            $buyer_id
        );
        $updateLoyal->execute();
        $updateLoyal->close();
    } else {
        // ✅ Insert new loyalty record
        $loyalty_level = getLoyaltyLevel($earned_points);
        $totalOrders = $orderCount + 1;

        $insertLoyal = $conn->prepare("
                            INSERT INTO loyal_customers
                            (seller_id, buyer_id, total_orders, total_items_bought, total_spent, points, first_purchase_date, last_purchase_date, loyalty_level)
                            VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW(), ?)
                        ");
        $insertLoyal->bind_param(
            "iiiidis",
            $seller_id,
            $buyer_id,
            $totalOrders,
            $total_items,
            $total_spent,
            $earned_points,
            $loyalty_level
        );
        $insertLoyal->execute();
        $insertLoyal->close();
    }

    $loyalQuery->close();
}

// ========== CREATE BUYER NOTIFICATION ==========
try {
    $buyerStmt = $conn->prepare("SELECT buyer_id FROM checkout WHERE checkout_id = ?");
    $buyerStmt->bind_param("i", $checkout_id);
    $buyerStmt->execute();
    $buyerResult = $buyerStmt->get_result();
    $buyerData = $buyerResult->fetch_assoc();

    if ($buyerData) {
        $checkBuyerNotif = $conn->prepare("
                    SELECT notif_id FROM buyer_notifications 
                    WHERE buyer_id = ? AND checkout_id = ? AND notif_type = 'order_received'
                ");
        $checkBuyerNotif->bind_param("ii", $buyerData['buyer_id'], $checkout_id);
        $checkBuyerNotif->execute();
        $checkResult = $checkBuyerNotif->get_result();

        if ($checkResult->num_rows == 0) {
            $buyerMessage = "Thank you for your order! We hope you love your purchase. Please take a moment to rate your experience and share your feedback.";
            $insertBuyerNotif = $conn->prepare("
                        INSERT INTO buyer_notifications 
                        (buyer_id, checkout_id, notif_message, notif_type, notif_status, created_at) 
                        VALUES (?, ?, ?, 'order_received', 'unread', NOW())
                    ");
            $insertBuyerNotif->bind_param("iis", $buyerData['buyer_id'], $checkout_id, $buyerMessage);
            $insertBuyerNotif->execute();
        }
    }
} catch (Exception $e) {
    error_log("Buyer notification creation error: " . $e->getMessage());
}


$conn->close();
