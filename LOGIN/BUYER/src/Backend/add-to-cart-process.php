<?php
/**
 * SHOPPING CART HANDLER
 * Handles: Add to cart, Update quantity, Remove item, Get cart count
 */

ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/API/log_activity.php';
// ===================================
// DATABASE CONNECTION
// ===================================
$conn = new mysqli("localhost", "root", "1234", "capstone");

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit;
}

$conn->set_charset("utf8mb4");

// ===================================
// GET LOGGED IN BUYER
// ===================================
function getLoggedInBuyer() {
    // Check session for buyer ID
    if (isset($_SESSION['buyer_id']) && !empty($_SESSION['buyer_id'])) {
        return intval($_SESSION['buyer_id']);
    }
    if (isset($_SESSION['login']) && !empty($_SESSION['login'])) {
        return intval($_SESSION['login']);
    }
    if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
        return intval($_SESSION['user_id']);
    }
    return null;
}

$buyer_id = getLoggedInBuyer();

// Check if user is logged in
if (!$buyer_id) {
    echo json_encode(['success' => false, 'message' => 'Please log in']);
    exit;
}

// ===================================
// PROCESS ACTION
// ===================================
$action = $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'add_to_cart':
            addItemToCart($conn, $buyer_id);
            break;
            
        case 'update_quantity':
            updateItemQuantity($conn, $buyer_id);
            break;
            
        case 'remove_item':
            removeItemFromCart($conn, $buyer_id);
            break;
        
        case 'remove_selected':
            removeSelectedItems($conn, $buyer_id);
            break;
            
        case 'get_cart_count':
            getCartItemCount($conn, $buyer_id);
            break;
        
        // ✅ NEW: Mark items as ordered after checkout
        case 'mark_as_ordered':
            markItemsAsOrdered($conn, $buyer_id);
            break;
            
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();

