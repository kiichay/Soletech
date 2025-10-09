<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$seller_Id = $_SESSION["user_id"];
$month = $_GET['month'] ?? null; // format: YYYY-MM

if (!$month) {
    echo json_encode(['error' => 'No month selected']);
    exit;
}

list($year, $monthNum) = explode('-', $month);

$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Inventory stats filtered by month
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) AS total_items,
            SUM(CASE WHEN shoe_stock > 10 THEN 1 ELSE 0 END) AS in_stock,
            SUM(CASE WHEN shoe_stock > 0 AND shoe_stock <= 10 THEN 1 ELSE 0 END) AS low_stock,
            SUM(CASE WHEN shoe_stock = 0 THEN 1 ELSE 0 END) AS out_of_stock,
            SUM(shoe_price * shoe_stock) AS total_value,
            SUM(CASE WHEN shoe_stock > 0 AND shoe_stock <= 10 THEN shoe_price * shoe_stock ELSE 0 END) AS low_stock_value
        FROM items
        WHERE seller_id = ? 
        AND shoe_status = 'Active'
        AND YEAR(created_at) = ? AND MONTH(created_at) = ?
    ");
    $stmt->execute([$seller_Id, $year, $monthNum]);
    $inventory_stats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Stock in
    $stmt = $pdo->prepare("
        SELECT SUM(s.restock_quantity) AS item_quantity
        FROM stock_in_out s
        LEFT JOIN items i ON s.shoe_id = i.shoe_id
        WHERE s.seller_id = ? 
        AND s.movement_type = 'IN'
        AND YEAR(s.created_at) = ? AND MONTH(s.created_at) = ?
    ");
    $stmt->execute([$seller_Id, $year, $monthNum]);
    $stock_in = $stmt->fetch(PDO::FETCH_ASSOC);

    // Stock out delivery
    $stmt = $pdo->prepare("
        SELECT SUM(ci.quantity) AS out_delivery
        FROM checkout c 
        LEFT JOIN checkout_items ci ON c.checkout_id = ci.checkout_id
        LEFT JOIN items i ON i.shoe_id = ci.product_id
        WHERE i.seller_id = ? 
        AND c.status = 'Completed-order' 
        AND c.payment_method LIKE '%delivery'
        AND YEAR(c.created_at) = ? AND MONTH(c.created_at) = ?
    ");
    $stmt->execute([$seller_Id, $year, $monthNum]);
    $out_delivery = $stmt->fetch(PDO::FETCH_ASSOC);

    // Stock out pickup
    $stmt = $pdo->prepare("
        SELECT SUM(ci.quantity) AS out_pickup
        FROM checkout c 
        LEFT JOIN checkout_items ci ON c.checkout_id = ci.checkout_id
        LEFT JOIN items i ON i.shoe_id = ci.product_id
        WHERE i.seller_id = ? 
        AND c.status = 'Completed-order' 
        AND c.payment_method LIKE '%pickup'
        AND YEAR(c.created_at) = ? AND MONTH(c.created_at) = ?
    ");
    $stmt->execute([$seller_Id, $year, $monthNum]);
    $out_pickup = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        'inventory_stats' => $inventory_stats,
        'stock_in' => $stock_in,
        'out_delivery' => $out_delivery,
        'out_pickup' => $out_pickup
    ]);
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
