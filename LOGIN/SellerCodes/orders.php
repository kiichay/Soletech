<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php");
    exit;
}

$seller_Id = $_SESSION["user_id"];

//image handling function
function getFirstProductImage($imageJson) {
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
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// AUTO-CHECK FOR NEW PENDING ORDERS AND CREATE NOTIFICATIONS
try {
    // Get all pending orders for this seller
    $checkOrdersStmt = $conn->prepare("
        SELECT DISTINCT c.checkout_id, c.created_at,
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
        $checkNotifStmt = $conn->prepare("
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
            $insertNotifStmt = $conn->prepare("
                INSERT INTO notifications 
                (seller_id, shoe_id, notif_message, notif_type, notif_status, created_at) 
                VALUES (?, NULL, ?, ?, 'unread', NOW())
            ");
            $insertNotifStmt->execute([
                $seller_Id, 
                $notif_message,
                $notif_type
            ]);
        }
    }
} catch (Exception $e) {
    // Silent fail - don't interrupt page load
    error_log("Order notification check error: " . $e->getMessage());
}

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
                    
                    // Update stock for each item and record stock out
                    foreach ($orderItems as $item) {
                        // Reduce stock in items table
                        $updateStmt = $conn->prepare("
                            UPDATE items 
                            SET shoe_stock = shoe_stock - ? 
                            WHERE shoe_id = ? AND seller_id = ?
                        ");
                        $updateStmt->execute([$item['quantity'], $item['product_id'], $seller_Id]);
                        
                        // Record stock out in stock_in_out table
                        $stockOutStmt = $conn->prepare("
                            INSERT INTO stock_in_out (shoe_id, seller_id, movement_type, restock_quantity, created_at) 
                            VALUES (?, ?, 'OUT', ?, NOW())
                        ");
                        $stockOutStmt->execute([$item['product_id'], $seller_Id, $item['quantity']]);
                    }
                    
                    // Update order status to accepted
                    $statusStmt = $conn->prepare("UPDATE checkout SET status = 'To Receive' WHERE checkout_id = ?");
                    $statusStmt->execute([$checkout_id]);

                    // Commit transaction
                    $conn->commit();

                    // MARK NOTIFICATION AS READ - seller notif
                    try {
                        $updateOrderNotifStmt = $conn->prepare("
                            UPDATE notifications 
                            SET notif_status = 'read' 
                            WHERE seller_id = ? 
                            AND notif_type = 'new_order'
                            AND notif_message LIKE ?
                            AND notif_status = 'unread'
                        ");
                        $orderSearchPattern = "%Order #{$checkout_id}%";
                        $updateOrderNotifStmt->execute([$seller_Id, $orderSearchPattern]);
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
                        $buyerMessage = "Great news! Your order #" . $checkout_id . " has been accepted by the seller and is now being processed. You'll receive updates as your order progresses.";
                        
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
                    
                    echo json_encode(['success' => true, 'message' => 'Order accepted and inventory updated']);
                } catch (Exception $e) {
                    // Rollback transaction on error
                    $conn->rollback();
                    throw $e;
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
                            $buyerMessage = "We're sorry, but your order #" . $checkout_id . " has been cancelled. Reason: " . $decline_reason . " If you have any questions, please contact support.";
                    
                            $insertBuyerNotif = $conn->prepare("
                                INSERT INTO buyer_notifications 
                                (buyer_id, checkout_id, notif_message, notif_type, notif_status, created_at) 
                                VALUES (?, ?, ?, 'order_declined', 'unread', NOW())
                            ");
                            $insertBuyerNotif->execute([$buyerData['buyer_id'], $checkout_id, $buyerMessage]);
                        }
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
                $stmt = $conn->prepare("UPDATE checkout SET status = 'Completed' WHERE checkout_id = ?");
                $stmt->execute([$checkout_id]);

                // Prevent duplicate insert into deliveries
                $checkDelivery = $conn->prepare("SELECT delivery_id FROM deliveries WHERE checkout_id = ?");
                $checkDelivery->execute([$checkout_id]);

                if ($checkDelivery->rowCount() == 0) {
                    $delivery = $conn->prepare("INSERT INTO deliveries (checkout_id, seller_id, total_price, delivery_status, shipping_fee)
                                                    VALUES (?, ?, ?, ?, ?)
                                                ");
                    $delivery->execute([$checkout_id, $seller_Id, NULL, 'Pending', NULL]);
                }
                
                // CREATE BUYER NOTIFICATION for order ready for delivery/pickup
                try {
                    // Get buyer_id and payment method from checkout
                    $buyerStmt = $conn->prepare("SELECT buyer_id, payment_method, payMethod_date FROM checkout WHERE checkout_id = ?");
                    $buyerStmt->execute([$checkout_id]);
                    $buyerData = $buyerStmt->fetch(PDO::FETCH_ASSOC);
            
                    if ($buyerData) {
                        $payment = strtolower($buyerData['payment_method']);
                
                        // For delivery orders
                        if (in_array($payment, ['gcash-delivery', 'cash-delivery'])) {
                            // Check if notification already exists
                            $checkBuyerNotif = $conn->prepare("
                                SELECT notif_id FROM buyer_notifications 
                                WHERE buyer_id = ? AND checkout_id = ? AND notif_type = 'order_in_transit'
                            ");
                            $checkBuyerNotif->execute([$buyerData['buyer_id'], $checkout_id]);
                    
                            if ($checkBuyerNotif->rowCount() == 0) {
                                $buyerMessage = "Your order #" . $checkout_id . " is being prepared for delivery! It will be in transit soon. Please keep your phone nearby for delivery updates.";
                        
                                $insertBuyerNotif = $conn->prepare("
                                    INSERT INTO buyer_notifications 
                                    (buyer_id, checkout_id, notif_message, notif_type, notif_status, created_at) 
                                    VALUES (?, ?, ?, 'order_in_transit', 'unread', NOW())
                                ");
                                $insertBuyerNotif->execute([$buyerData['buyer_id'], $checkout_id, $buyerMessage]);
                            }
                        }
                
                        // For pickup orders
                        if (in_array($payment, ['gcash-pickup', 'cash-pickup'])) {
                            // Check if notification already exists
                            $checkBuyerNotif = $conn->prepare("
                                SELECT notif_id FROM buyer_notifications 
                                WHERE buyer_id = ? AND checkout_id = ? AND notif_type = 'order_ready_pickup'
                            ");
                            $checkBuyerNotif->execute([$buyerData['buyer_id'], $checkout_id]);
                            
                            if ($checkBuyerNotif->rowCount() == 0) {
                                $pickupDate = $buyerData['payMethod_date'] ? date('F j, Y', strtotime($buyerData['payMethod_date'])) : 'the scheduled date';
                                $buyerMessage = "Your order #" . $checkout_id . " is ready for pickup! Please collect it by " . $pickupDate . ". Don't forget to bring a valid ID.";
                        
                                $insertBuyerNotif = $conn->prepare("
                                    INSERT INTO buyer_notifications 
                                    (buyer_id, checkout_id, notif_message, notif_type, notif_status, created_at) 
                                    VALUES (?, ?, ?, 'order_ready_pickup', 'unread', NOW())
                                ");
                                $insertBuyerNotif->execute([$buyerData['buyer_id'], $checkout_id, $buyerMessage]);
                            }
                        }
                    }
                } catch (Exception $e) {
                    error_log("Buyer notification creation error: " . $e->getMessage());
                }
        
                echo json_encode(['success' => true, 'message' => 'Order completed']);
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
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error updating order: ' . $e->getMessage()]);
    }
    exit;
}

// Get order details for modal
if (isset($_GET['get_order_details']) && isset($_GET['checkout_id'])) {
    header('Content-Type: application/json');
    
    $checkout_id = $_GET['checkout_id'];
    
    try {
        // Get checkout details with buyer information
        $stmt = $conn->prepare("
            SELECT c.*, b.BUYER_FIRSTNAME as fname, b.BUYER_LASTNAME as lname, 
                   b.BUYER_EMAIL as email, b.BUYER_CONTACTNUMBER as buyer_contact
            FROM checkout c
            LEFT JOIN buyer b ON c.buyer_id = b.BUYER_ID
            WHERE c.checkout_id = ?
        ");
        $stmt->execute([$checkout_id]);
        $checkout = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$checkout) {
            echo json_encode(['success' => false, 'message' => 'Order not found']);
            exit;
        }
        
        $stmt = $conn->prepare("
            SELECT c.*, b.BUYER_FIRSTNAME as fname, b.BUYER_LASTNAME as lname, 
                   b.BUYER_EMAIL as email, b.BUYER_CONTACTNUMBER as buyer_contact
            FROM checkout c
            LEFT JOIN buyer b ON c.buyer_id = b.BUYER_ID
            WHERE c.checkout_id = ?
        ");
        $stmt->execute([$checkout_id]);
        $checkout = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$checkout) {
            echo json_encode(['success' => false, 'message' => 'Order not found']);
            exit;
        }
        
        // Use the EXACT same query and logic as fetch-checkoutOrders.php
        $stmt = $conn->prepare("
            SELECT 
                ci.*,
                i.shoe_id,
                i.shoe_name,
                i.shoe_image,
                i.shoe_price,
                COALESCE(ci.product_name, i.shoe_name) as display_name,
                COALESCE(ci.product_price, i.shoe_price) as display_price
            FROM checkout_items ci
            LEFT JOIN items i ON ci.product_id = i.shoe_id
            WHERE ci.checkout_id = ?
            AND i.seller_id = ?
        ");
        $stmt->execute([$checkout_id, $seller_Id]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Process items with correct image handling
        foreach ($items as &$item) {
            $image = null;
            if (!empty($item['shoe_image'])) {
                $image = getFirstProductImage($item['shoe_image']);
            }
            
            $item['image'] = $image ?? './images/placeholder.jpg';
            $item['product_name'] = $item['display_name'] ?? 'Unknown Product';
            $item['product_price'] = $item['display_price'] ?? 0;
        }
        
        // Calculate payMethod date if not set (1 week from order date)
        if (empty($checkout['payMethod_date'])) {
            $order_date = new DateTime($checkout['created_at']);
            $order_date->add(new DateInterval('P7D')); // Add 7 days
            $checkout['payMethod_date'] = $order_date->format('Y-m-d');
            
            $update_stmt = $conn->prepare("UPDATE checkout SET payMethod_date = ? WHERE checkout_id = ?");
            $update_stmt->execute([$checkout['payMethod_date'], $checkout_id]);
        }
        
        $checkout['items'] = $items;
        
        echo json_encode(['success' => true, 'order' => $checkout]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error fetching order details: ' . $e->getMessage()]);
    }
    exit;
}

// Fetch orders by status
function getOrdersByStatus($conn, $status, $seller_id) {
    try {
        $stmt = $conn->prepare("
            SELECT DISTINCT c.*, 
                   b.BUYER_FIRSTNAME as fname, 
                   b.BUYER_LASTNAME as lname, 
                   b.BUYER_EMAIL as email, 
                   b.BUYER_CONTACTNUMBER as buyer_contact,
                   COUNT(ci.checkout_id) as item_count,
                   GROUP_CONCAT(DISTINCT COALESCE(i.shoe_name, ci.product_name) SEPARATOR ', ') as product_names
            FROM checkout c
            LEFT JOIN buyer b ON c.buyer_id = b.BUYER_ID
            LEFT JOIN checkout_items ci ON c.checkout_id = ci.checkout_id
            LEFT JOIN items i ON ci.product_id = i.shoe_id
            WHERE c.status = ? AND i.seller_id = ?
            GROUP BY c.checkout_id
            ORDER BY c.created_at DESC
        ");
        $stmt->execute([$status, $seller_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error in getOrdersByStatus: " . $e->getMessage());
        return [];
    }
}

$pendingOrders = getOrdersByStatus($conn, 'Pending', $seller_Id);
$processingOrders = getOrdersByStatus($conn, 'To Receive', $seller_Id);
$completedOrders = getOrdersByStatus($conn, 'Completed-order', $seller_Id);
$cancelledOrders = getOrdersByStatus($conn, 'Cancelled', $seller_Id);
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
                <li><a href="orders.php" class="active">Orders</a></li>
                <li><a href="seller_inbox.php">Inbox</a></li>
                <li><a href="notification.php">Notification</a></li>
                <li><a href="delivery.php">Delivery</a></li>
                <li><a href="designs.php">Designs</a></li>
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
                    <div class="profile-circle">
                        <img src="images/profile.jpg" alt="Profile" class="profile-img">
                    </div>
                </div>
            </header>

            <!-- Orders Content -->
            <div class="">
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
                                    <th></th>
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
                                        <tr>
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
                                            <td>
                                                <div class="action-buttons">
                                                    <button class="action-btn more-btn" onclick="viewOrderDetails(<?= $order['checkout_id'] ?>)">
                                                        View
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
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
                                    <th></th>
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
                                        <tr>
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
                                                <div class="action-buttons">
                                                    <button class="action-btn more-btn" onclick="viewOrderDetails(<?= $order['checkout_id'] ?>)">
                                                        View
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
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
                                        <tr>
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
                                    <th></th>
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
                                        <tr>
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
                                            <td>
                                                <div class="action-buttons">
                                                    <button class="action-btn more-btn" onclick="viewOrderDetails(<?= $order['checkout_id'] ?>)">
                                                        View
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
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

    <script src="js/orders.js"></script>
</body>
</html>