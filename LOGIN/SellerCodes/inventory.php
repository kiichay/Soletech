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
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Handle stock updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_stock') {
        try {
            $stmt = $pdo->prepare("UPDATE items SET shoe_stock = ? WHERE shoe_id = ?");
            $stmt->execute([
                $_POST['new_stock'], 
                $_POST['shoe_id']]);
                
            $success = "Stock updated successfully!";
        } catch (Exception $e) {
            $error = "Error updating stock: " . $e->getMessage();
        }
    }
    
    if ($_POST['action'] === 'restock_item') {
        try {
            // 1. Update stock in items table
            $stmt = $pdo->prepare("UPDATE items SET shoe_stock = shoe_stock + ? WHERE shoe_id = ?");
            $stmt->execute([$_POST['restock_amount'], $_POST['shoe_id']]);

            // 2. Insert stock movement log
            $stmt = $pdo->prepare("INSERT INTO stock_in_out (shoe_id, seller_id, movement_type, restock_quantity, created_at) 
                                   VALUES (?, ?, 'IN', ?, NOW())");
            $stmt->execute([$_POST['shoe_id'], $seller_Id, $_POST['restock_amount']]);

            $success = "Item restocked successfully!";
        } catch (Exception $e) {
            $error = "Error restocking item: " . $e->getMessage();
        }
    }
}

