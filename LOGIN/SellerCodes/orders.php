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
            <div class="orders-container">
                <!-- Tabs -->
                <div class="orders-tabs">
                    <button class="tab-btn active" data-tab="pending">Pending Orders</button>
                    <button class="tab-btn" data-tab="processing">Processing Orders</button>
                    <button class="tab-btn" data-tab="pickup">To be Picked Up</button>
                    <button class="tab-btn" data-tab="completed">Completed Orders</button>
                </div>

                <!-- Pending Orders Tab -->
                <div id="pending" class="tab-content active">
                    <div class="orders-table-container">
                        <table class="orders-table">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Name</th>
                                    <th>Size & Color</th>
                                    <th>Quantity</th>
                                    <th>Order Date</th>
                                    <th>Payment</th>
                                    <th>Buyer</th>
                                    <th>Total Price</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                        <td class="border px-4 py-2">#001</td>
                        <td class="border px-4 py-2">SANDAL - 36, BLACK</td>
                        <td class="border px-4 py-2">36 / Black</td>
                        <td class="border px-4 py-2">5</td>
                        <td class="border px-4 py-2">04-14-25</td>
                        <td class="border px-4 py-2">E-CASH</td>
                        <td class="border px-4 py-2">James Canlas</td>
                        <td class="border px-4 py-2">₱2300.00</td>
                        <td class="border px-4 py-2">
                            <button class="bg-green-500 text-white px-3 py-1 rounded">Accept</button>
                            <button class="bg-red-500 text-white px-3 py-1 rounded">Decline</button>
                        </td>
                    </tr>


                                <?php if (empty($pendingOrders)): ?>
                                    <tr>
                                        <td colspan="9" class="empty-state">
                                            <i class="fas fa-inbox"></i>
                                            <p>No pending orders</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($pendingOrders as $order): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($order['order_id']) ?></td>
                                            <td><?= htmlspecialchars($order['buyer_name']) ?></td>
                                            <td><?= htmlspecialchars($order['size_color']) ?></td>
                                            <td><?= htmlspecialchars($order['quantity']) ?></td>
                                            <td><?= date('m-d-y', strtotime($order['order_date'])) ?></td>
                                            <td><?= htmlspecialchars($order['payment_method']) ?></td>
                                            <td><?= htmlspecialchars($order['buyer_user']) ?></td>
                                            <td>₱<?= number_format($order['total_price'], 2) ?></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <button class="action-btn accept-btn" onclick="updateOrderStatus('<?= $order['order_id'] ?>', 'accept')">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                    <button class="action-btn decline-btn" onclick="updateOrderStatus('<?= $order['order_id'] ?>', 'decline')">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                    <button class="action-btn more-btn">
                                                        •••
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
                                    <th>Name</th>
                                    <th>Size & Color</th>
                                    <th>Quantity</th>
                                    <th>Order Date</th>
                                    <th>Payment</th>
                                    <th>Buyer</th>
                                    <th>Total Price</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($processingOrders)): ?>
                                    <tr>
                                        <td colspan="9" class="empty-state">
                                            <i class="fas fa-cogs"></i>
                                            <p>No processing orders</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($processingOrders as $order): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($order['order_id']) ?></td>
                                            <td><?= htmlspecialchars($order['buyer_name']) ?></td>
                                            <td><?= htmlspecialchars($order['size_color']) ?></td>
                                            <td><?= htmlspecialchars($order['quantity']) ?></td>
                                            <td><?= date('m-d-y', strtotime($order['order_date'])) ?></td>
                                            <td><?= htmlspecialchars($order['payment_method']) ?></td>
                                            <td><?= htmlspecialchars($order['buyer_user']) ?></td>
                                            <td>₱<?= number_format($order['total_price'], 2) ?></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <button class="action-btn view-btn" onclick="updateOrderStatus('<?= $order['order_id'] ?>', 'to_pickup')">
                                                        <i class="fas fa-arrow-right"></i>
                                                    </button>
                                                    <button class="action-btn more-btn">
                                                        •••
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

                <!-- Pickup Orders Tab -->
                <div id="pickup" class="tab-content">
                    <div class="orders-table-container">
                        <table class="orders-table">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Name</th>
                                    <th>Size & Color</th>
                                    <th>Quantity</th>
                                    <th>Order Date</th>
                                    <th>Payment</th>
                                    <th>Buyer</th>
                                    <th>Total Price</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($pickupOrders)): ?>
                                    <tr>
                                        <td colspan="9" class="empty-state">
                                            <i class="fas fa-truck"></i>
                                            <p>No orders for pickup</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($pickupOrders as $order): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($order['order_id']) ?></td>
                                            <td><?= htmlspecialchars($order['buyer_name']) ?></td>
                                            <td><?= htmlspecialchars($order['size_color']) ?></td>
                                            <td><?= htmlspecialchars($order['quantity']) ?></td>
                                            <td><?= date('m-d-y', strtotime($order['order_date'])) ?></td>
                                            <td><?= htmlspecialchars($order['payment_method']) ?></td>
                                            <td><?= htmlspecialchars($order['buyer_user']) ?></td>
                                            <td>₱<?= number_format($order['total_price'], 2) ?></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <button class="action-btn accept-btn" onclick="updateOrderStatus('<?= $order['order_id'] ?>', 'complete')">
                                                        <i class="fas fa-check-double"></i>
                                                    </button>
                                                    <button class="action-btn more-btn">
                                                        •••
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
                <div id="completed" class="tab-content">
                    <div class="orders-table-container">
                        <table class="orders-table">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Name</th>
                                    <th>Size & Color</th>
                                    <th>Quantity</th>
                                    <th>Order Date</th>
                                    <th>Payment</th>
                                    <th>Buyer</th>
                                    <th>Total Price</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($completedOrders)): ?>
                                    <tr>
                                        <td colspan="9" class="empty-state">
                                            <i class="fas fa-check-circle"></i>
                                            <p>No completed orders</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($completedOrders as $order): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($order['order_id']) ?></td>
                                            <td><?= htmlspecialchars($order['buyer_name']) ?></td>
                                            <td><?= htmlspecialchars($order['size_color']) ?></td>
                                            <td><?= htmlspecialchars($order['quantity']) ?></td>
                                            <td><?= date('m-d-y', strtotime($order['order_date'])) ?></td>
                                            <td><?= htmlspecialchars($order['payment_method']) ?></td>
                                            <td><?= htmlspecialchars($order['buyer_user']) ?></td>
                                            <td>₱<?= number_format($order['total_price'], 2) ?></td>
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
            </div>
        </div>
    </main>

    <script src="js/orders.js"></script>
