<?php 
session_start();

// if (!isset($_SESSION['BUYER_ID'])) {
//     header("Location: /LOGIN/login.php");
//     exit;
// }

include './db-connect.php';  // Include database connection
include './sidebar.php';  // Include sidebar


$buyer_id = $_SESSION["BUYER_ID"];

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
            $stmt->execute([$buyer__Id]);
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
            
            // Display Today's notifications
            if (!empty($todayNotifs)) {
                echo '<div class="notif-section-header"><i class="fas fa-calendar-day"></i><span>Today</span></div>';
                
                foreach ($todayNotifs as $notif) {
                    $icon = 'fa-shopping-bag';
                    if ($notif['notif_type'] == 'order_accepted') {
                        $icon = 'fa-check-circle';
                    } elseif ($notif['notif_type'] == 'order_declined') {
                        $icon = 'fa-times-circle';
                    }
                    ?>
                    <div class="notif-card notif-<?php echo $notif['notif_type']; ?> <?php echo $notif['notif_status'] == 'unread' ? 'unread' : ''; ?>">
                        <div class="notif-content">
                            <div class="notif-icon">
                                <i class="fas <?php echo $icon; ?>"></i>
                            </div>
                            <div class="notif-text">
                                <p><?php echo htmlspecialchars($notif['notif_message']); ?></p>
                                <span class="notif-time"><?php echo date('g:i A', strtotime($notif['created_at'])); ?></span>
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
                                <a href=".php?order_id=<?php echo $notif['checkout_id']; ?>" class="view-item-btn" title="View order">
                                    <i class="fas fa-eye"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php
                }
            }
            
            // Display This Week's notifications
            if (!empty($weekNotifs)) {
                echo '<div class="notif-section-header"><i class="fas fa-calendar-week"></i><span>This Week</span></div>';
                
                foreach ($weekNotifs as $notif) {
                    $icon = 'fa-shopping-bag';
                    if ($notif['notif_type'] == 'order_accepted') {
                        $icon = 'fa-check-circle';
                    } elseif ($notif['notif_type'] == 'order_declined') {
                        $icon = 'fa-times-circle';
                    }
                    ?>
                    <div class="notif-card notif-<?php echo $notif['notif_type']; ?> <?php echo $notif['notif_status'] == 'unread' ? 'unread' : ''; ?>">
                        <div class="notif-content">
                            <div class="notif-icon">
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
                                <a href=".php?order_id=<?php echo $notif['checkout_id']; ?>" class="view-item-btn" title="View order">
                                    <i class="fas fa-eye"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php
                }
            }
            
            // Display Older notifications
            if (!empty($olderNotifs)) {
                echo '<div class="notif-section-header"><i class="fas fa-history"></i><span>Older</span></div>';
                
                foreach ($olderNotifs as $notif) {
                    $icon = 'fa-shopping-bag';
                    if ($notif['notif_type'] == 'order_accepted') {
                        $icon = 'fa-check-circle';
                    } elseif ($notif['notif_type'] == 'order_declined') {
                        $icon = 'fa-times-circle';
                    }
                    ?>
                    <div class="notif-card notif-<?php echo $notif['notif_type']; ?> <?php echo $notif['notif_status'] == 'unread' ? 'unread' : ''; ?>">
                        <div class="notif-content">
                            <div class="notif-icon">
                                <i class="fas <?php echo $icon; ?>"></i>
                            </div>
                            <div class="notif-text">
                                <p><?php echo htmlspecialchars($notif['notif_message']); ?></p>
                                <span class="notif-time"><?php echo date('M j, Y g:i A', strtotime($notif['created_at'])); ?></span>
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
                                <a href=".php?order_id=<?php echo $notif['checkout_id']; ?>" class="view-item-btn" title="View order">
                                    <i class="fas fa-eye"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php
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

  <script src="js/buyer-notification.js"></script>
</body>
</html>