// ===================================
// FUNCTION: ADD ITEM TO CART
// ===================================
function addItemToCart($conn, $buyer_id) {
    // Get data from form
    $shoe_id = intval($_POST['shoe_id'] ?? 0);
    $product_name = trim($_POST['product_name'] ?? '');
    $selected_color = trim($_POST['selected_color'] ?? '');
    $is_custom_color = intval($_POST['is_custom_color'] ?? 0);
    $custom_color_details = trim($_POST['custom_color_details'] ?? '');
    $general_customization = trim($_POST['general_customization'] ?? '');
    $selected_size = trim($_POST['selected_size'] ?? '');
    $quantity = intval($_POST['quantity'] ?? 1);

    // Validate required fields
    if (!$shoe_id) throw new Exception('Product ID required');
    if (empty($product_name)) throw new Exception('Product name required');
    if (empty($selected_size)) throw new Exception('Please select size');
    if (empty($selected_color)) throw new Exception('Please select color');
    if ($quantity <= 0) throw new Exception('Quantity must be greater than 0');
    
    if ($is_custom_color == 1 && empty($custom_color_details)) {
        throw new Exception('Please describe your custom color');
    }

    $final_color = $is_custom_color == 1 ? 'Custom Color' : $selected_color;
    $final_is_custom = $is_custom_color == 1 ? 1 : 0;
    
    if (!$final_is_custom) {
        $custom_color_details = '';
    }

    // Get product details
    $product_query = "SELECT shoe_stock, shoe_status, shoe_price FROM items WHERE shoe_id = ?";
    $stmt = $conn->prepare($product_query);
    $stmt->bind_param('i', $shoe_id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$product || $product['shoe_status'] !== 'Active') {
        throw new Exception('Product not available');
    }

    $price = floatval($product['shoe_price']);
    $stock = intval($product['shoe_stock']);

    if ($quantity > $stock) {
        throw new Exception("Cannot add $quantity items. Available stock: $stock");
    }

    $conn->begin_transaction();
    
    try {
        $cart_id = getOrCreateBuyerCart($conn, $buyer_id);

        // ===================================
        // CHECK CART LIMIT (100 items)
        // ===================================
        $count_query = "SELECT COUNT(*) as total_items 
                        FROM cart_items 
                        WHERE cart_id = ? AND item_status = 'Active'";
        $stmt = $conn->prepare($count_query);
        $stmt->bind_param('i', $cart_id);
        $stmt->execute();
        $count_result = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        $current_item_count = intval($count_result['total_items'] ?? 0);

        // Check for exact match
        $check_query = "SELECT ci.cart_item_id, ci.quantity
                        FROM cart_items ci
                        JOIN cart c ON ci.cart_id = c.cart_id
                        WHERE c.buyer_id = ? 
                        AND ci.shoe_id = ? 
                        AND ci.selected_color = ? 
                        AND ci.selected_size = ? 
                        AND ci.is_custom_color = ?
                        AND ci.item_status = 'Active'";
        
        if ($final_is_custom == 1) {
            $check_query .= " AND ci.custom_color_details = ?";
        } else {
            $check_query .= " AND ci.general_customization = ?";
        }
        
        $stmt = $conn->prepare($check_query);
        
        if ($final_is_custom == 1) {
            $stmt->bind_param('iissis', $buyer_id, $shoe_id, $final_color, $selected_size, $final_is_custom, $custom_color_details);
        } else {
            $stmt->bind_param('iissis', $buyer_id, $shoe_id, $final_color, $selected_size, $final_is_custom, $general_customization);
        }
        
        $stmt->execute();
        $existing_item = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($existing_item) {
            // Update existing item
            $current_quantity = intval($existing_item['quantity']);
            $new_quantity = $current_quantity + $quantity;
            
            if ($new_quantity > $stock) {
                throw new Exception("Cannot add $quantity. Cart already has $current_quantity. Total exceeds stock of $stock");
            }

            $update_query = "UPDATE cart_items 
                           SET quantity = ?, 
                               product_price = ?, 
                               updated_at = CURRENT_TIMESTAMP 
                           WHERE cart_item_id = ?";
            
            $stmt = $conn->prepare($update_query);
            $stmt->bind_param('idi', $new_quantity, $price, $existing_item['cart_item_id']);
            $stmt->execute();
            $stmt->close();

            $message = "Updated quantity from $current_quantity to $new_quantity";
            
        } else {
            // ===================================
            // NEW ITEM - Check if cart is full
            // ===================================
            if ($current_item_count >= 100) {
                throw new Exception('Cart is full! Maximum 100 different items allowed. Please remove some items first.');
            }
            
            // Insert new item
            $insert_query = "INSERT INTO cart_items 
                           (cart_id, shoe_id, product_name, product_price, selected_color, 
                            is_custom_color, custom_color_details, general_customization, 
                            selected_size, quantity, item_status, added_at) 
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Active', CURRENT_TIMESTAMP)";

            $stmt = $conn->prepare($insert_query);
            $stmt->bind_param('iisdsisssi', 
                $cart_id, $shoe_id, $product_name, $price, $final_color, 
                $final_is_custom, $custom_color_details, $general_customization, 
                $selected_size, $quantity
            );
            $stmt->execute();
            $stmt->close();


            logActivity(
                $buyer_id,
                'buyer',
                $_SESSION['buyer_username'] ?? ($_SESSION['username'] ?? 'Unknown'),
                'Add to Cart',
                "Added $quantity x $product_name (Size: $selected_size, Color: $final_color) to cart",
                'Buyer Dashboard',
                'success'
            );
            $message = "Added new item to cart";
        }

        updateCartTotals($conn, $cart_id);
        $cart_count = countCartItems($conn, $cart_id);
        $conn->commit();

        echo json_encode([
            'success' => true,
            'message' => $message,
            'cart_count' => $cart_count
        ]);

    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
}

// ===================================
// FUNCTION: UPDATE ITEM QUANTITY
// ===================================
function updateItemQuantity($conn, $buyer_id) {
    $cart_item_id = intval($_POST['cart_item_id'] ?? 0);
    $new_quantity = intval($_POST['quantity'] ?? 1);

    if (!$cart_item_id || $new_quantity <= 0) {
        throw new Exception('Invalid parameters');
    }

    // Verify item belongs to this buyer and get stock
    $verify_query = "SELECT ci.cart_id, i.shoe_stock 
                    FROM cart_items ci 
                    JOIN cart c ON ci.cart_id = c.cart_id 
                    JOIN items i ON ci.shoe_id = i.shoe_id 
                    WHERE ci.cart_item_id = ? 
                    AND c.buyer_id = ? 
                    AND ci.item_status = 'Active'";
    
    $stmt = $conn->prepare($verify_query);
    $stmt->bind_param('ii', $cart_item_id, $buyer_id);
    $stmt->execute();
    $item = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$item) throw new Exception('Item not found');
    if ($new_quantity > $item['shoe_stock']) throw new Exception('Exceeds available stock');

    // Update quantity
    $update_query = "UPDATE cart_items 
                    SET quantity = ?, 
                        updated_at = CURRENT_TIMESTAMP 
                    WHERE cart_item_id = ?";
    
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param('ii', $new_quantity, $cart_item_id);
    $stmt->execute();
    $stmt->close();

    // Update cart totals
    updateCartTotals($conn, $item['cart_id']);

    echo json_encode(['success' => true, 'message' => 'Quantity updated']);
}