// Fetch inventory data with sold quantities - ONLY ACTIVE ITEMS
$stmt = $pdo->prepare("
    SELECT 
        i.shoe_id,
        i.shoe_name,
        i.shoe_category,
        i.shoe_price,
        i.shoe_stock,
        i.shoe_image,
        i.shoe_status,
        i.created_at,
        COALESCE(sold.total_sold, 0) as shoe_sold
    FROM items i
    LEFT JOIN (
        SELECT 
            shoe_id, 
            SUM(restock_quantity) as total_sold
        FROM stock_in_out 
        WHERE movement_type = 'OUT' 
        AND seller_id = ?
        GROUP BY shoe_id
    ) sold ON i.shoe_id = sold.shoe_id
    WHERE i.seller_id = ? 
    AND LOWER(i.shoe_status) = 'active'
    ORDER BY 
        CASE WHEN i.shoe_stock > 0 THEN 0 ELSE 1 END,
        i.shoe_stock DESC,
        i.created_at DESC
");
$stmt->execute([$seller_Id, $seller_Id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get total items count (including inactive) for overview
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM items WHERE seller_id = ?");
$stmt->execute([$seller_Id]);
$totalItemsCount = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Get active items count
$activeItemsCount = count($items);

// Get inactive items count
$inactiveItemsCount = $totalItemsCount - $activeItemsCount;

// Separate items by stock status (only from active items)
$inStockItems = array_filter($items, function($item) {
    return $item['shoe_stock'] > 0;
});

$outOfStockItems = array_filter($items, function($item) {
    return $item['shoe_stock'] == 0;
});

// Month filter (default current month)
$selectedMonth = isset($_GET['month']) ? $_GET['month'] : date('Y-m');

// Stock In logs - only for active items
$stmt = $pdo->prepare("
    SELECT i.shoe_name, i.shoe_image, SUM(sm.restock_quantity) AS total_in
    FROM stock_in_out sm
    JOIN items i ON sm.shoe_id = i.shoe_id
    WHERE sm.seller_id = ? 
      AND sm.movement_type = 'IN'
      AND LOWER(i.shoe_status) = 'active'
      AND DATE_FORMAT(sm.created_at, '%Y-%m') = ?
    GROUP BY sm.shoe_id, i.shoe_name, i.shoe_image
    ORDER BY i.shoe_name
");
$stmt->execute([$seller_Id, $selectedMonth]);
$stockInLogs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stock Out logs - only for active items
$stmt = $pdo->prepare("
    SELECT sm.*, i.shoe_name, i.shoe_image
    FROM stock_in_out sm
    JOIN items i ON sm.shoe_id = i.shoe_id
    WHERE sm.seller_id = ? 
      AND sm.movement_type = 'OUT'
      AND LOWER(i.shoe_status) = 'active'
      AND DATE_FORMAT(sm.created_at, '%Y-%m') = ?
    ORDER BY sm.created_at DESC
");
$stmt->execute([$seller_Id, $selectedMonth]);
$stockOutLogs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Current month display (for badge)
$currentMonth = date('M, Y');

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
                    <h1>Inventory</h1>
                    <div class="header-actions">
                        <div class="profile-circle">
                            <img src="images/profile.jpg" alt="Profile" class="profile-img">
                        </div>
                    </div>
                </header>

                <!-- Alert Messages -->
                <?php if (isset($success)): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <?php echo $success; ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <!-- Inventory Overview -->
                <section class="inventory-container">
                <section class="inventory-overview">
                    <div class="overview-card total-items">
                        <i class="fas fa-boxes"></i>
                        <div class="card-info">
                            <h3><?php echo $activeItemsCount; ?></h3>
                            <p>Active Items</p>
                        </div>
                    </div>
                    <div class="overview-card in-stock">
                        <i class="fas fa-check-circle"></i>
                        <div class="card-info">
                            <h3><?php echo count($inStockItems); ?></h3>
                            <p>In Stock</p>
                        </div>
                    </div>
                    <div class="overview-card out-of-stock">
                        <i class="fas fa-exclamation-triangle"></i>
                        <div class="card-info">
                            <h3><?php echo count($outOfStockItems); ?></h3>
                            <p>Out of Stock</p>
                        </div>
                    </div>
                    <div class="overview-card total-value">
                        <i class="fas fa-peso-sign"></i>
                        <div class="card-info">
                            <h3>₱<?php echo number_format(array_sum(array_map(function($item) { 
                                return $item['shoe_price'] * $item['shoe_stock']; 
                            }, $items)), 2); ?></h3>
                            <p>Total Value</p>
                        </div>
                    </div>
                </section>

                <!-- Main Inventory Table -->
                <section class="inventory-table-section">
                    <div class="table-header">
                        <h2>Active Inventory Items</h2>
                        <div class="table-filters">
                            <select id="statusFilter" class="filter-select">
                                <option value="all">All Active Items</option>
                                <option value="active">In Stock</option>
                                <option value="out-of-stock">Out of Stock</option>
                            </select>
                            <input type="text" id="searchInventory" class="search-input" placeholder="Search items...">
                        </div>
                    </div>

                    <div class="table-container">
                        <table class="inventory-table">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th>Item Name</th>
                                    <th>ID</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th>Stock</th>
                                    <th>Sold</th>
                                    <th>Last Restock</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="inventoryTableBody">
                                <?php if (!empty($items)): ?>
                                    <?php foreach ($items as $item): ?>
                                        <?php 
                                        $images = json_decode($item['shoe_image'], true) ?: [];
                                        $firstImage = !empty($images) ? $images[0] : 'images/placeholder.jpg';
                                        ?>
                                        <tr class="inventory-row" data-status="<?php echo strtolower($item['shoe_status']); ?>" data-name="<?php echo strtolower($item['shoe_name']); ?>">
                                            <td>
                                                <img src="<?php echo $firstImage; ?>" alt="<?php echo htmlspecialchars($item['shoe_name']); ?>" class="item-thumbnail">
                                            </td>
                                            <td class="item-name"><?php echo htmlspecialchars($item['shoe_name']); ?></td>
                                            <td>#<?php echo str_pad($item['shoe_id'], 4, '0', STR_PAD_LEFT); ?></td>
                                            <td><?php echo ucfirst($item['shoe_category']); ?></td>
                                            <td>₱<?php echo number_format($item['shoe_price'], 2); ?></td>
                                            <td>
                                                <span class="stock-quantity <?php echo $item['shoe_stock'] <= 5 ? 'low-stock' : ''; ?>">
                                                    <?php echo $item['shoe_stock']; ?> pcs
                                                </span>
                                            </td>
                                            <td>
                                                <span class="sold-quantity">
                                                    <?php echo $item['shoe_sold']; ?> pcs
                                                </span>
                                            </td>
                                            <td><?php echo date('M j, Y', strtotime($item['created_at'])); ?></td>
                                            <td>
                                                <span class="status-badge <?php echo strtolower($item['shoe_status']); ?>">
                                                    <?php echo ucfirst($item['shoe_status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <button class="btn btn-restock" onclick="openRestockModal(<?php echo $item['shoe_id']; ?>, '<?php echo htmlspecialchars($item['shoe_name']); ?>')">
                                                    Add Stock
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="10" style="text-align:center; padding:20px; color:#6c757d;">
                                            <i class="fas fa-box-open"></i><br>No active items found
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Stock In/Out Tables -->
                <section class="stock-tables">
                    <!-- STOCK IN -->
                    <div class="stock-section stock-in">
                        <div class="section-header">
                            <h3>Stock In</h3>
                            <form method="GET" class="month-filter">
                                <label for="monthPicker"></label>
                                <input type="month" id="monthPicker" name="month" value="<?php echo $selectedMonth; ?>" onchange="this.form.submit()">
                            </form>
                        </div>
                        <div class="stock-table-container">
                            <table class="stock-table">
                                <thead>
                                    <tr>
                                        <th>Item</th>
                                        <th>Item Name</th>
                                        <th>Quantity</th>
                                        <th>Restock Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($stockInLogs)): ?>
                                        <?php foreach ($stockInLogs as $log): ?>
                                            <?php 
                                            $images = json_decode($log['shoe_image'], true) ?: [];
                                            $firstImage = !empty($images) ? $images[0] : 'images/placeholder.jpg';
                                            ?>
                                            <tr>
                                                <td><img src="<?php echo $firstImage; ?>" class="stock-item-img"></td>
                                                <td><?php echo htmlspecialchars($log['shoe_name']); ?></td>
                                                <td><?php echo $log['total_in']; ?> pcs</td>
                                                <td><?php echo date('M, Y', strtotime($selectedMonth . "-01")); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" style="text-align:center; padding:20px; color:#6c757d;">
                                                <i class="fas fa-box-open"></i><br>No stock-in records for this month
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <!-- STOCK OUT -->
                    <div class="stock-section stock-out">
                        <div class="section-header">
                            <h3>Stock Out</h3>
                            <form method="GET" class="month-filter">
                                <label for="monthPicker"></label>
                                <input type="month" id="monthPicker" name="month" value="<?php echo $selectedMonth; ?>" onchange="this.form.submit()">
                            </form>
                        </div>
                        <div class="stock-table-container">
                            <table class="stock-table">
                                <thead>
                                    <tr>
                                        <th>Item</th>
                                        <th>Item Name</th>
                                        <th>Quantity</th>
                                        <th>De-stocking Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($stockOutLogs)): ?>
                                        <?php foreach ($stockOutLogs as $log): ?>
                                            <?php 
                                            $images = json_decode($log['shoe_image'], true) ?: [];
                                            $firstImage = !empty($images) ? $images[0] : 'images/placeholder.jpg';
                                            ?>
                                            <tr>
                                                <td><img src="<?php echo $firstImage; ?>" class="stock-item-img"></td>
                                                <td><?php echo htmlspecialchars($log['shoe_name']); ?></td>
                                                <td><?php echo $log['restock_quantity']; ?> pcs</td>
                                                <td><?php echo date('m/d/Y', strtotime($log['created_at'])); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" style="text-align:center; padding:20px; color:#6c757d;">
                                                <i class="fas fa-box-open"></i><br>No stock-out records for this month
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <!-- Restock Modal -->
    <div id="restockModal" class="modal-overlay hidden">
        <div class="modal-content modal-small">
            <div class="modal-header">
                <h3>Restock Item</h3>
                <button class="modal-close" onclick="closeRestockModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST" id="restockForm">
                <input type="hidden" name="action" value="restock_item">
                <input type="hidden" name="shoe_id" id="restockItemId">
                
                <div class="modal-body">
                    <p>Add stock for: <strong id="restockItemName"></strong></p>
                    <div class="form-group">
                        <label class="form-label">Quantity to Add</label>
                        <input type="number" name="restock_amount" min="1" required class="form-input" placeholder="Enter quantity">
                    </div>
                </div>
                
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeRestockModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Stock</button>
                </div>
            </form>
        </div>
    </div>

    <script src="js/inventory.js"></script>
</body>
</html>