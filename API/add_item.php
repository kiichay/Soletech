<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// === Add logging ===
session_start();
include 'log_activity.php';

// === Headers for Mobile App ===
header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// === Handle preflight ===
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
    echo json_encode(["success" => false, "message" => "Database connection failed", "error" => $e->getMessage()]);
    exit;
}

// === Handle POST ===
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "message" => "Invalid request method"]);
    exit;
}

try {
    // === Validate required fields ===
    if (!isset($_POST['name'], $_POST['category'], $_POST['price'], $_POST['seller_id'])) {
        echo json_encode(["success" => false, "message" => "Missing required fields"]);
        exit;
    }

    // === Prepare fields ===
    $name = $_POST['name'];
    $description = $_POST['description'] ?? '';
    $material = $_POST['material'] ?? '';
    $category = $_POST['category'];
    $type = $_POST['type'] ?? '';
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock'] ?? 0);
    $sale = floatval($_POST['sale'] ?? 0);
    $seller_id = intval($_POST['seller_id']);
    $colors = $_POST['colors'] ?? '[]';
    $sizes = $_POST['sizes'] ?? '[]';
    $wholesale_tiers = $_POST['wholesale_tiers'] ?? '[]';

    // === Handle multiple image uploads ===
    $uploadedImages = [];
    if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
        // ✅ Use a correct relative path
        $uploadDir = __DIR__ . "/../LOGIN/SellerCodes/uploads/items/";

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        for ($i = 0; $i < count($_FILES['images']['name']); $i++) {
            if ($_FILES['images']['error'][$i] === UPLOAD_ERR_OK) {
                $fileTmpPath = $_FILES['images']['tmp_name'][$i];
                $fileName = time() . '_' . $i . '_' . basename($_FILES['images']['name'][$i]);
                $fileType = mime_content_type($fileTmpPath);

                // Validate allowed types
                $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
                if (in_array($fileType, $allowedTypes)) {
                    $targetPath = $uploadDir . $fileName;
                    if (move_uploaded_file($fileTmpPath, $targetPath)) {
                        // ✅ Correct relative path for database reference
                        $uploadedImages[] = "uploads/items/" . $fileName;
                    }
                }
            }
        }
    }

    $imagesJson = json_encode($uploadedImages);

    // === Insert new item ===
    $stmt = $pdo->prepare("
        INSERT INTO items (
            shoe_name, shoe_description, shoe_material, shoe_category,
            shoe_type, shoe_price, shoe_stock, shoe_color, shoe_size,
            shoe_sale, shoe_image, shoe_status, seller_id
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Active', ?)
    ");

    $stmt->execute([
        $name,
        $description,
        $material,
        $category,
        $type,
        $price,
        $stock,
        $colors,
        $sizes,
        $sale,
        $imagesJson,
        $seller_id
    ]);

    $itemId = $pdo->lastInsertId();

    // === Insert wholesale tiers (if provided) ===
    $tiers = json_decode($wholesale_tiers, true);
    if (is_array($tiers) && count($tiers) > 0) {
        $tierStmt = $pdo->prepare("
            INSERT INTO wholesale_tiers (shoe_id, min_quantity, max_quantity, wholesale_discount)
            VALUES (?, ?, ?, ?)
        ");

        foreach ($tiers as $tier) {
            $min = intval($tier['min_quantity'] ?? 0);
            $max = intval($tier['max_quantity'] ?? 0);
            $discount = floatval($tier['wholesale_discount'] ?? 0);
            $tierStmt->execute([$itemId, $min, $max, $discount]);
        }
    }

    // Log successful item creation
    logActivity(
        $_POST['seller_id'],
        'seller',
        $_SESSION['username'] ?? 'Unknown',
        'Create Item',
        'Created item: ' . $name . ' - Price: ₱' . $price . ' - Stock: ' . $quantity,
        'add_item.php',
        'success'
    );

    echo json_encode([
        "success" => true,
        "message" => "Item added successfully!",
        "item_id" => $itemId,
        "images" => $uploadedImages
    ]);
} catch (Exception $e) {
    // Log failed item creation
    logActivity(
        $_POST['seller_id'] ?? 0,
        'seller',
        $_SESSION['username'] ?? 'Unknown',
        'Create Item Failed',
        'Error: ' . $e->getMessage(),
        'add_item.php',
        'error'
    );
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Failed to add item",
        "error" => $e->getMessage()
    ]);
}
