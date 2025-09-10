<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

header('Content-Type: application/json');

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "DB connection failed: " . $e->getMessage()]);
    exit;
}

// Validate shoe_id
if (!isset($_GET['shoe_id']) || !is_numeric($_GET['shoe_id'])) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid shoe_id"]);
    exit;
}

$shoe_id = (int) $_GET['shoe_id'];

// Query item
$stmt = $pdo->prepare("
    SELECT shoe_id, shoe_name, shoe_description, shoe_material,
           shoe_category, shoe_type, shoe_price, shoe_stock,
           shoe_color, shoe_size, shoe_sale, shoe_image, shoe_status,
           shipping_fee, wholesale_price
    FROM items
    WHERE shoe_id = ?
    LIMIT 1
");

$stmt->execute([$shoe_id]);
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if ($item) {
    echo json_encode($item);
} else {
    http_response_code(404);
    echo json_encode(["error" => "Item not found"]);
}
?>