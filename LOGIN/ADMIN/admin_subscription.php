<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/API/log_activity.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: /LOGIN/login.php"); // redirect if not logged in
    exit;
}

logActivity(
    $_SESSION['user_id'],
    'admin',
    $_SESSION['username'] ?? 'Unknown',
    'Page Access',
    'Accessed admin subscription management page',
    'Subscription Management',
    'success'
);

$host = 'localhost';
$dbname = 'capstone';
$username = 'root';
$password = '1234';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

if (isset($_SESSION['success'])) {
    echo "<div class='alert alert-success'>" . $_SESSION['success'] . "</div>";
    unset($_SESSION['success']);
}
if (isset($_SESSION['error'])) {
    echo "<div class='alert alert-error'>" . $_SESSION['error'] . "</div>";
    unset($_SESSION['error']);
}

/* ==========================
   FETCH SUBSCRIPTION PLANS
   ========================== */
$sql = "SELECT sp.id, sp.name, sp.price, sp.billing, sp.popular,
               COALESCE(COUNT(u.id),0) AS total_users,
               COALESCE(SUM(CASE WHEN u.status = 'active' THEN 1 ELSE 0 END),0) AS active_users
        FROM subscription_plans sp
        LEFT JOIN users u ON u.plan_id = sp.id
        GROUP BY sp.id";
$stmt = $pdo->query($sql);
$subscriptionPlans = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($subscriptionPlans as $i => $plan) {
    $stmtF = $pdo->prepare("SELECT feature FROM subscription_features WHERE plan_id = ?");
    $stmtF->execute([$plan['id']]);
    $subscriptionPlans[$i]['features'] = $stmtF->fetchAll(PDO::FETCH_COLUMN);
}


/* ==========================
   FETCH USERS
   ========================== */
