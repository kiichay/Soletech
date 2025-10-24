<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// === Headers for Mobile App Requests ===
header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// === Handle preflight (CORS) ===
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// === Database Connection ===
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Database connection failed.",
        "error" => $e->getMessage()
    ]);
    exit;
}

// === If shoe_id is provided → fetch single item ===
if (isset($_GET['shoe_id']) && is_numeric($_GET['shoe_id'])) {
    $shoe_id = (int) $_GET['shoe_id'];

    try {
        $stmt = $pdo->prepare("
            SELECT shoe_id, shoe_name, shoe_description, shoe_material,
                   shoe_category, shoe_type, shoe_price, shoe_stock,
                   shoe_color, shoe_size, shoe_sale, shoe_image, shoe_status
            FROM items
            WHERE shoe_id = ?
            LIMIT 1
        ");
        $stmt->execute([$shoe_id]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$item) {
            http_response_code(404);
            echo json_encode([
                "success" => false,
                "message" => "Item not found."
            ]);
            exit;
        }

        // === Fetch wholesale tiers ===
        $tierStmt = $pdo->prepare("
            SELECT tiers_id, min_quantity, max_quantity, wholesale_discount, created_at
            FROM wholesale_tiers
            WHERE shoe_id = ?
            ORDER BY min_quantity ASC
        ");
        $tierStmt->execute([$shoe_id]);
        $tiers = $tierStmt->fetchAll(PDO::FETCH_ASSOC);

        $item['wholesale_tiers'] = $tiers;

        echo json_encode([
            "success" => true,
            "data" => $item
        ], JSON_PRETTY_PRINT);
        exit;
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "Failed to fetch item details.",
            "error" => $e->getMessage()
        ]);
        exit;
    }
}

// === Otherwise → fetch all items ===
try {
    $stmt = $pdo->query("
        SELECT shoe_id, shoe_name, shoe_description, shoe_material,
               shoe_category, shoe_type, shoe_price, shoe_stock,
               shoe_color, shoe_size, shoe_sale, shoe_image, shoe_status
        FROM items
        ORDER BY shoe_id DESC
    ");

    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "data" => $items
    ], JSON_PRETTY_PRINT);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Failed to fetch items.",
        "error" => $e->getMessage()
    ]);
}
