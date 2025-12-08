<?php
// shop-seller.php - connected to seller-shop.php

// Check if buyer is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php");
    exit;
}

// Get the current buyer ID 
$current_buyer_id = null;
if (isset($_SESSION['user_id'])) {
    $current_buyer_id = $_SESSION['user_id'];
}

// Get seller ID from URL parameter
$seller_id = isset($_GET['seller_id']) ?  (int)$_GET['seller_id'] : 0;

if (! $seller_id) {
    header("Location: buyer-products.php?error=invalid_seller");
    exit;
}

// Database connection
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Check if buyer exists
    $stmt = $pdo->prepare("SELECT buyer_id, buyer_username, buyer_email FROM buyer WHERE buyer_id = ? ");
    $stmt->execute([$current_buyer_id]);
    $buyer_info = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$buyer_info) {
        session_destroy();
        header("Location: /LOGIN/login.php? error=invalid_session");
        exit;
    }

    $buyer_name = $buyer_info['buyer_username'];
    $buyer_email = $buyer_info['buyer_email'];

    // Get seller information
    $stmt = $pdo->prepare("
        SELECT SELLER_ID, 
               SELLER_USERNAME, 
               SELLER_PROFILEIMAGE,
               SELLER_FIRSTNAME,
               SELLER_LASTNAME,
               SELLER_CONTACTNUMBER,
               SELLER_ADDRESS,
               account_status
        FROM seller 
        WHERE SELLER_ID = ?
    ");
    $stmt->execute([$seller_id]);
    $seller_info = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$seller_info) {
        header("Location: buyer-products.php?error=seller_not_found");
        exit;
    }
    
    // Get filters from URL
    $category = isset($_GET['category']) ?  $_GET['category'] : '';
    $search = isset($_GET['search']) ?  trim($_GET['search']) : '';
    $sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
    $page = isset($_GET['page']) ?  max(1, (int)$_GET['page']) : 1;
    $limit = 12;
    $offset = ($page - 1) * $limit;
    
    // ===== BUILD QUERY CONDITIONS =====
    $conditions = ["i.seller_id = ? ", "i.shoe_status = 'Active'"];
    $params = [$seller_id];
    
    if ($category && $category !== 'all') {
        $conditions[] = "i.shoe_category = ?";
        $params[] = $category;
    }
    
    // Include color, material, size, name, and description
    if ($search) {
        $conditions[] = "(
            i.shoe_name LIKE ?  OR 
            i.shoe_description LIKE ? OR 
            i.shoe_material LIKE ? OR
            i.shoe_color LIKE ? OR
            i. shoe_size LIKE ?
        )";
        $searchParam = "%$search%";
        $params[] = $searchParam; // shoe_name
        $params[] = $searchParam; // shoe_description
        $params[] = $searchParam; // shoe_material
        $params[] = $searchParam; // shoe_color
        $params[] = $searchParam; // shoe_size
    }
    
    $where_clause = "WHERE " . implode(" AND ", $conditions);
    
    // Determine sort order
    $order_clause = match($sort) {
        'price_low' => 'ORDER BY final_price ASC',
        'price_high' => 'ORDER BY final_price DESC',
        'name_az' => 'ORDER BY i.shoe_name ASC',
        'name_za' => 'ORDER BY i.shoe_name DESC',
        'stock_high' => 'ORDER BY i.shoe_stock DESC',
        default => 'ORDER BY i.shoe_id DESC'
    };
    
    // ===== GET ALL ACTIVE PRODUCTS =====
    $base_sql = "
        SELECT i.shoe_id,
               i.shoe_name,
               i.shoe_stock,
               COALESCE(SUM(CASE WHEN c.status = 'Completed-Order' THEN ci.quantity ELSE 0 END), 0) AS total_sales_quantity
        FROM items i
        LEFT JOIN checkout_items ci ON i.shoe_id = ci.product_id
        LEFT JOIN checkout c ON ci.checkout_id = c.checkout_id
        $where_clause
        GROUP BY i.shoe_id, i.shoe_name, i. shoe_stock
    ";
    
    $base_stmt = $pdo->prepare($base_sql);
    $base_stmt->execute($params);
    $all_items = $base_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get all shoe IDs (no filtering)
    $valid_shoe_ids = [];
    foreach ($all_items as $item) {
        $valid_shoe_ids[] = $item['shoe_id'];
    }
    
    // Calculate total valid products
    $total_products = count($valid_shoe_ids);
    $total_pages = ceil($total_products / $limit);
    
    // Get the shoe IDs for current page
    $page_shoe_ids = array_slice($valid_shoe_ids, $offset, $limit);
    
    // Get full product data for current page
    if (empty($page_shoe_ids)) {
        $products = [];
    } else {
        $placeholders = implode(',', array_fill(0, count($page_shoe_ids), '?'));
        
        $products_sql = "
        SELECT i.*,
               CASE 
                   WHEN i. shoe_sale > 0 THEN i.shoe_price * (1 - i.shoe_sale / 100)
                   ELSE i.shoe_price 
               END as final_price,
               DATEDIFF(NOW(), i.created_at) as days_since_created,
               (SELECT GROUP_CONCAT(
                   CONCAT(wt.min_quantity, '-', wt.max_quantity, ':', wt.wholesale_discount)
                   ORDER BY wt.min_quantity ASC
                   SEPARATOR '|'
               ) FROM wholesale_tiers wt WHERE wt.shoe_id = i.shoe_id) AS wholesale_tiers,
               COALESCE(AVG(f.rating), 0) as average_rating,
               COUNT(DISTINCT f.feedback_id) AS total_reviews, 
               COALESCE(SUM(
                   CASE 
                       WHEN c.status = 'Completed-Order'
                       THEN ci.quantity 
                       ELSE 0 
                   END
               ), 0) AS total_sales_quantity,
               s. SELLER_USERNAME as seller_username,
               s.SELLER_FIRSTNAME as seller_firstname,
               s.SELLER_LASTNAME as seller_lastname,
               s. SELLER_PROFILEIMAGE as seller_profileimage,
               s.SELLER_CONTACTNUMBER as seller_contactnumber,
               s.SELLER_ADDRESS as seller_address,
               s.account_status as seller_status
        FROM items i
        LEFT JOIN feedbacks f ON i.shoe_id = f.shoe_id
        LEFT JOIN checkout_items ci ON i.shoe_id = ci.product_id
        LEFT JOIN checkout c ON ci.checkout_id = c.checkout_id
        LEFT JOIN seller s ON i.seller_id = s. SELLER_ID
        WHERE i. shoe_id IN ($placeholders)
        GROUP BY i.shoe_id
        $order_clause
        ";
        
        $products_stmt = $pdo->prepare($products_sql);
        $products_stmt->execute($page_shoe_ids);
        $products = $products_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get available categories for this seller
    $categories_stmt = $pdo->prepare("
        SELECT DISTINCT shoe_category 
        FROM items 
        WHERE seller_id = ? AND shoe_status = 'Active'
        ORDER BY shoe_category
    ");
    $categories_stmt->execute([$seller_id]);
    $categories = $categories_stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Count total products by this seller
    $total_seller_products_stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM items 
        WHERE seller_id = ? AND shoe_status = 'Active'
    ");
    $total_seller_products_stmt->execute([$seller_id]);
    $total_seller_products = $total_seller_products_stmt->fetchColumn();
    
} catch(PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// ===== HELPER FUNCTIONS =====

function processImagePath($imagePath) {
    if (empty($imagePath)) {
        return getPlaceholderImage();
    }
    
    if (strpos($imagePath, 'http') === 0 || strpos($imagePath, 'data:') === 0) {
        return $imagePath;
    }
    
    if (strpos($imagePath, 'uploads/items/') !== false) {
        if (strpos($imagePath, './uploads/') === 0) {
            return '../../SellerCodes/' . substr($imagePath, 2);
        } elseif (strpos($imagePath, 'uploads/') === 0) {
            return '../../SellerCodes/' .  $imagePath;
        } else {
            return $imagePath;
        }
    } else {
        $filename = basename($imagePath);
        return '../../SellerCodes/uploads/items/' . $filename;
    }
}

function getPlaceholderImage() {
    return 'data:image/svg+xml;base64,' . base64_encode('
        <svg width="300" height="200" xmlns="http://www.w3.org/2000/svg">
            <rect width="100%" height="100%" fill="#8B5A3C"/>
            <text x="50%" y="50%" font-family="Arial, sans-serif" font-size="16" fill="#F5E6D3" text-anchor="middle" dy=".3em">No Image Available</text>
        </svg>
    ');
}

function getFirstImage($imageJson) {
    if (empty($imageJson)) {
        return getPlaceholderImage();
    }
    
    $images = json_decode($imageJson, true);
    if (is_array($images) && !empty($images)) {
        return processImagePath($images[0]);
    }
    
    return processImagePath($imageJson);
}

function getAllImages($imageJson) {
    $placeholder = getPlaceholderImage();
    
    if (empty($imageJson)) return [$placeholder];
    
    $images = json_decode($imageJson, true);
    if (is_array($images) && !empty($images)) {
        $processedImages = [];
        foreach ($images as $image) {
            $processedImages[] = processImagePath($image);
        }
        return ! empty($processedImages) ? $processedImages : [$placeholder];
    }
    
    return [processImagePath($imageJson)];
}

function prepareProductData($row) {
    return [
        'shoe_id' => $row['shoe_id'] ??  '',
        'shoe_name' => $row['shoe_name'] ??  'Unknown Product',
        'shoe_price' => (float)($row['shoe_price'] ?? 0),
        'shoe_sale' => (float)($row['shoe_sale'] ?? 0),
        'shoe_image' => $row['shoe_image'] ?? '[]',
        'shoe_description' => $row['shoe_description'] ?? '',
        'shoe_material' => $row['shoe_material'] ?? '',
        'shoe_size' => $row['shoe_size'] ?? '[]',
        'shoe_color' => $row['shoe_color'] ?? '[]',
        'shoe_stock' => (int)($row['shoe_stock'] ?? 0),
        'shoe_category' => $row['shoe_category'] ?? '',
        'shoe_type' => $row['shoe_type'] ?? '',
        'final_price' => (float)($row['final_price'] ?? $row['shoe_price'] ?? 0),
        'average_rating' => (float)($row['average_rating'] ?? 0),
        'total_reviews' => (int)($row['total_reviews'] ?? 0),
        'total_sales_quantity' => (int)($row['total_sales_quantity'] ?? 0),
        'wholesale_tiers' => $row['wholesale_tiers'] ?? '',
        'created_at' => $row['created_at'] ?? date('Y-m-d H:i:s'),
        'days_since_created' => intval($row['days_since_created'] ?? 999),
        'seller_id' => $row['seller_id'] ?? '',
        'seller_username' => $row['seller_username'] ??  '',
        'seller_firstname' => $row['seller_firstname'] ?? '',
        'seller_lastname' => $row['seller_lastname'] ?? '',
        'seller_profileimage' => $row['seller_profileimage'] ?? '',
        'seller_contactnumber' => $row['seller_contactnumber'] ?? '',
        'seller_address' => $row['seller_address'] ?? '',
        'seller_status' => $row['seller_status'] ?? 'Active'
    ];
}

function calculateFinalPrice($price, $sale) {
    if ($sale > 0) {
        return round($price * (1 - $sale / 100));
    }
    return round($price);
}

function getSizes($sizeJson) {
    if (empty($sizeJson)) return [];
    
    $sizes = json_decode($sizeJson, true);
    if (is_array($sizes)) {
        return $sizes;
    }
    
    return array_map('trim', explode(',', $sizeJson));
}

function getColors($colorJson) {
    if (empty($colorJson)) return [];
    
    $colors = json_decode($colorJson, true);
    if (is_array($colors)) {
        return $colors;
    }
    
    return array_map('trim', explode(',', $colorJson));
}

function formatPrice($price) {
    return number_format(round($price), 0, '.', ',');
}

function formatPriceWithSymbol($price) {
    return '₱' . number_format(round($price), 0, '.', ',');
}

function isNewProduct($createdAt, $days = 7) {
    if (empty($createdAt)) {
        return false;
    }
    
    $createdTimestamp = strtotime($createdAt);
    $cutoffTimestamp = strtotime("-{$days} days");
    
    return $createdTimestamp > $cutoffTimestamp;
}

?>