<?php
// fetch-cart-items.php
// Prevent errors from showing on screen
ini_set('display_errors', 0);
error_reporting(0);

// Start capturing output (prevents accidental text before JSON)
ob_start();

// Start user session
session_start();

// Connect to database
$conn = new mysqli("localhost", "root", "1234", "capstone");

// Check if connection failed
if ($conn->connect_error) {
    sendJsonResponse(false, 'Database connection failed');
}

$conn->set_charset("utf8mb4");

// Get the logged-in buyer's ID
$buyer_id = getLoggedInBuyerId();

// If no one is logged in, send error
if (!$buyer_id) {
    sendJsonResponse(false, 'Please log in to view your cart');
}

// Find the buyer's active cart
$cart_id = findActiveCart($conn, $buyer_id);

// If cart doesn't exist, return empty cart
if (!$cart_id) {
    sendJsonResponse(true, 'Your cart is empty', [], 0, 0);
}

// Get all items in the cart
$cart_items = getCartItems($conn, $cart_id, $buyer_id);

// FIXED: Calculate totals with proper discount application
$original_total = 0;
$final_total = 0;
$total_quantity = 0;

foreach ($cart_items as $item) {
    // Use the original price × quantity for original total
    $original_total += $item['original_price'] * $item['quantity'];
    
    // Use the final discounted price × quantity for final total
    $final_total += $item['item_subtotal'];
    
    $total_quantity += $item['quantity'];
}

// Round to whole numbers (no cents)
$original_total = round($original_total);
$final_total = round($final_total);
$total_savings = round($original_total - $final_total);

// Close database connection
$conn->close();

// Send success response with cart data
sendJsonResponse(true, 'Cart loaded', $cart_items, $original_total, $final_total, $total_savings, $cart_id, $buyer_id);


// ============================================
// HELPER FUNCTIONS
// ============================================

/**
 * Get the ID of the logged-in buyer from session
 */
function getLoggedInBuyerId() {
    // Check different session variables where buyer ID might be stored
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

/**
 * Find the buyer's active cart
 * Returns cart_id if found, null otherwise
 */
function findActiveCart($conn, $buyer_id) {
    $query = "SELECT cart_id, buyer_id 
              FROM cart 
              WHERE buyer_id = ? AND cart_status = 'Active' 
              LIMIT 1";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $buyer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        return null;
    }
    
    $cart = $result->fetch_assoc();
    $stmt->close();
    
    // Security: Make sure cart belongs to this buyer
    if (intval($cart['buyer_id']) !== $buyer_id) {
        return null;
    }
    
    return intval($cart['cart_id']);
}

/**
 * Get all items in the cart with their details
 */
