<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php"); // redirect if not logged in
    exit;
}

$seller_Id = $_SESSION['user_id'];

$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die(json_encode(["error" => "DB connection failed."]));
}

// Get selected month from query
$selectedMonth = isset($_GET['month']) ? $_GET['month'] : date('Y-m'); // default = current month

// Query last 6 months including selected month
$sql = "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month,
		MONTHNAME(created_at) AS monthname,
		SUM(sale_price * restock_quantity) AS total_income,
		SUM(restock_quantity) AS total_sold_items
		FROM stock_in_out 
		WHERE DATE_FORMAT (created_at, '%Y-%m') BETWEEN DATE_FORMAT(DATE_SUB(STR_TO_DATE('$selectedMonth-01', '%Y-%m-%d'), INTERVAL 5 MONTH), '%Y-%m') AND '$selectedMonth' AND movement_type = 'OUT' AND seller_id = '$seller_Id'
		GROUP BY DATE_FORMAT(created_at, '%Y-%m'), MONTHNAME(created_at)
        ORDER BY DATE_FORMAT(created_at, '%Y-%m') ASC;";

$result = $conn->query($sql);

$months = [];
$income = [];
$lastMonthIncome = 0;
$currentMonthIncome = 0;
$selectedMonthOrders = 0; // ✅ only this month’s completed orders

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $months[] = $row['monthname'];
        $income[] = (float)$row['total_income'];

        // Identify current month’s income & sold items
        if ($row['month'] === $selectedMonth) {
            $currentMonthIncome = (float)$row['total_income'];
            $selectedMonthOrders = (int)$row['total_sold_items']; // ✅ only selected month
        }
    }

    // Get last month (the one before selectedMonth)
    $prevMonth = date('Y-m', strtotime($selectedMonth . " -1 month"));
    $sqlPrev = "SELECT SUM(sale_price * restock_quantity) AS prev_income
                FROM stock_in_out 
                WHERE DATE_FORMAT(created_at, '%Y-%m') = '$prevMonth' AND movement_type = 'OUT' AND seller_id = '$seller_Id'";
    $resPrev = $conn->query($sqlPrev);
    if ($resPrev && $resPrev->num_rows > 0) {
        $prevRow = $resPrev->fetch_assoc();
        $lastMonthIncome = (float)$prevRow['prev_income'];
    }
}

$conn->close();

echo json_encode([
    "months" => $months,                 // last 6 months names
    "income" => $income,                 // last 6 months income
    "sold_item" => $selectedMonthOrders, // ✅ only selected month completed orders
    "last_income" => $lastMonthIncome,   // last month income
    "current_income" => $currentMonthIncome // selected month income
]);
