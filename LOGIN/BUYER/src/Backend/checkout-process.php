<?php
// UPDATED checkout-process.php with pickup location handling and buyer name auto-fill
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

// Color processing function
function processColor($color, $isCustomColor) {
    error_log("processColor called with: color='$color', isCustomColor=" . ($isCustomColor ? 'true' : 'false'));
    
    if ($isCustomColor == 1 || $isCustomColor === true || $isCustomColor === '1') {
        error_log("Detected custom color");
        return 'Custom Color';
    }
    
    if (empty($color) || $color === '0' || $color === 0) {
        error_log("Empty color value");
        return $isCustomColor ? 'Custom Color' : 'Unknown Color';
    }
    
    $colorLower = strtolower(trim($color));
    if ($colorLower === 'custom' || $colorLower === 'custom color') {
        error_log("Color value is 'custom' string");
        return 'Custom Color';
    }
    
    error_log("Returning color as-is: '$color'");
    return $color;
}

// Sanitize and validate input data
$buyer_id = trim(strip_tags($data['buyer_id'] ?? ''));
$payment_method = trim(strip_tags($data['payment_method'] ?? ''));
$subtotal = (float)($data['subtotal'] ?? 0);
$total = (float)($data['total'] ?? 0);
$order_items = $data['order_items'] ?? [];

// Determine if this is a pickup order
$is_pickup = (strpos($payment_method, 'pickup') !== false);

// Initialize address variables
$full_name = '';
$phone_number = '';
$region = '';
$province = '';
$city = '';
$barangay = '';
$postal_code = '';
$street_address = '';
$address_label = 'Home';
$pickup_location = null;

// Fetch buyer's full name from database for ALL orders (pickup and delivery)
if (!empty($buyer_id)) {
    $buyer_query = $conn->prepare("SELECT BUYER_FIRSTNAME, BUYER_LASTNAME FROM buyer WHERE BUYER_ID = ? LIMIT 1");
    $buyer_query->bind_param("s", $buyer_id);
    $buyer_query->execute();
    $buyer_result = $buyer_query->get_result();
    
    if ($buyer_result->num_rows > 0) {
        $buyer_data = $buyer_result->fetch_assoc();
        $first_name = trim($buyer_data['BUYER_FIRSTNAME'] ?? '');
        $last_name = trim($buyer_data['BUYER_LASTNAME'] ?? '');
        
        // Build full name (first name + last name only)
        $full_name = trim($first_name . ' ' . $last_name);
        
        error_log("Fetched buyer full name: $full_name");
    }
    $buyer_query->close();
}

// For delivery orders, get remaining address details
if (!$is_pickup) {
    // full_name already fetched from database, but can be overridden if provided
    if (!empty($data['full_name'])) {
        $full_name = trim(strip_tags($data['full_name']));
    }
    
    $phone_number = trim(strip_tags($data['phone_number'] ?? ''));
    $region = trim(strip_tags($data['region'] ?? ''));
    $province = trim(strip_tags($data['province'] ?? ''));
    $city = trim(strip_tags($data['city'] ?? ''));
    $barangay = trim(strip_tags($data['barangay'] ?? ''));
    $postal_code = trim(strip_tags($data['postal_code'] ?? ''));
    $street_address = trim(strip_tags($data['street_address'] ?? ''));
    $address_label = trim(strip_tags($data['address_label'] ?? 'Home'));
}

// Validate payment method format
$valid_payment_methods = ['gcash-delivery', 'gcash-pickup', 'cash-delivery', 'cash-pickup'];
if (!in_array($payment_method, $valid_payment_methods)) {
    echo json_encode(['success' => false, 'message' => 'Invalid payment method: ' . $payment_method]);
    exit;
}

// Debug log
error_log('Processed order data:');
error_log('buyer_id: ' . $buyer_id);
error_log('full_name: ' . $full_name);
error_log('payment_method: ' . $payment_method);
error_log('is_pickup: ' . ($is_pickup ? 'yes' : 'no'));
error_log('order_items count: ' . count($order_items));

// Validate required fields
$required_fields = ['buyer_id' => $buyer_id, 'payment_method' => $payment_method];

