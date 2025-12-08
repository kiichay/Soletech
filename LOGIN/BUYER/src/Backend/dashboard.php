<?php

// backend For dashboard.php

include './db-connect.php';

// Get search query from URL (if any)
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';
$searchTerm = $conn->real_escape_string($searchQuery);

// ============================================================
// BEST SELLING PRODUCTS
// ============================================================
$bestSellingProducts = getBestSellingProducts($conn, $searchTerm);

// ============================================================
// LATEST PRODUCTS
// ============================================================
$latestProducts = getLatestProducts($conn, $searchTerm);


// ============================================
// HELPER FUNCTIONS
// ============================================

/**
 * Get best selling products based on delivered orders
 */
function getBestSellingProducts($conn, $searchTerm = '') {
    $sql = buildProductQuery('best_selling', $searchTerm);
    $result = $conn->query($sql);
    
    if (!$result) {
        error_log("Best selling products query failed: " . $conn->error);
        return null;
    }
    
    return $result;
}

/**
 * Get latest products (created within last month)
 */
function getLatestProducts($conn, $searchTerm = '') {
    $sql = buildProductQuery('latest', $searchTerm);
    $result = $conn->query($sql);
    
    if (!$result) {
        error_log("Latest products query failed: " . $conn->error);
        return null;
    }
    
    return $result;
}

/**
 * Build SQL query for products
 * @param string $type - 'best_selling' or 'latest'
 * @param string $searchTerm - search keyword
 */
function buildProductQuery($type, $searchTerm = '') {
    // Base SELECT - gets all product information
    $sql = "
        SELECT 
            s.shoe_id,
            s.shoe_name,
            s.shoe_price,
            s.shoe_sale,
            s.shoe_image,
            s.shoe_category,
            s.shoe_type,
            s.shoe_description,
            s.shoe_material,
            s.shoe_size,
            s.shoe_color,
            s.shoe_stock,
            s.shoe_status,
            s.created_at,
            s.seller_id,
            
            -- Count number of items sold (only delivered/completed orders)
            COALESCE(SUM(
                CASE 
                    WHEN c.status = 'Completed-Order'
                    THEN ci.quantity 
                    ELSE 0 
                END
            ), 0) AS total_sales_quantity,
            
            -- Calculate average rating from feedbacks
            COALESCE(AVG(f.rating), 0) AS average_rating,

            COUNT(DISTINCT f.feedback_id) AS total_reviews,
            
            -- Days since product was created
            DATEDIFF(NOW(), s.created_at) as days_since_created,
            
            -- Seller information
            seller.seller_username,
            seller.seller_firstname,
            seller.seller_lastname,
            seller.seller_profileimage,
            seller.seller_contactnumber,
            seller.seller_address,
            seller.account_status as seller_status,
            
            -- Wholesale tier information (bulk discounts)
            (SELECT GROUP_CONCAT(
                CONCAT(wt.min_quantity, '-', wt.max_quantity, ':', wt.wholesale_discount)
                ORDER BY wt.min_quantity ASC
                SEPARATOR '|'
            ) FROM wholesale_tiers wt WHERE wt.shoe_id = s.shoe_id) AS wholesale_tiers
            
        FROM items s
        
        -- Join with orders to count sold items
        LEFT JOIN checkout_items ci ON s.shoe_id = ci.product_id
        LEFT JOIN checkout c ON ci.checkout_id = c.checkout_id 
            AND c.status = 'Completed-Order'
        
        -- Join with feedbacks for ratings
        LEFT JOIN feedbacks f ON s.shoe_id = f.shoe_id
        
        -- Join with seller information
        LEFT JOIN seller ON s.seller_id = seller.seller_id
        
        WHERE 
            s.shoe_stock > 0
            AND s.shoe_status = 'Active'
    ";
    
    // Add date filter for latest products
    if ($type === 'latest') {
        $sql .= " AND s.created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH) ";
    }
    
    // Add search filter if search term is provided
    if (!empty($searchTerm)) {
        $sql .= " AND (
            s.shoe_name LIKE '%$searchTerm%' 
            OR s.shoe_category LIKE '%$searchTerm%' 
            OR s.shoe_type LIKE '%$searchTerm%'
        ) ";
    }
    
    // Group by product (to combine duplicate rows from joins)
    $sql .= " GROUP BY s.shoe_id, s.seller_id ";
    
    // Add specific filters based on type
    if ($type === 'best_selling') {
        // Only show products that have been sold
        $sql .= " HAVING total_sales_quantity > 10 ";
        // Sort by most sold first
        $sql .= " ORDER BY total_sales_quantity DESC, s.created_at DESC ";
        $sql .= " LIMIT 100 ";
    } else {
        // For latest products, sort by newest first
        $sql .= " ORDER BY s.created_at DESC ";
        $sql .= " LIMIT 100 ";
    }
    
    return $sql;
}

// Store results in variables for backward compatibility
$bestSellingResult = $bestSellingProducts;
$latestProductsResult = $latestProducts;

/**
 * Get first image from JSON array and fix path
 * @param string $imageJson - JSON encoded image array
 * @return string - First image path or placeholder
 */
