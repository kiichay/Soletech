<?php
//home.php
session_start();
include '../../API/log_activity.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php");
    exit;
}

$mysqli = new mysqli('localhost', 'root', '1234', 'capstone');
if ($mysqli->connect_error) {
    die("DB Connection failed: " . $mysqli->connect_error);
}

logActivity(
    $_SESSION['user_id'],
    'seller',
    $_SESSION['username'] ?? 'Unknown',
    'Page Access',
    'Seller accessed dashboard',
    'Home Page',
    'success'
);

$seller_Id = $_SESSION['user_id'];

// Fetch current plan and next billing
$stmt = $mysqli->prepare("SELECT plan_id, status, next_billing FROM users WHERE seller_id = ?");
$stmt->bind_param('i', $seller_Id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$today = new DateTime();
$nextBilling = isset($user['next_billing']) ? new DateTime($user['next_billing']) : null;

// Determine session plan and status
if ($nextBilling && $today > $nextBilling) {
    // Plan expired → downgrade to Free
    $_SESSION['plan'] = 'Free';
    $_SESSION['status'] = 'inactive';
} else {
    // Active plan
    $_SESSION['plan'] = getPlanName($user['plan_id']);
    $_SESSION['status'] = $user['status'];
}

// Optional: warning 3 days before next billing
if ($nextBilling) {
    $diff = (int)$today->diff($nextBilling)->format('%r%a'); // negative if past
    if ($diff > 0 && $diff <= 3) {
        $_SESSION['subscription_warning'] = "Your plan will expire on " . $nextBilling->format('Y-m-d');
    } else if ($diff < 0) {
        $_SESSION['subscription_warning'] = "Your plan has expired. Please resubscribe your plan.";
    } else {
        unset($_SESSION['subscription_warning']);
    }
}

// Helper function to convert plan_id to name
function getPlanName($planId)
{
    $plans = [
        1 => 'Free',
        2 => 'Premium'
    ];
    return $plans[$planId] ?? 'Free';
}

function canAccess($feature)
{
    $plan = $_SESSION['plan'] ?? 'Free';
    $status = $_SESSION['status']; // 'active', 'inactive', 'cancelled'

    // If account is Free or inactive/cancelled, lock premium features
    if ($plan === 'Free' || $status === 'cancelled') {
        return false;
    }

    $features = [
        'Premium' => ['inventory', 'orders', 'message', 'create_item', 'statistics', 'designs'],
    ];

    return isset($features[$plan]) && in_array($feature, $features[$plan]);
}


$plan = $_SESSION['plan'] ?? 'Free';
$is_free = ($plan === 'Free');

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '1234';
$db_name = 'capstone';

$mysqli = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($mysqli->connect_error) {
    die("DB Connection failed: " . $mysqli->connect_error);
}

$seller_id = (int)($_SESSION['user_id'] ?? 0);

// Normalize date helper
function normalizeDate($d)
{
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    if (!$dt) return null;
    return $dt->format('Y-m-d');
}

// -----------------------------
// AJAX endpoint: fetch stats
// -----------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action']) && $_POST['ajax_action'] === 'fetch_stats') {

    $stmt = $mysqli->prepare("SELECT plan_id, status, next_billing FROM users WHERE seller_id = ?");
    $stmt->bind_param('i', $seller_Id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $today = new DateTime();
    $nextBilling = isset($user['next_billing']) ? new DateTime($user['next_billing']) : null;

    if ($nextBilling && $today > $nextBilling) {
        $_SESSION['plan'] = 'Free';
        $_SESSION['status'] = 'inactive';
        $planExpired = true;

        // Update database to reflect downgrade
        $stmt = $mysqli->prepare("UPDATE users SET plan_id = 1, status = 'inactive' WHERE seller_id = ?");
        $stmt->bind_param('i', $seller_Id);
        $stmt->execute();
        $stmt->close();
    } else {
        $_SESSION['plan'] = getPlanName($user['plan_id']);
        $_SESSION['status'] = $user['status'];
        $planExpired = false;
    }

    // ✅ Allow Free users to VIEW stats, but not export
    // Free users can still see their dashboard data

    // read dates
    $start_date = normalizeDate($_POST['start_date'] ?? '');
    $end_date = normalizeDate($_POST['end_date'] ?? '');
    if (!$start_date || !$end_date) {
        $today = new DateTime();
        $first = new DateTime($today->format('Y-m-01'));
        $start_date = $first->format('Y-m-d');
        $end_date = $today->format('Y-m-d');
    }
    $start_dt = $start_date . " 00:00:00";
    $end_dt = $end_date . " 23:59:59";

    // 1) summary stats
    $stats_sql = "
        SELECT 
            COUNT(DISTINCT c.checkout_id) AS total_orders,
            IFNULL(SUM(ci.item_subtotal + ci.customization_fee),0) AS total_income,
            IFNULL(SUM(ci.quantity),0) AS total_quantity,
            IFNULL(COUNT(DISTINCT ci.product_id),0) AS total_products
        FROM checkout c
        JOIN checkout_items ci ON ci.checkout_id = c.checkout_id
        JOIN items i ON i.shoe_id = ci.product_id
        WHERE i.seller_id = ? 
          AND LOWER(c.status) = 'completed-order'
          AND c.created_at BETWEEN ? AND ?
    ";
    $stmt = $mysqli->prepare($stats_sql);
    $stmt->bind_param('iss', $seller_id, $start_dt, $end_dt);
    $stmt->execute();
    $stats_res = $stmt->get_result()->fetch_assoc() ?: ['total_orders' => 0, 'total_income' => 0, 'total_quantity' => 0, 'total_products' => 0];
    $stmt->close();
    $avg_order_value = ((int)$stats_res['total_orders'] > 0) ? ((float)$stats_res['total_income'] / (int)$stats_res['total_orders']) : 0;

    // 2) top selling product
    $top_sql = "
        SELECT ci.product_id, ci.product_name, SUM(ci.quantity) AS qty_sold, SUM(ci.item_subtotal) AS revenue
        FROM checkout c
        JOIN checkout_items ci ON ci.checkout_id = c.checkout_id
        JOIN items i ON i.shoe_id = ci.product_id
        WHERE i.seller_id = ? 
          AND LOWER(c.status) = 'completed-order'
          AND c.created_at BETWEEN ? AND ?
        GROUP BY ci.product_id, ci.product_name
        ORDER BY qty_sold DESC
        LIMIT 1
    ";
    $stmt = $mysqli->prepare($top_sql);
    $stmt->bind_param('iss', $seller_id, $start_dt, $end_dt);
    $stmt->execute();
    $top_product = $stmt->get_result()->fetch_assoc() ?: null;
    $stmt->close();

    // 3) recent sales
    $recent_sql = "
    SELECT 
        c.checkout_id, 
        ci.checkout_item_id, 
        ci.product_id, 
        ci.product_name, 
        ci.quantity, 
        ci.item_subtotal, 
        DATE_FORMAT(c.created_at, '%b. %d, %Y') AS order_date
    FROM checkout c
    JOIN checkout_items ci ON ci.checkout_id = c.checkout_id
    JOIN items i ON i.shoe_id = ci.product_id
    WHERE i.seller_id = ? 
      AND LOWER(c.status) = 'completed-order'
      AND c.created_at BETWEEN ? AND ?
    ORDER BY c.created_at DESC
    LIMIT 10
";
    $stmt = $mysqli->prepare($recent_sql);
    $stmt->bind_param('iss', $seller_id, $start_dt, $end_dt);
    $stmt->execute();
    $recent_res = $stmt->get_result();
    $recent_sales = [];
    while ($r = $recent_res->fetch_assoc()) $recent_sales[] = $r;
    $stmt->close();

    // 4) item summary
    $item_sum_sql = "
        SELECT ci.product_id, ci.product_name,
               COUNT(DISTINCT c.checkout_id) AS orders_count,
               SUM(ci.quantity) AS total_quantity_sold,
               IFNULL(AVG(ci.product_price), AVG(ci.item_subtotal / NULLIF(ci.quantity,0))) AS avg_price,
               SUM(ci.item_subtotal) AS total_revenue
        FROM checkout c
        JOIN checkout_items ci ON ci.checkout_id = c.checkout_id
        JOIN items i ON i.shoe_id = ci.product_id
        WHERE i.seller_id = ?
          AND LOWER(c.status) = 'completed-order'
          AND c.created_at BETWEEN ? AND ?
        GROUP BY ci.product_id, ci.product_name
        ORDER BY total_revenue DESC
        LIMIT 50
    ";
    $stmt = $mysqli->prepare($item_sum_sql);
    $stmt->bind_param('iss', $seller_id, $start_dt, $end_dt);
    $stmt->execute();
    $item_res = $stmt->get_result();
    $items = [];
    while ($row = $item_res->fetch_assoc()) $items[] = $row;
    $stmt->close();

    $response = [
        'status' => 'ok',
        'start_date' => $start_date,
        'end_date' => $end_date,
        'plan' => $_SESSION['plan'],
        'user_status' => $_SESSION['status'],
        'can_export' => ($_SESSION['plan'] !== 'Free' && $_SESSION['status'] === 'active'),
        'stats' => [
            'total_orders' => (int)$stats_res['total_orders'],
            'total_income' => (float)$stats_res['total_income'],
            'total_quantity' => (int)$stats_res['total_quantity'],
            'total_products' => (int)$stats_res['total_products'],
            'avg_order_value' => round($avg_order_value, 2)
        ],
        'top_product' => $top_product,
        'recent_sales' => $recent_sales,
        'items' => $items
    ];

    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// -----------------------------
// Server-side initial render (current month)
// -----------------------------
$today = new DateTime();
$first = new DateTime($today->format('Y-m-01'));
$default_start = $first->format('Y-m-d');
$default_end = $today->format('Y-m-d');

// Reuse fetch logic by calling the AJAX-like queries (prepared) for initial state
function fetch_initial($seller_id, $start_date, $end_date, $mysqli)
{
    $start_dt = $start_date . " 00:00:00";
    $end_dt = $end_date . " 23:59:59";

    // summary
    $stats_sql = "
        SELECT 
            COUNT(DISTINCT c.checkout_id) AS total_orders,
            IFNULL(SUM(ci.item_subtotal + ci.customization_fee),0) AS total_income,
            IFNULL(SUM(ci.quantity),0) AS total_quantity,
            IFNULL(COUNT(DISTINCT ci.product_id),0) AS total_products
        FROM checkout c
        JOIN checkout_items ci ON ci.checkout_id = c.checkout_id
        JOIN items i ON i.shoe_id = ci.product_id
        WHERE i.seller_id = ? 
          AND LOWER(c.status) = 'completed-order'
          AND c.created_at BETWEEN ? AND ?
    ";
    $stmt = $mysqli->prepare($stats_sql);
    $stmt->bind_param('iss', $seller_id, $start_dt, $end_dt);
    $stmt->execute();
    $stats = $stmt->get_result()->fetch_assoc() ?: ['total_orders' => 0, 'total_income' => 0, 'total_quantity' => 0, 'total_products' => 0];
    $stmt->close();

    // recent
    $recent_sql = "
    SELECT 
        c.checkout_id, 
        ci.checkout_item_id, 
        ci.product_id, 
        ci.product_name, 
        ci.quantity, 
        ci.item_subtotal, 
        DATE_FORMAT(c.created_at, '%b. %d, %Y') AS order_date
    FROM checkout c
    JOIN checkout_items ci ON ci.checkout_id = c.checkout_id
    JOIN items i ON i.shoe_id = ci.product_id
    WHERE i.seller_id = ? 
      AND LOWER(c.status) = 'completed-order'
      AND c.created_at BETWEEN ? AND ?
    ORDER BY c.created_at DESC
    LIMIT 10
";
    $stmt = $mysqli->prepare($recent_sql);
    $stmt->bind_param('iss', $seller_id, $start_dt, $end_dt);
    $stmt->execute();
    $recent_res = $stmt->get_result();
    $recent_sales = [];
    while ($r = $recent_res->fetch_assoc()) $recent_sales[] = $r;
    $stmt->close();

    // items
    $item_sum_sql = "
        SELECT ci.product_id, ci.product_name,
               COUNT(DISTINCT c.checkout_id) AS orders_count,
               SUM(ci.quantity) AS total_quantity_sold,
               IFNULL(AVG(ci.product_price), AVG(ci.item_subtotal / NULLIF(ci.quantity,0))) AS avg_price,
               SUM(ci.item_subtotal) AS total_revenue
        FROM checkout c
        JOIN checkout_items ci ON ci.checkout_id = c.checkout_id
        JOIN items i ON i.shoe_id = ci.product_id
        WHERE i.seller_id = ?
          AND LOWER(c.status) = 'completed-order'
          AND c.created_at BETWEEN ? AND ?
        GROUP BY ci.product_id, ci.product_name
        ORDER BY total_revenue DESC
        LIMIT 50
    ";
    $stmt = $mysqli->prepare($item_sum_sql);
    $stmt->bind_param('iss', $seller_id, $start_dt, $end_dt);
    $stmt->execute();
    $item_res = $stmt->get_result();
    $items = [];
    while ($row = $item_res->fetch_assoc()) $items[] = $row;
    $stmt->close();

    return [
        'stats' => $stats,
        'recent' => $recent_sales,
        'items' => $items
    ];
}

$initial = fetch_initial($seller_id, $default_start, $default_end, $mysqli);
$initial_json = json_encode([
    'start' => $default_start,
    'end' => $default_end,
    'stats' => $initial['stats'],
    'recent' => $initial['recent'],
    'items' => $initial['items']
]);

// ✅ Pass plan and status to JavaScript
echo "<script>
    window.userPlan = " . json_encode($_SESSION['plan'] ?? 'Free') . ";
    window.userStatus = " . json_encode($_SESSION['status'] ?? 'inactive') . ";
</script>";

$unreadStmt = $mysqli->prepare("SELECT COUNT(*) AS unread_count FROM notifications WHERE seller_id = ? AND notif_status = 'unread'");
$unreadStmt->bind_param('i', $seller_Id);
$unreadStmt->execute();
$result = $unreadStmt->get_result();
$row = $result->fetch_assoc();
$unreadCount = $row['unread_count'];
$unreadStmt->close();

$unreadStmt = $mysqli->prepare("
    SELECT COUNT(m.message_id) AS unread_messages
    FROM chats c
    LEFT JOIN messages m ON c.chat_id = m.chat_id
    WHERE c.seller_id = ?
      AND m.sender_type = 'buyer'
      AND m.status = 'Pending'
");
$unreadStmt->bind_param('i', $seller_Id);
$unreadStmt->execute();
$result = $unreadStmt->get_result();
$row = $result->fetch_assoc();
$unreadMessages = $row['unread_messages'];
$unreadStmt->close();


?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Home</title>

    <!-- Bootstrap (optional) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/sidebar.css">
    <link rel="stylesheet" href="css/home.css">
    <link href='https://fonts.googleapis.com/css?family=Poppins' rel='stylesheet'>
    <script src="js/getPickupDate.js"></script>
    <script src="js/latestOrderdata.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.9.4/Chart.js"></script>
</head>

<body>
    <?php include 'welcome_back_notification.php'; ?>

    <div class="app-container">
        <div class="notification-container" id="notificationContainer"></div>
        <?php include 'loyalty_customer.php'; ?>
        <?php include 'coupon-modal.php'; ?>
        <!-- Top header (hamburger should be inside or next to this) -->
        <div class="menu-toggle" onclick="toggleSidebar()">☰</div>

        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="logo">
                <img src="images/logo.png" alt="SoleTech Logo">
            </div>

            <nav class="menu">
                <ul>
                    <li><a href="home.php" class="active">Home</a></li>
                    <li><a href="myitems.php">My Items</a></li>
                    <li><a href="inventory.php">Inventory</a></li>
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
                        <li class="disabled-feature">
                            <a href="#" onclick="showNotification('Upgrade to access Designs'); return false;">
                                Designs 🔒
                            </a>
                        </li>
                    <?php endif; ?>

                    <li class="logout-item">
                        <a href="/LOGIN/logout.php">Logout</a>
                    </li>
                </ul>
            </nav>
        </aside>

        <!-- Background overlay -->
        <div class="sidebar-overlay" onclick="toggleSidebar()"></div>

        <div class="seller-dashboard-column">
            <?php if (!empty($_SESSION['subscription_warning'])): ?>
                <div class="alert alert-warning">
                    <?= $_SESSION['subscription_warning']; ?>
                </div>
            <?php endif; ?>

            <!-- Subscription (Top Section) -->
            <div class="row-container">
                <!-- Controls -->
                <div class="dash-section controls-section">
                    <div class="controls-header">
                        <h4 class="mb-2">Sales Statistics</h4>
                        <button id="applyRangeBtn" class="btn btn-primarys">Apply Range</button>
                    </div>
                    <div class="muted mb-3">Filter the dashboard by date range</div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="d-flex gap-1 align-items-center">
                            <small class="muted me-1">From</small>
                            <input type="date" id="startDateInput" class="date-select">
                        </div>

                        <div class="d-flex gap-1 align-items-center">
                            <small class="muted me-1">To</small>
                            <input type="date" id="endDateInput" class="date-select">
                        </div>

                        <div class="vr"></div>

                        <div class="btn-group" role="group" aria-label="Presets">
                            <button class="btn btn-outline-secondary preset-btn" data-preset="this_month">This Month</button>
                            <button class="btn btn-outline-secondary preset-btn" data-preset="last_month">Last Month</button>
                            <button class="btn btn-outline-secondary preset-btn" data-preset="last_30">Last 30 Days</button>
                        </div>

                        <div class="vr"></div>

                        <div class="btn-group" role="group">
                            <button id="exportCsvBtn" class="btn btn-outline-success">Export CSV</button>
                            <button id="exportPdfBtn" class="btn btn-outline-danger">Export PDF</button>
                        </div>
                    </div>

                    <div id="dashboardFeedback" class="mt-3"></div>
                </div>



                <div class="subscription-container">
                    <h1>Subscription</h1>
                    <div id="subscription-summary">
                        <div id="current-plan-summary" class="current-plan-summary">
                            <div class="plan-summary-label">Current Plan</div>
                            <div id="plan-name-summary" class="plan-summary-name">Loading...</div>
                            <div id="plan-price-summary" class="plan-summary-price"></div>
                            <div id="next-billing-summary" class="plan-summary-billing"></div>
                        </div>
                        <button id="manage-subscription-btn" class="btn-primary" onclick="openSubscriptionModal()">Manage Subscription</button>
                    </div>
                </div>

                <div id="subscription-modal" class="modal" style="display: none; z-index: 9999;">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h2>Manage Subscription</h2>
                            <span class="close" onclick="closeSubscriptionModal()">&times;</span>
                        </div>
                        <div class="modal-body">
                            <div id="current-plan" class="modal-current-plan">
                                <div class="modal-plan-info">
                                    <div class="modal-plan-label">Current Plan</div>
                                    <div id="plan-name" class="modal-plan-name">Loading...</div>
                                    <div id="plan-price" class="modal-plan-price"></div>
                                    <div id="next-billing" class="modal-plan-billing"></div>
                                </div>
                                <div id="plan-actions" class="modal-plan-actions">
                                    <button id="upgrade-btn" class="btn-primary" onclick="showPlans()">View Plans</button>
                                    <button id="cancel-btn" class="btn-danger" onclick="cancelSubscription()">Cancel</button>
                                </div>
                            </div>

                            <div id="plans-list" style="display: none;">
                                <h3 class="modal-plans-title">Available Plans</h3>
                                <div id="plans-container"></div>
                                <button class="btn-secondary" onclick="hidePlans()">Back to Current Plan</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Overview -->
            <div class="dash-section">
                <h2>Overview</h2>
                <div class="stat-row">
                    <div class="stat-card-small">
                        <div class="muted">Completed Orders</div>
                        <div class="value" id="stat-total-orders"><?= number_format($initial['stats']['total_orders'] ?? 0) ?></div>
                    </div>
                    <div class="stat-card-small">
                        <div class="muted">Total Sales</div>
                        <div class="value" id="stat-total-income">₱<?= number_format($initial['stats']['total_income'] ?? 0, 2) ?></div>
                    </div>
                    <div class="stat-card-small">
                        <div class="muted">Total Quantity Sold</div>
                        <div class="value" id="stat-total-quantity"><?= number_format($initial['stats']['total_quantity'] ?? 0) ?></div>
                    </div>
                    <div class="stat-card-small">
                        <div class="muted">Avg Order Value</div>
                        <?php $avg_order = ((int)$initial['stats']['total_orders'] > 0) ? ($initial['stats']['total_income'] / $initial['stats']['total_orders']) : 0; ?>
                        <div class="value" id="stat-avg-order">₱<?= number_format($avg_order, 2) ?></div>
                    </div>
                    <div class="stat-card-small">
                        <div class="muted">Top Selling Item</div>
                        <?php
                        $tp = $initial['items'][0] ?? null;
                        $top_name = $tp['product_name'] ?? '-';
                        ?>
                        <div class="value" id="stat-top-item"><?= htmlspecialchars($top_name) ?></div>
                    </div>
                </div>
            </div>

            <!-- Recent Sales -->
            <div class="dash-section">
                <h2>Recent Sales</h2>
                <div style="height:300px;"><canvas id="sellerSalesChart"></canvas></div>
                <div class="table-scroll mt-3">
                    <table class="sales-table table" id="recentSalesTable">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Product</th>
                                <th>Qty</th>
                                <th>Subtotal</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($initial['recent'])): ?>
                                <?php foreach ($initial['recent'] as $rs): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($rs['checkout_id']) ?></td>
                                        <td><?= htmlspecialchars($rs['product_name']) ?></td>
                                        <td><?= (int)$rs['quantity'] ?></td>
                                        <td>₱<?= number_format((float)$rs['item_subtotal'], 2) ?></td>
                                        <td class="muted"><?= htmlspecialchars($rs['order_date']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="muted">No recent sales</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Item Sales Summary -->
            <div class="dash-section">
                <h2>Item Sales Summary</h2>
                <div class="table-scroll">
                    <table class="summary-table table" id="itemSummaryTable">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Orders</th>
                                <th>Quantity</th>
                                <th>Avg Price</th>
                                <th>Total Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($initial['items'])): ?>
                                <?php foreach ($initial['items'] as $it): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($it['product_name']) ?></td>
                                        <td><?= number_format($it['orders_count']) ?></td>
                                        <td><?= number_format($it['total_quantity_sold']) ?></td>
                                        <td>₱<?= number_format((float)$it['avg_price'], 2) ?></td>
                                        <td>₱<?= number_format((float)$it['total_revenue'], 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="muted">No item sales</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="row-container-bottom">
                <div class="lastest-order-container">
                    <h1 class="latest-order-title">Latest order</h1>
                    <table id="latest-Order">
                    </table>
                </div>

                <!-- To Be Pickup -->
                <div class="to-be-pickup-container">
                    <h1 class="pickup-title">To Be Pickup</h1>
                    <table id="to-be-pickup"></table>
                </div>
            </div>

        </div>
    </div> <!-- app-container -->

    <script>
        function toggleSidebar() {
            const sidebar = document.querySelector(".sidebar");
            const overlay = document.querySelector(".sidebar-overlay");

            sidebar.classList.toggle("active");
            overlay.classList.toggle("active");
        }

        // Close sidebar when clicking a menu item (mobile only)
        document.querySelectorAll(".menu a").forEach(link => {
            link.addEventListener("click", () => {
                if (window.innerWidth <= 600) {
                    toggleSidebar();
                }
            });
        });

        // expose initial data to JS
        const initialData = <?= $initial_json ?>;

        let subscriptionData = null;

        // Load subscription data when page loads
        document.addEventListener('DOMContentLoaded', function() {
            loadSubscriptionData();
        });

        async function loadSubscriptionData() {
            try {
                const response = await fetch('get_subscription_data.php');
                const data = await response.json();

                console.log("Current subscription:", data.current_subscription);

                if (data.error) {
                    console.error('Error loading subscription data:', data.error);
                    return;
                }

                subscriptionData = data;
                displayCurrentSubscription(data.current_subscription);
                displaySubscriptionSummary(data.current_subscription);

            } catch (error) {
                console.error('Error:', error);
            }
        }



        function displaySubscriptionSummary(subscription) {
            const planNameEl = document.getElementById('plan-name-summary');
            const planPriceEl = document.getElementById('plan-price-summary');
            const nextBillingEl = document.getElementById('next-billing-summary');

            if (subscription && subscription.plan_id) {
                planNameEl.textContent = subscription.plan_name;
                planPriceEl.textContent = `₱${parseFloat(subscription.price).toFixed(2)}/month`;

                if (subscription.status === 'cancelled') {
                    nextBillingEl.textContent = 'Cancelled - Click to manage';
                } else if (subscription.next_billing) {
                    const billingDate = new Date(subscription.next_billing);
                    nextBillingEl.textContent = `Next billing: ${billingDate.toLocaleDateString()}`;
                }
            } else {
                planNameEl.textContent = 'No active plan';
                planPriceEl.textContent = '';
                nextBillingEl.textContent = 'Choose a plan to get started';
            }
        }

        function displayCurrentSubscription(subscription) {
            const planNameEl = document.getElementById('plan-name');
            const planPriceEl = document.getElementById('plan-price');
            const nextBillingEl = document.getElementById('next-billing');
            const cancelBtn = document.getElementById('cancel-btn');

            if (subscription && subscription.plan_id) {
                planNameEl.textContent = subscription.plan_name;
                planPriceEl.textContent = `₱${parseFloat(subscription.price).toFixed(2)}/month`;

                if (subscription.status === 'cancelled') {
                    nextBillingEl.textContent = 'Cancelled';
                    cancelBtn.textContent = 'Reactivate';
                    cancelBtn.onclick = () => reactivateSubscription();
                } else if (subscription.next_billing) {
                    const billingDate = new Date(subscription.next_billing);
                    nextBillingEl.textContent = `Next billing: ${billingDate.toLocaleDateString()}`;
                }
            } else {
                planNameEl.textContent = 'No active plan';
                planPriceEl.textContent = '';
                nextBillingEl.textContent = 'Choose a plan to get started';
                cancelBtn.style.display = 'none';
            }
        }

        function openSubscriptionModal() {
            document.getElementById('subscription-modal').style.display = 'flex';
            document.body.style.overflow = 'hidden';
            document.getElementById('upgradeAlertOverlay').remove();
        }

        function closeSubscriptionModal() {
            document.getElementById('subscription-modal').style.display = 'none';
            document.body.style.overflow = 'auto';
            hidePlans();
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('subscription-modal');
            if (event.target === modal) {
                closeSubscriptionModal();
            }
        }

        function showPlans() {
            const plansList = document.getElementById('plans-list');
            const currentPlan = document.getElementById('current-plan');
            const plansContainer = document.getElementById('plans-container');

            plansContainer.innerHTML = '';

            subscriptionData.plans.forEach(plan => {
                const features = plan.features ? plan.features.split('|') : [];
                const planDiv = document.createElement('div');
                planDiv.className = 'plan-card';

                const isCurrentPlan = subscriptionData.current_subscription &&
                    subscriptionData.current_subscription.plan_id == plan.id;

                planDiv.innerHTML = `
            <div class="plan-title">${plan.name}</div>
            <div class="plan-price">₱${parseFloat(plan.price).toFixed(2)}/month</div>
            <div class="plan-features">
                ${features.map(feature => `• ${feature.trim()}`).join('<br>')}
            </div>
            ${isCurrentPlan ? '<span class="current-badge">Current Plan</span>' : ''}
        `;

                if (isCurrentPlan) {
                    planDiv.classList.add('current');
                    planDiv.style.cursor = "default";
                } else {
                    planDiv.onclick = () => subscribeToPlan(plan.id, plan.name, plan.price);
                }

                plansContainer.appendChild(planDiv);
            });

            plansList.style.display = 'block';
            currentPlan.style.display = 'none';
        }

        function hidePlans() {
            document.getElementById('plans-list').style.display = 'none';
            document.getElementById('current-plan').style.display = 'block';
        }

        async function subscribeToPlan(planId, planName, planPrice) {

            // If the plan is FREE → directly update subscription (no payment)
            if (parseFloat(planPrice) === 0) {

                if (confirm(`Activate the FREE plan: ${planName}?`)) {
                    try {
                        const response = await fetch('update_subscription.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                            },
                            body: JSON.stringify({
                                plan_id: planId,
                                action: 'subscribe'
                            })
                        });

                        const result = await response.json();

                        if (result.success) {
                            showNotification('Free plan activated successfully!');
                            window.location.reload();
                        } else {
                            showNotification('Error updating subscription: ' + result.error);
                        }

                    } catch (error) {
                        console.error('Error:', error);
                        showNotification('Error updating subscription');
                    }
                }

                return; // stop here, do NOT go to payment
            }

            // Otherwise → Paid plan → go to payment page
            if (confirm(`Proceed to payment for the ${planName} plan?`)) {
                window.location.href = `payment.php?plan_id=${planId}`;
            }
        }

        async function cancelSubscription() {
            if (confirm('Are you sure you want to cancel your subscription?')) {
                try {
                    const response = await fetch('update_subscription.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            plan_id: null,
                            action: 'cancel'
                        })
                    });

                    const result = await response.json();

                    if (result.success) {
                        showNotification('Subscription cancelled successfully!');
                        window.location.reload();
                    } else {
                        showNotification('Error cancelling subscription: ' + result.error);
                    }

                } catch (error) {
                    console.error('Error:', error);
                    showNotification('Error cancelling subscription');
                }
            }
        }

        async function reactivateSubscription() {
            if (confirm('Reactivate your subscription?')) {
                try {
                    const response = await fetch('update_subscription.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            plan_id: null,
                            action: 'reactivate'
                        })
                    });

                    const result = await response.json();

                    if (result.success) {
                        showNotification('Subscription reactivated successfully!');
                        window.location.reload();
                    } else {
                        showNotification('Error reactivating subscription: ' + result.error);
                    }

                } catch (error) {
                    console.error('Error:', error);
                    showNotification('Error reactivating subscription');
                }
            }
        }

        function getNotificationIcon(type) {
            const icons = {
                success: 'check-circle',
                error: 'times-circle',
                warning: 'exclamation-triangle',
                info: 'info-circle'
            };
            return icons[type] || 'bell';
        }

        function getNotificationTitle(type) {
            const titles = {
                success: 'Success',
                error: 'Error',
                warning: 'Warning',
                info: 'Information'
            };
            return titles[type] || 'Notification';
        }

        function showNotification(message, type = 'info', duration = 5000) {
            const container = document.getElementById('notificationContainer');

            // Create notification element
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            notification.innerHTML = `
                <div class="notification-icon">
                    <i class="fas fa-${getNotificationIcon(type)}"></i>
                </div>
                <div class="notification-body">
                    <div class="notification-title">${getNotificationTitle(type)}</div>
                    <div class="notification-message">${message}</div>
                </div>
                <button class="notification-close" onclick="closeNotification(this.parentElement)">
                    <i class="fas fa-times"></i>
                </button>
                <div class="notification-progress" style="animation-duration: ${duration}ms;"></div>
            `;

            // Add to container
            container.appendChild(notification);

            // Trigger show animation
            setTimeout(() => {
                notification.classList.add('show');
            }, 10);

            // Auto remove
            const timeout = setTimeout(() => {
                closeNotification(notification);
            }, duration);

            // Store timeout for manual close
            notification.dataset.timeout = timeout;

            return notification;
        }

        function closeNotification(notification) {
            if (!notification) return;

            // Clear timeout if exists
            if (notification.dataset.timeout) {
                clearTimeout(parseInt(notification.dataset.timeout));
            }

            // Add hide animation
            notification.classList.add('hide');
            notification.classList.remove('show');

            // Remove from DOM after animation
            setTimeout(() => {
                if (notification.parentElement) {
                    notification.remove();
                }
            }, 400);
        }
    </script>
    <script src="js/seller-dashboard.js"></script>
    <!-- Bootstrap JS (optional) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/global_seller_notif.js"></script>
</body>

</html>