<?php

include './db-connect.php';

// Get the search query from GET (if any)
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';
$searchTerm = $conn->real_escape_string($searchQuery);

// ============================================================
// BEST SELLING PRODUCTS (Top 10 by total sales quantity) - WITH SELLER INFO
// ============================================================
$sql_best_selling = "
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
        COALESCE(SUM(oi.quantity), 0) AS total_sales_quantity,
        COALESCE(AVG(f.rating), 0) AS average_rating,
        -- Add seller information
        seller.seller_username,
        seller.seller_firstname,
        seller.seller_lastname,
        seller.seller_profileimage,
        seller.seller_contactnumber,
        seller.seller_address
    FROM 
        items s
    LEFT JOIN 
        cart_items oi ON s.shoe_id = oi.shoe_id
    LEFT JOIN 
        feedbacks f ON s.shoe_id = f.shoe_id
    LEFT JOIN 
        seller ON s.seller_id = seller.seller_id
    WHERE 
        s.shoe_stock > 0
        AND s.shoe_status = 'Active'
";

// Adding search functionality if query is provided
if (!empty($searchTerm)) {
    $sql_best_selling .= " AND (s.shoe_name LIKE '%$searchTerm%' 
                             OR s.shoe_category LIKE '%$searchTerm%' 
                             OR s.shoe_type LIKE '%$searchTerm%')";
}

$sql_best_selling .= "
    GROUP BY 
        s.shoe_id, s.seller_id
    HAVING 
        total_sales_quantity > 0
    ORDER BY 
        total_sales_quantity DESC
    LIMIT 10
";

$bestSellingResult = $conn->query($sql_best_selling);

// ============================================================
// LATEST PRODUCTS (Top 20 newest products - WITHIN 1 MONTH) - WITH SELLER INFO
// ============================================================
$sql_latest_products = "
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
        COALESCE(SUM(oi.quantity), 0) AS total_sales_quantity,
        COALESCE(AVG(f.rating), 0) AS average_rating,
        DATEDIFF(NOW(), s.created_at) as days_since_created,
        -- Add seller information
        seller.seller_username,
        seller.seller_firstname,
        seller.seller_lastname,
        seller.seller_profileimage,
        seller.seller_contactnumber,
        seller.seller_address
    FROM 
        items s
    LEFT JOIN 
        cart_items oi ON s.shoe_id = oi.shoe_id
    LEFT JOIN 
        feedbacks f ON s.shoe_id = f.shoe_id
    LEFT JOIN 
        seller ON s.seller_id = seller.seller_id
    WHERE 
        s.shoe_stock > 0
        AND s.shoe_status = 'Active'
        AND s.created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)
";

// Adding search functionality if query is provided
if (!empty($searchTerm)) {
    $sql_latest_products .= " AND (s.shoe_name LIKE '%$searchTerm%' 
                                 OR s.shoe_category LIKE '%$searchTerm%' 
                                 OR s.shoe_type LIKE '%$searchTerm%')";
}

$sql_latest_products .= "
    GROUP BY 
        s.shoe_id, s.seller_id
    ORDER BY 
        s.created_at DESC
    LIMIT 20
";

$latestProductsResult = $conn->query($sql_latest_products);

// Add error checking
if (!$bestSellingResult) {
    error_log("Best selling products query failed: " . $conn->error);
}

if (!$latestProductsResult) {
    error_log("Latest products query failed: " . $conn->error);
}

?>