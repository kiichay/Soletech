<?php
// FIXED checkout-process.php with simplified color handling and NO shipping_fee
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');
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
    echo json_encode(['success' => false, 'message' => 'Database connection error: ' . $e->getMessage()]);
    exit;
}

// Check for POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

// Get and decode the JSON data from the request body
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Debug logging
error_log('=== CHECKOUT PROCESS DEBUG ===');
error_log('Raw input length: ' . strlen($input));
error_log('JSON decode error: ' . json_last_error_msg());

// Validate the JSON data and action
if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode(['success' => false, 'message' => 'Invalid JSON: ' . json_last_error_msg()]);
    exit;
}

if (!isset($data['action']) || $data['action'] !== 'place_order') {
    echo json_encode(['success' => false, 'message' => 'Invalid action or action not specified.']);
    exit;
}

// SIMPLIFIED: No color conversion since database stores text colors
function processColor($color, $isCustomColor) {
    error_log("processColor called with: color='$color', isCustomColor=" . ($isCustomColor ? 'true' : 'false'));
    
    // Handle custom colors
    if ($isCustomColor == 1 || $isCustomColor === true || $isCustomColor === '1') {
        error_log("Detected custom color");
        return 'Custom Color';
    }
    
    // Handle empty colors
    if (empty($color) || $color === '0' || $color === 0) {
        error_log("Empty color value");
        return $isCustomColor ? 'Custom Color' : 'Unknown Color';
    }
    
    $colorLower = strtolower(trim($color));
    if ($colorLower === 'custom' || $colorLower === 'custom color') {
        error_log("Color value is 'custom' string");
        return 'Custom Color';
    }
    
    // Return color as-is since database already stores text colors
    error_log("Returning color as-is: '$color'");
    return $color;
}

// Sanitize and validate input data
$buyer_id = trim(strip_tags($data['buyer_id'] ?? ''));
$full_name = trim(strip_tags($data['full_name'] ?? ''));
$phone_number = trim(strip_tags($data['phone_number'] ?? ''));
$region = trim(strip_tags($data['region'] ?? ''));
$province = trim(strip_tags($data['province'] ?? ''));
$city = trim(strip_tags($data['city'] ?? ''));
$barangay = trim(strip_tags($data['barangay'] ?? ''));
$postal_code = trim(strip_tags($data['postal_code'] ?? ''));
$street_address = trim(strip_tags($data['street_address'] ?? ''));
$address_label = trim(strip_tags($data['address_label'] ?? 'Home'));
$payment_method = strtolower(trim(strip_tags($data['payment_method'] ?? '')));
$subtotal = (float)($data['subtotal'] ?? 0);
$total = (float)($data['total'] ?? 0);
$order_items = $data['order_items'] ?? [];

// Debug log the processed data
error_log('Processed order data:');
error_log('buyer_id: ' . $buyer_id);
error_log('full_name: ' . $full_name);
error_log('payment_method: ' . $payment_method);
error_log('order_items count: ' . count($order_items));

// Validate required fields
$required_fields = [
    'buyer_id' => $buyer_id,
    'full_name' => $full_name,
    'phone_number' => $phone_number,
    'region' => $region,
    'province' => $province,
    'city' => $city,
    'barangay' => $barangay,
    'postal_code' => $postal_code,
    'street_address' => $street_address,
    'payment_method' => $payment_method
];

$missing_fields = [];
foreach ($required_fields as $field => $value) {
    if (empty($value)) {
        $missing_fields[] = $field;
    }
}

if (!empty($missing_fields) || !is_array($order_items) || count($order_items) === 0) {
    $error_msg = 'Missing required fields: ' . implode(', ', $missing_fields);
    if (count($order_items) === 0) {
        $error_msg .= '. No order items provided.';
    }
    echo json_encode(['success' => false, 'message' => $error_msg]);
    exit;
}

// Start database transaction
$conn->begin_transaction();

