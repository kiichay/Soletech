<?php 
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php");
    exit;
}

include './db-connect.php';  // Include database connection
include './sidebar.php';  // Include sidebar

$buyer_Id = $_SESSION["user_id"];

// Database connection
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

$buyer_notifications = []; 
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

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
    $toReceiveStmt->execute([$buyer_Id]);
    $toReceiveOrders = $toReceiveStmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($toReceiveOrders as $order) {
        $checkStmt = $pdo->prepare("
            SELECT notif_id 
            FROM buyer_notifications 
            WHERE buyer_id = ? 
            AND checkout_id = ? 
            AND notif_type = 'order_accepted'
        ");
        $checkStmt->execute([$buyer_Id, $order['checkout_id']]);
        
        if ($checkStmt->rowCount() == 0) {
            $message = "Great news! Your order #" . $order['checkout_id'] . " has been accepted by the seller and is now being processed. You'll receive updates as your order progresses.";
            
            $insertStmt = $pdo->prepare("
                INSERT INTO buyer_notifications 
                (buyer_id, checkout_id, notif_message, notif_type, notif_status, created_at) 
                VALUES (?, ?, ?, 'order_accepted', 'unread', NOW())
            ");
            $insertStmt->execute([$buyer_Id, $order['checkout_id'], $message]);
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
    $completedStmt->execute([$buyer_Id]);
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
            $checkStmt->execute([$buyer_Id, $order['checkout_id']]);
            
            if ($checkStmt->rowCount() == 0) {
                $message = "Your order #" . $order['checkout_id'] . " is being prepared for delivery! It will be in transit soon. Please keep your phone nearby for delivery updates.";
                
                $insertStmt = $pdo->prepare("
                    INSERT INTO buyer_notifications 
                    (buyer_id, checkout_id, notif_message, notif_type, notif_status, created_at) 
                    VALUES (?, ?, ?, 'order_in_transit', 'unread', NOW())
                ");
                $insertStmt->execute([$buyer_Id, $order['checkout_id'], $message]);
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
            $checkStmt->execute([$buyer_Id, $order['checkout_id']]);
            
            if ($checkStmt->rowCount() == 0) {
                $pickupDate = $order['payMethod_date'] ? date('F j, Y', strtotime($order['payMethod_date'])) : 'the scheduled date';
                $message = "Your order #" . $order['checkout_id'] . " is ready for pickup! Please collect it by " . $pickupDate . ". Don't forget to bring a proof of identity.";
                
                $insertStmt = $pdo->prepare("
                    INSERT INTO buyer_notifications 
                    (buyer_id, checkout_id, notif_message, notif_type, notif_status, created_at) 
                    VALUES (?, ?, ?, 'order_ready_pickup', 'unread', NOW())
                ");
                $insertStmt->execute([$buyer_Id, $order['checkout_id'], $message]);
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
    $completedOrderStmt->execute([$buyer_Id]);
    $completedOrdersList = $completedOrderStmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($completedOrdersList as $order) {
        $checkStmt = $pdo->prepare("
            SELECT notif_id 
            FROM buyer_notifications 
            WHERE buyer_id = ? 
            AND checkout_id = ? 
            AND notif_type = 'order_received'
        ");
        $checkStmt->execute([$buyer_Id, $order['checkout_id']]);
        
        if ($checkStmt->rowCount() == 0) {
            $message = "Thank you for your order #" . $order['checkout_id'] . "! We hope you love your purchase. Please take a moment to rate your experience and share your feedback.";
            
            $insertStmt = $pdo->prepare("
                INSERT INTO buyer_notifications 
                (buyer_id, checkout_id, notif_message, notif_type, notif_status, created_at) 
                VALUES (?, ?, ?, 'order_received', 'unread', NOW())
            ");
            $insertStmt->execute([$buyer_Id, $order['checkout_id'], $message]);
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
    $cancelledStmt->execute([$buyer_Id]);
    $cancelledOrders = $cancelledStmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($cancelledOrders as $order) {
        if (empty($order['decline_reason'])) {
            continue; 
        }
        
        $checkStmt = $pdo->prepare("
            SELECT notif_id 
            FROM buyer_notifications 
            WHERE buyer_id = ? 
            AND checkout_id = ? 
            AND notif_type = 'order_declined'
        ");
        $checkStmt->execute([$buyer_Id, $order['checkout_id']]);
        
        if ($checkStmt->rowCount() == 0) {
            
            // $reason = '';
            // if (!empty($order['decline_reason'])) {
            //     $reason = " Reason: " . $order['decline_reason'];
            // } 
            // elseif (!empty($order['cancel_reason'])) {
            //     $reason = " Reason: " . $order['cancel_reason'];
            // }
            $reason = " Reason: " . $order['decline_reason'];
            $message = "We're sorry, but your order #" . $order['checkout_id'] . " has been cancelled" . $reason . " If you have any questions, please contact support.";
            $insertStmt = $pdo->prepare("
                INSERT INTO buyer_notifications 
                (buyer_id, checkout_id, notif_message, notif_type, notif_status, created_at) 
                VALUES (?, ?, ?, 'order_declined', 'unread', NOW())
            ");
            $insertStmt->execute([$buyer_Id, $order['checkout_id'], $message]);
        }
    }

    // Handle POST actions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['mark_read']) && isset($_POST['notif_id'])) {
            $stmt = $pdo->prepare("UPDATE buyer_notifications SET notif_status = 'read' WHERE notif_id = ? AND buyer_id = ?");
            $stmt->execute([$_POST['notif_id'], $buyer_Id]);
            header("Location: buyer-notification.php?filter=" . $filter);
            exit;
        }
        
        if (isset($_POST['mark_all_read'])) {
            $stmt = $pdo->prepare("UPDATE buyer_notifications SET notif_status = 'read' WHERE buyer_id = ? AND notif_status = 'unread'");
            $stmt->execute([$buyer_Id]);
            header("Location: buyer-notification.php?filter=" . $filter);
            exit;
        }
    }

    // Fetch notifications depending on filter
    $sql = "SELECT * FROM buyer_notifications WHERE buyer_id = ? ";
    if ($filter === 'unread') {
        $sql .= "AND notif_status = 'unread' ";
    }
    $sql .= "ORDER BY created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$buyer_Id]);
    $buyer_notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get unread count for badge
    $unreadStmt = $pdo->prepare("SELECT COUNT(*) as unread_count FROM buyer_notifications WHERE buyer_id = ? AND notif_status = 'unread'");
    $unreadStmt->execute([$buyer_Id]);
    $unreadCount = $unreadStmt->fetch(PDO::FETCH_ASSOC)['unread_count'];

} catch (PDOException $e) {
    die("DB Connection failed: " . $e->getMessage());
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Buyer Notifications</title>
  <link href="./output.css" rel="stylesheet">
  <link href="./styles/buyer-notification.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="flex h-screen">
  <main class="main-content flex-1 p-8 overflow-auto">
    <div class="">
      <!-- Notifications Section -->
      <section class="notifications">
        <div class="notif-header">
          <span>All Notifications</span>
          <div class="notif-actions">
            <div class="filter-btns">
              <a href="buyer-notification.php?filter=all">
                <button class="<?php echo ($filter=='all') ? 'active' : ''; ?>">All</button>
              </a>
              <a href="buyer-notification.php?filter=unread">
                <button class="<?php echo ($filter=='unread') ? 'active' : ''; ?>">
                  Unread
                  <?php if ($unreadCount > 0): ?>
                    <span class="notification-badge"><?php echo $unreadCount; ?></span>
                  <?php endif; ?>
                </button>
              </a>
            </div>
            <?php if (!empty($buyer_notifications) && $unreadCount > 0): ?>
              <form method="POST" style="display: inline;">
                <button type="submit" name="mark_all_read" class="btn-mark-all">
                  <i class="fas fa-check"></i>
                </button>
              </form>
            <?php endif; ?>
          </div>
        </div>

        <?php
        if (!empty($buyer_notifications)) {
            $today = date("Y-m-d");
            $weekAgo = date("Y-m-d", strtotime("-7 days"));
            
            // Group notifications by date
            $todayNotifs = [];
            $weekNotifs = [];
            $olderNotifs = [];
            
            foreach ($buyer_notifications as $notif) {
                $date = date("Y-m-d", strtotime($notif['created_at']));
                if ($date >= $today) {
                    $todayNotifs[] = $notif;
                } elseif ($date >= $weekAgo && $date < $today) {
                    $weekNotifs[] = $notif;
                } else {
                    $olderNotifs[] = $notif;
                }
            }
            
            // Function to render notification card
            function renderNotificationCard($notif) {
                $icon = 'fa-bell';
                $iconClass = '';
                
                switch ($notif['notif_type']) {
                    case 'order_accepted':
                        $icon = 'fa-check-circle';
                        $iconClass = 'icon-success';
                        break;
                    case 'order_declined':
                        $icon = 'fa-times-circle';
                        $iconClass = 'icon-danger';
                        break;
                    case 'order_in_transit':
                        $icon = 'fa-truck';
                        $iconClass = 'icon-info';
                        break;
                    case 'order_ready_pickup':
                        $icon = 'fa-store';
                        $iconClass = 'icon-warning';
                        break;
                    case 'order_received':
                        $icon = 'fa-star';
                        $iconClass = 'icon-primary';
                        break;
                    default:
                        $icon = 'fa-shopping-bag';
                }
                ?>
                <div class="notif-card notif-<?php echo $notif['notif_type']; ?> <?php echo $notif['notif_status'] == 'unread' ? 'unread' : ''; ?>">
                    <div class="notif-content">
                        <div class="notif-icon <?php echo $iconClass; ?>">
                            <i class="fas <?php echo $icon; ?>"></i>
                        </div>
                        <div class="notif-text">
                            <p><?php echo htmlspecialchars($notif['notif_message']); ?></p>
                            <span class="notif-time"><?php echo date('M j, g:i A', strtotime($notif['created_at'])); ?></span>
                        </div>
                    </div>
                    <div class="notif-actions-btn">
                        <?php if ($notif['notif_status'] == 'unread'): ?>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="notif_id" value="<?php echo $notif['notif_id']; ?>">
                                <button type="submit" name="mark_read" class="mark-read-btn" title="Mark as read">
                                    <i class="fas fa-check"></i>
                                </button>
                            </form>
                        <?php endif; ?>
                        <?php if ($notif['checkout_id']): ?>
                            <a href="buyer-checkout.php?order_id=<?php echo $notif['checkout_id']; ?>" class="view-item-btn" title="View order">
                                <i class="fas fa-eye"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php
            }
            
            // Display Today's notifications
            if (!empty($todayNotifs)) {
                echo '<div class="notif-section-header"><i class="fas fa-calendar-day"></i><span>Today</span></div>';
                foreach ($todayNotifs as $notif) {
                    renderNotificationCard($notif);
                }
            }
            
            // Display This Week's notifications
            if (!empty($weekNotifs)) {
                echo '<div class="notif-section-header"><i class="fas fa-calendar-week"></i><span>This Week</span></div>';
                foreach ($weekNotifs as $notif) {
                    renderNotificationCard($notif);
                }
            }
            
            // Display Older notifications
            if (!empty($olderNotifs)) {
                echo '<div class="notif-section-header"><i class="fas fa-history"></i><span>Older</span></div>';
                foreach ($olderNotifs as $notif) {
                    renderNotificationCard($notif);
                }
            }
        } else {
            ?>
            <div class="empty-notifications">
                <i class="fas fa-bell-slash"></i>
                <h3>No notifications</h3>
                <p>You're all caught up! Check back later for updates.</p>
            </div>
            <?php
        }
        ?>
      </section>
    </div>
  </main>

  <script src="scripts/buyer-notification.js"></script>
</body>
</html>