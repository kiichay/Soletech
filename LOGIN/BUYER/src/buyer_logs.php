<?php
session_start();

// Check if buyer is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['username'])) {
    header("Location: /LOGIN/login.php");
    exit;
}

$buyer_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Database connection
$servername = "localhost";
$db_user = "root";
$db_pass = "1234";
$dbname = "capstone";

$conn = new mysqli($servername, $db_user, $db_pass, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get filter parameters
$filterAction = isset($_GET['action']) ? $_GET['action'] : '';
$searchQuery = isset($_GET['search']) ? $_GET['search'] : '';
$dateFrom = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$dateTo = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Build WHERE clause - ONLY THIS BUYER'S LOGS
$whereConditions = ["user_id = " . $buyer_id];

if (!empty($filterAction)) {
    $whereConditions[] = "action = '" . $conn->real_escape_string($filterAction) . "'";
}

if (!empty($searchQuery)) {
    $whereConditions[] = "(description LIKE '%" . $conn->real_escape_string($searchQuery) . "%' OR page_accessed LIKE '%" . $conn->real_escape_string($searchQuery) . "%')";
}

if (!empty($dateFrom)) {
    $whereConditions[] = "DATE(timestamp) >= '" . $conn->real_escape_string($dateFrom) . "'";
}

if (!empty($dateTo)) {
    $whereConditions[] = "DATE(timestamp) <= '" . $conn->real_escape_string($dateTo) . "'";
}

$whereClause = implode(" AND ", $whereConditions);

// Get total count
$countSQL = "SELECT COUNT(*) as total FROM activity_logs WHERE $whereClause";
$countResult = $conn->query($countSQL);
$totalRecords = $countResult->fetch_assoc()['total'];
$totalPages = ceil($totalRecords / $perPage);

// Get logs
$logsSQL = "SELECT * FROM activity_logs WHERE $whereClause ORDER BY timestamp DESC LIMIT $offset, $perPage";
$logsResult = $conn->query($logsSQL);
$logs = [];
while ($row = $logsResult->fetch_assoc()) {
    $logs[] = $row;
}

// Get available actions for filter
$actionsSQL = "SELECT DISTINCT action FROM activity_logs WHERE user_id = ? ORDER BY action ASC";
$stmt = $conn->prepare($actionsSQL);
$stmt->bind_param('i', $buyer_id);
$stmt->execute();
$actionsResult = $stmt->get_result();
$actions = [];
while ($row = $actionsResult->fetch_assoc()) {
    $actions[] = $row['action'];
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Activity Logs - SoleTech</title>
    <link href='https://fonts.googleapis.com/css?family=Poppins' rel='stylesheet'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #f5f5f5;
            color: #333;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            background: linear-gradient(135deg, #7b6550 0%, #9b8470 100%);
            color: white;
            padding: 30px 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .header h1 {
            font-size: 28px;
            margin-bottom: 5px;
        }

        .header p {
            font-size: 14px;
            opacity: 0.9;
        }

        .back-btn {
            display: inline-block;
            margin-bottom: 20px;
            padding: 10px 20px;
            background: #7b6550;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
        }

        .back-btn:hover {
            background: #5f5240;
        }

        .filters-section {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .filters-title {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 15px;
            color: #333;
        }

        .filter-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
        }

        .filter-group label {
            font-size: 12px;
            font-weight: 600;
            color: #666;
            margin-bottom: 5px;
            text-transform: uppercase;
        }

        .filter-group input,
        .filter-group select {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-family: 'Poppins', sans-serif;
            font-size: 13px;
        }

        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #7b6550;
            box-shadow: 0 0 0 2px rgba(123, 101, 80, 0.1);
        }

        .filter-buttons {
            display: flex;
            gap: 10px;
        }

        .filter-btn {
            padding: 10px 20px;
            background: #7b6550;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
        }

        .filter-btn:hover {
            background: #5f5240;
        }

        .reset-btn {
            background: #999;
        }

        .reset-btn:hover {
            background: #777;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: white;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .stat-number {
            font-size: 24px;
            font-weight: 700;
            color: #7b6550;
        }

        .stat-label {
            font-size: 12px;
            color: #999;
            margin-top: 5px;
            text-transform: uppercase;
        }

        .logs-table-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }

        .logs-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        .logs-table thead {
            background: #f8f8f8;
            border-bottom: 2px solid #ddd;
        }

        .logs-table th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #666;
            text-transform: uppercase;
            font-size: 11px;
        }

        .logs-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
        }

        .logs-table tbody tr:hover {
            background: #f9f9f9;
        }

        .logs-table tbody tr:nth-child(even) {
            background: #fafafa;
        }

        .action-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            background: #e3f2fd;
            color: #1976d2;
        }

        .status-success {
            color: #4caf50;
            background: #e8f5e9;
        }

        .status-error {
            color: #f44336;
            background: #ffebee;
        }

        .no-data {
            padding: 40px;
            text-align: center;
            color: #999;
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
            padding: 20px;
        }

        .pagination a,
        .pagination span {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            text-decoration: none;
            color: #333;
            font-size: 13px;
        }

        .pagination a:hover {
            background: #7b6550;
            color: white;
            border-color: #7b6550;
        }

        .pagination .active {
            background: #7b6550;
            color: white;
            border-color: #7b6550;
        }

        .pagination .disabled {
            color: #ccc;
            cursor: not-allowed;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="buyer-dashboard.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>

        <div class="header">
            <h1>My Activity Logs</h1>
            <p>Track all your shopping activities and interactions in SoleTech</p>
        </div>

        <!-- Statistics -->
        <div class="stats">
            <div class="stat-card">
                <div class="stat-number"><?= count($logs) ?></div>
                <div class="stat-label">Current Page Logs</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $totalRecords ?></div>
                <div class="stat-label">Total Logs</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= count($actions) ?></div>
                <div class="stat-label">Activity Types</div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters-section">
            <form method="GET" class="filters-form">
                <div class="filters-title">Filter Logs</div>
                
                <div class="filter-row">
                    <div class="filter-group">
                        <label>Action Type</label>
                        <select name="action">
                            <option value="">All Actions</option>
                            <?php foreach ($actions as $act): ?>
                                <option value="<?= htmlspecialchars($act) ?>" <?= $filterAction === $act ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($act) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Date From</label>
                        <input type="date" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>">
                    </div>

                    <div class="filter-group">
                        <label>Date To</label>
                        <input type="date" name="date_to" value="<?= htmlspecialchars($dateTo) ?>">
                    </div>

                    <div class="filter-group">
                        <label>Search</label>
                        <input type="text" name="search" placeholder="Search description or page..." value="<?= htmlspecialchars($searchQuery) ?>">
                    </div>
                </div>

                <div class="filter-buttons">
                    <button type="submit" class="filter-btn">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button>
                    <a href="buyer_logs.php" class="filter-btn reset-btn" style="text-decoration: none; display: inline-block;">
                        <i class="fas fa-redo"></i> Reset Filters
                    </a>
                </div>
            </form>
        </div>

        <!-- Logs Table -->
        <div class="logs-table-container">
            <?php if (count($logs) > 0): ?>
                <table class="logs-table">
                    <thead>
                        <tr>
                            <th>Log ID</th>
                            <th>Action</th>
                            <th>Description</th>
                            <th>Page Accessed</th>
                            <th>IP Address</th>
                            <th>Status</th>
                            <th>Timestamp</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><?= $log['log_id'] ?></td>
                                <td>
                                    <span class="action-badge">
                                        <?= htmlspecialchars($log['action']) ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars(substr($log['description'], 0, 50)) ?><?= strlen($log['description']) > 50 ? '...' : '' ?></td>
                                <td><?= htmlspecialchars($log['page_accessed']) ?></td>
                                <td><?= htmlspecialchars($log['ip_address']) ?></td>
                                <td>
                                    <span class="action-badge <?= $log['status'] === 'success' ? 'status-success' : 'status-error' ?>">
                                        <?= ucfirst($log['status']) ?>
                                    </span>
                                </td>
                                <td><?= date('Y-m-d H:i:s', strtotime($log['timestamp'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <!-- Pagination -->
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=1<?= $filterAction ? '&action=' . urlencode($filterAction) : '' ?><?= $searchQuery ? '&search=' . urlencode($searchQuery) : '' ?><?= $dateFrom ? '&date_from=' . urlencode($dateFrom) : '' ?><?= $dateTo ? '&date_to=' . urlencode($dateTo) : '' ?>">
                            <i class="fas fa-chevron-left"></i> First
                        </a>
                        <a href="?page=<?= $page - 1 ?><?= $filterAction ? '&action=' . urlencode($filterAction) : '' ?><?= $searchQuery ? '&search=' . urlencode($searchQuery) : '' ?><?= $dateFrom ? '&date_from=' . urlencode($dateFrom) : '' ?><?= $dateTo ? '&date_to=' . urlencode($dateTo) : '' ?>">
                            Previous
                        </a>
                    <?php else: ?>
                        <span class="disabled">
                            <i class="fas fa-chevron-left"></i> First
                        </span>
                        <span class="disabled">Previous</span>
                    <?php endif; ?>

                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="active"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?page=<?= $i ?><?= $filterAction ? '&action=' . urlencode($filterAction) : '' ?><?= $searchQuery ? '&search=' . urlencode($searchQuery) : '' ?><?= $dateFrom ? '&date_from=' . urlencode($dateFrom) : '' ?><?= $dateTo ? '&date_to=' . urlencode($dateTo) : '' ?>">
                                <?= $i ?>
                            </a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?= $page + 1 ?><?= $filterAction ? '&action=' . urlencode($filterAction) : '' ?><?= $searchQuery ? '&search=' . urlencode($searchQuery) : '' ?><?= $dateFrom ? '&date_from=' . urlencode($dateFrom) : '' ?><?= $dateTo ? '&date_to=' . urlencode($dateTo) : '' ?>">
                            Next
                        </a>
                        <a href="?page=<?= $totalPages ?><?= $filterAction ? '&action=' . urlencode($filterAction) : '' ?><?= $searchQuery ? '&search=' . urlencode($searchQuery) : '' ?><?= $dateFrom ? '&date_from=' . urlencode($dateFrom) : '' ?><?= $dateTo ? '&date_to=' . urlencode($dateTo) : '' ?>">
                            Last <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php else: ?>
                        <span class="disabled">Next</span>
                        <span class="disabled">Last <i class="fas fa-chevron-right"></i></span>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="no-data">
                    <i class="fas fa-search" style="font-size: 48px; color: #ddd; margin-bottom: 15px; display: block;"></i>
                    <h3>No Activity Logs Found</h3>
                    <p>No logs match your current filters. Try adjusting your search criteria.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
