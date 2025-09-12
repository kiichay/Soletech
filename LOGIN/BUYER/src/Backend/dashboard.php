<?php
// This file contains the backend logic to fetch data from the database.
// It is included in the main buyer-dashboard.php file.

include './db-connect.php';

// Get the search query from GET (if any)
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';
$searchTerm = $conn->real_escape_string($searchQuery);

// ============================================================
// BEST SELLING PRODUCTS (Top 10 by total sales quantity)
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
        COALESCE(SUM(oi.quantity), 0) AS total_sales_quantity,
        COALESCE(AVG(f.rating), 0) AS average_rating
    FROM 
        items s
    LEFT JOIN 
        order_items oi ON s.shoe_id = oi.shoe_id
    LEFT JOIN 
        feedbacks f ON s.shoe_id = f.shoe_id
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
        s.shoe_id
    HAVING 
        total_sales_quantity > 0
    ORDER BY 
        total_sales_quantity DESC
    LIMIT 10
";

$bestSellingResult = $conn->query($sql_best_selling);

// ============================================================
// LATEST PRODUCTS (Top 10 newest products - WITHIN 1 MONTH)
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
        COALESCE(SUM(oi.quantity), 0) AS total_sales_quantity,
        COALESCE(AVG(f.rating), 0) AS average_rating,
        DATEDIFF(NOW(), s.created_at) as days_since_created
    FROM 
        items s
    LEFT JOIN 
        order_items oi ON s.shoe_id = oi.shoe_id
    LEFT JOIN 
        feedbacks f ON s.shoe_id = f.shoe_id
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
        s.shoe_id
    ORDER BY 
        s.created_at DESC
    LIMIT 10
";

$latestProductsResult = $conn->query($sql_latest_products);

?>