$stmtUsers = $pdo->query("SELECT u.id, s.seller_firstname AS name, s.seller_email AS email, u.status, u.next_billing, sp.name AS plan_name, sp.price
                          FROM users u
                          LEFT JOIN subscription_plans sp ON u.plan_id = sp.id
                          LEFT JOIN seller s ON u.seller_id = s.seller_id");
$users = $stmtUsers->fetchAll(PDO::FETCH_ASSOC);

/* ==========================
   CALCULATE TOTALS
   ========================== */
$totalUsers = array_sum(array_column($subscriptionPlans, 'total_users'));
$totalActive = array_sum(array_column($subscriptionPlans, 'active_users'));
$totalRevenue = 0;
foreach ($subscriptionPlans as $plan) {
    $totalRevenue += $plan['active_users'] * $plan['price']; // Only include paying active users
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription Management</title>
    <link href='https://fonts.googleapis.com/css?family=Poppins' rel='stylesheet'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/all.min.css">
    <link rel="stylesheet" href="css/admin_subscription.css">
</head>

<body>
    <?php include './sidebar.php'; ?>

    <div class="bar-home">
        <h1><i class="fa fa-crown"></i> Subscription</h1>
        <div class="search-box">
            <input type="text" placeholder="Search users, plans..." id="searchInput">
            <i class="fa fa-search"></i>
        </div>
        <div class="user-profile">
            <i class="fa fa-user-circle-o" style="font-size:40px"></i>
            <span>Admin</span>
        </div>
    </div>

    <main class="admin-main">
        <!-- Overview Cards -->
        <section class="overview-section">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fa fa-users"></i></div>
                    <div class="stat-content">
                        <h3><?php echo number_format($totalUsers); ?></h3>
                        <p>Total Users</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon"><i class="fa fa-dollar"></i></div>
                    <div class="stat-content">
                        <h3>₱<?php echo number_format($totalRevenue, 2); ?></h3>
                        <p>Monthly Revenue</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Navigation Tabs -->
        <nav class="tab-navigation">
            <button class="tab-btn active" onclick="showTab('plans')"><i class="fa fa-th-large"></i> Subscription Plans</button>
            <button class="tab-btn" onclick="showTab('users')"><i class="fa fa-users"></i> User Management</button>
            <button class="tab-btn" onclick="showTab('analytics')"><i class="fa fa-bar-chart"></i> Analytics</button>
        </nav>

        <!-- Subscription Plans Tab -->
        <section id="plans-tab" class="tab-content active">
            <div class="section-header">
                <h2>Subscription Plans</h2>
                <button class="btn-primary" onclick="openPlanModal()"><i class="fa fa-plus"></i> Add New Plan</button>
            </div>

            <div class="plans-grid">
                <?php foreach ($subscriptionPlans as $plan): ?>
                    <div class="plan-card <?php echo $plan['popular'] ? 'popular' : ''; ?>">
                        <?php if ($plan['popular']): ?>
                            <div class="popular-badge">Most Popular</div>
                        <?php endif; ?>

                        <div class="plan-header">
                            <h3><?php echo htmlspecialchars($plan['name']); ?></h3>
                            <div class="plan-price">
                                <span class="currency">₱</span>
                                <span class="amount"><?php echo $plan['price']; ?></span>
                                <?php if ($plan['price'] > 0): ?>
                                    <span class="period">/<?php echo $plan['billing']; ?></span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="plan-features">
                            <?php foreach ($plan['features'] as $feature): ?>
                                <div class="feature"><i class="fa fa-check"></i><span><?php echo htmlspecialchars($feature); ?></span></div>
                            <?php endforeach; ?>
                        </div>

                        <div class="plan-stats">
                            <div class="stat">
                                <span class="stat-value"><?php echo number_format($plan['active_users']); ?></span>
                                <span class="stat-label">Active Users</span>
                            </div>
                            <div class="stat">
                                <span class="stat-value"><?php echo number_format($plan['total_users']); ?></span>
                                <span class="stat-label">Total Users</span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- User Management Tab -->
        <section id="users-tab" class="tab-content">
            <div class="section-header">
                <h2>User Management</h2>
            </div>
            <div class="users-table-container">
                <table class="users-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Email</th>
                            <th>Plan</th>
                            <th>Status</th>
                            <th>Next Billing</th>
                            <th>Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($user['name']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><span class="plan-badge"><?php echo $user['plan_name'] ?? 'None'; ?></span></td>
                                <td><span class="status-badge"><?php echo ucfirst($user['status'] ?? 'Active'); ?></span></td>
                                <td><?php echo $user['next_billing'] ?? '-'; ?></td>
                                <td>₱<?php echo number_format($user['price'] ?? 0, 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Analytics Tab -->
        <section id="analytics-tab" class="tab-content">
            <div class="section-header">
                <h2>Analytics & Reports</h2>
            </div>
            <div class="analytics-grid">
                <div class="chart-card">
                    <h3>Plan Distribution</h3>
                    <div class="plan-distribution">
                        <?php foreach ($subscriptionPlans as $plan): ?>
                            <div class="distribution-item">
                                <div class="distribution-bar">
                                    <div class="bar-fill <?php echo strtolower($plan['name']); ?>" style="width: <?php echo ($totalUsers > 0) ? ($plan['active_users'] / $totalUsers) * 100 : 0; ?>%"></div>
                                </div>
                                <div class="distribution-info">
                                    <span class="plan-name"><?php echo htmlspecialchars($plan['name']); ?></span>
                                    <span class="plan-percentage"><?php echo ($totalUsers > 0) ? round(($plan['active_users'] / $totalUsers) * 100, 1) : 0; ?>%</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Add New Plan Modal -->
    <div id="planModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fa fa-plus-circle"></i> Add New Subscription Plan</h2>
                <span class="close" onclick="closePlanModal()">&times;</span>
            </div>
            <form action="add_plan.php" method="POST" class="plan-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="planName">Plan Name *</label>
                        <input type="text" id="planName" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="planPrice">Price *</label>
                        <input type="number" id="planPrice" name="price" step="0.01" min="0" required>
                    </div>
                    <div class="form-group">
                        <label for="planDescription">Plan Description</label>
                        <textarea id="planDescription" name="description" rows="2" placeholder="Describe this plan"></textarea>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="planBilling">Billing Period *</label>
                        <select id="planBilling" name="billing" required>
                            <option value="">Select billing period</option>
                            <option value="month">Monthly</option>
                            <option value="year">Yearly</option>
                            <option value="Forever">Forever</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><input type="checkbox" name="popular" value="1"> Mark as Popular Plan</label>
                    </div>
                </div>
                <div class="form-group">
                    <label>Plan Features *</label>
                    <div class="features-container">
                        <div class="feature-input">
                            <input type="text" name="features[]" placeholder="Enter a feature" required>
                        </div>
                    </div>
                    <button type="button" class="btn-add-feature" onclick="addFeature()"><i class="fa fa-plus"></i> Add Feature</button>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn-secondary" onclick="closePlanModal()">Cancel</button>
                    <button type="submit" class="btn-primary"><i class="fa fa-save"></i> Create Plan</button>
                </div>
            </form>
        </div>
    </div>

    <script src="js/admin_subscription.js"></script>
</body>

</html>