// ===================================
// FUNCTION: REMOVE MULTIPLE SELECTED ITEMS
// ===================================
function removeSelectedItems($conn, $buyer_id) {
    $cart_item_ids = $_POST['cart_item_ids'] ?? '';
    
    if (empty($cart_item_ids)) {
        throw new Exception('No items selected');
    }
    
    // Parse comma-separated IDs
    $ids_array = array_map('intval', explode(',', $cart_item_ids));
    $ids_array = array_filter($ids_array, function($id) { return $id > 0; });
    
    if (empty($ids_array)) {
        throw new Exception('Invalid item IDs');
    }
    
    // Get cart ID
    $cart_id = getOrCreateBuyerCart($conn, $buyer_id);
    
    // Create placeholders for prepared statement
    $placeholders = implode(',', array_fill(0, count($ids_array), '?'));
    
    // Verify all items belong to this buyer
    $verify_query = "SELECT COUNT(*) as count 
                     FROM cart_items ci 
                     JOIN cart c ON ci.cart_id = c.cart_id 
                     WHERE ci.cart_item_id IN ($placeholders) 
                     AND c.buyer_id = ? 
                     AND ci.item_status = 'Active'";
    
    $stmt = $conn->prepare($verify_query);
    
    // Bind parameters dynamically
    $types = str_repeat('i', count($ids_array)) . 'i';
    $params = array_merge($ids_array, [$buyer_id]);
    $stmt->bind_param($types, ...$params);
    
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if ($result['count'] != count($ids_array)) {
        throw new Exception('Some items not found or do not belong to you');
    }
    
    // Remove all selected items
    $remove_query = "UPDATE cart_items 
                     SET item_status = 'Removed', 
                         updated_at = CURRENT_TIMESTAMP 
                     WHERE cart_item_id IN ($placeholders)";
    
    $stmt = $conn->prepare($remove_query);
    $types = str_repeat('i', count($ids_array));
    $stmt->bind_param($types, ...$ids_array);
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();
    
    // Update cart totals
    updateCartTotals($conn, $cart_id);
    
    // Get new count
    $cart_count = countCartItems($conn, $cart_id);
    
    echo json_encode([
        'success' => true,
        'message' => "$affected items removed from cart",
        'cart_count' => $cart_count
    ]);
}

// ===================================
// FUNCTION: REMOVE ITEM FROM CART
// ===================================
function removeItemFromCart($conn, $buyer_id) {
    $cart_item_id = intval($_POST['cart_item_id'] ?? 0);
    
    if (!$cart_item_id) throw new Exception('Invalid item ID');

    // Verify item belongs to this buyer
    $verify_query = "SELECT ci.cart_id 
                    FROM cart_items ci 
                    JOIN cart c ON ci.cart_id = c.cart_id 
                    WHERE ci.cart_item_id = ? 
                    AND c.buyer_id = ? 
                    AND ci.item_status = 'Active'";
    
    $stmt = $conn->prepare($verify_query);
    $stmt->bind_param('ii', $cart_item_id, $buyer_id);
    $stmt->execute();
    $item = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$item) throw new Exception('Item not found');

    // Mark item as removed (soft delete)
    $remove_query = "UPDATE cart_items 
                    SET item_status = 'Removed', 
                        updated_at = CURRENT_TIMESTAMP 
                    WHERE cart_item_id = ?";
    
    $stmt = $conn->prepare($remove_query);
    $stmt->bind_param('i', $cart_item_id);
    $stmt->execute();
    $stmt->close();

    // Update cart totals
    updateCartTotals($conn, $item['cart_id']);
    
    // Get new count
    $cart_count = countCartItems($conn, $item['cart_id']);

    echo json_encode([
        'success' => true, 
        'message' => 'Item removed', 
        'cart_count' => $cart_count
    ]);
}

