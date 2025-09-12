<?php
session_start();

 if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php"); // redirect if not logged in
    exit;
}

$seller_Id = $_SESSION["user_id"];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory</title>
    <link rel="stylesheet" href="css/sidebar.css">
    <link rel="stylesheet" href="css/myitems.css">
    <link rel="stylesheet" href="css/inventory.css">
    <link rel="stylesheet" href="css/designs.css">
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
                    <h1>Best Selling Designs</h1>
                    <div class="header-actions">
                        <div class="profile-circle">
                            <img src="images/profile.jpg" alt="Profile" class="profile-img">
                        </div>
                    </div>
                </header>

                <!-- Best Selling Designs Section -->
                <div class="designs-container">
                    <!-- <div class="designs-header">Best Selling Designs</div> -->
                    
                    <div class="designs-list">
                        <!-- Design Item 1 -->
                        <div class="design-item">
                            <img src="images/1.jpg" alt="Zion 4 PF" class="design-image">
                            <div class="design-details">
                                <div class="design-name">Zion 4 PF</div>
                                <div class="design-description">Sandal mo diha barato na lig-on pa</div>
                                <div class="design-specs">
                                    <div class="spec-group">
                                        <div class="spec-label">Category:</div>
                                        <div class="spec-value women">Women</div>
                                    </div>
                                    <div class="spec-group">
                                        <div class="spec-label">Material:</div>
                                        <div class="spec-value leather">Leather</div>
                                    </div>
                                    <div class="spec-group">
                                        <div class="spec-label">Ratings:</div>
                                        <div class="spec-value">4.5</div>
                                    </div>
                                </div>
                                <div class="design-specs">
                                    <div class="spec-group">
                                        <div class="spec-label">Colors:</div>
                                        <div class="color-dots">
                                            <div class="color-dot" style="background-color: #000;"></div>
                                            <div class="color-dot" style="background-color: #d35400;"></div>
                                            <div class="color-dot" style="background-color: #e74c3c;"></div>
                                        </div>
                                    </div>
                                    <div class="spec-group">
                                        <div class="spec-label">Sizes:</div>
                                        <div class="spec-value">38 42 36</div>
                                    </div>
                                </div>
                                <div class="sold-count">3k Sold</div>
                                <div class="made-by">
                                    Made by: <span class="shop-name">Eurry_SHOP</span>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Design Item 2 -->
                        <div class="design-item">
                            <img src="images/12.jpg" alt="Rose 5 PF" class="design-image">
                            <div class="design-details">
                                <div class="design-name">Rose 5 PF</div>
                                <div class="design-description">Sandal mo diha barato na lig-on pa</div>
                                <div class="design-specs">
                                    <div class="spec-group">
                                        <div class="spec-label">Category:</div>
                                        <div class="spec-value women">Women</div>
                                    </div>
                                    <div class="spec-group">
                                        <div class="spec-label">Material:</div>
                                        <div class="spec-value leather">Leather</div>
                                    </div>
                                    <div class="spec-group">
                                        <div class="spec-label">Ratings:</div>
                                        <div class="spec-value">5</div>
                                    </div>
                                </div>
                                <div class="design-specs">
                                    <div class="spec-group">
                                        <div class="spec-label">Colors:</div>
                                        <div class="color-dots">
                                            <div class="color-dot" style="background-color: #000;"></div>
                                            <div class="color-dot" style="background-color: #e74c3c;"></div>
                                            <div class="color-dot" style="background-color: #d35400;"></div>
                                        </div>
                                    </div>
                                    <div class="spec-group">
                                        <div class="spec-label">Sizes:</div>
                                        <div class="spec-value">38 42 36</div>
                                    </div>
                                </div>
                                <div class="sold-count">2k Sold</div>
                                <div class="made-by">
                                    Made by: <span class="shop-name">Galee_SHOP</span>
                                </div>
                            </div>
                        </div>
                        
                        
                        
                        
                    </div>
                </div>

            </div>
        </main>

    </div>
</body>
</html>