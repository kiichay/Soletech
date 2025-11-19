<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Database connection (adjust credentials as needed)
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
    // Total orders
    $sql = "SELECT COUNT(*) as total_orders FROM orders WHERE user_id = ? AND order_date BETWEEN ? AND ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iss", $user_id, $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    $total_orders = $result->fetch_assoc()['total_orders'] ?? 0;

    // Total income
    $sql = "SELECT SUM(total_amount) as total_income FROM orders WHERE user_id = ? AND order_date BETWEEN ? AND ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iss", $user_id, $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    $total_income = $result->fetch_assoc()['total_income'] ?? 0;

    // Total quantity sold
    $sql = "SELECT SUM(quantity) as total_quantity FROM order_items oi 
            JOIN orders o ON oi.order_id = o.id 
            WHERE o.user_id = ? AND o.order_date BETWEEN ? AND ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iss", $user_id, $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    $total_quantity = $result->fetch_assoc()['total_quantity'] ?? 0;

    // Average order value
    $avg_order_value = $total_orders > 0 ? $total_income / $total_orders : 0;

    // Total products
    $sql = "SELECT COUNT(DISTINCT product_id) as total_products FROM order_items oi 
            JOIN orders o ON oi.order_id = o.id 
            WHERE o.user_id = ? AND o.order_date BETWEEN ? AND ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iss", $user_id, $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    $total_products = $result->fetch_assoc()['total_products'] ?? 0;

    echo json_encode([
        "status" => "success",
        "data" => [
            "total_orders" => intval($total_orders),
            "total_income" => floatval($total_income),
            "total_quantity" => intval($total_quantity),
            "avg_order_value" => floatval($avg_order_value),
            "total_products" => intval($total_products)
        ]
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
} finally {
    $conn->close();
}
