<?php
ini_set('display_errors', 0);
error_reporting(0);
header('Content-Type: application/json; charset=utf-8');
session_start();

function getCurrentUser() {
    if (isset($_SESSION['buyer_id'])) return $_SESSION['buyer_id'];
    if (isset($_SESSION['login'])) return $_SESSION['login'];
    if (isset($_SESSION['user_id'])) return $_SESSION['user_id'];
    if (isset($_SESSION['username'])) return $_SESSION['username'];
    return null;
}

function getFirstProductImage($imageJson) {
    if (empty($imageJson)) return './images/placeholder.jpg';
    $images = json_decode($imageJson, true);
    if (is_array($images) && !empty($images)) {
        $firstImage = $images[0];
        if (strpos($firstImage, 'uploads/') === 0) return '../../SellerCodes/' . $firstImage;
        return '../../SellerCodes/uploads/items/' . basename($firstImage);
    }
    return './images/placeholder.jpg';
}

try {
    $conn = new mysqli("localhost", "root", "1234", "capstone");
    if ($conn->connect_error) throw new Exception('Database connection failed');
    $conn->set_charset("utf8mb4");

    $buyer_id = getCurrentUser();
    if (!$buyer_id) {
        echo json_encode([
            'success' => false,
            'message' => 'User not logged in',
            'items' => [],
            'totals' => [ 'subtotal' => 0, 'total' => 0 ],
            'item_count' => 0,
            'total_quantity' => 0,
            'error' => 'no_session'
        ]);
        exit;
    }

    $cart_sql = "SELECT cart_id FROM cart WHERE buyer_id = ? AND cart_status = 'Active'";
    $cart_stmt = $conn->prepare($cart_sql);
    $cart_stmt->bind_param('s', $buyer_id);
    $cart_stmt->execute();
    $cart_result = $cart_stmt->get_result();
    if ($cart_result->num_rows === 0) {
        echo json_encode([
            'success' => true,
            'message' => 'Cart is empty',
            'items' => [],
            'totals' => [
                'subtotal' => 0,
                'total' => 0,
                'formatted_subtotal' => '₱0.00',
                'formatted_total' => '₱0.00'
            ],
            'item_count' => 0,
            'total_quantity' => 0,
            'buyer_id' => $buyer_id
        ]);
        exit;
    }
    $cart_row = $cart_result->fetch_assoc();
    $cart_id = $cart_row['cart_id'];
    $cart_stmt->close();

    $sql = "
        SELECT 
            ci.cart_item_id,
            ci.cart_id,
            ci.shoe_id,
            ci.product_name,
            ci.product_price,
            ci.selected_color,
            ci.is_custom_color,
            ci.custom_color_details,
            ci.general_customization,
            ci.selected_size,
            ci.quantity,
            ci.added_at,
            ci.item_status,
            i.shoe_name,
            i.shoe_image,
            i.shoe_stock,
            i.shoe_sale
        FROM cart_items ci
        INNER JOIN items i ON ci.shoe_id = i.shoe_id
        WHERE ci.cart_id = ? AND ci.item_status = 'Active'
        ORDER BY ci.added_at DESC
    ";
    $stmt = $conn->prepare($sql);
    if (!$stmt) throw new Exception('Prepare failed: ' . $conn->error);
    $stmt->bind_param('i', $cart_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $cart_items = [];
    $subtotal = 0;
    $total_quantity = 0;

    while ($row = $result->fetch_assoc()) {
        $cart_item_id = intval($row['cart_item_id']);
        $shoe_id = intval($row['shoe_id']);
        $quantity = intval($row['quantity']);
        $product_price = floatval($row['product_price']);
        $product_name = $row['product_name'] ?: $row['shoe_name'] ?: 'Unknown Product';
        $product_image = getFirstProductImage($row['shoe_image'] ?? '');
        $stock_available = intval($row['shoe_stock'] ?? 0);
        $selected_size = $row['selected_size'] ?? '';
        $selected_color = $row['selected_color'] ?? '';
        $is_custom_color = (bool)($row['is_custom_color'] ?? 0);
        $custom_color_details = $row['custom_color_details'] ?? '';
        $general_customization = $row['general_customization'] ?? '';
        
        // GET SALE DISCOUNT
        $sale_discount = floatval($row['shoe_sale'] ?? 0);

        // STEP 1: Apply sale discount first
        $price_after_sale = $product_price;
        if ($sale_discount > 0) {
            $price_after_sale = $product_price * (1 - $sale_discount / 100);
        }

        // STEP 2: Get wholesale tiers and apply bulk discount
        $tiers = [];
        $tierQuery = $conn->query("SELECT min_quantity, max_quantity, wholesale_discount FROM wholesale_tiers WHERE shoe_id=$shoe_id");
        while ($tierRow = $tierQuery->fetch_assoc()) $tiers[] = $tierRow;

        $wholesale_discount = 0;
        foreach ($tiers as $tier) {
            if ($quantity >= $tier['min_quantity'] && $quantity <= $tier['max_quantity']) {
                $wholesale_discount = $tier['wholesale_discount'];
                break;
            }
        }

        // Apply wholesale discount on top of sale price
        if ($wholesale_discount > 0) {
            $discounted_price = $price_after_sale * (1 - $wholesale_discount / 100);
        } else {
            $discounted_price = $price_after_sale;
        }

        $item_subtotal = $discounted_price * $quantity;

        // Handle color display
        if ($is_custom_color) {
            $color_display = 'Custom Color';
            $special_request = $custom_color_details;
            $final_selected_color = 'Custom Color';
            $final_is_custom = true;
        } else {
            $color_display = $selected_color;
            $special_request = $general_customization;
            $final_selected_color = $selected_color;
            $final_is_custom = false;
        }

        $subtotal += $item_subtotal;
        $total_quantity += $quantity;

        $cart_items[] = [
            'cart_item_id' => $cart_item_id,
            'cart_id' => intval($row['cart_id']),
            'shoe_id' => $shoe_id,
            'product_id' => $shoe_id,
            'product_name' => $product_name,
            'product_image' => $product_image,
            'product_price' => $product_price,
            'original_price' => $product_price,
            'price_after_sale' => $price_after_sale,
            'sale_discount' => $sale_discount,
            'discounted_price' => $discounted_price,
            'wholesale_discount' => $wholesale_discount,
            'stock_available' => $stock_available,
            'selected_size' => $selected_size,
            'selected_color' => $final_selected_color,
            'color_display' => $color_display,
            'is_custom_color' => $final_is_custom,
            'special_request' => $special_request,
            'custom_color_details' => $custom_color_details,
            'general_customization' => $general_customization,
            'quantity' => $quantity,
            'item_subtotal' => $item_subtotal,
            'formatted_price' => '₱' . number_format($product_price, 2),
            'formatted_discounted_price' => '₱' . number_format($discounted_price, 2),
            'formatted_subtotal' => '₱' . number_format($item_subtotal, 2),
            'added_at' => $row['added_at']
        ];
    }

    $total = $subtotal;
    $stmt->close();
    $conn->close();

    echo json_encode([
        'success' => true,
        'message' => count($cart_items) > 0 ? 'Cart loaded successfully' : 'Cart is empty',
        'items' => $cart_items,
        'totals' => [
            'subtotal' => round($subtotal, 2),
            'total' => round($subtotal, 2),
            'formatted_subtotal' => '₱' . number_format($subtotal, 2),
            'formatted_total' => '₱' . number_format($subtotal, 2)
        ],
        'item_count' => count($cart_items),
        'total_quantity' => $total_quantity
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load cart: ' . $e->getMessage(),
        'items' => [],
        'totals' => [ 'subtotal' => 0, 'total' => 0 ],
        'item_count' => 0,
        'error_details' => [
            'message' => $e->getMessage(),
            'buyer_id' => getCurrentUser(),
            'timestamp' => date('Y-m-d H:i:s')
        ]
    ]);
}
?>