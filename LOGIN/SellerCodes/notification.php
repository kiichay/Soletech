<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php");
    exit;
}

$seller_Id = $_SESSION["user_id"];

// Database connection
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";


$profile_image = $_SESSION['profile_image'] ?? 'images/profile.jpg';

if (strpos($profile_image, 'uploads/') === 0) {
    $profile_img_src = '../' . $profile_image;
} else {
    $profile_img_src = $profile_image;
}

$profile_img_src = htmlspecialchars($profile_img_src);

$notifications = [];
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Handle POST actions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['mark_read']) && isset($_POST['notif_id'])) {
            $stmt = $pdo->prepare("UPDATE notifications SET notif_status = 'read' WHERE notif_id = ? AND seller_id = ?");
            $stmt->execute([$_POST['notif_id'], $seller_Id]);
            header("Location: notification.php?filter=" . $filter);
            exit;
        }

        if (isset($_POST['mark_all_read'])) {
            $stmt = $pdo->prepare("UPDATE notifications SET notif_status = 'read' WHERE seller_id = ? AND notif_status = 'unread'");
            $stmt->execute([$seller_Id]);
            header("Location: notification.php?filter=" . $filter);
            exit;
        }
    }

    // Fetch notifications depending on filter
    $sql = "SELECT * FROM notifications WHERE seller_id = ? ";
    if ($filter === 'unread') {
        $sql .= "AND notif_status = 'unread' ";
    }
    $sql .= "ORDER BY created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$seller_Id]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get unread count for badge
    $unreadStmt = $pdo->prepare("SELECT COUNT(*) as unread_count FROM notifications WHERE seller_id = ? AND notif_status = 'unread'");
    $unreadStmt->execute([$seller_Id]);
    $unreadCount = $unreadStmt->fetch(PDO::FETCH_ASSOC)['unread_count'];

    $unreadStmt = $pdo->prepare("SELECT COUNT(m.message_id) AS unread_messages
			FROM chats c
			LEFT JOIN messages m ON c.chat_id = m.chat_id
			WHERE c.seller_id = ?
			  AND m.sender_type = 'buyer'
			  AND m.status = 'Pending'");
    $unreadStmt->execute([$seller_Id]);
    $unreadMessages = $unreadStmt->fetch(PDO::FETCH_ASSOC)['unread_messages'];
    
} catch (PDOException $e) {
    die("DB Connection failed: " . $e->getMessage());
}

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
    <title>Notification</title>
    <link rel="stylesheet" href="css/sidebar.css">
    <link rel="stylesheet" href="css/myitems.css">
    <link rel="stylesheet" href="css/inventory.css">
    <link rel="stylesheet" href="css/notification.css">
    <link rel="stylesheet" href="css/profile.css">
    <link href='https://fonts.googleapis.com/css?family=Poppins' rel='stylesheet'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>
    <div class="app-container">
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
                    <li><a href="orders.php">Orders</a></li>
                    <li><a href="seller_inbox.php">Inbox
                            <?php if ($unreadMessages > 0): ?>
                                <span class="notification-badge"><?php echo $unreadMessages; ?></span>
                            <?php endif; ?>
                        </a></li>
                    <li><a href="notification.php" class="active">Notification
                            <?php if ($unreadCount > 0): ?>
                                <span class="notification-badge"><?php echo $unreadCount; ?></span>
                            <?php endif; ?>
                        </a></li>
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
                    <h1>Notifications</h1>
                    <div class="header-actions">
                        <button class="profile-circle" onclick="openProfileModal()">
                            <img src="<?= $profile_img_src ?>" alt="Profile" class="profile-img">
                        </button>
                    </div>
                </header>

                <!-- Notifications Section -->
                <section class="notifications">
                    <div class="notif-header">
                        <span>All Notifications</span>
                        <div class="notif-actions">
                            <div class="filter-btns">
                                <a href="notification.php?filter=all">
                                    <button class="<?php echo ($filter == 'all') ? 'active' : ''; ?>">All</button>
                                </a>
                                <a href="notification.php?filter=unread">
                                    <button class="<?php echo ($filter == 'unread') ? 'active' : ''; ?>">
                                        Unread
                                        <?php if ($unreadCount > 0): ?>
                                            <span class="notification-badge"><?php echo $unreadCount; ?></span>
                                        <?php endif; ?>
                                    </button>
                                </a>
                            </div>
                            <?php if (!empty($notifications) && $unreadCount > 0): ?>
                                <form method="POST" style="display: inline;">
                                    <button type="submit" name="mark_all_read" class="btn-mark-all">
                                        <i class="fas fa-check"></i> <!--Mark All Read-->
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php
                    if (!empty($notifications)) {
                        $today = date("Y-m-d");
                        $thisWeek = date("Y-m-d", strtotime("-7 days"));

                        // Group notifications by date
                        $todayNotifs = [];
                        $weekNotifs = [];
                        $olderNotifs = [];

                        foreach ($notifications as $notif) {
                            $date = date("Y-m-d", strtotime($notif['created_at']));
                            if ($date >= $today) {
                                $todayNotifs[] = $notif;
                            } elseif ($date >= $thisWeek && $date < $today) {
                                $weekNotifs[] = $notif;
                            } else {
                                $olderNotifs[] = $notif;
                            }
                        }

                        // Display Today's notifications
                        if (!empty($todayNotifs)) {
                            echo '<div class="notif-section-header"><i class="fas fa-calendar-day"></i><span>Today</span></div>';

                            // foreach ($todayNotifs as $notif) {
                            //     $icon = $notif['notif_type'] == 'out_of_stock' ? 'fa-exclamation-triangle' : 
                            //             ($notif['notif_type'] == 'new_order' ? 'fa-shopping-cart' : 'fa-exclamation-circle');

                            //     // Extract order ID from notification message
                            //     $orderId = null;
                            //     if ($notif['notif_type'] == 'new_order') {
                            //         preg_match('/#(\d+)/', $notif['notif_message'], $matches);
                            //         if (isset($matches[1])) {
                            //             $orderId = $matches[1];
                            //         }
                            //     }
                            foreach ($todayNotifs as $notif) {
                                $icon = 'fa-bell';
                                switch ($notif['notif_type']) {
                                    case 'out_of_stock':
                                        $icon = 'fa-exclamation-triangle';
                                        break;
                                    case 'low_stock':
                                        $icon = 'fa-exclamation-circle';
                                        break;
                                    case 'new_order':
                                        $icon = 'fa-shopping-cart';
                                        break;
                                    case 'buyer_cancelled':
                                        $icon = 'fa-times-circle';
                                        break;
                                    case 'order_received':
                                        $icon = 'fa-check-circle';
                                        break;
                                }

                                // Extract order ID from notification message
                                $orderId = null;
                                if (in_array($notif['notif_type'], ['new_order', 'buyer_cancelled', 'order_received'])) {
                                    preg_match('/#(\d+)/', $notif['notif_message'], $matches);
                                    if (isset($matches[1])) {
                                        $orderId = $matches[1];
                                    }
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
                                        <?php if ($notif['shoe_id']): ?>
                                            <a href="inventory.php" class="view-item-btn" title="View in inventory">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        <?php elseif (in_array($notif['notif_type'], ['new_order', 'buyer_cancelled', 'order_received']) && $orderId): ?>
                                            <a href="orders.php" class="view-item-btn" title="View order">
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
                                $icon = 'fa-bell';
                                switch ($notif['notif_type']) {
                                    case 'out_of_stock':
                                        $icon = 'fa-exclamation-triangle';
                                        break;
                                    case 'low_stock':
                                        $icon = 'fa-exclamation-circle';
                                        break;
                                    case 'new_order':
                                        $icon = 'fa-shopping-cart';
                                        break;
                                    case 'buyer_cancelled':
                                        $icon = 'fa-times-circle';
                                        break;
                                    case 'order_received':
                                        $icon = 'fa-check-circle';
                                        break;
                                }

                                // Extract order ID from notification message
                                $orderId = null;
                                if (in_array($notif['notif_type'], ['new_order', 'buyer_cancelled', 'order_received'])) {
                                    preg_match('/#(\d+)/', $notif['notif_message'], $matches);
                                    if (isset($matches[1])) {
                                        $orderId = $matches[1];
                                    }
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
                                        <?php if ($notif['shoe_id']): ?>
                                            <a href="inventory.php" class="view-item-btn" title="View in inventory">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        <?php elseif (in_array($notif['notif_type'], ['new_order', 'buyer_cancelled', 'order_received']) && $orderId): ?>
                                            <a href="orders.php" class="view-item-btn" title="View order">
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
                                $icon = 'fa-bell';
                                switch ($notif['notif_type']) {
                                    case 'out_of_stock':
                                        $icon = 'fa-exclamation-triangle';
                                        break;
                                    case 'low_stock':
                                        $icon = 'fa-exclamation-circle';
                                        break;
                                    case 'new_order':
                                        $icon = 'fa-shopping-cart';
                                        break;
                                    case 'buyer_cancelled':
                                        $icon = 'fa-times-circle';
                                        break;
                                    case 'order_received':
                                        $icon = 'fa-check-circle';
                                        break;
                                }

                                // Extract order ID from notification message
                                $orderId = null;
                                if (in_array($notif['notif_type'], ['new_order', 'buyer_cancelled', 'order_received'])) {
                                    preg_match('/#(\d+)/', $notif['notif_message'], $matches);
                                    if (isset($matches[1])) {
                                        $orderId = $matches[1];
                                    }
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
                                        <?php if ($notif['shoe_id']): ?>
                                            <a href="inventory.php" class="view-item-btn" title="View in inventory">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        <?php elseif (in_array($notif['notif_type'], ['new_order', 'buyer_cancelled', 'order_received']) && $orderId): ?>
                                            <a href="orders.php" class="view-item-btn" title="View order">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                        <?php
                            }
                        }
                    } else {
                        // Empty state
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

    </div>

    <?php include 'profile_modal.php'; ?>

    <script src="js/profile.js"></script>
    <script src="js/notification.js"></script>
</body>

</html>