try {
    // Get or create cart_id for this buyer
    $cart_id_query = $conn->prepare("SELECT cart_id FROM cart WHERE buyer_id = ? AND cart_status = 'Active' LIMIT 1");
    $cart_id_query->bind_param("s", $buyer_id);
    $cart_id_query->execute();
    $cart_result = $cart_id_query->get_result();
    
    if ($cart_result->num_rows > 0) {
        $cart_row = $cart_result->fetch_assoc();
        $cart_id = $cart_row['cart_id'];
    } else {
        // Create a new cart if none exists
        $create_cart = $conn->prepare("INSERT INTO cart (buyer_id, cart_status, cart_created_at) VALUES (?, 'Active', NOW())");
        $create_cart->bind_param("s", $buyer_id);
        $create_cart->execute();
        $cart_id = $conn->insert_id;
        $create_cart->close();
    }
    $cart_id_query->close();
    
    error_log("Using cart_id: $cart_id");

    // 1. Insert into checkout table - SIMPLIFIED AND SAFE
    $stmt_checkout = $conn->prepare("INSERT INTO checkout (
        cart_id, buyer_id, full_name, phone_number, region, province, city, barangay, 
        postal_code, street_address, address_label, payment_method, subtotal, total
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    if ($stmt_checkout === false) {
        throw new Exception('Prepare statement failed for checkout: ' . $conn->error);
    }
    
    // 14 parameters: 1 int + 11 strings + 2 decimals
    $stmt_checkout->bind_param("isssssssssssdd",
        $cart_id, $buyer_id, $full_name, $phone_number, $region, $province, $city, $barangay,
        $postal_code, $street_address, $address_label, $payment_method, $subtotal, $total
    );

    if (!$stmt_checkout->execute()) {
        $error_msg = 'Execute statement failed for checkout: ' . $stmt_checkout->error;
        error_log('CHECKOUT INSERT ERROR: ' . $error_msg);
        error_log('Parameters: cart_id=' . $cart_id . ', buyer_id=' . $buyer_id . ', subtotal=' . $subtotal . ', total=' . $total);
        throw new Exception($error_msg);
    }

    $checkout_id = $conn->insert_id;
    $stmt_checkout->close();
    
    error_log("Created checkout with ID: $checkout_id");

    // 2. Insert each item into checkout_items table - FIXED: Remove shipping_fee references
    $stmt_items = $conn->prepare("INSERT INTO checkout_items (
        checkout_id, product_id, product_name, quantity, product_price, selected_size, 
        selected_color, is_custom_color, custom_color_details, general_customization, 
        item_subtotal
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    if ($stmt_items === false) {
        throw new Exception('Prepare statement failed for checkout_items: ' . $conn->error);
    }

    $processed_items = 0;
    foreach ($order_items as $index => $item) {
        $product_id = isset($item['shoe_id']) ? (int)$item['shoe_id'] : (int)($item['product_id'] ?? 0);
        $product_name = trim(strip_tags($item['product_name'] ?? ''));
        $quantity = (int)($item['quantity'] ?? 1);
        $product_price = (float)($item['product_price'] ?? 0);
        $selected_size = trim(strip_tags($item['selected_size'] ?? ''));
        
        // SIMPLIFIED: Get color data directly from database
        $raw_selected_color = '';
        $is_custom_color = 0;
        $custom_color_details = trim(strip_tags($item['custom_color_details'] ?? ''));
        $general_customization = trim(strip_tags($item['general_customization'] ?? ''));
        
        // Fetch the actual color from the database - don't trust frontend data
        if (isset($item['cart_item_id']) && $item['cart_item_id'] > 0) {
            $color_query = $conn->prepare("SELECT selected_color, is_custom_color, custom_color_details, general_customization FROM cart_items WHERE cart_item_id = ?");
            $color_query->bind_param("i", $item['cart_item_id']);
            $color_query->execute();
            $color_result = $color_query->get_result();
            
            if ($color_row = $color_result->fetch_assoc()) {
                $raw_selected_color = $color_row['selected_color'] ?? '';
                $is_custom_color = intval($color_row['is_custom_color'] ?? 0);
                
                // Use database values if frontend values are empty
                if (empty($custom_color_details)) {
                    $custom_color_details = trim(strip_tags($color_row['custom_color_details'] ?? ''));
                }
                if (empty($general_customization)) {
                    $general_customization = trim(strip_tags($color_row['general_customization'] ?? ''));
                }
                
                error_log("FETCHED from DB - cart_item_id: {$item['cart_item_id']}, selected_color: '$raw_selected_color', is_custom_color: $is_custom_color");
            } else {
                error_log("WARNING: No cart_item found for ID: {$item['cart_item_id']}");
                // Fall back to frontend data if DB fetch fails
                $raw_selected_color = trim(strip_tags($item['selected_color'] ?? ''));
                $is_custom_color = intval($item['is_custom_color'] ?? 0);
            }
            $color_query->close();
        } else {
            error_log("WARNING: No cart_item_id provided, using frontend data");
            // Use frontend data as fallback
            $raw_selected_color = trim(strip_tags($item['selected_color'] ?? ''));
            $is_custom_color = intval($item['is_custom_color'] ?? 0);
        }
        
        // SIMPLIFIED: Process color without conversion (database already stores text)
        if (empty($raw_selected_color) || $raw_selected_color === '0') {
            $selected_color = $is_custom_color ? 'Custom Color' : 'Unknown Color';
            error_log("Empty color detected, using fallback: '$selected_color'");
        } else {
            $selected_color = processColor($raw_selected_color, $is_custom_color);
            error_log("Color processed: '$raw_selected_color' -> '$selected_color'");
        }
        
        $item_subtotal = (float)($item['item_subtotal'] ?? ($product_price * $quantity));
        
        // Enhanced debug logging
        error_log("=== Processing item $index ===");
        error_log("  Product: $product_name (ID: $product_id)");
        error_log("  Cart Item ID: " . ($item['cart_item_id'] ?? 'none'));
        error_log("  Raw color from DB: '$raw_selected_color'");
        error_log("  Is custom color: $is_custom_color");
        error_log("  Final color for storage: '$selected_color'");
        error_log("  Size: $selected_size, Qty: $quantity");
        error_log("  Custom details: '$custom_color_details'");
        error_log("  General customization: '$general_customization'");
        error_log("  Item subtotal: $item_subtotal");
        
        // Validate essential item data
        if (empty($product_name) || $product_id <= 0 || $quantity <= 0) {
            error_log("SKIPPING invalid item $index: product_name='$product_name', product_id=$product_id, quantity=$quantity");
            continue;
        }
        
        // FIXED: Bind parameters without shipping_fee - 11 parameters total
        $stmt_items->bind_param("iisdsssissd",
            $checkout_id, $product_id, $product_name, $quantity, $product_price,
            $selected_size, $selected_color, $is_custom_color, $custom_color_details, 
            $general_customization, $item_subtotal
        );

        if (!$stmt_items->execute()) {
            error_log("FAILED to insert item $index: " . $stmt_items->error);
            throw new Exception("Execute statement failed for checkout item $index: " . $stmt_items->error);
        }
        
        $processed_items++;
        error_log("SUCCESS: Inserted item $index with color '$selected_color'");
    }
    
    $stmt_items->close();
    
    if ($processed_items === 0) {
        throw new Exception('No valid items were processed');
    }
    
    error_log("Processed $processed_items items successfully");

    // 3. Update cart items status to 'Ordered'
    $cart_item_ids = [];
    foreach ($order_items as $item) {
        $cart_item_id = intval($item['cart_item_id'] ?? 0);
        if ($cart_item_id > 0) {
            $cart_item_ids[] = $cart_item_id;
        }
    }
    
    if (!empty($cart_item_ids)) {
        $placeholders = implode(',', array_fill(0, count($cart_item_ids), '?'));
        $types = str_repeat('i', count($cart_item_ids));

        $stmt_update_cart = $conn->prepare("UPDATE cart_items SET item_status = 'Ordered', updated_at = CURRENT_TIMESTAMP WHERE cart_item_id IN ($placeholders)");

        if ($stmt_update_cart === false) {
            throw new Exception('Prepare statement failed for cart status update: ' . $conn->error);
        }

        $stmt_update_cart->bind_param($types, ...$cart_item_ids);
        if (!$stmt_update_cart->execute()) {
            throw new Exception('Execute statement failed for cart status update: ' . $stmt_update_cart->error);
        }
        
        $updated_rows = $stmt_update_cart->affected_rows;
        $stmt_update_cart->close();
        
        error_log("Updated $updated_rows cart items to 'Ordered' status");
    }

    // 4. Update cart totals
    $update_cart_totals = $conn->prepare("UPDATE cart SET 
        total_items = (SELECT COUNT(*) FROM cart_items WHERE cart_id = ? AND item_status = 'Active'),
        total_amount = (SELECT COALESCE(SUM(product_price * quantity), 0) FROM cart_items WHERE cart_id = ? AND item_status = 'Active'),
        cart_updated_at = CURRENT_TIMESTAMP
        WHERE cart_id = ?");
    
    $update_cart_totals->bind_param('iii', $cart_id, $cart_id, $cart_id);
    $update_cart_totals->execute();
    $update_cart_totals->close();

    // Commit the transaction
    $conn->commit();
    
    $response = [
        'success' => true, 
        'message' => 'Order placed successfully!', 
        'checkout_id' => $checkout_id,
        'items_processed' => $processed_items
    ];
    
    error_log("Order completed successfully. Checkout ID: $checkout_id");

} catch (Exception $e) {
    // Rollback the transaction on any error
    $conn->rollback();
    error_log('Order placement failed: ' . $e->getMessage());
    $response = [
        'success' => false, 
        'message' => 'Order placement failed: ' . $e->getMessage()
    ];
}

// Close database connection
$conn->close();

// Return JSON response
echo json_encode($response);
exit;
?>