// Only require address fields for delivery orders
if (!$is_pickup) {
    $required_fields = array_merge($required_fields, [
        'phone_number' => $phone_number,
        'region' => $region,
        'province' => $province,
        'city' => $city,
        'barangay' => $barangay,
        'postal_code' => $postal_code,
        'street_address' => $street_address
    ]);
}

$missing_fields = [];
foreach ($required_fields as $field => $value) {
    if (empty($value)) {
        $missing_fields[] = $field;
    }
}

// Always require full_name regardless of order type
if (empty($full_name)) {
    $missing_fields[] = 'full_name';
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
        $create_cart = $conn->prepare("INSERT INTO cart (buyer_id, cart_status, cart_created_at) VALUES (?, 'Active', NOW())");
        $create_cart->bind_param("s", $buyer_id);
        $create_cart->execute();
        $cart_id = $conn->insert_id;
        $create_cart->close();
    }
    $cart_id_query->close();
    
    error_log("Using cart_id: $cart_id");

    // For pickup orders, fetch seller's address from the first item
    if ($is_pickup && !empty($order_items)) {
        $first_product_id = isset($order_items[0]['shoe_id']) ? (int)$order_items[0]['shoe_id'] : (int)($order_items[0]['product_id'] ?? 0);
        
        if ($first_product_id > 0) {
            $seller_query = $conn->prepare("
                SELECT 
                    s.seller_username,
                    s.seller_firstname,
                    s.seller_lastname,
                    s.seller_address,
                    s.seller_contactnumber
                FROM items i
                INNER JOIN seller s ON i.seller_id = s.seller_id
                WHERE i.shoe_id = ?
                LIMIT 1
            ");
            $seller_query->bind_param("i", $first_product_id);
            $seller_query->execute();
            $seller_result = $seller_query->get_result();
            
            if ($seller_result->num_rows > 0) {
                $seller_data = $seller_result->fetch_assoc();
                
                // Build seller name
                $seller_name = '';
<<<<<<< HEAD
                if (!empty($seller_data['seller_username'])) {
                    $seller_name = $seller_data['seller_firstname'];
=======
                // if (!empty($seller_data['seller_firstname'])) {
                //     $seller_name = $seller_data['seller_firstname'.'seller_lastname'];
                if (!empty($seller_data['seller_firstname']) || !empty($seller_data['seller_lastname'])) {
                    $seller_name = trim(($seller_data['seller_firstname'] ?? '') . ' ' . ($seller_data['seller_lastname'] ?? ''));

>>>>>>> b92f0a1238949d4e1bba9d259c3fc83330c30d71
                } else {
                    $first = trim($seller_data['seller_firstname'] ?? '');
                    $last = trim($seller_data['seller_lastname'] ?? '');
                    $seller_name = trim("$first $last");
                }
                
                // Build pickup location string
                $pickup_location = $seller_data['seller_address'] ?? 'Address not available';
                if (!empty($seller_name)) {
                    $pickup_location = $seller_name . " - " . $pickup_location;
                }
                if (!empty($seller_data['seller_contactnumber'])) {
                    $pickup_location .= " (Contact: " . $seller_data['seller_contactnumber'] . ")";
                }
                
                error_log("Pickup location set: $pickup_location");
            }
            $seller_query->close();
        }
    }

    // Insert into checkout table - now full_name is always included
    if ($is_pickup) {
        // For pickup orders - include full_name and pickup location
        $stmt_checkout = $conn->prepare("INSERT INTO checkout (
            cart_id, buyer_id, full_name, pickup_location, payment_method, subtotal, total, status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')");
        
        $stmt_checkout->bind_param("issssdd",
            $cart_id, $buyer_id, $full_name, $pickup_location, $payment_method, $subtotal, $total
        );
    } else {
        // For delivery orders - full address details including full_name
        $stmt_checkout = $conn->prepare("INSERT INTO checkout (
            cart_id, buyer_id, full_name, phone_number, region, province, city, barangay, 
            postal_code, street_address, address_label, payment_method, subtotal, total, status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending')");
        
        $stmt_checkout->bind_param("isssssssssssdd",
            $cart_id, $buyer_id, $full_name, $phone_number, $region, $province, $city, $barangay,
            $postal_code, $street_address, $address_label, $payment_method, $subtotal, $total
        );
    }

    if ($stmt_checkout === false) {
        throw new Exception('Prepare statement failed for checkout: ' . $conn->error);
    }

    if (!$stmt_checkout->execute()) {
        $error_msg = 'Execute statement failed for checkout: ' . $stmt_checkout->error;
        error_log('CHECKOUT INSERT ERROR: ' . $error_msg);
        throw new Exception($error_msg);
    }

    $checkout_id = $conn->insert_id;
    $stmt_checkout->close();
    
    error_log("Created checkout with ID: $checkout_id (type: " . ($is_pickup ? 'pickup' : 'delivery') . ", buyer: $full_name)");

    // Insert each item into checkout_items table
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
        
        $raw_selected_color = '';
        $is_custom_color = 0;
        $custom_color_details = trim(strip_tags($item['custom_color_details'] ?? ''));
        $general_customization = trim(strip_tags($item['general_customization'] ?? ''));
        
        // Fetch color from database if cart_item_id exists
        if (isset($item['cart_item_id']) && $item['cart_item_id'] > 0) {
            $color_query = $conn->prepare("SELECT selected_color, is_custom_color, custom_color_details, general_customization FROM cart_items WHERE cart_item_id = ?");
            $color_query->bind_param("i", $item['cart_item_id']);
            $color_query->execute();
            $color_result = $color_query->get_result();
            
            if ($color_row = $color_result->fetch_assoc()) {
                $raw_selected_color = $color_row['selected_color'] ?? '';
                $is_custom_color = intval($color_row['is_custom_color'] ?? 0);
                
                if (empty($custom_color_details)) {
                    $custom_color_details = trim(strip_tags($color_row['custom_color_details'] ?? ''));
                }
                if (empty($general_customization)) {
                    $general_customization = trim(strip_tags($color_row['general_customization'] ?? ''));
                }
                
                error_log("FETCHED from DB - cart_item_id: {$item['cart_item_id']}, selected_color: '$raw_selected_color', is_custom_color: $is_custom_color");
            } else {
                $raw_selected_color = trim(strip_tags($item['selected_color'] ?? ''));
                $is_custom_color = intval($item['is_custom_color'] ?? 0);
            }
            $color_query->close();
        } else {
            $raw_selected_color = trim(strip_tags($item['selected_color'] ?? ''));
            $is_custom_color = intval($item['is_custom_color'] ?? 0);
        }
        
        // Process color
        if (empty($raw_selected_color) || $raw_selected_color === '0') {
            $selected_color = $is_custom_color ? 'Custom Color' : 'Unknown Color';
        } else {
            $selected_color = processColor($raw_selected_color, $is_custom_color);
        }
        
        $item_subtotal = (float)($item['item_subtotal'] ?? ($product_price * $quantity));
        
        error_log("=== Processing item $index ===");
        error_log("  Product: $product_name (ID: $product_id)");
        error_log("  Final color: '$selected_color'");
        error_log("  Size: $selected_size, Qty: $quantity");
        
        // Validate essential item data
        if (empty($product_name) || $product_id <= 0 || $quantity <= 0) {
            error_log("SKIPPING invalid item $index");
            continue;
        }
        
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
        error_log("SUCCESS: Inserted item $index");
    }
    
    $stmt_items->close();
    
    if ($processed_items === 0) {
        throw new Exception('No valid items were processed');
    }
    
    error_log("Processed $processed_items items successfully");

    // Update cart items status to 'Ordered'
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

    // Update cart totals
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
        'message' => $is_pickup ? 'Pickup order placed successfully!' : 'Delivery order placed successfully!', 
        'checkout_id' => $checkout_id,
        'items_processed' => $processed_items,
        'order_type' => $is_pickup ? 'pickup' : 'delivery',
        'buyer_name' => $full_name
    ];
    
    error_log("Order completed successfully. Checkout ID: $checkout_id, Type: " . ($is_pickup ? 'pickup' : 'delivery') . ", Buyer: $full_name");

} catch (Exception $e) {
    $conn->rollback();
    error_log('Order placement failed: ' . $e->getMessage());
    $response = [
        'success' => false, 
        'message' => 'Order placement failed: ' . $e->getMessage()
    ];
}

$conn->close();
echo json_encode($response);
exit;
?>