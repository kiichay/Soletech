<?php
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