<?php
session_start();
include_once '../../API/log_activity.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php");
    exit;
}

// Log page access
logActivity(
    $_SESSION['user_id'],
    'seller',
    $_SESSION['username'] ?? 'Unknown',
    'Page Access',
    'Accessed orders page',
    'Orders Page',
    'success'
);

ini_set('display_errors', 1);
error_reporting(E_ALL);

$seller_Id = $_SESSION["user_id"];

//image handling function
function getFirstProductImage($imageJson)
{
    if (empty($imageJson) || $imageJson === 'null') {
        return './images/placeholder.jpg';
    }
    $images = json_decode($imageJson, true);
    if (is_array($images) && !empty($images)) {
        $firstImage = $images[0];

        if (strpos($firstImage, 'uploads/items/') === 0) {
            $filename = basename($firstImage);
            return './uploads/items/' . $filename;
        }
        $filename = basename($firstImage);
        return './uploads/items/' . $filename;
    }
    return './images/placeholder.jpg';
}

// Database connection
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Fetch seller profile data for header
$profileStmt = $conn->prepare("SELECT seller_username, seller_profileImage FROM seller WHERE seller_id = ?");
$profileStmt->execute([$seller_Id]);
$sellerProfile = $profileStmt->fetch(PDO::FETCH_ASSOC);

// GET UNREAD NOTIFICATION COUNT
$unreadStmt = $conn->prepare("SELECT COUNT(*) as unread_count FROM notifications WHERE seller_id = ? AND notif_status = 'unread'");
$unreadStmt->execute([$seller_Id]);
$unreadCount = $unreadStmt->fetch(PDO::FETCH_ASSOC)['unread_count'];

