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
$limit = $input['limit'] ?? 10;

if (!$user_id || !$start_date || !$end_date) {
    http_response_code(400);
    echo json_encode(["error" => "Missing required parameters: user_id, start_date, end_date"]);
    exit;
}

try {
    $sql = "SELECT 
                o.id as checkout_id,
                p.name as product_name,
                oi.quantity,
                oi.price as item_subtotal,
                o.order_date,
                c.name as customer_name,
                o.status
            FROM orders o
            JOIN order_items oi ON o.id = oi.order_id
            JOIN products p ON oi.product_id = p.id
            LEFT JOIN customers c ON o.customer_id = c.id
            WHERE o.user_id = ? AND o.order_date BETWEEN ? AND ?
            ORDER BY o.order_date DESC
            LIMIT ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issi", $user_id, $start_date, $end_date, $limit);
    $stmt->execute();
    $result = $stmt->get_result();

    $sales = [];
    while ($row = $result->fetch_assoc()) {
        $sales[] = [
            "checkout_id" => $row['checkout_id'],
            "product_name" => $row['product_name'],
            "quantity" => intval($row['quantity']),
            "item_subtotal" => floatval($row['item_subtotal']),
            "order_date" => $row['order_date'],
            "customer_name" => $row['customer_name'],
            "status" => $row['status']
        ];
    }

    echo json_encode([
        "status" => "success",
        "data" => $sales
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
} finally {
    $conn->close();
}
