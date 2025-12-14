<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Add logging
session_start();
include 'log_activity.php';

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


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

try {
    $sellerId = $_POST['seller_id'] ?? null;
    $shoeId = $_POST['shoe_id'] ?? null;

    if (!$sellerId || !$shoeId) {
        echo json_encode(['success' => false, 'message' => 'Missing required IDs']);
        exit;
    }

    // === Handle Colors ===
    $colorNames = [];
    if (isset($_POST['colors']) && isset($_POST['color_names'])) {
        $hexColors = is_array($_POST['colors']) ? $_POST['colors'] : json_decode($_POST['colors'], true);
        $colorNamesInput = is_array($_POST['color_names']) ? $_POST['color_names'] : json_decode($_POST['color_names'], true);
        $colorMapping = getColorMapping();

        foreach ($hexColors as $i => $hex) {
            $name = $colorNamesInput[$i] ?? '';
            if (!isset($colorMapping[$hex])) {
                $colorNames[] = $name . '|' . $hex; // custom color
            } else {
                $colorNames[] = $name; // standard color
            }
        }
    }
    $colors = json_encode($colorNames);
    $sizes = isset($_POST['sizes']) ? json_encode(json_decode($_POST['sizes'], true)) : json_encode([]);

    // === Fetch existing images ===
    $stmt = $pdo->prepare("SELECT shoe_image FROM items WHERE shoe_id = ?");
    $stmt->execute([$shoeId]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);
    $existingImages = json_decode($item['shoe_image'] ?? '[]', true) ?: [];

    // === Manage images ===
    $finalImages = [];

    // Keep old images
    $keepExistingImages = isset($_POST['keep_existing_images'])
        ? json_decode($_POST['keep_existing_images'], true)
        : [];

    foreach ($keepExistingImages as $img) {
        if (in_array($img, $existingImages)) {
            $finalImages[] = $img;
        }
    }

    // Remove unkept images
    $imagesToDelete = array_diff($existingImages, $keepExistingImages);
    foreach ($imagesToDelete as $img) {
        if (file_exists($img)) unlink($img);
    }

    // Upload new images (if any)
    $uploadedImages = [];
    if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
        $uploadDir = 'uploads/items/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        for ($i = 0; $i < count($_FILES['images']['name']) && $i < 9; $i++) {
            if ($_FILES['images']['error'][$i] === UPLOAD_ERR_OK) {
                $fileType = $_FILES['images']['type'][$i];
                if (in_array($fileType, $allowedTypes)) {
                    $fileName = time() . "_{$i}_" . basename($_FILES['images']['name'][$i]);
                    $targetPath = $uploadDir . $fileName;

                    if (move_uploaded_file($_FILES['images']['tmp_name'][$i], $targetPath)) {
                        $uploadedImages[] = $targetPath;
                    }
                }
            }
        }
    }

    $finalImages = array_merge($finalImages, $uploadedImages);
    $finalImages = array_slice($finalImages, 0, 9);

    // === Update item ===
    $stmt = $pdo->prepare("
        UPDATE items 
        SET shoe_name = ?, shoe_description = ?, shoe_material = ?, shoe_category = ?, shoe_type = ?, 
            shoe_price = ?, shoe_stock = ?, shoe_color = ?, shoe_size = ?, shoe_sale = ?, shoe_image = ?
        WHERE shoe_id = ? AND seller_id = ?
    ");

    $stmt->execute([
        $_POST['name'],
        $_POST['description'],
        $_POST['material'],
        $_POST['category'],
        $_POST['type'],
        $_POST['price'],
        $_POST['stock'],
        $colors,
        $sizes,
        $_POST['sale'] ?? null,
        json_encode($finalImages),
        $shoeId,
        $sellerId
    ]);

    // === Update wholesale tiers ===
    $pdo->prepare("DELETE FROM wholesale_tiers WHERE shoe_id = ?")->execute([$shoeId]);

    if (!empty($_POST['wholesale_tiers'])) {
        $tiers = json_decode($_POST['wholesale_tiers'], true);
        $tierStmt = $pdo->prepare("
            INSERT INTO wholesale_tiers (shoe_id, min_quantity, max_quantity, wholesale_discount)
            VALUES (?, ?, ?, ?)
        ");
        foreach ($tiers as $t) {
            $tierStmt->execute([
                $shoeId,
                $t['min_quantity'],
                $t['max_quantity'],
                $t['wholesale_discount']
            ]);
        }
    }

    // Log successful item update
    logActivity(
        $_POST['seller_id'],
        'seller',
        $_SESSION['username'] ?? 'Unknown',
        'Edit Item',
        'Updated item ID: ' . $shoeId . ' - Name: ' . ($_POST['name'] ?? 'Unknown'),
        'update_item.php',
        'success'
    );

    echo json_encode(['success' => true, 'message' => 'Item updated successfully', 'images' => $finalImages]);
} catch (Exception $e) {
    // Log failed item update
    logActivity(
        $_POST['seller_id'] ?? 0,
        'seller',
        $_SESSION['username'] ?? 'Unknown',
        'Edit Item Failed',
        'Error: ' . $e->getMessage(),
        'update_item.php',
        'error'
    );
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
