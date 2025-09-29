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

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Get tab filter
    $status = isset($_GET['delivery_status']) ? $_GET['delivery_status'] : 'Pending';

    $stmt = $pdo->prepare("SELECT * FROM deliveries WHERE delivery_status = :delivery_status AND seller_id = :seller_id");
    $stmt->execute(['delivery_status' => $status, 'seller_id' => $seller_Id]);
    $deliveries = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("DB Connection failed: " . $e->getMessage());
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delivery</title>
    <link rel="stylesheet" href="css/sidebar.css">
    <link rel="stylesheet" href="css/myitems.css">
    <link rel="stylesheet" href="css/inventory.css">
    <link rel="stylesheet" href="css/delivery.css">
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
                    <h1>Delivery</h1>
                    <div class="header-actions">
                        <div class="profile-circle">
                            <img src="images/profile.jpg" alt="Profile" class="profile-img">
                        </div>
                    </div>
                </header>

                <!-- Delivery Table -->
                <div class="delivery-tabs">
                    <a href="delivery.php?delivery_status=Pending" class="delivery-tab <?= ($status=='Pending'?'active':'') ?>">Pending Delivery</a>
                    <a href="delivery.php?delivery_status=In Transit" class="delivery-tab <?= ($status=='In Transit'?'active':'') ?>">In Transit</a>
                    <a href="delivery.php?delivery_status=Delivered" class="delivery-tab <?= ($status=='Delivered'?'active':'') ?>">Delivered</a>
                    <a href="delivery.php?delivery_status=Picked Up" class="delivery-tab <?= ($status=='Picked Up'?'active':'') ?>">Picked Up</a>
                </div>

                <!-- Card Container -->
                <div class="delivery-card">
                    <table class="delivery-table">
                        <thead>
                            <tr>
                                <th>Delivery ID</th>
                                <th>Name</th>
                                <th>Size</th>
                                <th>Color</th>
                                <th>Quantity</th>
                                <th>Delivery Date</th>
                                <th>Payment</th>
                                <th>Buyer</th>
                                <th>Total Price</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($deliveries): ?>
                                <?php foreach ($deliveries as $row): ?>
                                <tr>
                                    <td>#<?= htmlspecialchars($row['delivery_id']) ?></td>
                                    <td><?= htmlspecialchars($row['item_name']) ?></td>
                                    <td><?= htmlspecialchars($row['item_size']) ?></td>
                                    <td><?= htmlspecialchars($row['item_color']) ?></td>
                                    <td><?= htmlspecialchars($row['item_quantity']) ?></td>
                                    <td><?= htmlspecialchars($row['delivery_date']) ?></td>
                                    <td><?= htmlspecialchars($row['payment']) ?></td>
                                    <td><?= htmlspecialchars($row['buyer']) ?></td>
                                    <td>₱<?= number_format($row['total_price'], 2) ?></td>
                                    <td>
                                        <!-- <button class="delivery-action-btn">
                                            <i class="fas fa-ellipsis-h"></i>
                                        </button> -->
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="9">No deliveries found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        </main>

    </div>
</body>
</html>