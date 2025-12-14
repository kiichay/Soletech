<?php
// checkout-process.php
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/API/log_activity.php';

// Database connection
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_error) throw new Exception('DB connection failed: ' . $conn->connect_error);
    $conn->set_charset("utf8mb4");
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    exit;
}

// Only POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

// Read input
$input = file_get_contents('php://input');
$data = json_decode($input, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode(['success' => false, 'message' => 'Invalid JSON: ' . json_last_error_msg()]);
    exit;
}
if (!isset($data['action']) || $data['action'] !== 'place_order') {
    echo json_encode(['success' => false, 'message' => 'Invalid action.']);
    exit;
}

// Helper for color
function processColor($color, $isCustomColor)
{
    if ($isCustomColor) return 'Custom Color';
    if (empty($color) || strtolower(trim($color)) === 'custom') return 'Custom Color';
    return $color;
}

// Sanitize inputs
$buyer_id = intval($data['buyer_id'] ?? 0);
$payment_method = trim($data['payment_method'] ?? '');
$subtotal = round((float)($data['subtotal'] ?? 0));
$total = round((float)($data['total'] ?? 0));
$order_items = $data['order_items'] ?? [];
$applied_coupon = $data['applied_coupon'] ?? null;

// Determine pickup
$is_pickup = strpos($payment_method, 'pickup') !== false;

// Initialize address variables
$full_name = $phone_number = $region = $province = $city = $barangay = $street_address = '';
$pickup_location = null;

// Fetch buyer full name
$buyer_username = 'Unknown';
if ($buyer_id) {
    $buyer_query = $conn->prepare("SELECT BUYER_FIRSTNAME, BUYER_LASTNAME, buyer_username FROM buyer WHERE BUYER_ID = ? LIMIT 1");
    $buyer_query->bind_param("i", $buyer_id);
    $buyer_query->execute();
    $res = $buyer_query->get_result();
    if ($row = $res->fetch_assoc()) {
        $full_name = trim(($row['BUYER_FIRSTNAME'] ?? '') . ' ' . ($row['BUYER_LASTNAME'] ?? ''));
        $buyer_username = $row['buyer_username'] ?? 'Unknown';
    }
    $buyer_query->close();
}

// Delivery info override
if (!$is_pickup) {
    $full_name = trim($data['full_name'] ?? $full_name);
    $phone_number = trim($data['phone_number'] ?? '');
    $region = trim($data['region'] ?? '');
    $province = trim($data['province'] ?? '');
    $city = trim($data['city'] ?? '');
    $barangay = trim($data['barangay'] ?? '');
    $street_address = trim($data['street_address'] ?? '');
}

// Validate required
$required_fields = ['buyer_id' => $buyer_id, 'payment_method' => $payment_method];
if (!$is_pickup) {
    $required_fields += ['phone_number' => $phone_number, 'region' => $region, 'province' => $province, 'city' => $city, 'barangay' => $barangay, 'street_address' => $street_address];
}
if (empty($full_name)) $required_fields['full_name'] = $full_name;
$missing = [];
foreach ($required_fields as $f => $v) if (empty($v)) $missing[] = $f;
if (!empty($missing) || !is_array($order_items) || count($order_items) === 0) {
    $msg = 'Missing fields: ' . implode(', ', $missing);
    if (count($order_items) === 0) $msg .= '. No order items.';
    
    logActivity(
        $buyer_id,
        'buyer',
        $buyer_username,
        'Checkout Order Failed',
        'Missing required fields: ' . $msg,
        'Checkout Process',
        'error'
    );
    
    echo json_encode(['success' => false, 'message' => $msg]);
    exit;
}

