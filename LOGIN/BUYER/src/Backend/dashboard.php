<?php

// For dashboard.php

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
                    WHEN c.status IN ('Delivered', 'Completed')
                    THEN ci.quantity 
                    ELSE 0 
                END
            ), 0) AS total_sales_quantity,
            
            -- Calculate average rating from feedbacks
            COALESCE(AVG(f.rating), 0) AS average_rating,
            
            -- Days since product was created
            DATEDIFF(NOW(), s.created_at) as days_since_created,
            
            -- Seller information
            seller.seller_username,
            seller.seller_firstname,
            seller.seller_lastname,
            seller.seller_profileimage,
            seller.seller_contactnumber,
            seller.seller_address,
            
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
            AND c.status IN ('Delivered', 'Completed')
        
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
        $sql .= " HAVING total_sales_quantity > 0 ";
        // Sort by most sold first
        $sql .= " ORDER BY total_sales_quantity DESC, s.created_at DESC ";
        $sql .= " LIMIT 10 ";
    } else {
        // For latest products, sort by newest first
        $sql .= " ORDER BY s.created_at DESC ";
        $sql .= " LIMIT 20 ";
    }
    
    return $sql;
}

// Store results in variables for backward compatibility
$bestSellingResult = $bestSellingProducts;
$latestProductsResult = $latestProducts;

?>