<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php"); // redirect if not logged in
    exit;
}

$seller_id = $_SESSION["user_id"]; // Use lowercase for consistency

$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die(json_encode(["error" => "DB connection failed."]));
}

$monthFilter = isset($_GET['month']) ? $_GET['month'] : null;

$data = [];
$rowNum = 1;

if ($monthFilter) {
    $year = date('Y', strtotime($monthFilter));
    $month = date('m', strtotime($monthFilter));

    // Use prepared statement for safer queries
    $sql = "SELECT 
            i.shoe_id,
            i.shoe_name AS ORDER_NAME,
            i.shoe_category AS ORDER_CATEGORY,
            s.sale_price AS PRICE_ITEM,
            MAX(s.created_at) AS DATE_ITEMS, 
            SUM(s.restock_quantity) AS SOLD_ITEMS
        FROM items i
        JOIN stock_in_out s 
            ON i.shoe_id = s.shoe_id 
            AND s.movement_type = 'OUT'
            AND s.seller_id = ?
            AND YEAR(s.created_at) = ?
            AND MONTH(s.created_at) = ?
        WHERE i.seller_id = ?
        GROUP BY i.shoe_id, i.shoe_name, i.shoe_category, s.sale_price
        ORDER BY SOLD_ITEMS DESC;";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iiii", $seller_id, $year, $month, $seller_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $row["rowNum"] = $rowNum++;
            $data[] = $row;
        }
    }
    $stmt->close();
}

$conn->close();

// send back top 5 only for chart
$chartLabels = array_slice(array_column($data, "ORDER_NAME"), 0, 5);
$chartValues = array_slice(array_column($data, "SOLD_ITEMS"), 0, 5);

echo json_encode([
    "tableData" => $data,
    "chartLabels" => $chartLabels,
    "chartValues" => $chartValues
]);