</body>
</html>


<?php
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

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    $order_id = $_POST['order_id'] ?? '';
    $action = $_POST['action'];
    
    switch ($action) {
        case 'accept':
            $stmt = $conn->prepare("UPDATE orders SET status = 'processing' WHERE order_id = ?");
            $stmt->execute([$order_id]);
            echo json_encode(['success' => true, 'message' => 'Order accepted']);
            break;
            
        case 'decline':
            $stmt = $conn->prepare("UPDATE orders SET status = 'declined' WHERE order_id = ?");
            $stmt->execute([$order_id]);
            echo json_encode(['success' => true, 'message' => 'Order declined']);
            break;
            
        case 'to_pickup':
            $stmt = $conn->prepare("UPDATE orders SET status = 'pickup' WHERE order_id = ?");
            $stmt->execute([$order_id]);
            echo json_encode(['success' => true, 'message' => 'Order moved to pickup']);
            break;
            
        case 'complete':
            $stmt = $conn->prepare("UPDATE orders SET status = 'completed' WHERE order_id = ?");
            $stmt->execute([$order_id]);
            echo json_encode(['success' => true, 'message' => 'Order completed']);
            break;
    }
    exit;
}

// Fetch orders by status
function getOrdersByStatus($conn, $status) {
    $stmt = $conn->prepare("SELECT * FROM orders WHERE status = ? ORDER BY created_at DESC");
    $stmt->execute([$status]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$pendingOrders = getOrdersByStatus($conn, 'pending');
$processingOrders = getOrdersByStatus($conn, 'processing');
$pickupOrders = getOrdersByStatus($conn, 'pickup');
$completedOrders = getOrdersByStatus($conn, 'completed');
?>