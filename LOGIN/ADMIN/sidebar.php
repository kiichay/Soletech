<?php
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

$unreadStmt = $pdo->prepare("SELECT COUNT(*) as unread_count FROM admin_notifications WHERE status = 'unread'");
$unreadStmt->execute();
$unreadCount = $unreadStmt->fetch(PDO::FETCH_ASSOC)['unread_count'] ?? 0;
?>

<!DOCTYPE html>
<html>

<head>
    <link rel="stylesheet" href="css/sidebar.css">
    <link href='https://fonts.googleapis.com/css?family=Poppins' rel='stylesheet'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        /* Notification badge styles */
        .nav-link {
            position: relative;
        }

        .notif-badge {
            position: absolute;
            top: 6px;
            right: 18px;
            background-color: red;
            color: white;
            font-size: 10px;
            font-weight: bold;
            padding: 3px 6px;
            border-radius: 50%;
            display: inline-block;
            min-width: 18px;
            text-align: center;
            line-height: 1;
        }

        .notif-badge.hidden {
            display: none;
        }
    </style>
</head>

<body>

    <div class="nav-bar">
        <div class="logo-container">
            <img src="images/logo.png" alt="Logo">
        </div>
        <nav class="nav-links">
            <a href="./admin_users.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'admin_users.php') ? 'active' : ''; ?>">
                <i class="fa fa-users"></i>
                <span>Users Management</span>
            </a>
            <a href="./admin_verification.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'admin_verification.php') ? 'active' : ''; ?>">
                <i class="fa fa-check-circle"></i>
                <span>Verification</span>
            </a>
            <a href="./admin_subscription.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'admin_subscription.php') ? 'active' : ''; ?>">
                <i class="fa fa-credit-card"></i>
                <span>Subscription</span>
            </a>
            <a href="./admin_notification.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'admin_notification.php') ? 'active' : ''; ?>">
                <i class="fa fa-bell"></i>
                <span>Notification</span>
                <span class="notif-badge <?php echo ($unreadCount > 0) ? '' : 'hidden'; ?>">
                    <?php echo htmlspecialchars($unreadCount); ?>
                </span>
            </a>
            <a href="./admin_design.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'admin_design.php') ? 'active' : ''; ?>">
                <i class="fas fa-shoe-prints"></i>
                <span>Designs</span>
            </a>
            <a href="./logs.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'logs.php') ? 'active' : ''; ?>">
                <i class="fas fa-history"></i>
                <span>Activity Logs</span>
            </a>
        </nav>
        <a href="/LOGIN/logout.php" class="logout-btn">
            <i class="fa fa-sign-out"></i>
            <span>Logout</span>
        </a>
    </div>

</body>

</html>