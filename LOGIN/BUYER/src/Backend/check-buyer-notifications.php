<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not authenticated']);
    exit;
}

$buyer_id = $_SESSION['user_id'];

// Database connection
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // AUTO-CREATE NOTIFICATIONS based on order status changes
    
    // 1. Check for "To Receive" orders (Seller accepted)
    $toReceiveStmt = $pdo->prepare("
        SELECT checkout_id, status, payment_method, created_at 
        FROM checkout 
        WHERE buyer_id = ? 
        AND status = 'To Receive'
        ORDER BY updated_at DESC
    ");
    $toReceiveStmt->execute([$buyer_id]);
    $toReceiveOrders = $toReceiveStmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($toReceiveOrders as $order) {
        $checkStmt = $pdo->prepare("
            SELECT notif_id 
            FROM buyer_notifications 
            WHERE buyer_id = ? 
            AND checkout_id = ? 
            AND notif_type = 'order_accepted'
        ");
        $checkStmt->execute([$buyer_id, $order['checkout_id']]);
        
        if ($checkStmt->rowCount() == 0) {
            $message = "Great news! Your order has been accepted by the seller and is now being processed. You'll receive updates as your order progresses.";
            // $message = "Great news! Your order #" . $order['checkout_id'] . " has been accepted by the seller and is now being processed. You'll receive updates as your order progresses.";
            $insertStmt = $pdo->prepare("
                INSERT INTO buyer_notifications 
                (buyer_id, checkout_id, notif_message, notif_type, notif_status, created_at) 
                VALUES (?, ?, ?, 'order_accepted', 'unread', NOW())
            ");
            $insertStmt->execute([$buyer_id, $order['checkout_id'], $message]);
        }
    }
    
    // 2. Check for "Completed" orders (Ready for delivery/pickup)
    $completedStmt = $pdo->prepare("
        SELECT checkout_id, status, payment_method, payMethod_date, created_at 
        FROM checkout 
        WHERE buyer_id = ? 
        AND status = 'Completed'
        ORDER BY updated_at DESC
    ");
    $completedStmt->execute([$buyer_id]);
    $completedOrders = $completedStmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($completedOrders as $order) {
        $payment = strtolower($order['payment_method']);
        
        // For delivery orders
        if (in_array($payment, ['gcash-delivery', 'cash-delivery'])) {
            $checkStmt = $pdo->prepare("
                SELECT notif_id 
                FROM buyer_notifications 
                WHERE buyer_id = ? 
                AND checkout_id = ? 
                AND notif_type = 'order_in_transit'
            ");
            $checkStmt->execute([$buyer_id, $order['checkout_id']]);
            
            if ($checkStmt->rowCount() == 0) {
                $message = "Your order is being prepared for delivery! It will be in transit soon. Please stay tuned for delivery updates.";
                
                $insertStmt = $pdo->prepare("
                    INSERT INTO buyer_notifications 
                    (buyer_id, checkout_id, notif_message, notif_type, notif_status, created_at) 
                    VALUES (?, ?, ?, 'order_in_transit', 'unread', NOW())
                ");
                $insertStmt->execute([$buyer_id, $order['checkout_id'], $message]);
            }
        }
        
        // For pickup orders
        if (in_array($payment, ['gcash-pickup', 'cash-pickup'])) {
            $checkStmt = $pdo->prepare("
                SELECT notif_id 
                FROM buyer_notifications 
                WHERE buyer_id = ? 
                AND checkout_id = ? 
                AND notif_type = 'order_ready_pickup'
            ");
            $checkStmt->execute([$buyer_id, $order['checkout_id']]);
            
            if ($checkStmt->rowCount() == 0) {
                $pickupDate = $order['payMethod_date'] ? date('F j, Y', strtotime($order['payMethod_date'])) : 'the scheduled date';
                $message = "Your order is ready for pickup! Please collect it by " . $pickupDate . ". Don't forget to bring a proof for identity";
                
                $insertStmt = $pdo->prepare("
                    INSERT INTO buyer_notifications 
                    (buyer_id, checkout_id, notif_message, notif_type, notif_status, created_at) 
                    VALUES (?, ?, ?, 'order_ready_pickup', 'unread', NOW())
                ");
                $insertStmt->execute([$buyer_id, $order['checkout_id'], $message]);
            }
        }
    }
    
    // 3. Check for "Completed-order" orders (Order received - request feedback)
    $completedOrderStmt = $pdo->prepare("
        SELECT checkout_id, status, created_at 
        FROM checkout 
        WHERE buyer_id = ? 
        AND status = 'Completed-order'
        ORDER BY updated_at DESC
    ");
    $completedOrderStmt->execute([$buyer_id]);
    $completedOrdersList = $completedOrderStmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($completedOrdersList as $order) {
        $checkStmt = $pdo->prepare("
            SELECT notif_id 
            FROM buyer_notifications 
            WHERE buyer_id = ? 
            AND checkout_id = ? 
            AND notif_type = 'order_received'
        ");
        $checkStmt->execute([$buyer_id, $order['checkout_id']]);
        
        if ($checkStmt->rowCount() == 0) {
            $message = "Thank you for your order! We hope you love your purchase. Please take a moment to rate your experience and share your feedback.";
            
            $insertStmt = $pdo->prepare("
                INSERT INTO buyer_notifications 
                (buyer_id, checkout_id, notif_message, notif_type, notif_status, created_at) 
                VALUES (?, ?, ?, 'order_received', 'unread', NOW())
            ");
            $insertStmt->execute([$buyer_id, $order['checkout_id'], $message]);
        }
    }
    
    // 4. Check for "Cancelled" orders
    $cancelledStmt = $pdo->prepare("
        SELECT checkout_id, status, decline_reason, created_at 
        FROM checkout 
        WHERE buyer_id = ? 
        AND status = 'Cancelled'
        AND decline_reason IS NOT NULL 
        AND decline_reason != ''
        ORDER BY updated_at DESC
    ");
    $cancelledStmt->execute([$buyer_id]);
    $cancelledOrders = $cancelledStmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($cancelledOrders as $order) {
        $checkStmt = $pdo->prepare("
            SELECT notif_id 
            FROM buyer_notifications 
            WHERE buyer_id = ? 
            AND checkout_id = ? 
            AND notif_type = 'order_declined'
        ");
        $checkStmt->execute([$buyer_id, $order['checkout_id']]);
        
        if ($checkStmt->rowCount() == 0) {
            // $reason = '';
            // if (!empty($order['decline_reason'])) {
            //     $reason = " Reason: " . $order['decline_reason'];
            // } elseif (!empty($order['cancel_reason'])) {
            //     $reason = " Reason: " . $order['cancel_reason'];
            // }
            
            $reason = " Reason: " . $order['decline_reason'];
            $message = "We're sorry, but your order has been cancelled." . $reason . ". If you have any questions, please contact the seller.";
            
            $insertStmt = $pdo->prepare("
                INSERT INTO buyer_notifications 
                (buyer_id, checkout_id, notif_message, notif_type, notif_status, created_at) 
                VALUES (?, ?, ?, 'order_declined', 'unread', NOW())
            ");
            $insertStmt->execute([$buyer_id, $order['checkout_id'], $message]);
        }
    }

    // Get unread count
    $unreadStmt = $pdo->prepare("
        SELECT COUNT(*) as unread_count 
        FROM buyer_notifications 
        WHERE buyer_id = ? 
        AND notif_status = 'unread'
    ");
    $unreadStmt->execute([$buyer_id]);
    $unreadCount = $unreadStmt->fetch(PDO::FETCH_ASSOC)['unread_count'];

    // Get latest notification
    $latestStmt = $pdo->prepare("
        SELECT * 
        FROM buyer_notifications 
        WHERE buyer_id = ? 
        ORDER BY created_at DESC 
        LIMIT 1
    ");
    $latestStmt->execute([$buyer_id]);
    $latestNotification = $latestStmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'unread_count' => $unreadCount,
        'latest_notification' => $latestNotification
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>