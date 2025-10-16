<!DOCTYPE html>
<html>

<head>
    <link rel="stylesheet" href="css/sidebar.css">
    <link href='https://fonts.googleapis.com/css?family=Poppins' rel='stylesheet'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
            </a>
            <a href="./admin_design.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'admin_design.php') ? 'active' : ''; ?>">
                <i class="fas fa-shoe-prints"></i>
                <span>Designs</span>
            </a>
        </nav>
        <a href="/LOGIN/logout.php" class="logout-btn">
            <i class="fa fa-sign-out"></i>
            <span>Logout</span>
        </a>
    </div>

</body>

</html>