<?php
// ===== includes & setup =====
include './db-connect.php'; // DB connection ($conn)


    // For highlighting the active tab
    $activeCategory = isset($_GET['category']) ? $_GET['category'] : 'All';
    $searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';
    $shoeType = isset($_GET['type']) ? $_GET['type'] : ''; // For shoe type filter

    // Base SQL query to get products with sales and ratings
    $sql = "
        SELECT 
            s.shoe_id,
            s.shoe_name,
            s.shoe_price,
            s.shoe_description,
            s.shoe_sale,
            s.shoe_image,
            s.shoe_stock,
            s.shoe_size,  -- for shoe sizes
            s.shoe_category,
            s.shoe_material,
            s.shoe_color,  -- for shoe color
            s.shoe_type,
            COALESCE(SUM(oi.quantity), 0) AS total_sales_quantity,  -- Total sold quantity
            COALESCE(AVG(f.rating), 0) AS average_rating           -- Average rating
        FROM 
            items s
        LEFT JOIN 
            order_items oi ON s.shoe_id = oi.shoe_id
        LEFT JOIN 
            feedbacks f ON s.shoe_id = f.shoe_id
        WHERE 
            s.shoe_stock > 0
    ";

    // Search Filter: If the user enters a search query
    if ($searchQuery !== '') {
        $sql .= " AND (s.shoe_name LIKE ? OR s.shoe_color LIKE ? OR s.shoe_type LIKE ? OR s.shoe_category LIKE ?)";
        $like = "%{$searchQuery}%";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;  // Search by shoe type dynamically
        $params[] = $like;
    }

    // Category Filter: Filter by selected category (optional)
    if (in_array($activeCategory, ['Women', 'Men', 'Kids', 'Unisex'], true)) {
        $sql .= " AND s.shoe_category = ?";
        $params[] = $activeCategory;
    }

    // Shoe Type Filter (optional)
    if (!empty($shoeType)) {
        $sql .= " AND s.shoe_type = ?";
        $params[] = $shoeType;
    }

    // Prepare SQL statement
    $sql .= " GROUP BY s.shoe_id ORDER BY s.created_at DESC";

    // Prepare & execute
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        echo "Error preparing statement.";
        return;
    }

    // Bind parameters if any
    if (!empty($params)) {
        $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();


    //for the shoe sizes will show only the availbale sizes

    
?>
