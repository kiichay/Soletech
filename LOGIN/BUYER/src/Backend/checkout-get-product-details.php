<?php
// Backend/checkout-get-product-details.php

$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    $product_id = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;
    
    if ($product_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
        exit;
    }
    
    // Fetch product with seller info and sales data
    $sql = "
        SELECT 
            i.shoe_id,
            i.shoe_name,
            i.shoe_price,
            i.shoe_description,
            i.shoe_material,
            i.shoe_category,
            i.shoe_type,
            i.shoe_sale,
            i.shoe_image,
            i.shoe_stock,
            i.shoe_size, 
            i.shoe_color,
            i.shoe_status,
            i.seller_id,
            i.created_at,
            -- WHOLESALE TIERS
            (SELECT GROUP_CONCAT(
                CONCAT(wt.min_quantity, '-', wt.max_quantity, ':', wt.wholesale_discount)
                ORDER BY wt.min_quantity ASC
                SEPARATOR '|'
            ) FROM wholesale_tiers wt WHERE wt.shoe_id = i.shoe_id) AS wholesale_tiers,
            -- SELLER INFORMATION
            s.seller_username,
            s.seller_firstname,
            s.seller_lastname,
            s.seller_middleinitial,
            s.seller_profileimage,
            s.seller_contactnumber,
            s.seller_address,
            -- SALES DATA
            COALESCE(SUM(
                CASE 
                    WHEN c.status IN ('Delivered', 'Completed', 'Completed-Order')
                    THEN ci.quantity 
                    ELSE 0 
                END
            ), 0) AS total_sales_quantity,
            COALESCE(AVG(f.rating), 0) AS average_rating,
            COUNT(DISTINCT f.feedback_id) AS review_count
        FROM 
            items i
        LEFT JOIN 
            seller s ON i.seller_id = s.seller_id
        LEFT JOIN 
            checkout_items ci ON i.shoe_id = ci.product_id
        LEFT JOIN 
            checkout c ON ci.checkout_id = c.checkout_id 
                AND c.status IN ('Delivered', 'Completed', 'Completed-Order')
        LEFT JOIN 
            feedbacks f ON i.shoe_id = f.shoe_id
        WHERE 
            i.shoe_id = ?
        GROUP BY 
            i.shoe_id, s.seller_id
    ";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $product = $result->fetch_assoc();
        
        echo json_encode([
            'success' => true,
            'product' => $product
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Product not found or no longer available'
        ]);
    }
    
    $stmt->close();
    $conn->close();
    
} catch (Exception $e) {
    error_log("Checkout Product Details Error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Server error occurred'
    ]);
}
?>