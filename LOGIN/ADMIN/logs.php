<?php
/**
 * System Logs - User Activity Tracker
 * Records all user movements and actions in the system
 */
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: /LOGIN/login.php");
    exit;
}

$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create logs table if it doesn't exist
$createTableSQL = "
CREATE TABLE IF NOT EXISTS activity_logs (
    log_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    user_type VARCHAR(50),
    username VARCHAR(100),
    action VARCHAR(255) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    page_accessed VARCHAR(255),
    timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
    status VARCHAR(20) DEFAULT 'success',
    INDEX idx_user_id (user_id),
    INDEX idx_timestamp (timestamp),
    INDEX idx_action (action),
    INDEX idx_user_type (user_type)
)";

if (!$conn->query($createTableSQL)) {
    error_log("Error creating logs table: " . $conn->error);
}

// Get filter parameters
$filterAction = isset($_GET['action']) ? $_GET['action'] : '';
$filterUserType = isset($_GET['user_type']) ? $_GET['user_type'] : '';
$filterUser = isset($_GET['user']) ? $_GET['user'] : '';
$searchQuery = isset($_GET['search']) ? $_GET['search'] : '';
$dateFrom = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$dateTo = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Build WHERE clause
$whereConditions = [];
if (!empty($filterAction)) {
    $whereConditions[] = "action = '" . $conn->real_escape_string($filterAction) . "'";
}
if (!empty($filterUserType)) {
    $whereConditions[] = "user_type = '" . $conn->real_escape_string($filterUserType) . "'";
}
if (!empty($filterUser)) {
    $whereConditions[] = "username = '" . $conn->real_escape_string($filterUser) . "'";
}
if (!empty($searchQuery)) {
    $whereConditions[] = "(description LIKE '%" . $conn->real_escape_string($searchQuery) . "%' OR username LIKE '%" . $conn->real_escape_string($searchQuery) . "%')";
}
if (!empty($dateFrom)) {
    $whereConditions[] = "DATE(timestamp) >= '" . $conn->real_escape_string($dateFrom) . "'";
}
if (!empty($dateTo)) {
    $whereConditions[] = "DATE(timestamp) <= '" . $conn->real_escape_string($dateTo) . "'";
}

$whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

// Get total records
$totalSQL = "SELECT COUNT(*) as total FROM activity_logs $whereClause";
$totalResult = $conn->query($totalSQL);
$totalRecords = $totalResult->fetch_assoc()['total'];
$totalPages = ceil($totalRecords / $limit);

// Get logs
$logsSQL = "
    SELECT * FROM activity_logs 
    $whereClause 
    ORDER BY timestamp DESC 
    LIMIT $limit OFFSET $offset
";

$logsResult = $conn->query($logsSQL);
$logs = [];
while ($row = $logsResult->fetch_assoc()) {
    $logs[] = $row;
}

// Get unique actions for filter
$actionsSQL = "SELECT DISTINCT action FROM activity_logs ORDER BY action";
$actionsResult = $conn->query($actionsSQL);
$actions = [];
while ($row = $actionsResult->fetch_assoc()) {
    $actions[] = $row['action'];
}

