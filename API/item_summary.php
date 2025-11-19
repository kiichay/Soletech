<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Database connection
$conn = new mysqli("localhost", "root", "", "your_database_name");

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["error" => "Database connection failed"]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    echo json_encode(["error" => "POST request required"]);
    exit;
}

$input = json_decode(file_get_contents("php://input"), true);
$user_id = $input['user_id'] ?? null;
$start_date = $input['start_date'] ?? null;
$end_date = $input['end_date'] ?? null;

if (!$user_id || !$start_date || !$end_date) {
    http_response_code(400);
    echo json_encode(["error" => "Missing required parameters: user_id, start_date, end_date"]);
    exit;
}

try {
    $sql = "SELECT 
                p.id as product_id,
                p.name as product_name,
                COUNT(DISTINCT o.id) as orders_count,
                SUM(oi.quantity) as total_quantity_sold,
                AVG(oi.price) as avg_price,
                SUM(oi.price * oi.quantity) as total_revenue
            FROM products p
            JOIN order_items oi ON p.id = oi.product_id
            JOIN orders o ON oi.order_id = o.id
            WHERE o.user_id = ? AND o.order_date BETWEEN ? AND ?
            GROUP BY p.id, p.name
            ORDER BY total_revenue DESC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iss", $user_id, $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();

    $items = [];
    while ($row = $result->fetch_assoc()) {
        $items[] = [
            "product_id" => $row['product_id'],
            "product_name" => $row['product_name'],
            "orders_count" => intval($row['orders_count']),
            "total_quantity_sold" => intval($row['total_quantity_sold']),
            "avg_price" => floatval($row['avg_price']),
            "total_revenue" => floatval($row['total_revenue'])
        ];
    }

    echo json_encode([
        "status" => "success",
        "data" => $items
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
} finally {
    $conn->close();
}
