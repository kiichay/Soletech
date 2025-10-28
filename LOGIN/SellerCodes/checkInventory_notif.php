<?php
// connected sa seller notification.php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$seller_Id = $_SESSION["user_id"];

// Database connection
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $LOW_STOCK_THRESHOLD = 5;
    $notifications_created = 0;

    // ===== CHECK INVENTORY STOCK =====
    // Get all active items
    $checkStmt = $pdo->prepare("
        SELECT shoe_id, shoe_name, shoe_stock 
        FROM items 
        WHERE seller_id = ? AND LOWER(shoe_status) = 'active'
    ");
    $checkStmt->execute([$seller_Id]);
    $itemsToCheck = $checkStmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($itemsToCheck as $item) {
        $notif_type = '';
        $notif_message = '';
        
        // Check for out of stock
        if ($item['shoe_stock'] == 0) {
            $notif_type = 'out_of_stock';
            $notif_message = "OUT OF STOCK: '{$item['shoe_name']}' has no stock remaining. Please restock immediately.";
        }
        // Check for low stock
        elseif ($item['shoe_stock'] <= $LOW_STOCK_THRESHOLD) {
            $notif_type = 'low_stock';
            $notif_message = "LOW STOCK ALERT: '{$item['shoe_name']}' only has {$item['shoe_stock']} units left. Consider restocking soon.";
        }
        
        // If notification needed, check if similar notification already exists (within last 24 hours)
        if ($notif_type) {
            $checkNotifStmt = $pdo->prepare("
                SELECT notif_id 
                FROM notifications 
                WHERE seller_id = ? 
                AND shoe_id = ? 
                AND notif_type = ?
                AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
            ");
            $checkNotifStmt->execute([$seller_Id, $item['shoe_id'], $notif_type]);
            
            // Only create notification if none exists in last 24 hours
            if ($checkNotifStmt->rowCount() == 0) {
                $insertNotifStmt = $pdo->prepare("
                    INSERT INTO notifications 
                    (seller_id, shoe_id, notif_message, notif_type, notif_status, created_at) 
                    VALUES (?, ?, ?, ?, 'unread', NOW())
                ");
                $insertNotifStmt->execute([
                    $seller_Id, 
                    $item['shoe_id'], 
                    $notif_message,
                    $notif_type
                ]);
                $notifications_created++;
            }
        }
    }

    // ===== CHECK FOR NEW PENDING ORDERS =====
    $checkOrdersStmt = $pdo->prepare("
        SELECT DISTINCT c.checkout_id, c.created_at, c.buyer_id,
               COUNT(ci.checkout_id) as item_count,
               GROUP_CONCAT(DISTINCT COALESCE(i.shoe_name, ci.product_name) SEPARATOR ', ') as product_names
        FROM checkout c
        LEFT JOIN checkout_items ci ON c.checkout_id = ci.checkout_id
        LEFT JOIN items i ON ci.product_id = i.shoe_id
        WHERE c.status = 'Pending' AND i.seller_id = ?
        GROUP BY c.checkout_id
        ORDER BY c.created_at DESC
    ");
    $checkOrdersStmt->execute([$seller_Id]);
    $pendingOrdersCheck = $checkOrdersStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($pendingOrdersCheck as $order) {
        $notif_type = 'new_order';
        $item_text = $order['item_count'] > 1
            ? "{$order['item_count']} items"
            : substr($order['product_names'], 0, 30) . (strlen($order['product_names']) > 30 ? '...' : '');

        $notif_message = "NEW ORDER: Order #{$order['checkout_id']} with {$item_text} is waiting for your review. Please accept or decline.";

        // Check if notification already exists for this order (to avoid duplicates)
        $checkNotifStmt = $pdo->prepare("
            SELECT notif_id 
            FROM notifications 
            WHERE seller_id = ? 
            AND notif_message LIKE ?
            AND notif_type = ?
        ");
        $searchPattern = "%Order #{$order['checkout_id']}%";
        $checkNotifStmt->execute([$seller_Id, $searchPattern, $notif_type]);

        // Only create notification if none exists for this order
        if ($checkNotifStmt->rowCount() == 0) {
            $insertNotifStmt = $pdo->prepare("
                INSERT INTO notifications 
                (seller_id, shoe_id, notif_message, notif_type, notif_status, created_at) 
                VALUES (?, NULL, ?, ?, 'unread', NOW())
            ");
            $insertNotifStmt->execute([
                $seller_Id,
                $notif_message,
                $notif_type
            ]);
            $notifications_created++;
        }
    }

    // ===== CHECK FOR BUYER CANCELLED ORDERS =====
    $checkCancelledStmt = $pdo->prepare("
        SELECT DISTINCT c.checkout_id, c.cancel_reason, c.updated_at, 
               b.BUYER_FIRSTNAME, b.BUYER_LASTNAME,
               COUNT(ci.checkout_id) as item_count,
               GROUP_CONCAT(DISTINCT COALESCE(i.shoe_name, ci.product_name) SEPARATOR ', ') as product_names
        FROM checkout c
        LEFT JOIN buyer b ON c.buyer_id = b.BUYER_ID
        LEFT JOIN checkout_items ci ON c.checkout_id = ci.checkout_id
        LEFT JOIN items i ON ci.product_id = i.shoe_id
        WHERE c.status = 'Cancelled' 
        AND c.cancel_reason IS NOT NULL 
        AND c.cancel_reason != ''
        AND i.seller_id = ?
        GROUP BY c.checkout_id
    ");
    $checkCancelledStmt->execute([$seller_Id]);
    $cancelledOrders = $checkCancelledStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($cancelledOrders as $order) {
        $buyer_name = trim(($order['BUYER_FIRSTNAME'] ?? '') . ' ' . ($order['BUYER_LASTNAME'] ?? ''));
        $buyer_name = !empty($buyer_name) ? $buyer_name : 'A buyer';
        
        $item_text = $order['item_count'] > 1
            ? "{$order['item_count']} items"
            : substr($order['product_names'], 0, 30) . (strlen($order['product_names']) > 30 ? '...' : '');

         $notif_message = "ORDER CANCELLED: A buyer cancelled Order #{$order['checkout_id']} ({$item_text}). Reason: {$order['cancel_reason']}";
        // $notif_message = "ORDER CANCELLED: {$buyer_name} cancelled Order #{$order['checkout_id']} ({$item_text}). Reason: {$order['cancel_reason']}";

        // Check if notification already exists (avoid duplicates)
        $checkNotifStmt = $pdo->prepare("
            SELECT notif_id 
            FROM notifications 
            WHERE seller_id = ? 
            AND notif_message LIKE ?
            AND notif_type = 'buyer_cancelled'
        ");
        $searchPattern = "%Order #{$order['checkout_id']}%";
        $checkNotifStmt->execute([$seller_Id, $searchPattern]);

        if ($checkNotifStmt->rowCount() == 0) {
            $insertNotifStmt = $pdo->prepare("
                INSERT INTO notifications 
                (seller_id, shoe_id, notif_message, notif_type, notif_status, created_at) 
                VALUES (?, NULL, ?, 'buyer_cancelled', 'unread', NOW())
            ");
            $insertNotifStmt->execute([$seller_Id, $notif_message]);
            $notifications_created++;
        }
    }

    // ===== CHECK FOR RECEIVED ORDERS =====
    $checkReceivedStmt = $pdo->prepare("
        SELECT DISTINCT c.checkout_id, c.updated_at,
               b.BUYER_FIRSTNAME, b.BUYER_LASTNAME,
               COUNT(ci.checkout_id) as item_count,
               GROUP_CONCAT(DISTINCT COALESCE(i.shoe_name, ci.product_name) SEPARATOR ', ') as product_names
        FROM checkout c
        LEFT JOIN buyer b ON c.buyer_id = b.BUYER_ID
        LEFT JOIN checkout_items ci ON c.checkout_id = ci.checkout_id
        LEFT JOIN items i ON ci.product_id = i.shoe_id
        WHERE c.status = 'Completed-order'
        AND i.seller_id = ?
        GROUP BY c.checkout_id
    ");
    $checkReceivedStmt->execute([$seller_Id]);
    $receivedOrders = $checkReceivedStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($receivedOrders as $order) {
        $buyer_name = trim(($order['BUYER_FIRSTNAME'] ?? '') . ' ' . ($order['BUYER_LASTNAME'] ?? ''));
        $buyer_name = !empty($buyer_name) ? $buyer_name : 'The buyer';
        
        $item_text = $order['item_count'] > 1
            ? "their {$order['item_count']} items"
            : substr($order['product_names'], 0, 30) . (strlen($order['product_names']) > 30 ? '...' : '');

        $notif_message = "ORDER RECEIVED: A buyer has received {$item_text} from Order #{$order['checkout_id']}. Transaction completed successfully!";
        // $notif_message = "ORDER RECEIVED: {$buyer_name} has received {$item_text} from Order #{$order['checkout_id']}. Transaction completed successfully!";

        // Check if notification already exists (avoid duplicates)
        $checkNotifStmt = $pdo->prepare("
            SELECT notif_id 
            FROM notifications 
            WHERE seller_id = ? 
            AND notif_message LIKE ?
            AND notif_type = 'order_received'
        ");
        $searchPattern = "%Order #{$order['checkout_id']}%";
        $checkNotifStmt->execute([$seller_Id, $order['checkout_id']]);

        if ($checkNotifStmt->rowCount() == 0) {
            $insertNotifStmt = $pdo->prepare("
                INSERT INTO notifications 
                (seller_id, shoe_id, notif_message, notif_type, notif_status, created_at) 
                VALUES (?, NULL, ?, 'order_received', 'unread', NOW())
            ");
            $insertNotifStmt->execute([$seller_Id, $notif_message]);
            $notifications_created++;
        }
    }
    echo json_encode([
        'success' => true,
        'notifications_created' => $notifications_created,
        'items_checked' => count($itemsToCheck)
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>