function getCartItems($conn, $cart_id, $buyer_id) {
    $query = "SELECT 
                ci.cart_item_id,
                ci.cart_id,
                ci.shoe_id,
                ci.product_name,
                ci.selected_color,
                ci.is_custom_color,
                ci.custom_color_details,
                ci.general_customization,
                ci.selected_size,
                ci.quantity,
                ci.added_at,
                i.shoe_name,
                i.shoe_image,
                i.shoe_stock,
                i.shoe_sale,
                i.shoe_price,
                i.shoe_status,
                i.seller_id,
                s.account_status as seller_status,
                c.buyer_id
            FROM cart_items ci
            INNER JOIN items i ON ci.shoe_id = i.shoe_id
            INNER JOIN seller s ON i.seller_id = s.seller_id
            INNER JOIN cart c ON ci.cart_id = c.cart_id
            WHERE ci.cart_id = ? 
              AND c.buyer_id = ?
              AND ci.item_status = 'Active'
              AND c.cart_status = 'Active'
            ORDER BY ci.added_at DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param('ii', $cart_id, $buyer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $items = [];
    
    while ($item = $result->fetch_assoc()) {
        // Security: Skip if item doesn't belong to this buyer
        if (intval($item['buyer_id']) !== $buyer_id) {
            continue;
        }
        
        // Calculate the final price for this item
        $price_info = calculateItemPrice($conn, $item);
        
        // Get the product image
        $image = getProductImage($item['shoe_image']);
        
        // Determine color display text
        $color_display = $item['is_custom_color'] ? 'Custom Color' : $item['selected_color'];
        
        // FIXED: Calculate subtotal with ROUNDED final price
        $final_price = round($price_info['final_price']);
        $quantity = intval($item['quantity']);
        $item_subtotal = $final_price * $quantity;
        
        // Add item to array
        $items[] = [
            'cart_item_id' => intval($item['cart_item_id']),
            'cart_id' => intval($item['cart_id']),
            'shoe_id' => intval($item['shoe_id']),
            'product_name' => $item['product_name'] ?: $item['shoe_name'],
            'product_image' => $image,
            'product_price' => $final_price,
            'original_price' => round($price_info['original_price']),
            'price_after_sale' => round($price_info['price_after_sale']),
            'sale_discount' => round($price_info['sale_discount']),
            'wholesale_discount' => round($price_info['wholesale_discount']),
            'selected_size' => $item['selected_size'],
            'selected_color' => $color_display,
            'is_custom_color' => (bool)$item['is_custom_color'],
            'custom_color_details' => $item['custom_color_details'] ?? '',
            'general_customization' => $item['general_customization'] ?? '',
            'quantity' => $quantity,
            'stock_available' => intval($item['shoe_stock']),
            'shoe_status' => $item['shoe_status'],
            'seller_id' => intval($item['seller_id']),
            'seller_status' => $item['seller_status'],  //ADD: Add seller status
            'is_seller_inactive' => $item['seller_status'] === 'Inactive',  //ADD: Boolean flag
            'item_subtotal' => $item_subtotal,
            'formatted_price' => '₱' . number_format($final_price),
            'formatted_subtotal' => '₱' . number_format($item_subtotal),
            'added_at' => $item['added_at']
        ];
    }
    
    $stmt->close();
    return $items;
}

/**
 * Calculate the final price for an item
 * Applies sale discount and wholesale discount
 */
function calculateItemPrice($conn, $item) {
    $shoe_id = intval($item['shoe_id']);
    $quantity = intval($item['quantity']);
    $original_price = floatval($item['shoe_price']);
    $sale_discount = floatval($item['shoe_sale'] ?? 0);
    
    // Step 1: Apply sale discount
    $price_after_sale = $original_price;
    if ($sale_discount > 0) {
        $price_after_sale = $original_price * (1 - $sale_discount / 100);
    }
    
    // Step 2: Check for wholesale discount
    $wholesale_discount = getWholesaleDiscount($conn, $shoe_id, $quantity);
    
    // Step 3: Apply wholesale discount
    $final_price = $price_after_sale;
    if ($wholesale_discount > 0) {
        $final_price = $price_after_sale * (1 - $wholesale_discount / 100);
    }
    
    return [
        'original_price' => $original_price,
        'sale_discount' => $sale_discount,
        'price_after_sale' => $price_after_sale,
        'wholesale_discount' => $wholesale_discount,
        'final_price' => $final_price
    ];
}

/**
 * Get wholesale discount based on quantity purchased
 */
function getWholesaleDiscount($conn, $shoe_id, $quantity) {
    $query = "SELECT wholesale_discount 
              FROM wholesale_tiers 
              WHERE shoe_id = ? 
                AND ? BETWEEN min_quantity AND max_quantity 
              ORDER BY wholesale_discount DESC 
              LIMIT 1";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param('ii', $shoe_id, $quantity);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $stmt->close();
        return floatval($row['wholesale_discount']);
    }
    
    $stmt->close();
    return 0;
}

/**
 * Get the product image path
 */
function getProductImage($shoe_image) {
    $default_image = './images/placeholder.jpg';
    
    if (empty($shoe_image)) {
        return $default_image;
    }
    
    // Decode JSON array of images
    $images = json_decode($shoe_image, true);
    
    if (!is_array($images) || empty($images)) {
        return $default_image;
    }
    
    // Get first image
    $first_image = $images[0];
    
    // Build correct path
    if (strpos($first_image, 'uploads/') === 0) {
        return '../../SellerCodes/' . $first_image;
    } else {
        return '../../SellerCodes/uploads/items/' . basename($first_image);
    }
}

/**
 * with proper discount breakdown
 * ari i change ug mag round off ba or dili
 */
function sendJsonResponse($success, $message, $items = [], $original_total = 0, $final_total = 0, $total_savings = 0, $cart_id = null, $buyer_id = null) {
    // Clear any buffered output
    ob_clean();
    
    // Set header for JSON
    header('Content-Type: application/json; charset=utf-8');
    
    // Prepare response
    $response = [
        'success' => $success,
        'message' => $message,
        'items' => $items,
        'totals' => [
            'original_total' => $original_total,
            'subtotal' => $final_total,
            'total' => $final_total,
            'savings' => $total_savings,
            'formatted_original' => '₱' . number_format($original_total),
            'formatted_subtotal' => '₱' . number_format($final_total),
            'formatted_total' => '₱' . number_format($final_total),
            'formatted_savings' => '₱' . number_format($total_savings)
        ],
        'item_count' => count($items),
        'total_quantity' => array_sum(array_column($items, 'quantity'))
    ];
    
    // Add cart_id and buyer_id if provided
    if ($cart_id !== null) {
        $response['cart_id'] = $cart_id;
    }
    if ($buyer_id !== null) {
        $response['buyer_id'] = $buyer_id;
    }
    
    // Send JSON and exit
    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
?>