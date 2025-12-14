<?php
session_start();
include_once '../../API/log_activity.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php"); // redirect if not logged in
    exit;
}

// Log page access
logActivity(
    $_SESSION['user_id'],
    'seller',
    $_SESSION['username'] ?? 'Unknown',
    'Page Access',
    'Accessed inventory page',
    'inventory.php',
    'success'
);

$seller_Id = $_SESSION["user_id"];

// Database connection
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

// Fetch seller profile data for header
$profileStmt = $pdo->prepare("SELECT seller_username, seller_profileImage FROM seller WHERE seller_id = ?");
$profileStmt->execute([$seller_Id]);
$sellerProfile = $profileStmt->fetch(PDO::FETCH_ASSOC);

// Profile image path
$profileImage = 'images/profile.jpg'; // default
if ($sellerProfile && !empty($sellerProfile['seller_profileImage'])) {
    $profileImage = $sellerProfile['seller_profileImage'];

    if (strpos($profileImage, 'uploads/') === 0) {
        $profileImage = '../' . $profileImage;
    }
}

$sellerUsername = $sellerProfile['seller_username'] ?? 'User';

// GET UNREAD NOTIFICATION COUNT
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

// AUTO-CHECK INVENTORY AND CREATE NOTIFICATIONS
try {
    $LOW_STOCK_THRESHOLD = 5;

    // Get all active items
    $checkStmt = $pdo->prepare("
        SELECT shoe_id, shoe_name, shoe_stock 
        FROM items 
        WHERE seller_id = ? AND LOWER(shoe_status) = 'active'
    ");
    $checkStmt->execute([$seller_Id]);
    $itemsToCheck = $checkStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($itemsToCheck as $item) {
        $notif_type = '';
        $notif_message = '';

        // Check for out of stock
        if ($item['shoe_stock'] == 0) {
            $notif_type = 'out_of_stock';
            $notif_message = "OUT OF STOCK: '{$item['shoe_name']}' has no stock remaining. Please restock immediately.";
        }
        // Check for low stock
        elseif ($item['shoe_stock'] <= $LOW_STOCK_THRESHOLD) {
            $notif_type = 'low_stock';
            $notif_message = "LOW STOCK ALERT: '{$item['shoe_name']}' only has {$item['shoe_stock']} units left. Consider restocking soon.";
        }

        // If notification needed, check if similar notification already exists (within last 24 hours)
        if ($notif_type) {
            $checkNotifStmt = $pdo->prepare("
                SELECT notif_id 
                FROM notifications 
                WHERE seller_id = ? 
                AND shoe_id = ? 
                AND notif_type = ?
                AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
            ");
            $checkNotifStmt->execute([$seller_Id, $item['shoe_id'], $notif_type]);

            // Only create notification if none exists in last 24 hours
            if ($checkNotifStmt->rowCount() == 0) {
                $insertNotifStmt = $pdo->prepare("
                    INSERT INTO notifications 
                    (seller_id, shoe_id, notif_message, notif_type, notif_status, created_at) 
                    VALUES (?, ?, ?, ?, 'unread', NOW())
                ");
                $insertNotifStmt->execute([
                    $seller_Id,
                    $item['shoe_id'],
                    $notif_message,
                    $notif_type
                ]);
            }
        }
    }
} catch (Exception $e) {
    // Silent fail - don't interrupt page load
    error_log("Notification check error: " . $e->getMessage());
}

// Handle stock updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_stock') {
        try {
            $stmt = $pdo->prepare("UPDATE items SET shoe_stock = ? WHERE shoe_id = ?");
            $stmt->execute([
                $_POST['new_stock'],
                $_POST['shoe_id']
            ]);
            
            logActivity(
                $seller_Id,
                'seller',
                $_SESSION['username'] ?? 'Unknown',
                'Update Stock',
                'Updated stock of item ID: #' . $_POST['shoe_id'] . ' to ' . $_POST['new_stock'],
                'Inventory Page',
                'success'
            );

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

            logActivity(
                $seller_Id,
                'seller',
                $_SESSION['username'] ?? 'Unknown',
                'Restock Item',
                'Restocked item ID: #' . $_POST['shoe_id'] . ' with quantity ' . $_POST['restock_amount'],
                'Inventory Page',
                'success'
            );
            $success = "Item restocked successfully!";

            try {
                $newStockStmt = $pdo->prepare("SELECT shoe_stock FROM items WHERE shoe_id = ?");
                $newStockStmt->execute([$_POST['shoe_id']]);
                $newStockResult = $newStockStmt->fetch(PDO::FETCH_ASSOC);

                if ($newStockResult) {
                    $newStock = $newStockResult['shoe_stock'];

                    // Mark old low-stock/out-of-stock notifications as read if stock is now sufficient
                    if ($newStock > 5) {
                        $updateNotifStmt = $pdo->prepare("
                        UPDATE notifications 
                        SET notif_status = 'read' 
                        WHERE seller_id = ? 
                        AND shoe_id = ? 
                        AND notif_type IN ('low_stock', 'out_of_stock')
                        AND notif_status = 'unread'
                    ");
                        $updateNotifStmt->execute([$seller_Id, $_POST['shoe_id']]);
                    }
                }
            } catch (Exception $e) {
                error_log("Notification update error: " . $e->getMessage());
            }
        } catch (Exception $e) {
            $error = "Error restocking item: " . $e->getMessage();
        }
    }
}

// Fetch inventory data with sold quantities - ALL ITEMS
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
        COALESCE(sold.total_sold, 0) as shoe_sold,
        COALESCE(sales.total_sales, 0) as actual_total_sales,
        COALESCE(custom_fees.total_custom_fee, 0) as total_custom_fee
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
    LEFT JOIN (
        SELECT 
            ci.product_id,
            SUM(ci.item_subtotal) as total_sales
        FROM checkout_items ci
        INNER JOIN checkout c ON ci.checkout_id = c.checkout_id
        WHERE c.status IN ('Completed-order')
        AND EXISTS (
            SELECT 1 FROM items 
            WHERE shoe_id = ci.product_id 
            AND seller_id = ?
        )
        GROUP BY ci.product_id
    ) sales ON i.shoe_id = sales.product_id
    LEFT JOIN (
        SELECT 
            ci.product_id,
            SUM(ci.customization_fee) as total_custom_fee
        FROM checkout_items ci
        INNER JOIN checkout c ON ci.checkout_id = c.checkout_id
        WHERE c.status IN ('Completed-order')
        AND EXISTS (
            SELECT 1 FROM items 
            WHERE shoe_id = ci.product_id 
            AND seller_id = ?
        )
        GROUP BY ci.product_id
    ) custom_fees ON i.shoe_id = custom_fees.product_id
    WHERE i.seller_id = ?
    ORDER BY 
        CASE WHEN i.shoe_stock > 0 THEN 0 ELSE 1 END,
        i.shoe_stock DESC,
        i.created_at DESC
");
$stmt->execute([$seller_Id, $seller_Id, $seller_Id, $seller_Id]);
$allItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Filter only active items for inventory display
$items = array_filter($allItems, function ($item) {
    return strtolower($item['shoe_status']) === 'active';
});

// Get total items count
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM items WHERE seller_id = ?");
$stmt->execute([$seller_Id]);
$totalItemsCount = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Get active/inactive items count
$activeItemsCount = count($items);
$inactiveItemsCount = $totalItemsCount - $activeItemsCount;

// Separate items by stock status (only from active items)
$inStockItems = array_filter($items, function ($item) {
    return $item['shoe_stock'] > 0;
});

$outOfStockItems = array_filter($items, function ($item) {
    return $item['shoe_stock'] == 0;
});

// Month/Daily filter
$selectedMonth = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$selectedDate = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

// Stock In logs - only for active items
$stmt = $pdo->prepare("
    SELECT i.shoe_name, i.shoe_image, 
    SUM(sm.restock_quantity) AS total_in,
    DATE(sm.created_at) AS restock_date
    FROM stock_in_out sm
    JOIN items i ON sm.shoe_id = i.shoe_id
    WHERE sm.seller_id = ? 
      AND sm.movement_type = 'IN'
      AND LOWER(i.shoe_status) = 'active'
      AND DATE_FORMAT(sm.created_at, '%Y-%m') = ?
    GROUP BY sm.shoe_id, i.shoe_name, i.shoe_image, DATE(sm.created_at)
    ORDER BY DATE(sm.created_at) DESC, i.shoe_name
");
$stmt->execute([$seller_Id, $selectedMonth]);
$stockInLogs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stock Out logs - only for active items
$stmt = $pdo->prepare("
    SELECT 
        i.shoe_name, 
        i.shoe_image,
        SUM(sm.restock_quantity) AS total_out
    FROM stock_in_out sm
    JOIN items i ON sm.shoe_id = i.shoe_id
    WHERE sm.seller_id = ? 
      AND sm.movement_type = 'OUT'
      AND LOWER(i.shoe_status) = 'active'
      AND DATE(sm.created_at) = ?
    GROUP BY sm.shoe_id, i.shoe_name, i.shoe_image
    ORDER BY i.shoe_name
");
$stmt->execute([$seller_Id, $selectedDate]);
$stockOutLogs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Current month display (for badge)
$currentMonth = date('M, Y');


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
    <title>Inventory</title>
    <link rel="stylesheet" href="css/sidebar.css">
    <link rel="stylesheet" href="css/myitems.css">
    <link rel="stylesheet" href="css/inventory.css">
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
                    <li><a href="inventory.php" class="active">Inventory</a></li>
                    <li><a href="seller_inbox.php">Inbox
                            <?php if ($unreadMessages > 0): ?>
                                <span class="notification-badge"><?php echo $unreadMessages; ?></span>
                            <?php endif; ?>
                        </a></li>
                    <li><a href="notification.php">Notification
                            <?php if ($unreadCount > 0): ?>
                                <span class="notification-badge"><?php echo $unreadCount; ?></span>
                            <?php endif; ?>
                        </a></li>
                    <li><a href="orders.php">Orders</a></li>
                    <li><a href="delivery.php">Delivery</a></li>
                    <?php if (canAccess('designs')): ?>
                        <li><a href="designs.php">Designs</a></li>
                    <?php else: ?>
                        <li class="disabled-feature"><a href="#" onclick="showNotification('Upgrade to access Designs'); return false;">Designs 🔒</a></li>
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
                    <h1>Inventory</h1>
                    <div class="header-actions">
                        <div class="profile-circle" onclick="openProfileModal()">
                            <img src="<?php echo htmlspecialchars($profileImage); ?>" alt="Profile" class="profile-img">
                        </div>
                    </div>
                </header>

                <!-- Alert Messages -->
                <?php if (isset($success)): ?>
                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            showNotification('<?php echo addslashes($success); ?>', 'success', 5000);
                        });
                    </script>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            showNotification('<?php echo addslashes($error); ?>', 'error', 5000);
                        });
                    </script>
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
                        <?php
                        // Calculate total sales + customization fees
                        $totalSales = 0;
                        foreach ($items as $item) {
                            $totalSales += floatval($item['actual_total_sales']);
                        }
                        $customFeesStmt = $pdo->prepare("
                                SELECT SUM(ci.customization_fee) as total_custom_fees
                                FROM checkout_items ci
                                INNER JOIN checkout c ON ci.checkout_id = c.checkout_id
                                INNER JOIN items i ON ci.product_id = i.shoe_id
                                WHERE i.seller_id = ?
                                AND c.status IN ('Completed-order')
                                AND LOWER(i.shoe_status) = 'active'
                            ");
                        $customFeesStmt->execute([$seller_Id]);
                        $customFeesResult = $customFeesStmt->fetch(PDO::FETCH_ASSOC);
                        if ($customFeesResult && $customFeesResult['total_custom_fees'] > 0) {
                            $totalSales += floatval($customFeesResult['total_custom_fees']);
                        }
                        ?>
                        <div class="overview-card total-value">
                            <i class="fas fa-peso-sign"></i>
                            <div class="card-info">
                                <h3>₱<?php echo number_format($totalSales, 2); ?></h3>
                                <p>All Total Sales</p>
                            </div>
                        </div>
                        <!-- Download Report Card -->
                        <div class="overview-card report-card">
                            <div class="report-dropdown">
                                <button class="btn btn-download" onclick="toggleReportDropdown()">
                                    <i class="fas fa-download"></i>
                                    <span>Download Report</span>
                                    <i class="fas fa-chevron-down"></i>
                                </button>
                                <div class="dropdown-menu" id="reportDropdown">
                                    <a href="generate_inventory_report.php?type=inventory" class="dropdown-item">
                                        <i class="fas fa-file-excel"></i>
                                        <div>
                                            <strong>Inventory Report</strong>
                                            <small>Inventory list with stock levels</small>
                                        </div>
                                    </a>
                                    <!-- <a href="generate_inventory_report.php?type=stock_movement&month=<?php echo $selectedMonth; ?>" class="dropdown-item">
                                        <i class="fas fa-exchange-alt"></i>
                                        <div>
                                            <strong>Stock Movement</strong>
                                            <small>List report for Stock In/Out</small>
                                        </div>
                                    </a> -->
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Main Inventory Table -->
                    <section class="inventory-table-section">
                        <div class="table-header">
                            <h2>Items</h2>
                            <div class="table-filters">
                                <select id="statusFilter" class="filter-select">
                                    <option value="all">Active Items</option>
                                    <option value="inactive">Inactive Items</option>
                                    <option value="in-stock">In Stock</option>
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
                                        <th>ID</th>
                                        <th>Item Name</th>
                                        <th>Category</th>
                                        <th>Price</th>
                                        <th>Current Stocks</th>
                                        <th>Sold</th>
                                        <th>Total Sales</th>
                                        <!-- <th>Last Restock</th> -->
                                        <th>Status</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody id="inventoryTableBody">
                                    <?php if (!empty($items)): ?>
                                        <?php foreach ($items as $item): ?>
                                            <?php
                                            $images = json_decode($item['shoe_image'], true) ?: [];
                                            $firstImage = !empty($images) ? $images[0] : 'images/placeholder.jpg';
                                            $stockStatus = $item['shoe_stock'] > 0 ? 'in-stock' : 'out-of-stock';
                                            ?>
                                            <tr class="inventory-row"
                                                data-status="<?php echo $stockStatus; ?>"
                                                data-stock="<?php echo $item['shoe_stock']; ?>"
                                                data-name="<?php echo strtolower($item['shoe_name']); ?>">
                                                <td>
                                                    <img src="<?php echo $firstImage; ?>" alt="<?php echo htmlspecialchars($item['shoe_name']); ?>" class="item-thumbnail">
                                                </td>
                                                <td>#<?php echo str_pad($item['shoe_id'], 4, '0', STR_PAD_LEFT); ?></td>
                                                <td class="item-name"><?php echo htmlspecialchars($item['shoe_name']); ?></td>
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
                                                <td>
                                                    <span class="total-sales">
                                                        ₱<?php echo number_format(floatval($item['actual_total_sales']) + floatval($item['total_custom_fee']), 2); ?>
                                                    </span>
                                                </td>
                                                <!-- <td><?php echo date('M j, Y', strtotime($item['created_at'])); ?></td> -->
                                                <td>
                                                    <span class="status-badge <?php echo $stockStatus; ?>">
                                                        <?php echo $item['shoe_stock'] > 0 ? 'In Stock' : 'Out of Stock'; ?>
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
                                    <!-- Inactive items for filter -->
                                    <?php
                                    $inactiveItems = array_filter($allItems, function ($item) {
                                        return strtolower($item['shoe_status']) === 'inactive';
                                    });
                                    ?>
                                    <?php foreach ($inactiveItems as $item): ?>
                                        <?php
                                        $images = json_decode($item['shoe_image'], true) ?: [];
                                        $firstImage = !empty($images) ? $images[0] : 'images/placeholder.jpg';
                                        ?>
                                        <tr class="inventory-row"
                                            data-status="inactive"
                                            data-stock="<?php echo $item['shoe_stock']; ?>"
                                            data-name="<?php echo strtolower($item['shoe_name']); ?>"
                                            style="display: none;">
                                            <td>
                                                <img src="<?php echo $firstImage; ?>" alt="<?php echo htmlspecialchars($item['shoe_name']); ?>" class="item-thumbnail">
                                            </td>
                                            <td class="item-name"><?php echo htmlspecialchars($item['shoe_name']); ?></td>
                                            <td>#<?php echo str_pad($item['shoe_id'], 4, '0', STR_PAD_LEFT); ?></td>
                                            <td><?php echo ucfirst($item['shoe_category']); ?></td>
                                            <td>₱<?php echo number_format($item['shoe_price'], 2); ?></td>
                                            <td>
                                                <span class="stock-quantity">
                                                    <?php echo $item['shoe_stock']; ?> pcs
                                                </span>
                                            </td>
                                            <td>
                                                <span class="sold-quantity">
                                                    <?php echo $item['shoe_sold']; ?> pcs
                                                </span>
                                            </td>
                                            <td>
                                                <span class="total-sales">
                                                    ₱<?php echo number_format(floatval($item['actual_total_sales']) + floatval($item['total_custom_fee']), 2); ?>
                                                </span>
                                            </td>
                                            <!-- <td><?php echo date('M j, Y', strtotime($item['created_at'])); ?></td> -->
                                            <td>
                                                <span class="status-badge inactive">Inactive</span>
                                            </td>
                                            <td>
                                                <span class="text-muted" style="font-size: 0.9em;">Inactive</span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <!-- Pagination Controls -->
                        <div id="inventoryPaginationControls" class="pagination-container inventory-pagination">
                            <div class="pagination">
                                <button class="pagination-btn prev-btn" id="inventoryPrevPageBtn" onclick="changeInventoryPage(currentPage - 1)">
                                    <i class="fas fa-chevron-left"></i>
                                </button>
                                <div class="pagination-numbers" id="inventoryPaginationNumbers">
                                </div>
                                <button class="pagination-btn next-btn" id="inventoryNextPageBtn" onclick="changeInventoryPage(currentPage + 1)">
                                    <i class="fas fa-chevron-right"></i>
                                </button>
                            </div>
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
                                    <input type="month" id="monthPicker" name="month" value="<?php echo $selectedMonth; ?>" max="<?php echo date('Y-m'); ?>" onchange="this.form.submit()">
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
                                    <tbody id="stockInTableBody">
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
                                                    <td><?php echo date('M j, Y', strtotime($log['restock_date'])); ?></td>
                                                    <!-- <td><?php echo date('M j, Y', strtotime($selectedMonth . "-01")); ?></td> -->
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
                            <!-- Stock In Pagination-->
                            <div id="stockInPaginationControls" class="pagination-container stock-pagination hidden">
                                <span id="stockInItemsCount" class="stock-items-count"></span>
                                <div class="pagination">
                                    <button class="pagination-btn prev-btn" id="stockInPrevBtn" onclick="changeStockInPage(stockInCurrentPage - 1)">
                                        <i class="fas fa-chevron-left"></i>
                                    </button>
                                    <div class="pagination-numbers" id="stockInPaginationNumbers"></div>
                                    <button class="pagination-btn next-btn" id="stockInNextBtn" onclick="changeStockInPage(stockInCurrentPage + 1)">
                                        <i class="fas fa-chevron-right"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <!-- STOCK OUT -->
                        <div class="stock-section stock-out">
                            <div class="section-header">
                                <h3>Stock Out</h3>
                                <form method="GET" class="month-filter">
                                    <label for="datePicker"></label>
                                    <input type="date" id="datePicker" name="date" value="<?php echo $selectedDate; ?>" max="<?php echo date('Y-m-d'); ?>" onchange="this.form.submit()">
                                </form>
                            </div>
                            <div class="stock-table-container">
                                <table class="stock-table">
                                    <thead>
                                        <tr>
                                            <th>Item</th>
                                            <th>Item Name</th>
                                            <th>Quantity</th>
                                            <!-- <th>Last De-stocking</th> -->
                                        </tr>
                                    </thead>
                                    <tbody id="stockOutTableBody">
                                        <?php if (!empty($stockOutLogs)): ?>
                                            <?php foreach ($stockOutLogs as $log): ?>
                                                <?php
                                                $images = json_decode($log['shoe_image'], true) ?: [];
                                                $firstImage = !empty($images) ? $images[0] : 'images/placeholder.jpg';
                                                ?>
                                                <tr>
                                                    <td><img src="<?php echo $firstImage; ?>" class="stock-item-img"></td>
                                                    <td><?php echo htmlspecialchars($log['shoe_name']); ?></td>
                                                    <td><?php echo $log['total_out']; ?> pcs</td>
                                                    <!-- <td><?php echo $log['restock_quantity']; ?> pcs</td> -->
                                                    <!-- <td><?php echo date('m/d/Y', strtotime($log['created_at'])); ?></td> -->
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="4" style="text-align:center; padding:20px; color:#6c757d;">
                                                    <i class="fas fa-box-open"></i><br>No stock-out records for this day
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                            <!-- Stock Out Pagination-->
                            <div id="stockOutPaginationControls" class="pagination-container stock-pagination hidden">
                                <span id="stockOutItemsCount" class="stock-items-count"></span>
                                <div class="pagination">
                                    <button class="pagination-btn prev-btn" id="stockOutPrevBtn" onclick="changeStockOutPage(stockOutCurrentPage - 1)">
                                        <i class="fas fa-chevron-left"></i>
                                    </button>
                                    <div class="pagination-numbers" id="stockOutPaginationNumbers"></div>
                                    <button class="pagination-btn next-btn" id="stockOutNextBtn" onclick="changeStockOutPage(stockOutCurrentPage + 1)">
                                        <i class="fas fa-chevron-right"></i>
                                    </button>
                                </div>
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

    <!-- Include Profile Modal -->
    <?php include 'profile_modal.php'; ?>

    <script src="js/profile.js"></script>
    <script src="js/inventory.js"></script>
    <script src="js/global_seller_notif.js"></script>
</body>

</html>