$unreadStmt = $conn->prepare("SELECT COUNT(m.message_id) AS unread_messages
			FROM chats c
			LEFT JOIN messages m ON c.chat_id = m.chat_id
			WHERE c.seller_id = ?
			  AND m.sender_type = 'buyer'
			  AND m.status = 'Pending'");
$unreadStmt->execute([$seller_Id]);
$unreadMessages = $unreadStmt->fetch(PDO::FETCH_ASSOC)['unread_messages'];

// Fix profile image path
$profileImage = 'images/profile.jpg'; // default
if ($sellerProfile && !empty($sellerProfile['seller_profileImage'])) {
    $profileImage = $sellerProfile['seller_profileImage'];
    if (strpos($profileImage, 'uploads/') === 0) {
        $profileImage = '../' . $profileImage;
    }
}

// AUTO-CHECK FOR NEW PENDING ORDERS AND CREATE NOTIFICATIONS
// try {
//     // Get all pending orders for this seller
//     $checkOrdersStmt = $conn->prepare("
//         SELECT DISTINCT c.checkout_id, c.created_at, c.buyer_id,
//                COUNT(ci.checkout_id) as item_count,
//                GROUP_CONCAT(DISTINCT COALESCE(i.shoe_name, ci.product_name) SEPARATOR ', ') as product_names
//         FROM checkout c
//         LEFT JOIN checkout_items ci ON c.checkout_id = ci.checkout_id
//         LEFT JOIN items i ON ci.product_id = i.shoe_id
//         WHERE c.status = 'Pending' AND i.seller_id = ?
//         GROUP BY c.checkout_id
//         ORDER BY c.created_at DESC
//     ");
//     $checkOrdersStmt->execute([$seller_Id]);
//     $pendingOrdersCheck = $checkOrdersStmt->fetchAll(PDO::FETCH_ASSOC);

//     foreach ($pendingOrdersCheck as $order) {
//         $notif_type = 'new_order';
//         $item_text = $order['item_count'] > 1
//             ? "{$order['item_count']} items"
//             : substr($order['product_names'], 0, 30) . (strlen($order['product_names']) > 30 ? '...' : '');

//         $notif_message = "NEW ORDER: {$item_text} is waiting for your review. Please accept or decline.";

//         // Check checkout_id to avoid duplicates
//         $checkNotifStmt = $conn->prepare("
//             SELECT notif_id 
//             FROM notifications 
//             WHERE seller_id = ? 
//             AND checkout_id = ?
//             AND notif_type = ?
//         ");
//         $checkNotifStmt->execute([$seller_Id, $order['checkout_id'], $notif_type]);

//         // Only create notification if none exists for this order
//         if ($checkNotifStmt->rowCount() == 0) {
//             $insertNotifStmt = $conn->prepare("
//                 INSERT INTO notifications 
//                 (seller_id, shoe_id, notif_message, notif_type, notif_status, created_at) 
//                 VALUES (?, NULL, ?, ?, 'unread', NOW())
//             ");
//             $insertNotifStmt->execute([
//                 $seller_Id,
//                 $notif_message,
//                 $notif_type
//             ]);
//         }
//     }
// } catch (Exception $e) {
//     // Silent fail - don't interrupt page load
//     error_log("Order notification check error: " . $e->getMessage());
// }

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    $checkout_id = $_POST['checkout_id'] ?? '';
    $action = $_POST['action'];

    try {
        switch ($action) {
            case 'accept':
                // Start transaction for atomic operation
                $conn->beginTransaction();

                try {
                    // ✅ CHECK PAYMENT STATUS AND PAY LATER COUPON
                    $paymentCheckStmt = $conn->prepare("
                    SELECT 
                        c.checkout_id,
                        c.payment_method,
                        xi.status AS paylater_status,
                        UPPER(COALESCE(gp.payment_status, 'Pending')) AS gcash_status,
                        UPPER(COALESCE(pt.status, 'PENDING')) AS xendit_status,
                        pt.paid_at,
                        gp.updated_at AS gcash_updated_at,

                        -- Check if any applied coupon is Pay Later
                        (
                            SELECT COUNT(*) 
                            FROM coupon_usage cu
                            INNER JOIN coupons co ON cu.coupon_id = co.coupon_id
                            WHERE cu.order_id = c.checkout_id
                            AND co.coupon_type = 'pay_later'
                        ) AS has_pay_later

                    FROM checkout c
                    LEFT JOIN gcash_payment gp ON c.checkout_id = gp.checkout_id
                    LEFT JOIN payment_transactions pt ON pt.order_id = c.checkout_id
                    LEFT JOIN xendit_invoices xi ON xi.checkout_id = c.checkout_id
                    WHERE c.checkout_id = ?
                    ");
                    $paymentCheckStmt->execute([$checkout_id]);
                    $paymentInfo = $paymentCheckStmt->fetch(PDO::FETCH_ASSOC);

                    if (!$paymentInfo) {
                        throw new Exception("Order not found");
                    }

                    // ✅ Extract payment information
                    $paymentMethod = strtolower($paymentInfo['payment_method']);
                    $hasPayLater = ($paymentInfo['has_pay_later'] > 0);
                    $paylaterStatus = strtolower(trim($paymentInfo['paylater_status'] ?? ''));
                    $isPayLaterPaid = in_array($paylaterStatus, ['paid', 'paylater-paid', 'settled', 'completed', 'success', 'yes', '1']);

                    // Define payment methods that don't require online payment
                    $requiresPayment = !in_array($paymentMethod, ['cash-pickup', 'cod', 'cash-delivery']);

                    // ✅ VALIDATE PAYMENT STATUS
                    $isPaid = false;

                    if ($requiresPayment) {
                        // Check if Pay Later is paid
                        if ($hasPayLater && $isPayLaterPaid) {
                            $isPaid = true;
                        }
                        // Check GCash payment status
                        else if (strpos($paymentMethod, 'gcash') !== false) {
                            $isPaid = ($paymentInfo['gcash_status'] === 'PAID');
                        }
                        // Check Xendit payment status (for online payments)
                        else if (in_array($paymentMethod, ['online-payment', 'ewallet', 'bank-transfer'])) {
                            $isPaid = ($paymentInfo['xendit_status'] === 'PAID');
                        }
                    } else {
                        // COD/Cash orders don't need payment confirmation
                        $isPaid = true;
                    }

                    // ✅ ALLOW ACCEPTANCE IF:
                    // 1. Payment is confirmed (isPaid = true)
                    // 2. It's a cash/COD order (requiresPayment = false)
                    // 3. Buyer used Pay Later coupon (hasPayLater = true) - EVEN IF NOT YET PAID
                    $canAccept = $isPaid || !$requiresPayment || $hasPayLater;

                    if (!$canAccept) {
                        throw new Exception("Cannot accept order: Payment has not been completed. Please wait for payment confirmation.");
                    }

                    // First, get all items in this order
                    $stmt = $conn->prepare("
            SELECT ci.product_id, ci.quantity, i.shoe_stock, i.shoe_name
            FROM checkout_items ci
            JOIN items i ON ci.product_id = i.shoe_id
            WHERE ci.checkout_id = ? AND i.seller_id = ?
        ");
                    $stmt->execute([$checkout_id, $seller_Id]);
                    $orderItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    if (empty($orderItems)) {
                        throw new Exception("No items found for this order");
                    }

                    // Check if we have enough stock for all items
                    foreach ($orderItems as $item) {
                        if ($item['shoe_stock'] < $item['quantity']) {
                            throw new Exception("Insufficient stock for " . $item['shoe_name'] . ". Available: " . $item['shoe_stock'] . ", Required: " . $item['quantity']);
                        }
                    }

                    // Recalculate totals using stored discounted values
                    $recalc_stmt = $conn->prepare("
            SELECT 
                SUM(ci.item_subtotal) AS items_total,
                SUM(ci.customization_fee) AS custom_total
            FROM checkout_items ci
            WHERE ci.checkout_id = ?
        ");
                    $recalc_stmt->execute([$checkout_id]);
                    $totals = $recalc_stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$totals) {
                        throw new Exception("Failed to calculate totals");
                    }

                    $subtotal = floatval($totals['items_total']) ?? 0;
                    $customization_total = floatval($totals['custom_total']) ?? 0;
                    $final_total = $subtotal + $customization_total;

                    // Update checkout with correct totals
                    $update_checkout = $conn->prepare("
            UPDATE checkout 
            SET subtotal = ?, total = ? 
            WHERE checkout_id = ?
        ");
                    $update_checkout->execute([$subtotal, $final_total, $checkout_id]);

                    // Update order status to accepted
                    $statusStmt = $conn->prepare("UPDATE checkout SET status = 'To Receive' WHERE checkout_id = ?");
                    $statusStmt->execute([$checkout_id]);

                    // Log order status update
                    logActivity(
                        $seller_Id,
                        'seller',
                        $_SESSION['username'] ?? 'Unknown',
                        'Accept Order',
                        'Accepted order #' . $checkout_id,
                        'Orders Page',
                        'success'
                    );

                    // Commit transaction
                    $conn->commit();

                    // MARK NOTIFICATION AS READ - seller notif
                    try {
                        $updateOrderNotifStmt = $conn->prepare("
            UPDATE notifications 
            SET notif_status = 'read' 
            WHERE seller_id = ? 
            AND checkout_id = ? 
            AND notif_type = 'new_order'
            AND notif_status = 'unread'
        ");
                        $updateOrderNotifStmt->execute([$seller_Id, $checkout_id]);
                    } catch (Exception $e) {
                        error_log("Order notification update error: " . $e->getMessage());
                    }

                    // CREATE BUYER NOTIFICATION for accepted order
                    try {
                        // Get buyer_id from checkout
                        $buyerStmt = $conn->prepare("SELECT buyer_id FROM checkout WHERE checkout_id = ?");
                        $buyerStmt->execute([$checkout_id]);
                        $buyerData = $buyerStmt->fetch(PDO::FETCH_ASSOC);

                        if ($buyerData) {
                            // Check if notification already exists
                            $checkBuyerNotif = $conn->prepare("
                    SELECT notif_id FROM buyer_notifications 
                    WHERE buyer_id = ? AND checkout_id = ? AND notif_type = 'order_accepted'
                ");
                            $checkBuyerNotif->execute([$buyerData['buyer_id'], $checkout_id]);

                            if ($checkBuyerNotif->rowCount() == 0) {
                                $buyerMessage = "Great news! Your order has been accepted by the seller and is now being processed. You'll receive updates as your order progresses.";

                                $insertBuyerNotif = $conn->prepare("    
                        INSERT INTO buyer_notifications 
                        (buyer_id, checkout_id, notif_message, notif_type, notif_status, created_at) 
                        VALUES (?, ?, ?, 'order_accepted', 'unread', NOW())
                    ");
                                $insertBuyerNotif->execute([$buyerData['buyer_id'], $checkout_id, $buyerMessage]);
                            }
                        }
                    } catch (Exception $e) {
                        error_log("Buyer notification creation error: " . $e->getMessage());
                    }

                    echo json_encode([
                        'success' => true,
                        'message' => 'Order accepted successfully',
                        'payment_confirmed' => $requiresPayment ? $isPaid : false,
                        'has_pay_later' => $hasPayLater,
                        'is_pay_later_paid' => $isPayLaterPaid
                    ]);
                } catch (Exception $e) {
                    // Rollback transaction on error
                    $conn->rollback();
                    echo json_encode([
                        'success' => false,
                        'message' => $e->getMessage()
                    ]);
                }
                break;

            case 'decline':
                $decline_reason = $_POST['decline_reason'] ?? '';
                if (empty($decline_reason)) {
                    echo json_encode(['success' => false, 'message' => 'Decline reason is required']);
                    break;
                }

                $stmt = $conn->prepare("UPDATE checkout SET status = 'Cancelled', decline_reason = ? WHERE checkout_id = ?");
                $stmt->execute([$decline_reason, $checkout_id]);

                // CREATE BUYER NOTIFICATION for declined order
                try {
                    // Get buyer_id from checkout
                    $buyerStmt = $conn->prepare("SELECT buyer_id FROM checkout WHERE checkout_id = ?");
                    $buyerStmt->execute([$checkout_id]);
                    $buyerData = $buyerStmt->fetch(PDO::FETCH_ASSOC);

                    if ($buyerData) {
                        // Check if notification already exists
                        $checkBuyerNotif = $conn->prepare("
                            SELECT notif_id FROM buyer_notifications 
                            WHERE buyer_id = ? AND checkout_id = ? AND notif_type = 'order_declined'
                        ");
                        $checkBuyerNotif->execute([$buyerData['buyer_id'], $checkout_id]);

                        if ($checkBuyerNotif->rowCount() == 0) {
                            $buyerMessage = "We're sorry, but your order has been cancelled. Reason: " . $decline_reason . ". If you have any questions, please contact seller.";

                            $insertBuyerNotif = $conn->prepare("
                                INSERT INTO buyer_notifications 
                                (buyer_id, checkout_id, notif_message, notif_type, notif_status, created_at) 
                                VALUES (?, ?, ?, 'order_declined', 'unread', NOW())
                            ");
                            $insertBuyerNotif->execute([$buyerData['buyer_id'], $checkout_id, $buyerMessage]);
                        }

                        logActivity(
                            $seller_Id,
                            'seller',
                            $_SESSION['username'] ?? 'Unknown',
                            'Decline Order',
                            'Declined order #' . $checkout_id . ' Reason: ' . $decline_reason,
                            'Orders Page',
                            'success'
                        );
                    }
                } catch (Exception $e) {
                    error_log("Buyer notification creation error: " . $e->getMessage());
                }

                echo json_encode(['success' => true, 'message' => 'Order declined']);
                break;

            case 'to_paymethod':
                $stmt = $conn->prepare("UPDATE checkout SET status = 'To Pay' WHERE checkout_id = ?");
                $stmt->execute([$checkout_id]);
                echo json_encode(['success' => true, 'message' => 'Order moved to receive']);
                break;

            case 'complete':
                try {
                    // 1) Mark checkout completed
                    $stmt = $conn->prepare("UPDATE checkout SET status = 'Completed' WHERE checkout_id = ?");
                    $stmt->execute([$checkout_id]);

                    // 2) Fetch checkout row (payment method, paymethod_date, buyer_id)
                    $checkPayment = $conn->prepare("SELECT payment_method, paymethod_date, buyer_id FROM checkout WHERE checkout_id = ?");
                    $checkPayment->execute([$checkout_id]);
                    $checkoutRow = $checkPayment->fetch(PDO::FETCH_ASSOC);

                    // Normalize payment method safely
                    $paymentMethod = '';
                    $paymethod_date = null;
                    $buyerIdFromCheckout = null;
                    if ($checkoutRow) {
                        $paymentMethod = isset($checkoutRow['payment_method']) ? strtolower($checkoutRow['payment_method']) : '';
                        $paymethod_date = isset($checkoutRow['paymethod_date']) ? $checkoutRow['paymethod_date'] : null;
                        $buyerIdFromCheckout = isset($checkoutRow['buyer_id']) ? $checkoutRow['buyer_id'] : null;
                    }

                    if (!isset($seller_id)) {
                        // fallback: if you have $seller_Id (camel), set $seller_id to it
                        if (isset($seller_Id)) $seller_id = $seller_Id;
                    }

                    $itemQuery = $conn->prepare("
                        SELECT ci.product_id, ci.quantity, i.seller_id, ci.product_price
                        FROM checkout_items ci
                        INNER JOIN items i ON ci.product_id = i.shoe_id
                        WHERE ci.checkout_id = ?
                    ");
                    $itemQuery->execute([$checkout_id]);
                    $checkoutItems = $itemQuery->fetchAll(PDO::FETCH_ASSOC);

                    if ($checkoutItems && count($checkoutItems) > 0) {
                        foreach ($checkoutItems as $item) {
                            $product_id = $item['product_id'];
                            $quantity   = $item['quantity'];
                            $seller_Id  = $item['seller_id'];
                            $sale_price = $item['product_price'];

                            // ✅ Reduce stock in items table
                            $updateStmt = $conn->prepare("
                                UPDATE items 
                                SET shoe_stock = GREATEST(shoe_stock - ?, 0)
                                WHERE shoe_id = ? AND seller_id = ?
                            ");
                            $updateStmt->execute([$quantity, $product_id, $seller_Id]);

                            // ✅ Record stock-out in stock_in_out table
                            $stockOutStmt = $conn->prepare("
                                INSERT INTO stock_in_out (shoe_id, seller_id, movement_type, restock_quantity, created_at, sale_price) 
                                VALUES (?, ?, 'OUT', ?, NOW(), ?)
                            ");
                            $stockOutStmt->execute([$product_id, $seller_Id, $quantity, $sale_price]);
                        }
                    }

                    $checkDelivery = $conn->prepare("SELECT delivery_id FROM deliveries WHERE checkout_id = ? LIMIT 1");
                    $checkDelivery->execute([$checkout_id]);
                    $existingDelivery = $checkDelivery->fetch(PDO::FETCH_ASSOC);

                    // Extract delivery_id safely
                    $delivery_id = $existingDelivery ? $existingDelivery['delivery_id'] : null;

                    // Insert or update
                    if (!$existingDelivery) {
                        if (in_array($paymentMethod, ['gcash-pickup', 'cash-pickup'])) {
                            $insertDelivery = $conn->prepare("
                                    INSERT INTO deliveries (checkout_id, seller_id, total_price, delivery_status, shipping_fee) 
                                    VALUES (?, ?, ?, 'Pickup Pending', ?)
                                ");
                            $insertDelivery->execute([$checkout_id, $seller_id ?? null, null, null]);
                            logActivity(
                                $seller_Id,
                                'seller',
                                $_SESSION['username'] ?? 'Unknown',
                                'Process Completed',
                                'Order #' . $checkout_id . ' Processing Completed for Pickup',
                                'Orders Page',
                                'success'
                            );
                        } else {
                            $insertDelivery = $conn->prepare("
                                    INSERT INTO deliveries (checkout_id, seller_id, total_price, delivery_status, shipping_fee) 
                                    VALUES (?, ?, ?, 'Pending', ?)
                                ");
                            $insertDelivery->execute([$checkout_id, $seller_id ?? null, null, null]);
                            logActivity(
                                $seller_Id,
                                'seller',
                                $_SESSION['username'] ?? 'Unknown',
                                'Process Completed',
                                'Order #' . $checkout_id . ' Processing Completed for Delivery',
                                'Orders Page',
                                'success'
                            );
                        }
                    } else {
                        $updateDelivery = $conn->prepare("
                                UPDATE deliveries 
                                SET delivery_status = 'Pending' 
                                WHERE seller_id = ? AND delivery_id = ?
                            ");
                        $updateDelivery->execute([$seller_id, $delivery_id]);
                        logActivity(
                            $seller_Id,
                            'seller',
                            $_SESSION['username'] ?? 'Unknown',
                            'Process Completed',
                            'Order #' . $checkout_id . ' Processing Completed for Delivery',
                            'Orders Page',
                            'success'
                        );
                    }


                    // 4) Create buyer notifications (guard against duplicates)
                    if ($checkoutRow && $buyerIdFromCheckout) {
                        // delivery notification
                        if (in_array($paymentMethod, ['gcash-delivery', 'cash-delivery'])) {
                            $checkBuyerNotif = $conn->prepare("
                                    SELECT notif_id FROM buyer_notifications 
                                    WHERE buyer_id = ? AND checkout_id = ? AND notif_type = 'order_in_transit' LIMIT 1
                                ");
                            $checkBuyerNotif->execute([$buyerIdFromCheckout, $checkout_id]);
                            $notifExists = $checkBuyerNotif->fetch(PDO::FETCH_ASSOC);

                            if (!$notifExists) {
                                $buyerMessage = "Your order is being prepared for delivery! It will be in transit soon. Please stay tuned for delivery updates.";
                                $insertBuyerNotif = $conn->prepare("
                                    INSERT INTO buyer_notifications 
                                    (buyer_id, checkout_id, notif_message, notif_type, notif_status, created_at) 
                                    VALUES (?, ?, ?, 'order_in_transit', 'unread', NOW())
                                ");
                                $insertBuyerNotif->execute([$buyerIdFromCheckout, $checkout_id, $buyerMessage]);
                            }
                        }

                        // pickup notification
                        if (in_array($paymentMethod, ['gcash-pickup', 'cash-pickup'])) {
                            $checkBuyerNotif = $conn->prepare("
                                SELECT notif_id FROM buyer_notifications 
                                WHERE buyer_id = ? AND checkout_id = ? AND notif_type = 'order_ready_pickup' LIMIT 1
                            ");
                            $checkBuyerNotif->execute([$buyerIdFromCheckout, $checkout_id]);
                            $notifExists = $checkBuyerNotif->fetch(PDO::FETCH_ASSOC);

                            if (!$notifExists) {
                                $pickupDate = $paymethod_date ? date('F j, Y', strtotime($paymethod_date)) : 'the scheduled date';
                                $buyerMessage = "Your order is ready for pickup! Please collect it by {$pickupDate}. Don't forget to bring a proof for identity.";
                                $insertBuyerNotif = $conn->prepare("
                                    INSERT INTO buyer_notifications 
                                    (buyer_id, checkout_id, notif_message, notif_type, notif_status, created_at) 
                                    VALUES (?, ?, ?, 'order_ready_pickup', 'unread', NOW())
                                ");
                                $insertBuyerNotif->execute([$buyerIdFromCheckout, $checkout_id, $buyerMessage]);
                            }
                        }
                    }

                    echo json_encode(['success' => true, 'message' => 'Order completed']);
                } catch (Exception $e) {
                    // Log and return generic error to client
                    // error_log("Order completion error (checkout_id={$checkout_id}): " . $e->getMessage());
                    // echo json_encode(['success' => false, 'message' => 'Server error while completing order']);
                    echo json_encode([
                        'success' => false,
                        'message' => 'Error: ' . $e->getMessage()
                    ]);
                }
                break;

            case 'update_payMethod_date':
                $payMethod_date = $_POST['payMethod_date'] ?? '';
                if (empty($payMethod_date)) {
                    echo json_encode(['success' => false, 'message' => 'Date is required']);
                    break;
                }

                // Check if order is still pending before allowing date update
                $check_stmt = $conn->prepare("SELECT status FROM checkout WHERE checkout_id = ?");
                $check_stmt->execute([$checkout_id]);
                $order_status = $check_stmt->fetchColumn();

                if ($order_status !== 'Pending') {
                    echo json_encode(['success' => false, 'message' => 'Cannot update date for non-pending orders']);
                    break;
                }

                $stmt = $conn->prepare("UPDATE checkout SET payMethod_date = ? WHERE checkout_id = ?");
                $stmt->execute([$payMethod_date, $checkout_id]);
                echo json_encode(['success' => true, 'message' => 'Date updated successfully']);
                break;

            case 'update_customization_fee':
                $checkout_item_id = $_POST['checkout_item_id'] ?? '';
                $customization_fee = $_POST['customization_fee'] ?? 0;

                if (empty($checkout_item_id)) {
                    echo json_encode(['success' => false, 'message' => 'Item ID is required']);
                    break;
                }
                try {
                    $verify_stmt = $conn->prepare("
                        SELECT ci.checkout_id, c.status
                        FROM checkout_items ci
                        JOIN items i ON ci.product_id = i.shoe_id
                        JOIN checkout c ON ci.checkout_id = c.checkout_id
                        WHERE ci.checkout_item_id = ? 
                        AND i.seller_id = ?
                        AND c.status = 'Pending'
                    ");
                    $verify_stmt->execute([$checkout_item_id, $seller_Id]);
                    $verify_result = $verify_stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$verify_result) {
                        echo json_encode(['success' => false, 'message' => 'Item not found or order is not pending']);
                        break;
                    }
                    $checkout_id = $verify_result['checkout_id'];

                    // Update the customization fee
                    $update_stmt = $conn->prepare("
                        UPDATE checkout_items 
                        SET customization_fee = ? 
                        WHERE checkout_item_id = ?
                    ");
                    $update_stmt->execute([$customization_fee, $checkout_item_id]);

                    // Recalculate the checkout total
                    $recalc_stmt = $conn->prepare("
                        SELECT 
                               SUM(COALESCE(ci.product_price, i.shoe_price) * ci.quantity) as items_total,
                               SUM(COALESCE(ci.customization_fee, 0)) as custom_total
                        FROM checkout_items ci
                        LEFT JOIN items i ON ci.product_id = i.shoe_id
                        WHERE ci.checkout_id = ?
                    ");
                    $recalc_stmt->execute([$checkout_id]);
                    $totals = $recalc_stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$totals) {
                        throw new Exception('Failed to calculate totals');
                    }
                    $subtotal = floatval($totals['items_total']) ?? 0;
                    $customization_total = floatval($totals['custom_total']) ?? 0;
                    $total = $subtotal + $customization_total;

                    // Update checkout with correct subtotal and total
                    $update_checkout = $conn->prepare("
                            UPDATE checkout 
                            SET subtotal = ?, total = ? 
                            WHERE checkout_id = ?
                        ");
                    $result = $update_checkout->execute([$subtotal, $total, $checkout_id]);
                    if (!$result) {
                        throw new Exception('Failed to update checkout totals');
                    }

                    //Verify the update by fetching the new total
                    $verify_update_stmt = $conn->prepare("SELECT total FROM checkout WHERE checkout_id = ?");
                    $verify_update_stmt->execute([$checkout_id]);
                    $updated_checkout = $verify_update_stmt->fetch(PDO::FETCH_ASSOC);

                    echo json_encode([
                        'success' => true,
                        'message' => 'Customization fee updated successfully',
                        'new_fee' => number_format($customization_fee, 2),
                        'new_subtotal' => number_format($subtotal, 2),
                        'new_customization_total' => number_format($customization_total, 2),
                        'new_total' => number_format($total, 2),
                        'verified_total' => $updated_checkout['total'],
                        'checkout_id' => $checkout_id
                    ]);
                } catch (Exception $e) {
                    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
                }
                break;
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error updating order: ' . $e->getMessage()]);
    }
    exit;
}

    // Get order details for modal
    if (isset($_GET['get_order_details'], $_GET['checkout_id'])) {
        header('Content-Type: application/json');
        $checkout_id = $_GET['checkout_id'];

        try {
            /* ---------------------------------------------------------
           1. FETCH CHECKOUT + BUYER INFO + DELIVERY INFO + PAYMENT STATUS
        --------------------------------------------------------- */
            $stmt = $conn->prepare("
            SELECT 
                c.*,
                b.BUYER_ID AS buyer_id,
                b.BUYER_FIRSTNAME AS fname,
                b.BUYER_LASTNAME AS lname,
                b.BUYER_EMAIL AS email,
                b.BUYER_CONTACTNUMBER AS buyer_contact,
                c.receipt_image,
                c.updated_at AS receipt_upload_date,
                d.shipping_fee,
                
                -- ✅ ADD PAYMENT STATUS FIELDS
                UPPER(COALESCE(gp.payment_status, 'PENDING')) AS gcash_status,
                UPPER(COALESCE(pt.status, 'PENDING')) AS xendit_status,
                xi.amount AS paylater,
                xi.updated_at AS paid_date,
                UPPER(COALESCE(xi.status, NULL)) AS paylater_status,
                pt.paid_at,
                pt.amount,
                gp.updated_at AS gcash_updated_at
                
            FROM checkout c
            LEFT JOIN buyer b ON c.buyer_id = b.BUYER_ID
            LEFT JOIN deliveries d ON d.checkout_id = c.checkout_id
            
            -- ✅ JOIN WITH PAYMENT TABLES
            LEFT JOIN gcash_payment gp ON c.checkout_id = gp.checkout_id
            LEFT JOIN payment_transactions pt ON pt.order_id = c.checkout_id
            LEFT JOIN xendit_invoices xi ON xi.checkout_id = c.checkout_id
            
            WHERE c.checkout_id = ?
        ");
            $stmt->execute([$checkout_id]);
            $checkout = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$checkout) {
                echo json_encode(['success' => false, 'message' => 'Order not found']);
                exit;
            }

            /* ---------------------------------------------------------
           2. FETCH CHECKOUT ITEMS FOR THIS SELLER
        --------------------------------------------------------- */
            $stmt = $conn->prepare("
            SELECT 
                ci.*,
                ci.checkout_item_id AS id,
                i.shoe_id,
                i.shoe_name,
                i.shoe_image,
                i.shoe_price,
                ci.item_subtotal,
                COALESCE(ci.product_name, i.shoe_name) AS display_name,
                COALESCE(ci.product_price, i.shoe_price) AS display_price,
                COALESCE(ci.customization_fee, 0) AS customization_fee
            FROM checkout_items ci
            LEFT JOIN items i ON ci.product_id = i.shoe_id
            WHERE ci.checkout_id = ? 
              AND i.seller_id = ?
        ");
            $stmt->execute([$checkout_id, $seller_Id]);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

            /* ---------------------------------------------------------
           3. PROCESS ITEMS
        --------------------------------------------------------- */
            $subtotal = 0;
            $total_customization_fee = 0;

            foreach ($items as &$item) {
                // IMAGE
                $item['image'] = !empty($item['shoe_image'])
                    ? getFirstProductImage($item['shoe_image'])
                    : './images/placeholder.jpg';

                // NAME & PRICE
                $item['product_name'] = $item['display_name'] ?: 'Unknown Product';
                $item['product_price'] = floatval($item['display_price'] ?: 0);

                // SUBTOTAL
                $subtotal += $item['item_subtotal'];

                // CUSTOMIZATION 
                $total_customization_fee += floatval($item['customization_fee']);
            }

            /* ---------------------------------------------------------
           4. FIX missing payMethod_date (7-Day Auto)
        --------------------------------------------------------- */
            if (empty($checkout['payMethod_date'])) {
                $order_date = new DateTime($checkout['created_at']);
                $order_date->add(new DateInterval('P7D'));

                $checkout['payMethod_date'] = $order_date->format('Y-m-d');

                $update = $conn->prepare("UPDATE checkout SET payMethod_date = ? WHERE checkout_id = ?");
                $update->execute([$checkout['payMethod_date'], $checkout_id]);
            }

            /* ---------------------------------------------------------
           5. GET APPLIED COUPONS
        --------------------------------------------------------- */
            $stmt = $conn->prepare("
            SELECT 
                c.coupon_id,
                c.coupon_code,
                c.coupon_type,
                c.discount_value,
                c.discount_unit,
                cu.discount_amount,
                cu.due_date,
                CASE WHEN c.coupon_type = 'pay_later' THEN 1 ELSE 0 END AS is_pay_later
            FROM coupon_usage cu
            JOIN coupons c ON cu.coupon_id = c.coupon_id
            WHERE cu.order_id = ? 
              AND cu.seller_id = ?
        ");
            $stmt->execute([$checkout_id, $seller_Id]);
            $appliedCoupons = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Total coupon discount
            $coupon_total = 0;
            foreach ($appliedCoupons as $coupon) {
                $coupon_total += floatval($coupon['discount_amount'] ?? 0);
            }

            $payLaterDate = null;
            foreach ($appliedCoupons as $coupon) {
                if ($coupon['is_pay_later']) {
                    if (!empty($coupon['due_date'])) {
                        $payLaterDate = $coupon['due_date'];
                    } else {
                        $order_date = new DateTime($checkout['created_at']);
                        $order_date->add(new DateInterval('P15D'));
                        $payLaterDate = $order_date->format('Y-m-d');
                    }
                    break;
                }
            }

            if ($checkout['paylater_status'] === 'PAID'){
                $checkout['pay_later_date'] = $checkout['paid_date'];
            }else{
                $checkout['pay_later_date'] = $payLaterDate;
            }
            /* ---------------------------------------------------------
           6. FINAL TOTALS
        --------------------------------------------------------- */
            $shipping_fee = floatval($checkout['shipping_fee'] ?? 0);
            
            $checkout['items'] = $items;
            $checkout['applied_coupons'] = $appliedCoupons;
            $checkout['subtotal'] = $subtotal;
            $checkout['customization_fee'] = $total_customization_fee;
            $checkout['shipping_fee'] = $shipping_fee;
            $checkout['coupon_discount'] = $coupon_total;
            $checkout['total'] = ($subtotal + $total_customization_fee + $shipping_fee) - $coupon_total;

            echo json_encode(['success' => true, 'order' => $checkout]);
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => 'Error fetching order details: ' . $e->getMessage()
            ]);
        }

        exit;
    }

    // Fetch orders by status with proper calculation
    function getOrdersByStatus($conn, $status, $seller_id)
    {
        try {
            $stmt = $conn->prepare("
    SELECT DISTINCT 
                c.*, 
                b.BUYER_FIRSTNAME AS fname, 
                b.BUYER_LASTNAME AS lname, 
                b.BUYER_EMAIL AS email, 
                b.BUYER_CONTACTNUMBER AS buyer_contact,
                CONCAT(b.BUYER_FIRSTNAME, ' ', b.BUYER_LASTNAME) AS full_name,
                MAX(d.shipping_fee) AS shipping_fee,
                COUNT(ci.checkout_id) AS item_count,
                GROUP_CONCAT(DISTINCT COALESCE(i.shoe_name, ci.product_name) SEPARATOR ', ') AS product_names,
                SUM(ci.item_subtotal) AS calculated_subtotal,
                SUM(COALESCE(ci.customization_fee, 0)) AS total_customization_fee,
                COALESCE(MAX(pt.amount), 0) AS payment_amount,
                COALESCE(MAX(xi.amount),0) AS paylater,
                COALESCE(MAX(xi.updated_at)) AS paid_date,
                UPPER(COALESCE(MAX(xi.status), 'PENDING')) AS paylater_status,
                UPPER(COALESCE(MAX(pt.status), 'PENDING')) AS payment_status
            FROM checkout c
            LEFT JOIN buyer b ON c.buyer_id = b.BUYER_ID
            LEFT JOIN checkout_items ci ON c.checkout_id = ci.checkout_id
            LEFT JOIN items i ON ci.product_id = i.shoe_id
            LEFT JOIN deliveries d ON c.checkout_id = d.checkout_id
            LEFT JOIN payment_transactions pt ON pt.order_id = c.checkout_id
            LEFT JOIN xendit_invoices xi ON xi.checkout_id = c.checkout_id
            WHERE c.status = ? AND i.seller_id = ?
            GROUP BY c.checkout_id
            ORDER BY c.created_at DESC
        ");
            $stmt->execute([$status, $seller_id]);
            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Calculate totals with proper deductions
            foreach ($orders as &$order) {
                $subtotal = floatval($order['calculated_subtotal'] ?? 0);
                $customization_fee = floatval($order['total_customization_fee'] ?? 0);
                $shipping_fee = floatval($order['shipping_fee'] ?? 0);
                $payment_status = strtoupper($order['payment_status'] ?? 'PENDING');
                $paylaterStatus = strtoupper($order['paylater_status'] ?? NULL);

                // ✅ If payment is PENDING, set payment_amount to 0
                // Only deduct payment if status is PAID
                $payment_amount = 0;
                if ($payment_status === 'PAID') {
                    $payment_amount = floatval($order['payment_amount'] ?? 0);
                }

                // Store individual components
                $order['subtotal'] = $subtotal;
                $order['customization_fee'] = $customization_fee;
                $order['shipping_fee'] = $shipping_fee;
                $order['payment_amount'] = $payment_amount;
                $order['paylater_status'] = $paylaterStatus;

                // Calculate total: (subtotal + customization + shipping) - payment_amount
                $order['total'] = round(($subtotal + $customization_fee + $shipping_fee) - $payment_amount);

                if ($paylaterStatus === 'PAID'){
                $order['total'] = round(($subtotal + $customization_fee + $shipping_fee) - $subtotal);
                }

                // Ensure total doesn't go negative
                if ($order['total'] < 0) {
                    $order['total'] = 0;
                }

                // Store breakdown for display
                $order['total_breakdown'] = [
                    'paylater_status' => $paylaterStatus,
                    'subtotal' => $subtotal,
                    'customization_fee' => $customization_fee,
                    'shipping_fee' => $shipping_fee,
                    'payment_deduction' => $payment_amount,
                    'payment_status' => $payment_status,
                    'final_total' => $order['total']
                ];
            }

            return $orders;
        } catch (Exception $e) {
            error_log("Error in getOrdersByStatus: " . $e->getMessage());
            return [];
        }
    }
//         $stmt->execute([$status, $seller_id]);
//         return $stmt->fetchAll(PDO::FETCH_ASSOC);
//     } catch (Exception $e) {
//         error_log("Error in getOrdersByStatus: " . $e->getMessage());
//         return [];
//     }
// }

$pendingOrders = getOrdersByStatus($conn, 'Pending', $seller_Id);
$processingOrders = getOrdersByStatus($conn, 'To Receive', $seller_Id);
$completedOrders = getOrdersByStatus($conn, 'Completed-order', $seller_Id);
// $cancelledOrders = getOrdersByStatus($conn, 'Cancelled', $seller_Id);
$cancelledOrders = [];
$cancelled1 = getOrdersByStatus($conn, 'Cancelled', $seller_Id);
$cancelled2 = getOrdersByStatus($conn, 'Cancelled-order', $seller_Id);
$cancelledOrders = array_merge($cancelled1, $cancelled2);

function canAccess($feature)
{
    $plan = $_SESSION['plan'] ?? 'Free'; // Default to Free

    $features = [
        'Free' => ['inventory', 'orders', 'message', 'create_item'],
        'Premium' => ['inventory', 'orders', 'message', 'create_item', 'statistics', 'designs'],
        'Enterprise' => ['inventory', 'orders', 'message', 'create_item', 'statistics', 'designs', 'unlimited_items']
    ];

    return in_array($feature, $features[$plan]);
}
// 
//disabled tools
$plan = $_SESSION['plan'] ?? 'Free';
$is_free = ($plan === 'Free');
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders</title>
    <link rel="stylesheet" href="css/sidebar.css">
    <link rel="stylesheet" href="css/myitems.css">
    <link rel="stylesheet" href="css/inventory.css">
    <link rel="stylesheet" href="css/orders.css">
    <link rel="stylesheet" href="css/profile.css">
    <link href='https://fonts.googleapis.com/css?family=Poppins' rel='stylesheet'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>

    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="logo">
            <img src="images/logo.png" alt="SoleTech Logo">
        </div>
        <nav class="menu">
            <ul>
                <li><a href="home.php">Home</a></li>
                <li><a href="myitems.php">My Items</a></li>
                <li><a href="inventory.php">Inventory</a></li>
                <li><a href="seller_inbox.php">Inbox
                        <?php if ($unreadMessages > 0): ?>
                            <span class="notification-badge"><?php echo $unreadMessages; ?></span>
                        <?php endif; ?>
                    </a></li>
                <li><a href="notification.php">Notification
                        <?php if ($unreadCount > 0): ?>
                            <span class="notification-badge"><?php echo $unreadCount; ?></span>
                        <?php endif; ?>
                    </a></li>
                <li><a href="orders.php" class="active">Orders</a></li>
                <li><a href="delivery.php">Delivery</a></li>
                <?php if (canAccess('designs')): ?>
                    <li><a href="designs.php">Designs</a></li>
                <?php else: ?>
                    <li class="disabled-feature"><a href="#" onclick="alert('Upgrade to access Designs'); return false;">Designs 🔒</a></li>
                <?php endif; ?>
                <li class="logout-item"><a href="/LOGIN/logout.php">Logout</a></li>
            </ul>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <div class="content-container">
            <!-- Header -->
            <header class="page-header">
                <h1>Orders</h1>
                <div class="header-actions">
                    <div class="profile-circle" onclick="openProfileModal()">
                        <img src="<?php echo htmlspecialchars($profileImage); ?>" alt="Profile" class="profile-img">
                    </div>
                </div>
            </header>

            <!-- Orders Content -->
            <div class="orders-container">
                <!-- Tabs -->
                <div class="orders-tabs">
                    <button class="tab-btn active" data-tab="pending">Pending Orders</button>
                    <button class="tab-btn" data-tab="processing">Processing Orders</button>
                    <button class="tab-btn" data-tab="completed-order">Completed Orders</button>
                    <button class="tab-btn" data-tab="cancelled">Cancelled Orders</button>
                </div>

                <!-- Pending Orders Tab -->
                <div id="pending" class="tab-content active">
                    <div class="orders-table-container">
                        <table class="orders-table">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Buyer</th>
                                    <th>Items</th>
                                    <th>Order Date</th>
                                    <th>Payment Method</th>
                                    <th>Total Price</th>
                                    <!-- <th></th> -->
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($pendingOrders)): ?>
                                    <tr>
                                        <td colspan="7" class="empty-state">
                                            <i class="fas fa-inbox"></i>
                                            <p>No pending orders</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($pendingOrders as $order): ?>
                                        <tr class="clickable-row" onclick="viewOrderDetails(<?= $order['checkout_id'] ?>)" style="cursor: pointer;">
                                            <td>#<?= htmlspecialchars($order['checkout_id']) ?></td>
                                            <td><?= htmlspecialchars(($order['full_name'] ?? '')) ?></td>
                                            <!-- <td><?= htmlspecialchars(($order['fname'] ?? '') . ' ' . ($order['lname'] ?? '')) ?></td> -->
                                            <td>
                                                <?php if (($order['item_count'] ?? 0) > 1): ?>
                                                    <?= $order['item_count'] ?> items
                                                <?php else: ?>
                                                    <?= htmlspecialchars(substr($order['product_names'] ?? 'Unknown Product', 0, 30)) ?><?= strlen($order['product_names'] ?? '') > 30 ? '...' : '' ?>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= date('M d, Y', strtotime($order['created_at'])) ?></td>
                                            <td><?= strtoupper(htmlspecialchars($order['payment_method'])) ?></td>
                                            <td>₱<?= number_format($order['total'], 2) ?></td>
                                            <!-- <td>
                                                <div class="action-buttons">
                                                    <button class="action-btn more-btn" onclick="viewOrderDetails(<= $order['checkout_id'] ?>)">
                                                        View
                                                    </button>
                                                </div>
                                            </td> -->
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        <div id="pendingPaginationControls" class="pagination-container orders-pagination hidden">
                            <div class="pagination">
                                <button class="pagination-btn prev-btn" id="pendingPrevBtn" onclick="changeOrdersPage('pending', pendingCurrentPage - 1)">
                                    <i class="fas fa-chevron-left"></i>
                                </button>
                                <div class="pagination-numbers" id="pendingPaginationNumbers"></div>
                                <button class="pagination-btn next-btn" id="pendingNextBtn" onclick="changeOrdersPage('pending', pendingCurrentPage + 1)">
                                    <i class="fas fa-chevron-right"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Processing Orders Tab -->
                <div id="processing" class="tab-content">
                    <div class="orders-table-container">
                        <table class="orders-table">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Buyer</th>
                                    <th>Items</th>
                                    <th>To Get</th>
                                    <th>Payment Method</th>
                                    <th>Total Price</th>
                                    <!-- <th></th> -->
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($processingOrders)): ?>
                                    <tr>
                                        <td colspan="7" class="empty-state">
                                            <i class="fas fa-cogs"></i>
                                            <p>No processing orders</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($processingOrders as $order): ?>
                                        <tr class="clickable-row" onclick="viewOrderDetails(<?= $order['checkout_id'] ?>)" style="cursor: pointer;">
                                            <td>#<?= htmlspecialchars($order['checkout_id']) ?></td>
                                            <td><?= htmlspecialchars(($order['full_name'] ?? '')) ?></td>
                                            <!-- <td><?= htmlspecialchars(($order['fname'] ?? '') . ' ' . ($order['lname'] ?? '')) ?></td> -->
                                            <td>
                                                <?php if (($order['item_count'] ?? 0) > 1): ?>
                                                    <?= $order['item_count'] ?> items
                                                <?php else: ?>
                                                    <?= htmlspecialchars(substr($order['product_names'] ?? 'Unknown Product', 0, 30)) ?><?= strlen($order['product_names'] ?? '') > 30 ? '...' : '' ?>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= date('M d, Y', strtotime($order['payMethod_date'])) ?></td>
                                            <td><?= strtoupper(htmlspecialchars($order['payment_method'])) ?></td>
                                            <td>₱<?= number_format($order['total'], 2) ?></td>
                                            <!-- <td>
                                                <div class="action-buttons">
                                                    <button class="action-btn more-btn" onclick="viewOrderDetails(<= $order['checkout_id'] ?>)">
                                                        View
                                                    </button>
                                                </div>
                                            </td> -->
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        <div id="processingPaginationControls" class="pagination-container orders-pagination hidden">
                            <div class="pagination">
                                <button class="pagination-btn prev-btn" id="processingPrevBtn" onclick="changeOrdersPage('processing', processingCurrentPage - 1)">
                                    <i class="fas fa-chevron-left"></i>
                                </button>
                                <div class="pagination-numbers" id="processingPaginationNumbers"></div>
                                <button class="pagination-btn next-btn" id="processingNextBtn" onclick="changeOrdersPage('processing', processingCurrentPage + 1)">
                                    <i class="fas fa-chevron-right"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Completed Orders Tab -->
                <div id="completed-order" class="tab-content">
                    <div class="orders-table-container">
                        <table class="orders-table">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Buyer</th>
                                    <th>Items</th>
                                    <th>To Get</th>
                                    <th>Payment Method</th>
                                    <th>Total Price</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($completedOrders)): ?>
                                    <tr>
                                        <td colspan="7" class="empty-state">
                                            <i class="fas fa-check-circle"></i>
                                            <p>No completed orders</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($completedOrders as $order): ?>
                                        <tr class="clickable-row" onclick="viewOrderDetails(<?= $order['checkout_id'] ?>)" style="cursor: pointer;">
                                            <td>#<?= htmlspecialchars($order['checkout_id']) ?></td>
                                            <td><?= htmlspecialchars(($order['full_name'] ?? '')) ?></td>
                                            <!-- <td><?= htmlspecialchars(($order['fname'] ?? '') . ' ' . ($order['lname'] ?? '')) ?></td> -->
                                            <td>
                                                <?php if (($order['item_count'] ?? 0) > 1): ?>
                                                    <?= $order['item_count'] ?> items
                                                <?php else: ?>
                                                    <?= htmlspecialchars(substr($order['product_names'] ?? 'Unknown Product', 0, 30)) ?><?= strlen($order['product_names'] ?? '') > 30 ? '...' : '' ?>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= date('M d, Y', strtotime($order['payMethod_date'])) ?></td>
                                            <td><?= strtoupper(htmlspecialchars($order['payment_method'])) ?></td>
                                            <td>₱<?= number_format($order['total'], 2) ?></td>
                                            <td>
                                                <span class="status-badge status-completed">Completed</span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        <div id="completedPaginationControls" class="pagination-container orders-pagination hidden">
                            <div class="pagination">
                                <button class="pagination-btn prev-btn" id="completedPrevBtn" onclick="changeOrdersPage('completed', completedCurrentPage - 1)">
                                    <i class="fas fa-chevron-left"></i>
                                </button>
                                <div class="pagination-numbers" id="completedPaginationNumbers"></div>
                                <button class="pagination-btn next-btn" id="completedNextBtn" onclick="changeOrdersPage('completed', completedCurrentPage + 1)">
                                    <i class="fas fa-chevron-right"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Cancelled Orders Tab -->
                <div id="cancelled" class="tab-content">
                    <div class="orders-table-container">
                        <table class="orders-table">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Buyer</th>
                                    <th>Items</th>
                                    <th>Payment Method</th>
                                    <th>Total Price</th>
                                    <th>Status</th>
                                    <!-- <th></th> -->
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($cancelledOrders)): ?>
                                    <tr>
                                        <td colspan="7" class="empty-state">
                                            <i class="fas fa-times-circle"></i>
                                            <p>No cancelled orders</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($cancelledOrders as $order): ?>
                                        <tr class="clickable-row" onclick="viewOrderDetails(<?= $order['checkout_id'] ?>)" style="cursor: pointer;">
                                            <td>#<?= htmlspecialchars($order['checkout_id']) ?></td>
                                            <td><?= htmlspecialchars(($order['full_name'] ?? '')) ?></td>
                                            <!-- <td><?= htmlspecialchars(($order['fname'] ?? '') . ' ' . ($order['lname'] ?? '')) ?></td> -->
                                            <td>
                                                <?php if (($order['item_count'] ?? 0) > 1): ?>
                                                    <?= $order['item_count'] ?> items
                                                <?php else: ?>
                                                    <?= htmlspecialchars(substr($order['product_names'] ?? 'Unknown Product', 0, 30)) ?><?= strlen($order['product_names'] ?? '') > 30 ? '...' : '' ?>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= strtoupper(htmlspecialchars($order['payment_method'])) ?></td>
                                            <td>₱<?= number_format($order['total'], 2) ?></td>
                                            <td>
                                                <span class="status-badge status-declined">Cancelled</span>
                                            </td>
                                            <!-- <td>
                                                <div class="action-buttons">
                                                    <button class="action-btn more-btn" onclick="viewOrderDetails(<?= $order['checkout_id'] ?>)">
                                                        View
                                                    </button>
                                                </div>
                                            </td> -->
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        <div id="cancelledPaginationControls" class="pagination-container orders-pagination hidden">
                            <div class="pagination">
                                <button class="pagination-btn prev-btn" id="cancelledPrevBtn" onclick="changeOrdersPage('cancelled', cancelledCurrentPage - 1)">
                                    <i class="fas fa-chevron-left"></i>
                                </button>
                                <div class="pagination-numbers" id="cancelledPaginationNumbers"></div>
                                <button class="pagination-btn next-btn" id="cancelledNextBtn" onclick="changeOrdersPage('cancelled', cancelledCurrentPage + 1)">
                                    <i class="fas fa-chevron-right"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Order Details Modal -->
    <div id="orderDetailsModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modal-order-title" class="modal-title">Order Details</h3>
            </div>
            <div class="modal-body" id="modal-order-body">
                <!-- Order details will be loaded here -->
            </div>
            <div class="modal-actions" id="modal-order-actions">
                <!-- Action buttons will be loaded here -->
            </div>
        </div>
    </div>

    <!-- Decline Reason Modal -->
    <div id="declineReasonModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Decline Order</h3>
            </div>
            <div class="modal-body">
                <p style="margin-bottom: 15px;">Please provide a reason for declining this order:</p>
                <textarea id="decline-reason-text" placeholder="Enter reason for declining the order..." style="width: 100%; height: 100px; padding: 10px; border: 1px solid #ddd; border-radius: 5px; resize: vertical; font-family: 'Poppins', sans-serif;"></textarea>
            </div>
            <div class="modal-actions">
                <button class="btn btn-danger" onclick="confirmDeclineOrder()">Decline</button>
                <button class="btn btn-secondary" onclick="closeDeclineModal()">Cancel</button>
            </div>
        </div>
    </div>

    <!-- Customization Fee Modal -->
    <div id="customFeeModal" class="modal">
        <div class="custom-fee-modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Set Customization Fee</h3>
            </div>
            <div class="modal-body">
                <div class="fee-input-group">
                    <span class="fee-prefix">₱</span>
                    <input
                        type="number"
                        id="custom-fee-input"
                        placeholder="0.00"
                        min="0"
                        step="0.01"
                        style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 16px; font-family: 'Poppins', sans-serif;" />
                </div>
            </div>
            <div class="modal-actions">
                <button class="btn btn-success" onclick="updateCustomizationFee()">
                    <i class=""></i>Add Fee
                </button>
                <button class="btn btn-secondary" onclick="closeCustomFeeModal()">Cancel</button>
            </div>
        </div>
    </div>

    <!-- Include Profile Modal -->
    <?php include 'profile_modal.php'; ?>

    <script src="js/profile.js"></script>
    <script src="js/orders.js"></script>
    <script src="js/global_seller_notif.js"></script>
</body>

</html>