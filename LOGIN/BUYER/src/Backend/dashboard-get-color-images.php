<?php
// Backend/connected to buyer_dashboard.php for color-image fetching
header('Content-Type: application/json');

$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $shoe_id = $_GET['shoe_id'] ?? null;
    $color = $_GET['color'] ?? null;
    
    if (!$shoe_id || !$color) {
        echo json_encode(['success' => false, 'message' => 'Missing parameters']);
        exit;
    }
    
    // Get images for specific color
    $stmt = $pdo->prepare("
        SELECT image_path, color_name, is_primary, display_order
        FROM product_color_images
        WHERE shoe_id = ? AND color_hex = ?
        ORDER BY is_primary DESC, display_order ASC
    ");
    
    $stmt->execute([$shoe_id, $color]);
    $colorImages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($colorImages)) {
        // Fallback: get all images if no color-specific images
        $stmt = $pdo->prepare("SELECT shoe_image FROM items WHERE shoe_id = ?");
        $stmt->execute([$shoe_id]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $allImages = json_decode($item['shoe_image'], true) ?: [];
        
        echo json_encode([
            'success' => true,
            'images' => $allImages,
            'fallback' => true,
            'message' => 'No color-specific images found'
        ]);
    } else {
        $images = array_column($colorImages, 'image_path');
        
        // Make sure paths are correct
        $images = array_map(function($path) {
            $path = ltrim($path, './');
            
            if (!str_starts_with($path, 'uploads/')) {
                $path = 'uploads/items/' . basename($path);
            }
            
            return $path;
        }, $images);
        
        echo json_encode([
            'success' => true,
            'images' => $images,
            'fallback' => false,
            'count' => count($images),
            'debug' => [
                'shoe_id' => $shoe_id,
                'color_hex' => $color
            ]
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}