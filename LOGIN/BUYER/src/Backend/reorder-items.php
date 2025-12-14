<?php
// Backend/reorder-items.php

ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/API/log_activity.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

// Get the buyer ID
$buyer_id = $_SESSION['user_id'];

// Database connection
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_error) {
        throw new Exception('Database connection failed: ' . $conn->connect_error);
    }
    $conn->set_charset("utf8mb4");
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database connection error: ' . $e->getMessage()]);
    exit;
}

// Get and decode the JSON data from the request body
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode(['success' => false, 'message' => 'Invalid JSON: ' . json_last_error_msg()]);
    exit;
}

// Validate the items array
if (!isset($data['items']) || !is_array($data['items']) || empty($data['items'])) {
    echo json_encode(['success' => false, 'message' => 'No items provided for reordering']);
    exit;
}

try {
    // Start transaction
    $conn->begin_transaction();
    
    // Get or create cart for this buyer (matching your cart table structure)
    $cart_id_query = $conn->prepare("
        SELECT cart_id 
        FROM cart 
        WHERE buyer_id = ? AND cart_status = 'Active' 
        LIMIT 1
    ");
    $cart_id_query->bind_param("i", $buyer_id);
    $cart_id_query->execute();
    $cart_result = $cart_id_query->get_result();
    
    if ($cart_result->num_rows > 0) {
        $cart_row = $cart_result->fetch_assoc();
        $cart_id = $cart_row['cart_id'];
    } else {
        // Create a new cart
        $create_cart = $conn->prepare("
            INSERT INTO cart (buyer_id, cart_status, cart_created_at) 
            VALUES (?, 'Active', NOW())
        ");
        $create_cart->bind_param("i", $buyer_id);
        $create_cart->execute();
        $cart_id = $conn->insert_id;
        $create_cart->close();
    }
    
    $cart_id_query->close();
    
    // Process each item
    $items_added = 0;
    $unavailable_items = [];
    
    foreach ($data['items'] as $item) {
        $product_id = intval($item['product_id'] ?? 0);
        $quantity = intval($item['quantity'] ?? 1);
        $product_name = isset($item['product_name']) ? trim($item['product_name']) : '';
        $selected_size = isset($item['selected_size']) ? trim($item['selected_size']) : '';
        $selected_color = isset($item['selected_color']) ? trim($item['selected_color']) : '';
        $is_custom_color = isset($item['is_custom_color']) ? (bool)$item['is_custom_color'] : false;
        $custom_color_details = isset($item['custom_color_details']) ? trim($item['custom_color_details']) : '';
        $general_customization = isset($item['general_customization']) ? trim($item['general_customization']) : '';
        
        if ($product_id <= 0) {
            continue;
        }
        
        // Check if product still exists (using items table with shoe_id)
        $product_check = $conn->prepare("
            SELECT shoe_id, shoe_name, shoe_price, shoe_stock, shoe_status 
            FROM items 
            WHERE shoe_id = ?
        ");
        $product_check->bind_param("i", $product_id);
        $product_check->execute();
        $product_result = $product_check->get_result();
        
        if ($product_result->num_rows === 0) {
            $unavailable_items[] = "Product ID $product_id not found";
            $product_check->close();
            continue;
        }
        
        $product = $product_result->fetch_assoc();
        
        // Check if product is active and in stock
        if ($product['shoe_status'] !== 'Active') {
            $unavailable_items[] = $product['shoe_name'] . " is no longer available";
            $product_check->close();
            continue;
        }
        
        if ($product['shoe_stock'] <= 0) {
            $unavailable_items[] = $product['shoe_name'] . " is out of stock";
            $product_check->close();
            continue;
        }
        
        $product_price = $product['shoe_price'];
        $product_name = $product_name ?: $product['shoe_name'];
        $product_check->close();
        
        // Check if the product is already in cart_items
        $cart_check = $conn->prepare("
            SELECT cart_item_id, quantity 
            FROM cart_items 
            WHERE cart_id = ? AND shoe_id = ? AND item_status = 'Active' 
            AND (selected_size = ? OR (selected_size IS NULL AND ? = ''))
            AND (selected_color = ? OR (selected_color IS NULL AND ? = ''))
            LIMIT 1
        ");
        $cart_check->bind_param("iissss", $cart_id, $product_id, $selected_size, $selected_size, $selected_color, $selected_color);
        $cart_check->execute();
        $cart_check_result = $cart_check->get_result();
        
        if ($cart_check_result->num_rows > 0) {
            // Update existing cart item
            $cart_item = $cart_check_result->fetch_assoc();
            $cart_item_id = $cart_item['cart_item_id'];
            $new_quantity = $cart_item['quantity'] + $quantity;
            
            $update_item = $conn->prepare("
                UPDATE cart_items 
                SET quantity = ?, updated_at = CURRENT_TIMESTAMP 
                WHERE cart_item_id = ?
            ");
            $update_item->bind_param("ii", $new_quantity, $cart_item_id);
            $update_item->execute();
            $update_item->close();
        } else {
            //  Add new cart item (matching your cart_items table structure)
            $add_item = $conn->prepare("
                INSERT INTO cart_items (
                    cart_id, shoe_id, product_name, product_price, selected_size,
                    selected_color, is_custom_color, custom_color_details, general_customization,
                    quantity, item_status, added_at
                ) VALUES (
                    ?, ?, ?, ?, ?,
                    ?, ?, ?, ?,
                    ?, 'Active', CURRENT_TIMESTAMP
                )
            ");
            
            $is_custom = $is_custom_color ? 1 : 0;
            $add_item->bind_param("iisdssiisi", 
                $cart_id, $product_id, $product_name, $product_price, $selected_size,
                $selected_color, $is_custom, $custom_color_details, $general_customization,
                $quantity
            );
            $add_item->execute();
            $add_item->close();
        }
        
        $cart_check->close();
        $items_added++;
    }
    
    // Update cart totals
    if ($items_added > 0) {
        $update_cart = $conn->prepare("
            UPDATE cart SET 
            total_items = (SELECT COUNT(*) FROM cart_items WHERE cart_id = ? AND item_status = 'Active'),
            total_amount = (SELECT COALESCE(SUM(product_price * quantity), 0) FROM cart_items WHERE cart_id = ? AND item_status = 'Active'),
            cart_updated_at = CURRENT_TIMESTAMP
            WHERE cart_id = ?
        ");
        
        $update_cart->bind_param("iii", $cart_id, $cart_id, $cart_id);
        $update_cart->execute();
        $update_cart->close();
    }
    
    $conn->commit();
    
    $message = "$items_added items added to cart successfully";
    if (!empty($unavailable_items)) {
        $message .= ". Note: Some items were unavailable: " . implode(', ', $unavailable_items);
    }

    logActivity(
        $buyer_id,
        'buyer',
        $_SESSION['username'] ?? 'Unknown',
        'Reorder Items',
        'Reordered items to cart. Items added: ' . $items_added . '. Unavailable: ' . implode(', ', $unavailable_items),
        'Reorder Items',
        'success'
    );
    
    echo json_encode([
        'success' => true,
        'message' => $message,
        'items_added' => $items_added,
        'unavailable' => $unavailable_items
    ]);
    
} catch (Exception $e) {
    $conn->rollback();
    error_log("Reorder Items Error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error adding items to cart: ' . $e->getMessage()
    ]);
} finally {
    $conn->close();
}
?>