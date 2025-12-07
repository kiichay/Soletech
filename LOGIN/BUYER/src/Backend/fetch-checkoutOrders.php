<?php
// connected ni buyer-checkout.php 
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');
session_start();

function getCurrentUser()
{
    if (isset($_SESSION['buyer_id'])) return $_SESSION['buyer_id'];
    if (isset($_SESSION['login'])) return $_SESSION['login'];
    if (isset($_SESSION['user_id'])) return $_SESSION['user_id'];
    if (isset($_SESSION['username'])) return $_SESSION['username'];
    return null;
}

function getFirstProductImage($imageJson)
{
    if (empty($imageJson)) return './images/placeholder.jpg';
    $images = json_decode($imageJson, true);
    if (is_array($images) && !empty($images)) {
        $firstImage = $images[0];
        if (strpos($firstImage, 'uploads/') === 0) return '../../SellerCodes/' . $firstImage;
        return '../../SellerCodes/uploads/items/' . basename($firstImage);
    }
    return './images/placeholder.jpg';
}

$buyer_id = $_SESSION['user_id'] ?? null;

if (!$buyer_id) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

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

$status = strtolower($_GET['status'] ?? 'pending');

$valid_statuses = ['pending', 'toreceive', 'completed', 'cancelled'];
if (!in_array($status, $valid_statuses)) {
    $status = 'pending';
}