// ===================================
// FUNCTION: GET CART ITEM COUNT
// ===================================
function getCartItemCount($conn, $buyer_id) {
    $cart_id = getOrCreateBuyerCart($conn, $buyer_id);
    $count = countCartItems($conn, $cart_id);
    echo json_encode(['success' => true, 'cart_count' => $count]);
}

// ===================================
// HELPER: GET OR CREATE CART
// ===================================
function getOrCreateBuyerCart($conn, $buyer_id) {
    // Try to find existing active cart
    $find_query = "SELECT cart_id FROM cart WHERE buyer_id = ? AND cart_status = 'Active'";
    $stmt = $conn->prepare($find_query);
    $stmt->bind_param('i', $buyer_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // Cart exists
    if ($result) {
        return intval($result['cart_id']);
    }

    // Create new cart
    $create_query = "INSERT INTO cart (buyer_id, cart_status, cart_created_at) 
                    VALUES (?, 'Active', CURRENT_TIMESTAMP)";
    $stmt = $conn->prepare($create_query);
    $stmt->bind_param('i', $buyer_id);
    $stmt->execute();
    $cart_id = $conn->insert_id;
    $stmt->close();

    return $cart_id;
}

// ===================================
// HELPER: UPDATE CART TOTALS
// ===================================
function updateCartTotals($conn, $cart_id) {
    $update_query = "UPDATE cart 
                    SET total_items = (
                        SELECT COUNT(*) 
                        FROM cart_items 
                        WHERE cart_id = ? AND item_status = 'Active'
                    ),
                    total_amount = (
                        SELECT COALESCE(SUM(product_price * quantity), 0) 
                        FROM cart_items 
                        WHERE cart_id = ? AND item_status = 'Active'
                    ),
                    cart_updated_at = CURRENT_TIMESTAMP 
                    WHERE cart_id = ?";
    
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param('iii', $cart_id, $cart_id, $cart_id);
    $stmt->execute();
    $stmt->close();
}

// ===================================
// HELPER: COUNT CART ITEMS
// ===================================
function countCartItems($conn, $cart_id) {
    $count_query = "SELECT COUNT(*) as count 
                   FROM cart_items 
                   WHERE cart_id = ? AND item_status = 'Active'";
    
    $stmt = $conn->prepare($count_query);
    $stmt->bind_param('i', $cart_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    return intval($result['count'] ?? 0);
}
// ===================================
// FUNCTION: MARK ITEMS AS ORDERED
// ===================================
function markItemsAsOrdered($conn, $buyer_id) {
    $cart_item_ids = $_POST['cart_item_ids'] ?? '';
    
    if (empty($cart_item_ids)) {
        throw new Exception('No items provided');
    }
    
    // Parse comma-separated IDs
    $ids_array = array_map('intval', explode(',', $cart_item_ids));
    $ids_array = array_filter($ids_array, function($id) { return $id > 0; });
    
    if (empty($ids_array)) {
        throw new Exception('Invalid item IDs');
    }
    
    // Get cart ID
    $cart_id = getOrCreateBuyerCart($conn, $buyer_id);
    
    $affected = 0;
    
    // Simple loop - process each item
    foreach ($ids_array as $cart_item_id) {
        // Verify item belongs to buyer
        $verify_query = "SELECT ci.cart_item_id 
                        FROM cart_items ci 
                        JOIN cart c ON ci.cart_id = c. cart_id 
                        WHERE ci.cart_item_id = ?  
                        AND c.buyer_id = ?";
        
        $stmt = $conn->prepare($verify_query);
        $stmt->bind_param('ii', $cart_item_id, $buyer_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            $stmt->close();
            continue; // Skip invalid items
        }
        $stmt->close();
        
        // Mark as ordered
        $update_query = "UPDATE cart_items 
                        SET item_status = 'Ordered', 
                            updated_at = CURRENT_TIMESTAMP 
                        WHERE cart_item_id = ?";
        
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param('i', $cart_item_id);
        $stmt->execute();
        $affected += $stmt->affected_rows;
        $stmt->close();
    }
    
    // Update cart totals
    updateCartTotals($conn, $cart_id);
    
    // Get new count
    $cart_count = countCartItems($conn, $cart_id);
    
    echo json_encode([
        'success' => true,
        'message' => "$affected items marked as ordered",
        'cart_count' => $cart_count
    ]);
}

?>