function getFirstImage($imageJson) {
    if (empty($imageJson)) {
        return './images/placeholder.jpg';
    }
    
    $images = json_decode($imageJson, true);
    if (is_array($images) && !empty($images)) {
        $firstImage = $images[0];
        
        if (strpos($firstImage, 'uploads/') === 0) {
            $adjustedPath = '../../SellerCodes/' . $firstImage;
        } else if (strpos($firstImage, './uploads/') === 0) {
            $adjustedPath = '../../SellerCodes/' . substr($firstImage, 2);
        } else {
            $adjustedPath = '../../SellerCodes/uploads/items/' . basename($firstImage);
        }
        
        if (file_exists($adjustedPath)) {
            return $adjustedPath;
        } else {
            return './images/placeholder.jpg';
        }
    }
    
    $adjustedPath = '../../SellerCodes/' . $imageJson;
    if (file_exists($adjustedPath)) {
        return $adjustedPath;
    }
    
    return './images/placeholder.jpg';
}

/**
 * Format how long ago an item was created
 * @param string $datetime - MySQL datetime string
 * @return string - Human-readable time difference
 */
function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 86400) {
        $hours = floor($time / 3600);
        if ($hours < 1) {
            return "Just now";
        } else if ($hours == 1) {
            return "1 hour ago";
        } else {
            return $hours . " hours ago";
        }
    } else {
        $days = floor($time / 86400);
        if ($days == 1) {
            return "1 day ago";
        } else {
            return $days . " days ago";
        }
    }
}

/**
 * Prepare complete product data with seller info
 * @param array $row - Database row
 * @return array - Formatted product data
 */
function prepareProductData($row) {
    return [
        'shoe_id' => $row['shoe_id'] ?? '',
        'shoe_name' => $row['shoe_name'] ?? 'Unknown Product',
        'shoe_description' => $row['shoe_description'] ?? 'No description available',
        'shoe_material' => $row['shoe_material'] ?? 'Not specified',
        'shoe_category' => $row['shoe_category'] ?? 'General',
        'shoe_type' => $row['shoe_type'] ?? 'Shoes',
        'shoe_price' => $row['shoe_price'] ?? '0',
        'shoe_stock' => $row['shoe_stock'] ?? '0',
        'shoe_color' => $row['shoe_color'] ?? '[]',
        'shoe_size' => $row['shoe_size'] ?? '[]',
        'shoe_sale' => $row['shoe_sale'] ?? '0',
        'shoe_image' => $row['shoe_image'] ?? '[]',
        'shoe_status' => $row['shoe_status'] ?? 'Active',
        'shipping_fee' => $row['shipping_fee'] ?? '0',
        'wholesale_tiers' => $row['wholesale_tiers'] ?? '',
        'created_at' => $row['created_at'] ?? date('Y-m-d H:i:s'),
        'seller_id' => $row['seller_id'] ?? '',
        'average_rating' => $row['average_rating'] ?? '0',

        'total_reviews' => $row['total_reviews'] ?? '0',

        'shoe_sold' => $row['shoe_sold'] ?? '0', 
        'total_sales_quantity' => $row['total_sales_quantity'] ?? '0',
        // Seller information
        'seller_username' => $row['seller_username'] ?? '',
        'seller_firstname' => $row['seller_firstname'] ?? '',
        'seller_lastname' => $row['seller_lastname'] ?? '',
        'seller_profileimage' => $row['seller_profileimage'] ?? '',
        'seller_contactnumber' => $row['seller_contactnumber'] ?? '',
        'seller_address' => $row['seller_address'] ?? '',
        'seller_status' => $row['seller_status'] ?? 'Active'
    ];
}

// ============================================
// ADDITIONAL MISSING HELPER FUNCTIONS
// ============================================

/**
 * Calculate final price after applying sale discount
 * @param float $originalPrice - Original product price
 * @param float $salePercentage - Sale discount percentage (0-100)
 * @return float - Final price after discount
 */
function calculateFinalPrice($originalPrice, $salePercentage) {
    if ($salePercentage <= 0) {
        return $originalPrice;
    }
    
    $discountAmount = $originalPrice * ($salePercentage / 100);
    $finalPrice = $originalPrice - $discountAmount;
    
    return $finalPrice;
}

/**
 * Get all images from JSON string and fix paths
 * @param string $imageJson - JSON encoded image array
 * @return array - Array of properly formatted image paths
 */
function getAllImages($imageJson) {
    if (empty($imageJson) || $imageJson === 'null' || $imageJson === 'undefined') {
        return ['./images/placeholder.jpg'];
    }
    
    $images = json_decode($imageJson, true);
    
    if (!is_array($images) || empty($images)) {
        return ['./images/placeholder.jpg'];
    }
    
    // Fix image paths for display
    $fixedImages = array_map(function($img) {
        if (strpos($img, 'uploads/') === 0) {
            return '../../SellerCodes/' . $img;
        } else if (strpos($img, './uploads/') === 0) {
            return '../../SellerCodes/' . substr($img, 2);
        }
        return $img;
    }, $images);
    
    return $fixedImages;
}

/**
 * Get seller display name (username or full name)
 * @param array $productData - Product data array
 * @return string - Seller display name
 */
function getSellerDisplayName($productData) {
    if (!empty($productData['seller_username'])) {
        return $productData['seller_username'];
    }
    
    $firstName = $productData['seller_firstname'] ?? '';
    $lastName = $productData['seller_lastname'] ?? '';
    $fullName = trim($firstName . ' ' . $lastName);
    
    return !empty($fullName) ? $fullName : 'Unknown Seller';
}

/**
 * Get seller full name
 * @param array $productData - Product data array
 * @return string - Seller full name
 */
function getSellerFullName($productData) {
    $firstName = $productData['seller_firstname'] ?? '';
    $lastName = $productData['seller_lastname'] ?? '';
    $fullName = trim($firstName . ' ' . $lastName);
    
    return !empty($fullName) ? $fullName : '';
}

?>