// Get unique users for filter
$usersSQL = "SELECT DISTINCT username, user_id, user_type FROM activity_logs ORDER BY username";
$usersResult = $conn->query($usersSQL);
$users = [];
while ($row = $usersResult->fetch_assoc()) {
    $users[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Logs - Admin</title>
    <link rel="stylesheet" href="css/admin_verification.css">
    <link href='https://fonts.googleapis.com/css?family=Poppins:300,400,500,600,700' rel='stylesheet'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .logs-container {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .filter-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
            padding: 15px;
            background: #f9f9f9;
            border-radius: 8px;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
        }

        .filter-group label {
            font-weight: 600;
            margin-bottom: 5px;
            color: #333;
            font-size: 12px;
        }

        .filter-group input,
        .filter-group select {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-family: Poppins;
        }

        .filter-actions {
            display: flex;
            gap: 10px;
            align-items: flex-end;
        }

        .filter-actions button {
            padding: 8px 16px;
            background: #3b82f6;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
        }

        .filter-actions button:hover {
            background: #2563eb;
        }

        .filter-actions .btn-reset {
            background: #9ca3af;
        }

        .filter-actions .btn-reset:hover {
            background: #6b7280;
        }

        .logs-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        .logs-table thead {
            background: #f3f4f6;
            border-bottom: 2px solid #e5e7eb;
        }

        .logs-table th {
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #374151;
        }

        .logs-table td {
            padding: 12px;
            border-bottom: 1px solid #e5e7eb;
        }

        .logs-table tbody tr:hover {
            background: #f9f9f9;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-success {
            background: #d1fae5;
            color: #065f46;
        }

        .status-error {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-warning {
            background: #fef3c7;
            color: #92400e;
        }

        .action-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            background: #dbeafe;
            color: #1e40af;
        }

        .user-type-seller {
            color: #7c3aed;
        }

        .user-type-buyer {
            color: #2563eb;
        }

        .user-type-admin {
            color: #dc2626;
        }

        .timestamp {
            color: #6b7280;
            font-size: 13px;
        }

        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
        }

        .stat-card.seller {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .stat-card.buyer {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }

        .stat-card.admin {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
        }

        .stat-card .number {
            font-size: 24px;
            font-weight: bold;
        }

        .stat-card .label {
            font-size: 12px;
            opacity: 0.9;
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 5px;
            margin-top: 20px;
        }

        .pagination a,
        .pagination span {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            text-decoration: none;
            color: #374151;
        }

        .pagination a:hover {
            background: #f3f4f6;
        }

        .pagination .active {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
        }

        .export-btn {
            padding: 8px 16px;
            background: #10b981;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            margin-left: 10px;
        }

        .export-btn:hover {
            background: #059669;
        }

        .no-logs {
            text-align: center;
            padding: 40px;
            color: #9ca3af;
        }

        .no-logs i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }
    </style>
</head>

<body>
    <?php include './sidebar.php'; ?>

    <div class="admin-container">
        <!-- Header Bar -->
        <header class="header-bar">
            <h1>Activity Logs</h1>
            <div class="header-actions">
                <button class="export-btn" onclick="exportLogs()">
                    <i class="fas fa-download"></i> Export
                </button>
                <div class="user-profile">
                    <i class="fa fa-user-circle-o"></i>
                    <span><?php echo htmlspecialchars(ucfirst(strtolower($_SESSION['admin_username'] ?? 'Admin'))); ?></span>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Statistics -->
            <div class="logs-container">
                <h2>Overview</h2>
                <div class="stats-container">
                    <?php
                    $statsSQL = "SELECT 
                        COUNT(*) as total_logs,
                        SUM(user_type='seller') as seller_logs,
                        SUM(user_type='buyer') as buyer_logs,
                        SUM(user_type='admin') as admin_logs
                    FROM activity_logs";
                    $statsResult = $conn->query($statsSQL);
                    $stats = $statsResult->fetch_assoc();
                    ?>
                    <div class="stat-card">
                        <div class="number"><?php echo number_format($stats['total_logs']); ?></div>
                        <div class="label">Total Logs</div>
                    </div>
                    <div class="stat-card seller">
                        <div class="number"><?php echo number_format($stats['seller_logs']); ?></div>
                        <div class="label">Seller Actions</div>
                    </div>
                    <div class="stat-card buyer">
                        <div class="number"><?php echo number_format($stats['buyer_logs']); ?></div>
                        <div class="label">Buyer Actions</div>
                    </div>
                    <div class="stat-card admin">
                        <div class="number"><?php echo number_format($stats['admin_logs']); ?></div>
                        <div class="label">Admin Actions</div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="logs-container">
                <h2>Filters</h2>
                <form method="GET" class="filter-section">
                    <div class="filter-group">
                        <label>Search</label>
                        <input type="text" name="search" placeholder="Search logs..." value="<?php echo htmlspecialchars($searchQuery); ?>">
                    </div>

                    <div class="filter-group">
                        <label>Action</label>
                        <select name="action">
                            <option value="">All Actions</option>
                            <?php foreach ($actions as $act): ?>
                                <option value="<?php echo htmlspecialchars($act); ?>" <?php echo $filterAction === $act ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($act); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>User Type</label>
                        <select name="user_type">
                            <option value="">All Types</option>
                            <option value="admin" <?php echo $filterUserType === 'admin' ? 'selected' : ''; ?>>Admin</option>
                            <option value="seller" <?php echo $filterUserType === 'seller' ? 'selected' : ''; ?>>Seller</option>
                            <option value="buyer" <?php echo $filterUserType === 'buyer' ? 'selected' : ''; ?>>Buyer</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>User</label>
                        <select name="user">
                            <option value="">All Users</option>
                            <?php foreach ($users as $usr): ?>
                                <option value="<?php echo htmlspecialchars($usr['username']); ?>" <?php echo $filterUser === $usr['username'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($usr['username']) . " (" . ucfirst($usr['user_type']) . ")"; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>From Date</label>
                        <input type="date" name="date_from" value="<?php echo htmlspecialchars($dateFrom); ?>">
                    </div>

                    <div class="filter-group">
                        <label>To Date</label>
                        <input type="date" name="date_to" value="<?php echo htmlspecialchars($dateTo); ?>">
                    </div>

                    <div class="filter-actions">
                        <button type="submit"><i class="fas fa-filter"></i> Filter</button>
                        <a href="logs.php" class="btn-reset" style="padding: 8px 16px; text-decoration: none; border-radius: 4px; display: inline-block;">
                            <i class="fas fa-redo"></i> Reset
                        </a>
                    </div>
                </form>
            </div>

            <!-- Logs Table -->
            <div class="logs-container">
                <h2>Activity Logs (<?php echo number_format($totalRecords); ?> records)</h2>

                <?php if (count($logs) > 0): ?>
                    <div style="overflow-x: auto;">
                        <table class="logs-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>User</th>
                                    <th>Type</th>
                                    <th>Action</th>
                                    <th>Description</th>
                                    <th>Page</th>
                                    <th>IP Address</th>
                                    <th>Status</th>
                                    <th>Timestamp</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($log['log_id']); ?></td>
                                        <td><strong><?php echo htmlspecialchars($log['username']); ?></strong></td>
                                        <td>
                                            <span class="user-type-<?php echo strtolower($log['user_type']); ?>">
                                                <i class="fas fa-<?php echo $log['user_type'] === 'seller' ? 'store' : ($log['user_type'] === 'buyer' ? 'user' : 'crown'); ?>"></i>
                                                <?php echo ucfirst(htmlspecialchars($log['user_type'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="action-badge"><?php echo htmlspecialchars($log['action']); ?></span>
                                        </td>
                                        <td><?php echo htmlspecialchars(substr($log['description'], 0, 50)); ?><?php echo strlen($log['description']) > 50 ? '...' : ''; ?></td>
                                        <td><small><?php echo htmlspecialchars($log['page_accessed']); ?></small></td>
                                        <td><small><?php echo htmlspecialchars($log['ip_address']); ?></small></td>
                                        <td>
                                            <span class="status-badge status-<?php echo strtolower($log['status']); ?>">
                                                <?php echo ucfirst(htmlspecialchars($log['status'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="timestamp"><?php echo date('M d, Y H:i:s', strtotime($log['timestamp'])); ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                        <div class="pagination">
                            <?php if ($page > 1): ?>
                                <a href="logs.php?page=1<?php echo $filterAction ? '&action=' . urlencode($filterAction) : ''; ?><?php echo $filterUserType ? '&user_type=' . urlencode($filterUserType) : ''; ?>">
                                    <i class="fas fa-step-backward"></i>
                                </a>
                                <a href="logs.php?page=<?php echo $page - 1; ?><?php echo $filterAction ? '&action=' . urlencode($filterAction) : ''; ?><?php echo $filterUserType ? '&user_type=' . urlencode($filterUserType) : ''; ?>">
                                    <i class="fas fa-chevron-left"></i> Previous
                                </a>
                            <?php endif; ?>

                            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                <?php if ($i == $page): ?>
                                    <span class="active"><?php echo $i; ?></span>
                                <?php else: ?>
                                    <a href="logs.php?page=<?php echo $i; ?><?php echo $filterAction ? '&action=' . urlencode($filterAction) : ''; ?><?php echo $filterUserType ? '&user_type=' . urlencode($filterUserType) : ''; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endif; ?>
                            <?php endfor; ?>

                            <?php if ($page < $totalPages): ?>
                                <a href="logs.php?page=<?php echo $page + 1; ?><?php echo $filterAction ? '&action=' . urlencode($filterAction) : ''; ?><?php echo $filterUserType ? '&user_type=' . urlencode($filterUserType) : ''; ?>">
                                    Next <i class="fas fa-chevron-right"></i>
                                </a>
                                <a href="logs.php?page=<?php echo $totalPages; ?><?php echo $filterAction ? '&action=' . urlencode($filterAction) : ''; ?><?php echo $filterUserType ? '&user_type=' . urlencode($filterUserType) : ''; ?>">
                                    <i class="fas fa-step-forward"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="no-logs">
                        <i class="fas fa-inbox"></i>
                        <h3>No logs found</h3>
                        <p>No activity logs match your filters.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        function exportLogs() {
            const filters = new URLSearchParams(window.location.search);
            window.location.href = 'export_logs.php?' + filters.toString();
        }
    </script>
</body>

</html>

<?php
$conn->close();
?>