// Start transaction
$conn->begin_transaction();
try {
    // Get or create cart_id
    $cart_id_query = $conn->prepare("SELECT cart_id FROM cart WHERE buyer_id=? AND cart_status='Active' LIMIT 1");
    $cart_id_query->bind_param("i", $buyer_id);
    $cart_id_query->execute();
    $res = $cart_id_query->get_result();
    if ($row = $res->fetch_assoc()) $cart_id = $row['cart_id'];
    else {
        $ins = $conn->prepare("INSERT INTO cart(buyer_id,cart_status,cart_created_at) VALUES(?, 'Active', NOW())");
        $ins->bind_param("i", $buyer_id);
        $ins->execute();
        $cart_id = $conn->insert_id;
        $ins->close();
    }
    $cart_id_query->close();

    // Handle pickup location
    if ($is_pickup && !empty($order_items)) {
        $first_product_id = isset($order_items[0]['shoe_id']) ? (int)$order_items[0]['shoe_id'] : (int)($order_items[0]['product_id'] ?? 0);
        if ($first_product_id > 0) {
            $sq = $conn->prepare("SELECT s.seller_firstname, s.seller_lastname, s.seller_address, s.seller_contactnumber FROM items i INNER JOIN seller s ON i.seller_id=s.seller_id WHERE i.shoe_id=? LIMIT 1");
            $sq->bind_param("i", $first_product_id);
            $sq->execute();
            $sr = $sq->get_result();
            if ($sd = $sr->fetch_assoc()) {
                $seller_name = trim(($sd['seller_firstname'] ?? '') . ' ' . ($sd['seller_lastname'] ?? ''));
                $pickup_location = $seller_name . ' - ' . ($sd['seller_address'] ?? 'No address') . (!empty($sd['seller_contactnumber']) ? ' (' . $sd['seller_contactnumber'] . ')' : '');
            }
            $sq->close();
        }
    }

    // Insert checkout
    if ($is_pickup) {
        $stmt_checkout = $conn->prepare("INSERT INTO checkout(cart_id,buyer_id,full_name,pickup_location,payment_method,subtotal,total,status) VALUES(?,?,?,?,?,?,?,'Pending')");
        $stmt_checkout->bind_param("iisssdd", $cart_id, $buyer_id, $full_name, $pickup_location, $payment_method, $subtotal, $total);
    } else {
        $stmt_checkout = $conn->prepare("INSERT INTO checkout(cart_id,buyer_id,full_name,phone_number,region,province,city,barangay,street_address,payment_method,subtotal,total,status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,'Pending')");
        $stmt_checkout->bind_param("iissssssssdd", $cart_id, $buyer_id, $full_name, $phone_number, $region, $province, $city, $barangay, $street_address, $payment_method, $subtotal, $total);
    }
    if (!$stmt_checkout->execute()) throw new Exception('Checkout insert failed: ' . $stmt_checkout->error);
    $checkout_id = $conn->insert_id;
    $stmt_checkout->close();

    // Calculate total after coupon per item
    $total_after_coupon = $total;
    $total_items_price = 0;
    foreach ($order_items as $item) {
        $total_items_price += floatval($item['item_subtotal'] ?? 0);
    }
    // proportionally distribute coupon discount
    $coupon_amount = floatval($applied_coupon['discount_amount'] ?? 0);

    $stmt_items = $conn->prepare("INSERT INTO checkout_items(checkout_id,product_id,product_name,quantity,product_price,selected_size,selected_color,is_custom_color,custom_color_details,general_customization,item_subtotal) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
    foreach ($order_items as $item) {
        $product_id = isset($item['shoe_id']) ? (int)$item['shoe_id'] : (int)($item['product_id'] ?? 0);
        $product_name = trim($item['product_name'] ?? '');
        $quantity = intval($item['quantity'] ?? 1);
        $product_price = round(floatval($item['product_price'] ?? 0));
        $selected_size = trim($item['selected_size'] ?? '');
        $selected_color = processColor(trim($item['selected_color'] ?? ''), intval($item['is_custom_color'] ?? 0));
        $is_custom_color = intval($item['is_custom_color'] ?? 0);
        $custom_color_details = trim($item['custom_color_details'] ?? '');
        $general_customization = trim($item['general_customization'] ?? '');
        $item_subtotal = round(floatval($item['item_subtotal'] ?? 0));

        // Apply coupon proportionally
        if ($coupon_amount > 0 && $total_items_price > 0) {
            $proportion = $item_subtotal / $total_items_price;
            $item_subtotal = $item_subtotal - round($coupon_amount * $proportion, 2);
        }

        $stmt_items->bind_param("iisdssiissd", $checkout_id, $product_id, $product_name, $quantity, $product_price, $selected_size, $selected_color, $is_custom_color, $custom_color_details, $general_customization, $item_subtotal);
        if (!$stmt_items->execute()) throw new Exception("Failed checkout_items insert: " . $stmt_items->error);
    }
    $stmt_items->close();


//  Mark cart items as 'Ordered' if order came from cart
$cart_item_ids = [];
foreach ($order_items as $item) {
    if (isset($item['cart_item_id']) && ! empty($item['cart_item_id'])) {
        $cid = $item['cart_item_id'];
        // Skip 'Buy Now' temporary IDs
        if (! is_numeric($cid) || strpos(strval($cid), 'buynow_') !== false) {
            continue;
        }
        $cart_item_ids[] = intval($cid);
    }
}

// Update cart items status to 'Ordered'
if (!empty($cart_item_ids)) {
    $placeholders = implode(',', array_fill(0, count($cart_item_ids), '?'));
    
    $update_cart_items = $conn->prepare("
        UPDATE cart_items 
        SET item_status = 'Ordered', 
            updated_at = CURRENT_TIMESTAMP 
        WHERE cart_item_id IN ($placeholders) 
        AND cart_id = ?
    ");
    
    // Bind parameters
    $types = str_repeat('i', count($cart_item_ids)) . 'i';
    $params = array_merge($cart_item_ids, [$cart_id]);
    
    // Create parameter references for bind_param
    $bind_params = [$types];
    foreach ($params as $key => $value) {
        $bind_params[] = &$params[$key];
    }
    
    call_user_func_array([$update_cart_items, 'bind_param'], $bind_params);
    $update_cart_items->execute();
    $updated_count = $update_cart_items->affected_rows;
    $update_cart_items->close();
    
    error_log(" Marked $updated_count cart items as 'Ordered'");
    
    // Update cart totals (only count Active items)
    $update_cart_totals = $conn->prepare("
        UPDATE cart 
        SET total_items = (
            SELECT COUNT(*) 
            FROM cart_items 
            WHERE cart_id = ? AND item_status = 'Active'
        ),
        total_amount = (
            SELECT COALESCE(SUM(product_price * quantity), 0) 
            FROM cart_items 
            WHERE cart_id = ?  AND item_status = 'Active'
        ),
        cart_updated_at = CURRENT_TIMESTAMP 
        WHERE cart_id = ?
    ");
    
    $update_cart_totals->bind_param('iii', $cart_id, $cart_id, $cart_id);
    $update_cart_totals->execute();
    $update_cart_totals->close();
    
    error_log(" Updated cart totals for cart_id: $cart_id");
}

    $conn->commit();
    
    // Log successful order creation
    $itemCount = count($order_items);
    logActivity(
        $buyer_id,
        'buyer',
        $buyer_username,
        'Checkout Order',
        'Order placed successfully - Checkout ID: ' . $checkout_id . ', Items: ' . $itemCount . ', Total: ₱' . $total . ', Method: ' . $payment_method,
        'Checkout Process',
        'success'
    );
    
    echo json_encode(['success' => true, 'message' => 'Order placed successfully', 'checkout_id' => $checkout_id]);
} catch (Exception $e) {
    $conn->rollback();
    
    // Log failed order creation
    logActivity(
        $buyer_id,
        'buyer',
        $buyer_username,
        'Checkout Order Failed',
        'Order placement failed: ' . $e->getMessage() . ', Total: ₱' . $total . ', Method: ' . $payment_method,
        'Checkout Process',
        'error'
    );
    
    echo json_encode(['success' => false, 'message' => 'Order failed: ' . $e->getMessage()]);
}
$conn->close();
exit;
