<?php
session_start();

 if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php"); // redirect if not logged in
    exit;
}

$seller_Id = $_SESSION["user_id"];

// Database connection
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

$notifications = []; 
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Fetch notifications depending on filter
    $sql = "SELECT * FROM notifications WHERE seller_id = ? ";
    if ($filter === 'unread') {
        $sql .= "AND notif_status = 'unread' ";
    }
    $sql .= "ORDER BY created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$seller_Id]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("DB Connection failed: " . $e->getMessage());
}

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
                    <li><a href="inventory.php" class="active">Inventory</a></li>
                    <li><a href="orders.php">Orders</a></li>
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
                    <h1>Notification</h1>
                    <div class="header-actions">
                        <div class="profile-circle">
                            <img src="images/profile.jpg" alt="Profile" class="profile-img">
                        </div>
                    </div>
                </header>

                <!-- Notifications Section -->
                <section class="notifications">
                    <div class="notif-header">
                        <span>Today</span>
                        <div class="filter-btns">
                            <a href="notification.php?filter=all">
                                <button class="<?php echo ($filter=='all') ? 'active' : ''; ?>">All</button>
                            </a>
                            <a href="notification.php?filter=unread">
                                <button class="<?php echo ($filter=='unread') ? 'active' : ''; ?>">Unread</button>
                            </a>
                        </div>
                    </div>
    
                    <?php
                    $today = date("Y-m-d");
                    $thisWeek = date("Y-m-d", strtotime("-7 days"));

                    if (!empty($notifications)) {
                        foreach ($notifications as $notif) {
                            $date = date("Y-m-d", strtotime($notif['created_at']));
    
                            if ($date == $today) {
                                echo '<div class="notif-card '.($notif['notif_status']=="unread" ? "unread" : "").'">'
                                    .htmlspecialchars($notif['notif_message']).'</div>';
                            }
                        }
                    } else {
                        echo "<p>No notifications found.</p>";
                    }
                    ?>

                    <div class="notif-header"><span>This Week</span></div>
    
                    <?php
                    if (!empty($notifications)) {
                        foreach ($notifications as $notif) {
                            $date = date("Y-m-d", strtotime($notif['created_at']));

                            if ($date < $today && $date >= $thisWeek) {
                                echo '<div class="notif-card '.($notif['notif_status']=="unread" ? "unread" : "").'">'
                                    .htmlspecialchars($notif['notif_message']).'</div>';
                            }
                        }
                    }
                    ?>
                </section>

            </div>
        </main>

    </div>
</body>
</html>