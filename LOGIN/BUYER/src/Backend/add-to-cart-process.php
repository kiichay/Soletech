<?php
ini_set('display_errors', 0);
error_reporting(0);
header('Content-Type: application/json; charset=utf-8');
session_start();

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
    echo json_encode(['success' => false, 'message' => 'Database connection error']);
    exit;
}

// Get current user function
function getCurrentUser() {
    if (isset($_SESSION['buyer_id'])) return $_SESSION['buyer_id'];
    if (isset($_SESSION['login'])) return $_SESSION['login'];
    if (isset($_SESSION['user_id'])) return $_SESSION['user_id'];
    if (isset($_SESSION['username'])) return $_SESSION['username'];
    return null;
}

$buyer_id = getCurrentUser();
if (!$buyer_id) {
    echo json_encode([
        'success' => false, 
        'message' => 'Please log in to add items to cart'
    ]);
    exit;
}

// Get action from POST
$action = $_POST['action'] ?? '';

// Handle different actions
try {
    switch ($action) {
        case 'add_to_cart':
            addToCart($conn, $buyer_id);
            break;
        case 'update_quantity':
            updateQuantity($conn, $buyer_id);
            break;
        case 'remove_item':
            removeItem($conn, $buyer_id);
            break;
        case 'get_cart_count':
            getCartCount($conn, $buyer_id);
            break;
        default:
            throw new Exception('Invalid action specified');
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}

// OPTION A: QUANTITY CONSOLIDATION ADD TO CART FUNCTION
function addToCart($conn, $buyer_id) {
    // Get and validate form data
    $shoe_id = intval($_POST['shoe_id'] ?? 0);
    $product_name = trim($_POST['product_name'] ?? '');
    $product_price = floatval($_POST['product_price'] ?? 0); // This comes with discounts already applied
    $selected_color = trim($_POST['selected_color'] ?? '');
    $is_custom_color = intval($_POST['is_custom_color'] ?? 0);
    $custom_color_details = trim($_POST['custom_color_details'] ?? '');
    $general_customization = trim($_POST['general_customization'] ?? '');
    $selected_size = trim($_POST['selected_size'] ?? '');
    $quantity = intval($_POST['quantity'] ?? 1);

    error_log("=== ADD TO CART ===");
    error_log("Adding: shoe_id=$shoe_id, color=$selected_color, size=$selected_size, qty=$quantity");

    // Basic validation
    if (!$shoe_id) throw new Exception('Product ID is required');
    if (empty($product_name)) throw new Exception('Product name is required');
    if (empty($selected_size)) throw new Exception('Please select a size');
    if ($quantity <= 0) throw new Exception('Quantity must be greater than 0');
    if (empty($selected_color)) throw new Exception('Please select a valid color');
    
    // Process custom color logic
    if ($is_custom_color == 1) {
        if (empty($custom_color_details)) {
            throw new Exception('Please describe your custom color preference');
        }
        $final_selected_color = 'Custom Color';
        $final_is_custom = 1;
    } else {
        $final_selected_color = $selected_color;
        $final_is_custom = 0;
        $custom_color_details = '';
    }

    // **FIX: Get ORIGINAL price from items table, not discounted price**
    $product_sql = "SELECT shoe_stock, shoe_status, shoe_price FROM items WHERE shoe_id = ?";
    $product_stmt = $conn->prepare($product_sql);
    $product_stmt->bind_param('i', $shoe_id);
    $product_stmt->execute();
    $product_result = $product_stmt->get_result();
    $product_data = $product_result->fetch_assoc();
    $product_stmt->close();

    if (!$product_data || $product_data['shoe_status'] !== 'Active') {
        throw new Exception('Product not available');
    }

    // **FIX: Store ORIGINAL price, not discounted**
    $original_price = floatval($product_data['shoe_price']);

    $conn->begin_transaction();
    try {
        $cart_id = getOrCreateCart($conn, $buyer_id);
        error_log("Using cart_id: $cart_id");

        // Check if identical item exists in cart (ACTIVE only)
        $check_sql = "SELECT cart_item_id, quantity, general_customization FROM cart_items 
                      WHERE cart_id = ? AND shoe_id = ? AND selected_color = ? 
                      AND selected_size = ? AND is_custom_color = ? AND item_status = 'Active'";
        
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param('iissi', $cart_id, $shoe_id, $final_selected_color, $selected_size, $final_is_custom);
        $check_stmt->execute();
        $existing_item = $check_stmt->get_result()->fetch_assoc();
        $check_stmt->close();

        if ($existing_item) {
            // UPDATE existing item (consolidate quantities)
            $current_qty = $existing_item['quantity'];
            $new_total_qty = $current_qty + $quantity;
            
            error_log("Found existing item ID {$existing_item['cart_item_id']} with qty $current_qty");
            error_log("Updating to new total qty: $new_total_qty");
            
            // Check stock limit
            if ($new_total_qty > $product_data['shoe_stock']) {
                throw new Exception("Cannot add $quantity items. Current cart quantity is $current_qty. Adding $quantity would exceed stock limit of {$product_data['shoe_stock']}.");
            }

            // Merge customization notes if needed
            $existing_custom = trim($existing_item['general_customization'] ?? '');
            $new_custom = trim($general_customization);
            $merged_custom = '';
            
            if (!empty($existing_custom) && !empty($new_custom)) {
                $merged_custom = $existing_custom . '; ' . $new_custom;
            } else {
                $merged_custom = $existing_custom . $new_custom;
            }

            // **FIX: Update with ORIGINAL price**
            $update_sql = "UPDATE cart_items SET 
                          quantity = ?, 
                          product_price = ?, 
                          general_customization = ?,
                          updated_at = CURRENT_TIMESTAMP 
                          WHERE cart_item_id = ?";
            
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param('idsi', $new_total_qty, $original_price, $merged_custom, $existing_item['cart_item_id']);
            
            if (!$update_stmt->execute()) {
                throw new Exception('Failed to update cart item: ' . $update_stmt->error);
            }
            $update_stmt->close();

            $message = "Cart updated! Quantity increased from $current_qty to $new_total_qty";
            $operation = 'CONSOLIDATED';
            
        } else {
            // INSERT new item
            error_log("No existing item found. Inserting new cart item.");
            
            // Check stock for new item
            if ($quantity > $product_data['shoe_stock']) {
                throw new Exception("Cannot add $quantity items. Only {$product_data['shoe_stock']} available in stock.");
            }

            // **FIX: Insert with ORIGINAL price**
            $insert_sql = "INSERT INTO cart_items 
                          (cart_id, shoe_id, product_name, product_price, selected_color, 
                           is_custom_color, custom_color_details, general_customization, 
                           selected_size, quantity, item_status, added_at) 
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Active', CURRENT_TIMESTAMP)";

            $insert_stmt = $conn->prepare($insert_sql);
            $insert_stmt->bind_param(
                'iisdsisssi',
                $cart_id, $shoe_id, $product_name, $original_price, $final_selected_color,
                $final_is_custom, $custom_color_details, $general_customization,
                $selected_size, $quantity
            );

            if (!$insert_stmt->execute()) {
                throw new Exception('Failed to add new cart item: ' . $insert_stmt->error);
            }
            $insert_stmt->close();

            $message = "Item added to cart successfully";
            $operation = 'NEW_ITEM';
        }

        // Update cart totals and get count
        updateCartTotals($conn, $cart_id);
        $cart_count = getCartItemCount($conn, $cart_id);
        
        $conn->commit();

        error_log("=== SUCCESS: $operation ===");

        echo json_encode([
            'success' => true,
            'message' => $message,
            'cart_count' => $cart_count,
            'operation' => $operation
        ]);

    } catch (Exception $e) {
        $conn->rollback();
        error_log("TRANSACTION FAILED: " . $e->getMessage());
        throw $e;
    }
}

// UPDATE QUANTITY FUNCTION (unchanged)
function updateQuantity($conn, $buyer_id) {
    $cart_item_id = intval($_POST['cart_item_id'] ?? 0);
    $quantity = intval($_POST['quantity'] ?? 1);

    if (!$cart_item_id || $quantity <= 0) {
        throw new Exception('Invalid parameters for quantity update');
    }

    // Verify item belongs to user and get product info
    $verify_sql = "SELECT ci.cart_id, ci.shoe_id, i.shoe_stock 
                   FROM cart_items ci 
                   JOIN cart c ON ci.cart_id = c.cart_id 
                   JOIN items i ON ci.shoe_id = i.shoe_id
                   WHERE ci.cart_item_id = ? AND c.buyer_id = ? AND ci.item_status = 'Active'";
    $verify_stmt = $conn->prepare($verify_sql);
    $verify_stmt->bind_param('is', $cart_item_id, $buyer_id);
    $verify_stmt->execute();
    $item_data = $verify_stmt->get_result()->fetch_assoc();
    $verify_stmt->close();

    if (!$item_data) {
        throw new Exception('Item not found in your cart');
    }

    if ($quantity > $item_data['shoe_stock']) {
        throw new Exception('Quantity exceeds available stock (' . $item_data['shoe_stock'] . ' available)');
    }

    // Update quantity
    $update_sql = "UPDATE cart_items SET quantity = ?, updated_at = CURRENT_TIMESTAMP 
                   WHERE cart_item_id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param('ii', $quantity, $cart_item_id);
    
    if (!$update_stmt->execute()) {
        throw new Exception('Failed to update quantity');
    }
    $update_stmt->close();

    // Update cart totals
    updateCartTotals($conn, $item_data['cart_id']);

    echo json_encode([
        'success' => true,
        'message' => 'Quantity updated successfully'
    ]);
}

// REMOVE ITEM FUNCTION (unchanged)
function removeItem($conn, $buyer_id) {
    $cart_item_id = intval($_POST['cart_item_id'] ?? 0);

    if (!$cart_item_id) {
        throw new Exception('Invalid item ID');
    }

    // Verify item belongs to user
    $verify_sql = "SELECT ci.cart_id FROM cart_items ci 
                   JOIN cart c ON ci.cart_id = c.cart_id 
                   WHERE ci.cart_item_id = ? AND c.buyer_id = ? AND ci.item_status = 'Active'";
    $verify_stmt = $conn->prepare($verify_sql);
    $verify_stmt->bind_param('is', $cart_item_id, $buyer_id);
    $verify_stmt->execute();
    $item_data = $verify_stmt->get_result()->fetch_assoc();
    $verify_stmt->close();

    if (!$item_data) {
        throw new Exception('Item not found in your cart');
    }

    // Remove item (soft delete)
    $update_sql = "UPDATE cart_items SET item_status = 'Removed', updated_at = CURRENT_TIMESTAMP 
                   WHERE cart_item_id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param('i', $cart_item_id);
    
    if (!$update_stmt->execute()) {
        throw new Exception('Failed to remove item');
    }
    $update_stmt->close();

    // Update cart totals
    updateCartTotals($conn, $item_data['cart_id']);

    // Get updated cart count
    $cart_count = getCartItemCount($conn, $item_data['cart_id']);

    echo json_encode([
        'success' => true,
        'message' => 'Item removed from cart',
        'cart_count' => $cart_count
    ]);
}

// GET CART COUNT FUNCTION (unchanged)
function getCartCount($conn, $buyer_id) {
    $cart_id = getOrCreateCart($conn, $buyer_id);
    $count = getCartItemCount($conn, $cart_id);

    echo json_encode([
        'success' => true,
        'cart_count' => $count
    ]);
}

// HELPER FUNCTIONS (unchanged)
function getOrCreateCart($conn, $buyer_id) {
    // Try to get existing active cart
    $sql = "SELECT cart_id FROM cart WHERE buyer_id = ? AND cart_status = 'Active'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $buyer_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($result) {
        return $result['cart_id'];
    }

    // Create new cart
    $insert_sql = "INSERT INTO cart (buyer_id, cart_status, cart_created_at) VALUES (?, 'Active', CURRENT_TIMESTAMP)";
    $insert_stmt = $conn->prepare($insert_sql);
    $insert_stmt->bind_param('s', $buyer_id);
    
    if (!$insert_stmt->execute()) {
        throw new Exception('Failed to create cart: ' . $insert_stmt->error);
    }
    $cart_id = $conn->insert_id;
    $insert_stmt->close();

    return $cart_id;
}

function updateCartTotals($conn, $cart_id) {
    $sql = "UPDATE cart SET 
                total_items = (SELECT COUNT(*) FROM cart_items WHERE cart_id = ? AND item_status = 'Active'),
                total_amount = (SELECT COALESCE(SUM(product_price * quantity), 0) FROM cart_items WHERE cart_id = ? AND item_status = 'Active'),
                cart_updated_at = CURRENT_TIMESTAMP
            WHERE cart_id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('iii', $cart_id, $cart_id, $cart_id);
    $stmt->execute();
    $stmt->close();
}

function getCartItemCount($conn, $cart_id) {
    $sql = "SELECT COUNT(*) as count FROM cart_items WHERE cart_id = ? AND item_status = 'Active'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $cart_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return intval($result['count'] ?? 0);
}
?>