try {
    // Query based on status
    if ($status === 'toreceive') {
        // Get both "Completed" and "To Receive" status
        $stmt = $conn->prepare("
            SELECT c.*, 
                   d.shipping_fee, 
                   pt.amount, 
                   pt.status AS payment_status
            FROM checkout c 
            LEFT JOIN deliveries d ON d.checkout_id = c.checkout_id
            LEFT JOIN payment_transactions pt ON pt.order_id = c.checkout_id
            WHERE c.buyer_id = ? AND (c.status = 'Completed' OR c.status = 'To Receive')
            ORDER BY c.created_at DESC
        ");
        $stmt->bind_param("s", $buyer_id);
    } else if ($status === 'completed') {
        // Get only "Completed-order" status
        $stmt = $conn->prepare("
            SELECT c.*, 
                   d.shipping_fee, 
                   pt.amount, 
                   pt.status AS payment_status
            FROM checkout c 
            LEFT JOIN deliveries d ON d.checkout_id = c.checkout_id
            LEFT JOIN payment_transactions pt ON pt.order_id = c.checkout_id
            WHERE c.buyer_id = ? AND c.status = 'Completed-order'
            ORDER BY c.created_at DESC
        ");
        $stmt->bind_param("s", $buyer_id);
    } else if ($status === 'cancelled') {
        // Get "Cancelled" and "Cancelled-Order" status
        $stmt = $conn->prepare("
            SELECT c.*, 
                   d.shipping_fee, 
                   pt.amount, 
                   pt.status AS payment_status 
            FROM checkout c 
            LEFT JOIN deliveries d ON d.checkout_id = c.checkout_id
            LEFT JOIN payment_transactions pt ON pt.order_id = c.checkout_id
            WHERE c.buyer_id = ? AND (c.status = 'Cancelled' OR c.status = 'Cancelled-Order')
            ORDER BY c.created_at DESC
        ");
        $stmt->bind_param("s", $buyer_id);
    } else {
        // Pending status
        $db_status = 'Pending';

        $stmt = $conn->prepare("
            SELECT c.*, 
                   d.shipping_fee, 
                   pt.amount, 
                   pt.status AS payment_status
            FROM checkout c 
            LEFT JOIN deliveries d ON d.checkout_id = c.checkout_id
            LEFT JOIN payment_transactions pt ON pt.order_id = c.checkout_id
            WHERE c.buyer_id = ? AND c.status = ?
            ORDER BY c.created_at DESC
        ");
        $stmt->bind_param("ss", $buyer_id, $db_status);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $orders = [];

    while ($checkout = $result->fetch_assoc()) {
        $checkout_id = $checkout['checkout_id'];
        $shipping_fee = floatval($checkout['shipping_fee'] ?? 0);
        $amount_paid = 0;

        // ✅ FIX: Only get amount if payment exists and is PAID
        if (!empty($checkout['amount']) && $checkout['payment_status'] === 'PAID') {
            $amount_paid = floatval($checkout['amount']);
        }

        // Get checkout items
        $items_stmt = $conn->prepare("
            SELECT ci.*, p.shoe_image, p.shoe_name
            FROM checkout_items ci
            LEFT JOIN items p ON ci.product_id = p.shoe_id
            WHERE ci.checkout_id = ? 
        ");
        $items_stmt->bind_param("i", $checkout_id);
        $items_stmt->execute();
        $items_result = $items_stmt->get_result();

        $items = [];
        $total_customization_fee = 0;

        while ($item = $items_result->fetch_assoc()) {
            $image = null;
            if (!empty($item['shoe_image'])) {
                $image = getFirstProductImage($item['shoe_image']);
            }

            $product_name = !empty($item['product_name']) ? $item['product_name'] : $item['shoe_name'];

            $customization_fee = floatval($item['customization_fee'] ?? 0);
            $total_customization_fee += $customization_fee;

            $items[] = [
                'product_id' => $item['product_id'],
                'product_name' => $product_name,
                'product_price' => floatval($item['product_price']),
                'quantity' => intval($item['quantity']),
                'selected_size' => $item['selected_size'],
                'selected_color' => $item['selected_color'],
                'is_custom_color' => (bool)$item['is_custom_color'],
                'custom_color_details' => $item['custom_color_details'],
                'general_customization' => $item['general_customization'],
                'customization_fee' => $customization_fee,
                'item_subtotal' => floatval($item['item_subtotal']),
                'image' => $image ?? 'assets/images/placeholder-image.jpg'
            ];
        }
        $items_stmt->close();

        // Handle payMethod_date
        $payMethod_date = $checkout['payMethod_date'];

        if (empty($payMethod_date) && in_array(strtolower($checkout['status']), ['pending', 'to receive', 'completed'])) {
            $allowedMethods = ['gcash-delivery', 'gcash-pickup', 'cash-delivery', 'cash-pickup'];
            $paymentMethod = isset($checkout['payment_method']) ? strtolower($checkout['payment_method']) : '';

            if (in_array($paymentMethod, $allowedMethods, true)) {
                try {
                    $orderDate = new DateTime($checkout['created_at']);
                    $orderDate->add(new DateInterval('P7D'));
                    $payMethod_date = $orderDate->format('Y-m-d');

                    $update_stmt = $conn->prepare("UPDATE checkout SET payMethod_date = ? WHERE checkout_id = ?");
                    $update_stmt->bind_param("si", $payMethod_date, $checkout_id);
                    $update_stmt->execute();
                    $update_stmt->close();
                } catch (Exception $e) {
                    $payMethod_date = null;
                }
            }
        }

        // ✅ FIX: Calculate remaining amount (total - amount_paid)
        $checkout_total = floatval($checkout['total']);
        $remaining_amount = $checkout_total - $amount_paid;

        // Ensure remaining amount doesn't go negative
        if ($remaining_amount < 0) {
            $remaining_amount = 0;
        }

        // Frontend status mapping
        $frontend_status = $checkout['status'];
        if ($checkout['status'] === 'Completed-order') {
            $frontend_status = 'Completed';
        }

        $orders[$checkout_id] = [
            'checkout_id' => $checkout_id,
            'buyer_id' => $checkout['buyer_id'],
            'cart_id' => $checkout['cart_id'],
            'full_name' => $checkout['full_name'],
            'phone_number' => $checkout['phone_number'],
            'region' => $checkout['region'],
            'province' => $checkout['province'],
            'city' => $checkout['city'],
            'barangay' => $checkout['barangay'],
            'street_address' => $checkout['street_address'],
            'pickup_location' => $checkout['pickup_location'],
            'payment_method' => $checkout['payment_method'],
            'payment_status' => $checkout['payment_status'] ?? 'PENDING',
            'subtotal' => floatval($checkout['subtotal']),
            'total' => $checkout_total,
            'customization_fee' => $total_customization_fee,
            'shipping_fee' => $shipping_fee,
            'amount_paid' => $amount_paid,
            'remaining_amount' => $remaining_amount, // ✅ NEW: Amount still owed
            'status' => $frontend_status,
            'has_feedback' => isset($checkout['has_feedback']) ? (int)$checkout['has_feedback'] : 0,
            'created_at' => $checkout['created_at'],
            'updated_at' => $checkout['updated_at'],
            'payMethod_date' => $payMethod_date,
            'decline_reason' => $checkout['decline_reason'] ?? null,
            'cancel_reason' => $checkout['cancel_reason'] ?? null,
            'receipt_image' => $checkout['receipt_image'] ?? null,
            'items' => $items
        ];
    }

    $stmt->close();

    echo json_encode([
        'success' => true,
        'orders' => $orders,
        'debug' => [
            'requested_status' => $status,
            'buyer_id' => $buyer_id,
            'order_count' => count($orders)
        ]
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching orders: ' . $e->getMessage()
    ]);
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
