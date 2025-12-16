<?php
session_start();
include '../../API/log_activity.php';

// If session expired and this is an AJAX request, return JSON instead of redirect
if (!isset($_SESSION['user_id'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        header('Content-Type: application/json');
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Session expired. Please log in again.']);
        exit;
    } else {
        header('Location: /LOGIN/login.php');
        exit;
    }
}

logActivity(
    $_SESSION['user_id'],
    'seller',
    $_SESSION['username'] ?? 'Unknown',
    'Page Access',
    'Accessed Delivery page',
    'Delivery Page',
    'success'
);

$seller_id = $_SESSION["user_id"];

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$servername = "localhost";
$username   = "root";
$password   = "1234";
$dbname     = "capstone";
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Profile image handling
$profile_image = $_SESSION['profile_image'] ?? 'images/profile.jpg';

if (strpos($profile_image, 'uploads/') === 0) {
    $profile_img_src = '../' . $profile_image;
} else {
    $profile_img_src = $profile_image;
}

$profile_img_src = htmlspecialchars($profile_img_src);

// ---- Status filter ----
$status = isset($_GET['delivery_status']) ? $_GET['delivery_status'] : 'Pending';
$validTransactions = ['gcash-delivery', 'cash-delivery'];
$validPickup = ['gcash-pickup', 'cash-pickup'];

// ---- Pagination Setup ----
$records_per_page = 15; //page size
$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($current_page - 1) * $records_per_page;

// --- START OF CORRECTED PICKUP PAYMENT LOGIC ---
$requested_method = $_GET['payment_method'] ?? null;

// $methods_to_check is the array of payment methods to query against.
// We only query one if it's specifically requested AND valid. Otherwise, we query ALL valid pickup methods.
if ($requested_method && in_array($requested_method, $validPickup)) {
    $methods_to_check = [$requested_method];
} else {
    $methods_to_check = $validPickup;
}
// --- END OF CORRECTED PICKUP PAYMENT LOGIC ---

$deliveries = null;
$pickUp = null;
$cancelledResults = null;

// NOTE:
// The core issue you reported (same delivery_id showing multiple rows/cards) is typically caused
// by the join to checkout_items returning multiple rows (one per item in a checkout). To ensure
// one row per delivery_id we aggregate the item rows using GROUP_CONCAT and SUM, and GROUP BY d.delivery_id.
// This way each delivery is returned once, with an items_summary string containing all ordered items.

// --- DELIVERY-LIKE TAB LOGIC (Pending, In Transit, Delivered) ---
if (in_array($status, ['Pending', 'In Transit', 'Delivered'])) {
    $placeholders = implode(',', array_fill(0, count($validTransactions), '?'));

    // Total records for pagination
    $count_sql = "SELECT COUNT(DISTINCT d.delivery_id) as total
                  FROM deliveries d
                  JOIN checkout c ON c.checkout_id = d.checkout_id
                  WHERE d.delivery_status = ?
                    AND d.seller_id = ?
                    AND c.payment_method IN ($placeholders)";
    $count_stmt = $conn->prepare($count_sql);
    $count_params = array_merge([$status, $seller_id], $validTransactions);
    $count_types = 'si' . str_repeat('s', count($validTransactions));
    $count_bind_names = [];
    $count_bind_names[] = $count_types;
    for ($i = 0; $i < count($count_params); $i++) {
        $count_bind_name = 'c' . $i;
        $$count_bind_name = $count_params[$i];
        $count_bind_names[] = &$$count_bind_name;
    }
    call_user_func_array([$count_stmt, 'bind_param'], $count_bind_names);
    $count_stmt->execute();
    $total_records = $count_stmt->get_result()->fetch_assoc()['total'];
    $total_pages = ceil($total_records / $records_per_page);
    $count_stmt->close();

    // ✅ UPDATED SQL: Added Pay Later coupon check and paylater_status
    $sql = "SELECT 
    d.delivery_id,
    -- Items summary
    GROUP_CONCAT(
        CONCAT(ci.product_name, ' (', ci.selected_size, ', ', ci.selected_color, ') x', ci.quantity)
        SEPARATOR ', '
    ) AS items_summary,
    SUM(ci.quantity) AS item_quantity,
    c.checkout_id,
    MAX(c.paymethod_date) AS delivery_date,
    MAX(c.payment_method) AS payment,
    MAX(c.full_name) AS buyer,
    MAX(c.total) AS original_total,
    MAX(c.subtotal) AS subtotal,
    MAX(d.delivery_status) AS delivery_status,
    MAX(d.shipping_fee) AS shipping_fee,
    MAX(d.driver_name) AS driver_name,
    COALESCE(MAX(pt.amount), 0) AS payment_amount,
    MAX(xi.status) AS paylater_status,
    -- Detect Pay Later amount (equals subtotal)
    COALESCE((
        SELECT MAX(c2.subtotal)
        FROM coupon_usage cu
        INNER JOIN coupons co ON cu.coupon_id = co.coupon_id
        INNER JOIN checkout c2 ON cu.order_id = c2.checkout_id
        WHERE cu.order_id = c.checkout_id 
        AND co.coupon_type = 'pay_later'
    ), 0) AS paylater_amount,
    -- FINAL TOTAL PRICE (Total + Shipping - Pay Later or Payment)
    ROUND(
        (COALESCE(MAX(c.total), 0) + COALESCE(MAX(d.shipping_fee), 0)) 
        -
        CASE 
            -- If Pay Later is fully paid
            WHEN MAX(xi.status) IN ('paid','paylater-paid','settled','completed','success')
            THEN COALESCE((
                SELECT MAX(c2.subtotal)
                FROM coupon_usage cu
                INNER JOIN coupons co ON cu.coupon_id = co.coupon_id
                INNER JOIN checkout c2 ON cu.order_id = c2.checkout_id
                WHERE cu.order_id = c.checkout_id 
                AND co.coupon_type = 'pay_later'
            ), 0)
            ELSE COALESCE(MAX(pt.amount), 0)
        END
    , 2) AS total_price
FROM deliveries d
JOIN checkout c ON c.checkout_id = d.checkout_id
JOIN checkout_items ci ON ci.checkout_id = c.checkout_id
LEFT JOIN payment_transactions pt ON pt.order_id = c.checkout_id
LEFT JOIN xendit_invoices xi ON xi.checkout_id = c.checkout_id
            WHERE d.delivery_status = ?
              AND d.seller_id = ?
              AND c.payment_method IN ($placeholders)
            GROUP BY d.delivery_id
            LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($sql);
    $params = array_merge([$status, $seller_id], $validTransactions, [$records_per_page, $offset]);
    $types = 'si' . str_repeat('s', count($validTransactions)) . 'ii';
    $bind_names = [];
    $bind_names[] = $types;
    for ($i = 0; $i < count($params); $i++) {
        $bind_name = 'b' . $i;
        $$bind_name = $params[$i];
        $bind_names[] = &$$bind_name;
    }
    call_user_func_array([$stmt, 'bind_param'], $bind_names);
    $stmt->execute();
    $deliveries = $stmt->get_result();
    $stmt->close();
}

// --- PICKUP TAB LOGIC (Pickup Pending, Picked Up) ---
if ($status === 'Pickup Pending' || $status === 'Picked Up') {
    $pickupStatus = ($status === 'Pickup Pending') ? 'Pickup Pending' : 'Picked Up';

    $placeholders = implode(',', array_fill(0, count($methods_to_check), '?'));

    // Total records pagination
    $count_sql = "SELECT COUNT(DISTINCT d.delivery_id) as total
                  FROM deliveries d
                  JOIN checkout c ON c.checkout_id = d.checkout_id
                  WHERE d.delivery_status = ?
                    AND d.seller_id = ?
                    AND c.payment_method IN ($placeholders)";
    $count_stmt = $conn->prepare($count_sql);
    $count_params = array_merge([$pickupStatus, $seller_id], $methods_to_check);
    $count_types = 'si' . str_repeat('s', count($methods_to_check));
    $count_bind_names = [];
    $count_bind_names[] = $count_types;
    for ($i = 0; $i < count($count_params); $i++) {
        $count_bind_name = 'cp' . $i;
        $$count_bind_name = $count_params[$i];
        $count_bind_names[] = &$$count_bind_name;
    }
    call_user_func_array([$count_stmt, 'bind_param'], $count_bind_names);
    $count_stmt->execute();
    $total_records = $count_stmt->get_result()->fetch_assoc()['total'];
    $total_pages = ceil($total_records / $records_per_page);
    $count_stmt->close();

    // ✅ UPDATED SQL: Added Pay Later support for pickup
    $sql = "SELECT 
                d.delivery_id,

                -- Items summary
                GROUP_CONCAT(
                    CONCAT(ci.product_name, ' (', ci.selected_size, ', ', ci.selected_color, ') x', ci.quantity)
                    SEPARATOR ', '
                ) AS items_summary,

                SUM(ci.quantity) AS item_quantity,

                c.checkout_id,
                MAX(c.paymethod_date) AS delivery_date,
                MAX(c.payment_method) AS payment,
                MAX(c.full_name) AS buyer,

                MAX(c.total) AS original_total,
                MAX(c.subtotal) AS subtotal,
                MAX(d.delivery_status) AS delivery_status,
                MAX(d.shipping_fee) AS shipping_fee,
                MAX(d.driver_name) AS driver_name,

                COALESCE(MAX(pt.amount), 0) AS payment_amount,
                MAX(xi.status) AS paylater_status,

                -- Detect Pay Later amount (equals subtotal)
                (
                    SELECT 
                        CASE WHEN COUNT(*) > 0 THEN MAX(c2.subtotal) ELSE 0 END
                    FROM coupon_usage cu
                    INNER JOIN coupons co ON cu.coupon_id = co.coupon_id
                    INNER JOIN checkout c2 ON cu.order_id = c2.checkout_id
                    WHERE cu.order_id = c.checkout_id 
                    AND co.coupon_type = 'pay_later'
                ) AS paylater_amount,

                -- FINAL TOTAL PRICE (Total + Shipping - Pay Later or Payment)
                ROUND(
                    (MAX(c.total)) 
                    -
                    CASE 
                        -- If Pay Later is fully paid
                        WHEN MAX(xi.status) IN ('paid','paylater-paid','settled','completed','success')
                        THEN (
                            SELECT MAX(c2.subtotal)
                            FROM coupon_usage cu
                            INNER JOIN coupons co ON cu.coupon_id = co.coupon_id
                            INNER JOIN checkout c2 ON cu.order_id = c2.checkout_id
                            WHERE cu.order_id = c.checkout_id 
                            AND co.coupon_type = 'pay_later'
                        )
                        ELSE COALESCE(MAX(pt.amount), 0)
                    END
                , 2) AS total_price

            FROM deliveries d
            JOIN checkout c ON c.checkout_id = d.checkout_id
            JOIN checkout_items ci ON ci.checkout_id = c.checkout_id
            LEFT JOIN payment_transactions pt ON pt.order_id = c.checkout_id
            LEFT JOIN xendit_invoices xi ON xi.checkout_id = c.checkout_id
            WHERE d.delivery_status = ?
              AND d.seller_id = ?
              AND c.payment_method IN ($placeholders)
            GROUP BY d.delivery_id
            LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($sql);
    $params = array_merge([$pickupStatus, $seller_id], $methods_to_check, [$records_per_page, $offset]);
    $types = 'si' . str_repeat('s', count($methods_to_check)) . 'ii';
    $bind_names = [];
    $bind_names[] = $types;
    for ($i = 0; $i < count($params); $i++) {
        $bind_name = 'bp' . $i;
        $$bind_name = $params[$i];
        $bind_names[] = &$$bind_name;
    }
    call_user_func_array([$stmt, 'bind_param'], $bind_names);
    $stmt->execute();
    $pickUp = $stmt->get_result();
    $stmt->close();
}

// --- CANCELLED TAB LOGIC (Cancelled Delivery or Pickup) ---
if ($status === 'Cancelled') {
    $allPayments = array_merge($validTransactions, $validPickup);
    $placeholders = implode(',', array_fill(0, count($allPayments), '?'));

    // Count total records
    $count_sql = "SELECT COUNT(DISTINCT d.delivery_id) as total
                  FROM deliveries d
                  JOIN checkout c ON c.checkout_id = d.checkout_id
                  WHERE d.delivery_status = 'Cancelled'
                    AND d.seller_id = ?
                    AND c.payment_method IN ($placeholders)";
    $count_stmt = $conn->prepare($count_sql);
    $count_params = array_merge([$seller_id], $allPayments);
    $count_types = 'i' . str_repeat('s', count($allPayments));
    $count_bind_names = [];
    $count_bind_names[] = $count_types;
    for ($i = 0; $i < count($count_params); $i++) {
        $count_bind_name = 'cc' . $i;
        $$count_bind_name = $count_params[$i];
        $count_bind_names[] = &$$count_bind_name;
    }
    call_user_func_array([$count_stmt, 'bind_param'], $count_bind_names);
    $count_stmt->execute();
    $total_records = $count_stmt->get_result()->fetch_assoc()['total'];
    $total_pages = ceil($total_records / $records_per_page);
    $count_stmt->close();

    // ✅ UPDATED SQL: Added Pay Later support for cancelled orders
    $sql = "SELECT 
                d.delivery_id,

                -- Items summary
                GROUP_CONCAT(
                    CONCAT(ci.product_name, ' (', ci.selected_size, ', ', ci.selected_color, ') x', ci.quantity)
                    SEPARATOR ', '
                ) AS items_summary,

                SUM(ci.quantity) AS item_quantity,

                c.checkout_id,
                MAX(c.paymethod_date) AS delivery_date,
                MAX(c.payment_method) AS payment,
                MAX(c.full_name) AS buyer,

                MAX(c.total) AS original_total,
                MAX(c.subtotal) AS subtotal,
                MAX(d.delivery_status) AS delivery_status,
                MAX(d.shipping_fee) AS shipping_fee,
                MAX(d.driver_name) AS driver_name,

                COALESCE(MAX(pt.amount), 0) AS payment_amount,
                MAX(xi.status) AS paylater_status,

                -- Detect Pay Later amount (equals subtotal)
                (
                    SELECT 
                        CASE WHEN COUNT(*) > 0 THEN MAX(c2.subtotal) ELSE 0 END
                    FROM coupon_usage cu
                    INNER JOIN coupons co ON cu.coupon_id = co.coupon_id
                    INNER JOIN checkout c2 ON cu.order_id = c2.checkout_id
                    WHERE cu.order_id = c.checkout_id 
                    AND co.coupon_type = 'pay_later'
                ) AS paylater_amount,

                -- FINAL TOTAL PRICE (Total + Shipping - Pay Later or Payment)
                ROUND(
                    (MAX(c.total) + MAX(d.shipping_fee)) 
                    -
                    CASE 
                        -- If Pay Later is fully paid
                        WHEN MAX(xi.status) IN ('paid','paylater-paid','settled','completed','success')
                        THEN (
                            SELECT MAX(c2.subtotal)
                            FROM coupon_usage cu
                            INNER JOIN coupons co ON cu.coupon_id = co.coupon_id
                            INNER JOIN checkout c2 ON cu.order_id = c2.checkout_id
                            WHERE cu.order_id = c.checkout_id 
                            AND co.coupon_type = 'pay_later'
                        )
                        ELSE COALESCE(MAX(pt.amount), 0)
                    END
                , 2) AS total_price

            FROM deliveries d
            JOIN checkout c ON c.checkout_id = d.checkout_id
            JOIN checkout_items ci ON ci.checkout_id = c.checkout_id
            LEFT JOIN payment_transactions pt ON pt.order_id = c.checkout_id
            LEFT JOIN xendit_invoices xi ON xi.checkout_id = c.checkout_id
            WHERE d.delivery_status = 'Cancelled'
              AND d.seller_id = ?
              AND c.payment_method IN ($placeholders)
            GROUP BY d.delivery_id
            LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($sql);
    $params = array_merge([$seller_id], $allPayments, [$records_per_page, $offset]);
    $types = 'i' . str_repeat('s', count($allPayments)) . 'ii';
    $bind_names = [];
    $bind_names[] = $types;
    for ($i = 0; $i < count($params); $i++) {
        $bind_name = 'bc' . $i;
        $$bind_name = $params[$i];
        $bind_names[] = &$$bind_name;
    }
    call_user_func_array([$stmt, 'bind_param'], $bind_names);
    $stmt->execute();
    $cancelledResults = $stmt->get_result();
    $stmt->close();
}
// ✅ UPDATE HANDLER
// ===== UPDATE HANDLER =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    if ($_POST['action'] === 'update_delivery') {
        // Parse and sanitize incoming values
        $delivery_id  = intval($_POST['delivery_id'] ?? 0);
        $new_status   = $_POST['new_status'] ?? '';
        $shipping_fee = (isset($_POST['shipping_fee']) && $_POST['shipping_fee'] !== '') ? floatval($_POST['shipping_fee']) : 0.0;
        $driverName   = isset($_POST['driverName']) ? trim($_POST['driverName']) : '';
        $checkout_id  = (isset($_POST['checkout_id']) && $_POST['checkout_id'] !== '') ? intval($_POST['checkout_id']) : null;

        if ($delivery_id <= 0 || $new_status === '') {
            echo json_encode(['success' => false, 'message' => 'Invalid input']);
            exit;
        }

        // Get payment method for the delivery (to decide if pickup)
        $method_sql = "SELECT c.payment_method FROM checkout c JOIN deliveries d ON c.checkout_id = d.checkout_id WHERE d.delivery_id = ?";
        if (!$method_stmt = $conn->prepare($method_sql)) {
            echo json_encode(['success' => false, 'message' => 'Prepare failed (method): ' . $conn->error]);
            exit;
        }
        $method_stmt->bind_param("i", $delivery_id);
        $method_stmt->execute();
        $method_result = $method_stmt->get_result()->fetch_assoc();
        $payment_method = $method_result['payment_method'] ?? '';
        $method_stmt->close();

        // If pickup payment, enforce no shipping fee / driver
        if (in_array($payment_method, $validPickup)) {
            $shipping_fee = 0.0;
            $driverName = ''; // store empty string to avoid null-binding issues
        }

        // HANDLE RETRIEVE ACTION BEFORE ANY STATUS UPDATE
        if ($new_status === 'retrieve') {

            // --- RESTORE STOCK ---
            $get_items = $conn->prepare("
                SELECT ci.product_id, ci.quantity
                FROM checkout_items ci
                JOIN items i ON ci.product_id = i.shoe_id
                WHERE ci.checkout_id = ? AND i.seller_id = ?
            ");
            $get_items->bind_param("ii", $checkout_id, $seller_id);
            $get_items->execute();
            $items = $get_items->get_result();
            $get_items->close();

            while ($row = $items->fetch_assoc()) {
                $product_id = (int)$row['product_id'];
                $quantity   = (int)$row['quantity'];

                $restore = $conn->prepare("UPDATE items SET shoe_stock = shoe_stock + ? WHERE shoe_id = ?");
                $restore->bind_param("ii", $quantity, $product_id);
                $restore->execute();
                $restore->close();

                // Insert stock movement log for each item
                $stmt = $conn->prepare("
                    INSERT INTO stock_in_out (shoe_id, seller_id, movement_type, restock_quantity, created_at) 
                    VALUES (?, ?, 'IN', ?, NOW())
                ");
                $stmt->bind_param("iii", $product_id, $seller_id, $quantity);
                $stmt->execute();
                $stmt->close();

                // Deduct sold and stock out quantity
                $delete_out = $conn->prepare("
                    DELETE FROM stock_in_out 
                    WHERE shoe_id = ? 
                    AND seller_id = ? 
                    AND movement_type = 'OUT' 
                    AND restock_quantity = ?
                    ORDER BY created_at DESC 
                    LIMIT 1
                ");
                $delete_out->bind_param("iii", $product_id, $seller_id, $quantity);
                $delete_out->execute();
                $delete_out->close();
            }

            // --- MARK RETRIEVED ---
            $mark = $conn->prepare("UPDATE deliveries SET retrieved = 1 WHERE delivery_id = ?");
            $mark->bind_param("i", $delivery_id);
            $mark->execute();
            $mark->close();

            logActivity(
                $seller_id,
                'seller',
                $_SESSION['username'] ?? 'Unknown',
                'Delivery Retrieved',
                'Delivery #' . $delivery_id . ' marked as retrieved and stock restored.',
                'Delivery Page',
                'success'
            );

            echo json_encode([
                'success' => true,
                'message' => 'Items retrieved successfully.'
            ]);
            exit;
        }

        $update_sql = "UPDATE deliveries SET delivery_status = ?, shipping_fee = ?, driver_name = ? WHERE delivery_id = ?";
        if (!$update_stmt = $conn->prepare($update_sql)) {
            echo json_encode(['success' => false, 'message' => 'Prepare failed (update): ' . $conn->error]);
            exit;
        }

        // bind params to local variables (bind_param requires variables passed by reference)
        $ns = $new_status;
        $sf = (float)$shipping_fee;
        $dn = $driverName;
        $did = $delivery_id;

        if (!$update_stmt->bind_param("sdsi", $ns, $sf, $dn, $did)) {
            echo json_encode(['success' => false, 'message' => 'Bind failed: ' . $update_stmt->error]);
            exit;
        }

        if (!$update_stmt->execute()) {
            // Log server-side for debugging
            error_log('Delivery update failed: ' . $update_stmt->error);
            echo json_encode(['success' => false, 'message' => 'Execute failed: ' . $update_stmt->error]);
            exit;
        }

        // CREATE BUYER NOTIFICATION when status changes to "In Transit"
        // FIX: Check for an existing "order_in_transit" notification (not "order_accepted"), and insert with correct notif_type.
        if ($new_status == 'In Transit' && $checkout_id) {
            try {
                // Get buyer_id and payment method from checkout
                $buyerStmt = $conn->prepare("SELECT buyer_id, payment_method FROM checkout WHERE checkout_id = ?");
                if ($buyerStmt) {
                    $buyerStmt->bind_param("i", $checkout_id);
                    $buyerStmt->execute();
                    $buyerResult = $buyerStmt->get_result();
                    $buyerData = $buyerResult->fetch_assoc();
                    $buyerStmt->close();

                    if ($buyerData) {
                        // Check if notification already exists (for order_in_transit)
                        $checkBuyerNotif = $conn->prepare("
                            SELECT notif_id FROM buyer_notifications 
                            WHERE buyer_id = ? AND checkout_id = ? AND notif_type = 'order_in_transit'
                        ");
                        if ($checkBuyerNotif) {
                            $checkBuyerNotif->bind_param("ii", $buyerData['buyer_id'], $checkout_id);
                            $checkBuyerNotif->execute();
                            $checkResult = $checkBuyerNotif->get_result();

                            if ($checkResult->num_rows == 0) {
                                $buyerMessage = "Your order #" . $checkout_id . " is now in transit! It's on its way to you. Please stay tuned for delivery updates.";

                                $insertBuyerNotif = $conn->prepare("
                                    INSERT INTO buyer_notifications 
                                    (buyer_id, checkout_id, notif_message, notif_type, notif_status, created_at) 
                                    VALUES (?, ?, ?, 'order_in', 'unread', NOW())
                                ");
                                if ($insertBuyerNotif) {
                                    $insertBuyerNotif->bind_param("iis", $buyerData['buyer_id'], $checkout_id, $buyerMessage);
                                    $insertBuyerNotif->execute();
                                    $insertBuyerNotif->close();
                                }
                            }
                            $checkBuyerNotif->close();
                        }
                    }
                }
            } catch (Exception $e) {
                error_log("Buyer notification creation error: " . $e->getMessage());
            }
        }

        // Update checkout.status appropriately
        if (in_array($new_status, ['Delivered', 'Picked Up']) && $checkout_id) {

            // ✅ Start Transaction
            $conn->begin_transaction();
            try {

                // ✅ Update Order Status
                $checkout_stmt = $conn->prepare("
                    UPDATE checkout 
                    SET status = 'Completed-order' 
                    WHERE checkout_id = ?
                ");
                $checkout_stmt->bind_param("i", $checkout_id);
                $checkout_stmt->execute();
                $checkout_stmt->close();

                logActivity(
                    $seller_id,
                    'seller',
                    $_SESSION['username'] ?? 'Unknown',
                    'Delivery Status Updated',
                    'Delivery #' . $delivery_id . ' Delivery Completed.',
                    'Delivery Page',
                    'success'
                );

                // ✅ Fetch ordered items (ensure correct seller)
                $itemsQuery = $conn->prepare("
                    SELECT 
                        ci.product_id,
                        ci.quantity,
                        i.shoe_price,
                        c.buyer_id
                    FROM checkout_items ci
                    JOIN items i ON ci.product_id = i.shoe_id
                    JOIN checkout c ON ci.checkout_id = c.checkout_id
                    WHERE ci.checkout_id = ? 
                    AND i.seller_id = ?
                ");
                $itemsQuery->bind_param("ii", $checkout_id, $seller_id);
                $itemsQuery->execute();
                $itemsResult = $itemsQuery->get_result();

                $total_items = 0;
                $total_spent = 0;
                $buyer_id = null;

                while ($row = $itemsResult->fetch_assoc()) {
                    $shoe_id = (int)$row['product_id'];
                    $quantity = (int)$row['quantity'];
                    $sale_price = (float)$row['shoe_price'];
                    $buyer_id = (int)$row['buyer_id'];

                    $total_items += $quantity;
                    $total_spent += ($quantity * $sale_price);
                }
                $itemsQuery->close();


                if ($buyer_id !== null) {

                    // ✅ Loyalty Points Earned
                    $earned_points = (int)$total_spent + 10;


                    // ✅ Count Completed Orders for Seller
                    $countOrders = $conn->prepare("
                        SELECT COUNT(DISTINCT c.checkout_id) AS total_orders
                        FROM checkout c
                        JOIN checkout_items ci ON c.checkout_id = ci.checkout_id
                        JOIN items i ON ci.product_id = i.shoe_id
                        WHERE c.buyer_id = ?
                        AND i.seller_id = ?
                        AND c.status = 'Completed-order'
                    ");
                    $countOrders->bind_param("ii", $buyer_id, $seller_id);
                    $countOrders->execute();
                    $orderCount = (int)$countOrders->get_result()->fetch_assoc()['total_orders'];
                    $countOrders->close();


                    // ✅ Loyalty Level Function
                    function getLoyaltyLevel($points)
                    {
                        return match (true) {
                            $points >= 1500 => 'Platinum',
                            $points >= 700 => 'Gold',
                            $points >= 300 => 'Silver',
                            $points >= 100 => 'Bronze',
                            default => 'New',
                        };
                    }


                    // ✅ Update or Insert loyalty data
                    $loyalQuery = $conn->prepare("
                        SELECT loyalty_id, points 
                        FROM loyal_customers 
                        WHERE seller_id = ? AND buyer_id = ?
                    ");
                    $loyalQuery->bind_param("ii", $seller_id, $buyer_id);
                    $loyalQuery->execute();
                    $result = $loyalQuery->get_result();

                    if ($result->num_rows > 0) {
                        // ✅ Update existing
                        $data = $result->fetch_assoc();
                        $new_points = $data['points'] + $earned_points;
                        $loyalty_level = getLoyaltyLevel($new_points);

                        $updateLoyal = $conn->prepare("
                            UPDATE loyal_customers
                            SET total_orders = ?,
                                total_items_bought = total_items_bought + ?,
                                total_spent = total_spent + ?,
                                points = ?,
                                loyalty_level = ?,
                                last_purchase_date = NOW()
                            WHERE seller_id = ? AND buyer_id = ?
                        ");
                        $updateLoyal->bind_param(
                            "iidisii",
                            $orderCount,
                            $total_items,
                            $total_spent,
                            $new_points,
                            $loyalty_level,
                            $seller_id,
                            $buyer_id
                        );
                        $updateLoyal->execute();
                        $updateLoyal->close();
                    } else {
                        // ✅ Insert new loyalty record
                        $loyalty_level = getLoyaltyLevel($earned_points);
                        $totalOrders = $orderCount + 1;

                        $insertLoyal = $conn->prepare("
                            INSERT INTO loyal_customers
                            (seller_id, buyer_id, total_orders, total_items_bought, total_spent, points, first_purchase_date, last_purchase_date, loyalty_level)
                            VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW(), ?)
                        ");
                        $insertLoyal->bind_param(
                            "iiiidis",
                            $seller_id,
                            $buyer_id,
                            $totalOrders,
                            $total_items,
                            $total_spent,
                            $earned_points,
                            $loyalty_level
                        );
                        $insertLoyal->execute();
                        $insertLoyal->close();
                    }

                    $loyalQuery->close();
                }


                // ✅ Notification
                $notifQuery = $conn->prepare("
            SELECT buyer_id FROM checkout WHERE checkout_id = ?
        ");
                $notifQuery->bind_param("i", $checkout_id);
                $notifQuery->execute();
                $buyerData = $notifQuery->get_result()->fetch_assoc();
                $notifQuery->close();

                if ($buyerData) {
                    $checkNotif = $conn->prepare("
                SELECT notif_id FROM buyer_notifications
                WHERE buyer_id = ? 
                AND checkout_id = ?
                AND notif_type = 'order_received'
            ");
                    $checkNotif->bind_param("ii", $buyer_id, $checkout_id);
                    $checkNotif->execute();
                    $notifExists = $checkNotif->get_result()->num_rows > 0;
                    $checkNotif->close();

                    if (!$notifExists) {
                        $buyerMessage = "Thank you for your order! We hope you love your purchase. Please take a moment to rate your experience and share your feedback.";
                        $insertNotif = $conn->prepare("
                    INSERT INTO buyer_notifications
                    (buyer_id, checkout_id, notif_message, notif_type, notif_status, created_at)
                    VALUES (?, ?, ?, 'order_received', 'unread', NOW())
                ");
                        $insertNotif->bind_param("iis", $buyer_id, $checkout_id, $buyerMessage);
                        $insertNotif->execute();
                        $insertNotif->close();
                    }
                }

                // ✅ Commit all successful queries
                $conn->commit();
            } catch (Exception $e) {
                $conn->rollback();
                error_log("Order completion error: " . $e->getMessage());
            }
        } else if ($new_status === 'Cancelled' && $checkout_id) {
            $checkout_sql = "UPDATE checkout SET status = 'Cancelled-order' WHERE checkout_id = ?";
            if ($checkout_stmt = $conn->prepare($checkout_sql)) {
                $checkout_stmt->bind_param("i", $checkout_id);
                $checkout_stmt->execute();
                $checkout_stmt->close();

                logActivity(
                    $seller_id,
                    'seller',
                    $_SESSION['username'] ?? 'Unknown',
                    'Delivery Cancelled',
                    'Delivery #' . $delivery_id . ' Order Cancelled.',
                    'Delivery Page',
                    'warning'
                );
            } else {
                error_log('Prepare failed (checkout cancel): ' . $conn->error);
            }
        }

        $update_stmt->close();
        echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
        exit;
    }
}


function canAccess($feature)
{
    $plan = $_SESSION['plan'] ?? 'Free'; // Default to Free

    $features = [
        'Free' => ['inventory', 'orders', 'message', 'create_item'],
        'Premium' => ['inventory', 'orders', 'message', 'create_item', 'statistics', 'designs'],
        'Enterprise' => ['inventory', 'orders', 'message', 'create_item', 'statistics', 'designs', 'unlimited_items']
    ];

    return in_array($feature, $features[$plan]);
}
// 
//disabled tools
$plan = $_SESSION['plan'] ?? 'Free';
$is_free = ($plan === 'Free');


// Notifications
$notifStmt = $conn->prepare("SELECT COUNT(*) AS unread_count FROM notifications WHERE seller_id = ? AND notif_status = 'unread'");
$notifStmt->bind_param('i', $seller_id);
$notifStmt->execute();
$resultNotif = $notifStmt->get_result();
$rowNotif = $resultNotif->fetch_assoc();
$unreadCount = $rowNotif['unread_count'];
$notifStmt->close();

// Messages
$msgStmt = $conn->prepare("
    SELECT COUNT(m.message_id) AS unread_messages
    FROM chats c
    LEFT JOIN messages m ON c.chat_id = m.chat_id
    WHERE c.seller_id = ?
      AND m.sender_type = 'buyer'
      AND m.status = 'Pending'
");
$msgStmt->bind_param('i', $seller_id);
$msgStmt->execute();
$resultMsg = $msgStmt->get_result();
$rowMsg = $resultMsg->fetch_assoc();
$unreadMessages = $rowMsg['unread_messages'];
$msgStmt->close();


?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delivery</title>
    <link rel="stylesheet" href="css/sidebar.css">
    <link rel="stylesheet" href="css/myitems.css">
    <link rel="stylesheet" href="css/inventory.css">
    <link rel="stylesheet" href="css/delivery.css">
    <link rel="stylesheet" href="css/profile.css">
    <link href='https://fonts.googleapis.com/css?family=Poppins' rel='stylesheet'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>
    <div class="notification-container" id="notificationContainer"></div>
    <div class="app-container">
        <aside class="sidebar">
            <div class="logo">
                <img src="images/logo.png" alt="SoleTech Logo">
            </div>
            <nav class="menu">
                <ul>
                    <li><a href="home.php">Home</a></li>
                    <li><a href="myitems.php">My Items</a></li>
                    <li><a href="inventory.php">Inventory</a></li>
                    <li><a href="seller_inbox.php">Inbox
                            <?php if ($unreadMessages > 0): ?>
                                <span class="notification-badge"><?php echo $unreadMessages; ?></span>
                            <?php endif; ?>
                        </a></li>
                    <li><a href="notification.php">Notification
                            <?php if ($unreadCount > 0): ?>
                                <span class="notification-badge"><?php echo $unreadCount; ?></span>
                            <?php endif; ?>
                        </a></li>
                    <li><a href="orders.php">Orders</a></li>
                    <li><a href="delivery.php" class="active">Delivery</a></li>
                    <?php if (canAccess('designs')): ?>
                        <li><a href="designs.php">Designs</a></li>
                    <?php else: ?>
                        <li class="disabled-feature"><a href="#" onclick="showNotification('Upgrade to access Designs'); return false;">Designs 🔒</a></li>
                    <?php endif; ?>
                    <li class="logout-item"><a href="/LOGIN/logout.php">Logout</a></li>
                </ul>
            </nav>
        </aside>

        <main class="main-content">
            <div class="content-container">
                <header class="page-header">
                    <h1>Delivery</h1>
                    <div class="header-actions">
                        <button class="profile-circle" onclick="openProfileModal()">
                            <img src="<?= $profile_img_src ?>" alt="Profile" class="profile-img">
                        </button>
                    </div>
                </header>

                <div class="delivery-tabs">
                    <a href="delivery.php?delivery_status=Pending" class="delivery-tab <?= ($status == 'Pending' ? 'active' : '') ?>">Pending Delivery</a>
                    <a href="delivery.php?delivery_status=In Transit" class="delivery-tab <?= ($status == 'In Transit' ? 'active' : '') ?>">In Transit</a>
                    <a href="delivery.php?delivery_status=Delivered" class="delivery-tab <?= ($status == 'Delivered' ? 'active' : '') ?>">Delivered</a>
                    <a href="delivery.php?delivery_status=Pickup Pending" class="delivery-tab <?= ($status == 'Pickup Pending' ? 'active' : '') ?>">To be Pick up</a>
                    <a href="delivery.php?delivery_status=Picked Up" class="delivery-tab <?= ($status == 'Picked Up' ? 'active' : '') ?>">Picked up</a>
                    <a href="delivery.php?delivery_status=Cancelled" class="delivery-tab <?= ($status == 'Cancelled' ? 'active' : '') ?>">Cancelled</a>
                </div>

                <div class="delivery-card">
                    <table class="delivery-table">
                        <thead>
                            <tr>
                                <th>Delivery ID</th>
                                <th>Order ID</th>
                                <th>Items</th>
                                <th>Quantity</th>
                                <th>Delivery Date</th>
                                <th>Payment</th>
                                <th>Buyer</th>
                                <!-- <th>Address</th> -->
                                <th>Total Price</th>
                                <!-- <th>Action</th> -->
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Render rows based on the selected tab.
                            // We now aggregate checkout_items per delivery_id, so each delivery_id shows once.
                            if ($status === 'Cancelled') {
                                if ($cancelledResults && $cancelledResults->num_rows > 0) {
                                    while ($row = $cancelledResults->fetch_assoc()) {
                                        $encoded = base64_encode(json_encode($row));
                                        echo '<tr data-delivery="' . $encoded . '" onclick="openDeliveryModal(this)">';
                                        echo '<td>#' . htmlspecialchars($row['delivery_id']) . '</td>';
                                        echo '<td>#' . htmlspecialchars($row['checkout_id']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['items_summary']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['item_quantity']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['delivery_date']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['payment']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['buyer']) . '</td>';
                                        echo '<td>₱' . number_format(round($row['total_price']), 2) . '</td>';
                                        // echo '<td><button class="delivery-action-btn" onclick="event.stopPropagation()"><i class="fas fa-ellipsis-h"></i></button></td>';
                                        echo '</tr>';
                                    }
                                } else {
                                    echo '<tr><td colspan="9">No cancelled deliveries or pickups found.</td></tr>';
                                }
                            } elseif (in_array($status, ['Pickup Pending', 'Picked Up'])) {
                                if ($pickUp && $pickUp->num_rows > 0) {
                                    while ($row = $pickUp->fetch_assoc()) {
                                        $encoded = base64_encode(json_encode($row));
                                        echo '<tr data-delivery="' . $encoded . '" onclick="openDeliveryModal(this)">';
                                        echo '<td>#' . htmlspecialchars($row['delivery_id']) . '</td>';
                                        echo '<td>#' . htmlspecialchars($row['checkout_id']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['items_summary']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['item_quantity']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['delivery_date']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['payment']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['buyer']) . '</td>';
                                        // Address intentionally omitted for pickup rows
                                        // echo '<td>—</td>';
                                        echo '<td>₱' . number_format(round($row['total_price']), 2) . '</td>';
                                        // echo '<td><button class="delivery-action-btn" onclick="event.stopPropagation()"><i class="fas fa-ellipsis-h"></i></button></td>';
                                        echo '</tr>';
                                    }
                                } else {
                                    echo '<tr><td colspan="9">No pickups found for ' . htmlspecialchars($status) . ' status.</td></tr>';
                                }
                            } else {
                                if ($deliveries && $deliveries->num_rows > 0) {
                                    while ($row = $deliveries->fetch_assoc()) {
                                        $encoded = base64_encode(json_encode($row));
                                        echo '<tr data-delivery="' . $encoded . '" onclick="openDeliveryModal(this)">';
                                        echo '<td>#' . htmlspecialchars($row['delivery_id']) . '</td>';
                                        echo '<td>#' . htmlspecialchars($row['checkout_id']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['items_summary']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['item_quantity']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['delivery_date']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['payment']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['buyer']) . '</td>';
                                        // echo '<td>' . htmlspecialchars($row['address']) . '</td>';
                                        echo '<td>₱' . number_format(round($row['total_price']), 2) . '</td>';
                                        // echo '<td><button class="delivery-action-btn" onclick="event.stopPropagation()"><i class="fas fa-ellipsis-h"></i></button></td>';
                                        echo '</tr>';
                                    }
                                } else {
                                    echo '<tr><td colspan="9">No deliveries found for ' . htmlspecialchars($status) . ' status.</td></tr>';
                                }
                            }
                            ?>
                        </tbody>
                    </table>
                    <!-- Pagination Controls -->
                    <?php if (isset($total_pages) && $total_pages > 1): ?>
                        <div class="pagination">
                            <?php
                            $query_params = $_GET;
                            // Previous button
                            if ($current_page > 1):
                                $query_params['page'] = $current_page - 1;
                                $prev_link = 'delivery.php?' . http_build_query($query_params);
                            ?>
                                <a href="<?= $prev_link ?>" class="pagination-btn">&laquo;</a>
                            <?php else: ?>
                                <span class="pagination-btn disabled">&laquo;</span>
                            <?php endif; ?>
                            <?php
                            // Calculate which pages to show (show 3 pages at a time)
                            $pages_to_show = 3;
                            $half_pages = floor($pages_to_show / 2);
                            $start_page = max(1, $current_page - $half_pages);
                            $end_page = min($total_pages, $start_page + $pages_to_show - 1);

                            if ($end_page - $start_page < $pages_to_show - 1) {
                                $start_page = max(1, $end_page - $pages_to_show + 1);
                            }
                            for ($i = $start_page; $i <= $end_page; $i++):
                                $query_params['page'] = $i;
                            ?>
                                <a href="delivery.php?<?= http_build_query($query_params) ?>"
                                    class="pagination-number <?= ($i == $current_page) ? 'active' : '' ?>">
                                    <?= $i ?>
                                </a>
                            <?php endfor; ?>
                            <!-- Next button -->
                            <?php
                            if ($current_page < $total_pages):
                                $query_params['page'] = $current_page + 1;
                                $next_link = 'delivery.php?' . http_build_query($query_params);
                            ?>
                                <a href="<?= $next_link ?>" class="pagination-btn">&raquo;</a>
                            <?php else: ?>
                                <span class="pagination-btn disabled">&raquo;</span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <div id="deliveryModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeDeliveryModal()">&times;</span>
            <h2 id="modalTitle">Delivery Details</h2>
            <div class="delivery-details" id="deliveryDetails">
            </div>
            <div class="modal-actions">
                <button class="btn btn-confirm"
                    onclick="updateDeliveryStatus(currentStatus === 'In Transit' ? 'Delivered' : 'In Transit')">
                    Confirm Delivery
                </button>
                <button class="btn btn-cancel" onclick="updateDeliveryStatus('Cancelled')">Cancel Delivery</button>
                <button class="btn btn-close" onclick="closeDeliveryModal()">Close</button>
            </div>
        </div>
    </div>

    <?php include 'profile_modal.php'; ?>

    <script src="js/profile.js"></script>
    <script src="js/global_seller_notif.js"></script>
    <script>
        let currentDelivery = null;
        const currentStatus = "<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>";
        const validPickupMethods = <?= json_encode($validPickup) ?>;

        function openDeliveryModal(elementOrObj) {
            let delivery;
            if (elementOrObj instanceof Element && elementOrObj.dataset && elementOrObj.dataset.delivery) {
                try {
                    delivery = JSON.parse(atob(elementOrObj.dataset.delivery));
                } catch (e) {
                    console.error('Failed to parse delivery payload from data attribute', e);
                    return;
                }
            } else if (typeof elementOrObj === 'string') {
                try {
                    delivery = JSON.parse(elementOrObj);
                } catch (e) {
                    console.error('Failed to parse delivery string', e);
                    return;
                }
            } else {
                delivery = elementOrObj;
            }

            currentDelivery = delivery;

            const modal = document.getElementById('deliveryModal');
            const detailsContainer = document.getElementById('deliveryDetails');
            const confirmBtn = document.querySelector('.btn-confirm');
            const cancelBtn = document.querySelector('.btn-cancel');
            const modalTitle = document.getElementById('modalTitle');

            // Check if this is a pickup order
            const isPickup = (delivery.payment || '').toLowerCase().includes('pickup');

            modalTitle.textContent = isPickup ? 'Pickup Details' : 'Delivery Details';

            // ✅ REFACTORED: Pay Later Logic
            const payLaterStatus = (delivery.paylater_status || '').toLowerCase().trim();
            const isPayLaterPaid = ['paid', 'paylater-paid', 'settled', 'completed', 'success', 'yes', '1'].includes(payLaterStatus);
            const hasPayLater = (delivery.paylater_amount && parseFloat(delivery.paylater_amount) > 0) || payLaterStatus !== '';

            // Calculate amounts
            const itemPrice = parseFloat(delivery.original_total) || 0;
            const shipFee = parseFloat(delivery.shipping_fee) || 0;
            const regularPaymentAmount = Math.round(parseFloat(delivery.payment_amount)) || 0;
            const payLaterAmount = Math.round(parseFloat(delivery.paylater_amount)) || 0;

            // ✅ Determine amount paid and amount to be paid
            let amountPaid = 0;
            let amountToBePaid = 0;
            let totalPrice = 0;

            if (hasPayLater) {
                if (isPayLaterPaid) {
                    // Pay Later is PAID
                    amountPaid = payLaterAmount;
                    amountToBePaid = 0;
                    totalPrice = Math.round(itemPrice + shipFee - amountPaid);
                } else {
                    // Pay Later is PENDING
                    amountPaid = regularPaymentAmount;
                    amountToBePaid = payLaterAmount;
                    totalPrice = Math.round(itemPrice + shipFee);
                }
            } else {
                // No Pay Later - regular payment
                amountPaid = regularPaymentAmount;
                amountToBePaid = 0;
                totalPrice = Math.round(itemPrice + shipFee - amountPaid);
            }

            const retrieve = parseInt(delivery.retrieved);
            let yesRetrieved = retrieve === 1 ? "Yes" : "No";

            // Build details HTML
            let detailsHTML = `
        <div class="detail-row">
            <span class="detail-label">Delivery ID:</span> 
            <span>#${delivery.delivery_id}</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Order ID:</span> 
            <span>#${delivery.checkout_id}</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Items:</span> 
            <span>${delivery.items_summary}</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Quantity:</span> 
            <span>${delivery.item_quantity}</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Payment:</span> 
            <span>${delivery.payment}</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Buyer:</span> 
            <span>${delivery.buyer}</span>
        </div>
    `;

            if (!isPickup && delivery.address) {
                detailsHTML += `
            <div class="detail-row">
                <span class="detail-label">Address:</span> 
                <span>${delivery.address}</span>
            </div>
        `;
            }

            // ✅ REFACTORED: Show Pay Later Status Banner
            if (hasPayLater) {
                if (isPayLaterPaid) {
                    detailsHTML += `
                <div class="detail-row paylater-paid-banner" 
                     style="background: #d4edda; border-left: 4px solid #28a745; padding: 10px; margin: 10px 0; border-radius: 5px;">
                    <span class="detail-label" style="color: #155724; font-weight: bold;">
                        <i class="fas fa-check-circle"></i> Pay Later Status:
                    </span>
                    <span style="color: #155724; font-weight: bold;">PAID ✓</span>
                </div>
            `;
                } else {
                    detailsHTML += `
                <div class="detail-row paylater-pending-banner" 
                     style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 10px; margin: 10px 0; border-radius: 5px;">
                    <span class="detail-label" style="color: #856404; font-weight: bold;">
                        <i class="fas fa-calendar-alt"></i> Pay Later Status:
                    </span>
                    <span style="color: #856404; font-weight: bold;">PENDING</span>
                </div>
            `;
                }
            }

            // Item Price
            detailsHTML += `
        <div class="detail-row">
            <span class="detail-label">Item Price:</span> 
            <span>₱${itemPrice.toFixed(2)}</span>
        </div>
    `;

            // ✅ REFACTORED: Amount Paid Display
            if (hasPayLater && !isPayLaterPaid) {
                // Pay Later PENDING - Show initial payment
                detailsHTML += `
            <div class="detail-row" style="background: #e8f5e9; padding: 8px; border-radius: 5px;">
                <span class="detail-label">Amount Paid (Initial):</span> 
                <span style="color: #28a745; font-weight: bold;">₱${amountPaid.toFixed(2)}</span>
            </div>
        `;
            } else {
                // Regular payment or Pay Later PAID
                detailsHTML += `
            <div class="detail-row" style="${amountPaid > 0 ? 'background: #e8f5e9; padding: 8px; border-radius: 5px;' : ''}">
                <span class="detail-label">Amount Paid:</span> 
                <span style="${amountPaid > 0 ? 'color: #28a745; font-weight: bold;' : ''}">₱${amountPaid.toFixed(2)}</span>
            </div>
        `;
            }

            // ✅ NEW: Amount to be Paid (for Pay Later PENDING)
            if (hasPayLater && !isPayLaterPaid && amountToBePaid > 0) {
                detailsHTML += `
            <div class="detail-row" style="background: #fff9e6; padding: 8px; border-radius: 5px;">
                <span class="detail-label">Amount to be Paid (Pay Later):</span> 
                <span style="color: #856404; font-weight: bold;">₱${amountToBePaid.toFixed(2)}</span>
            </div>
        `;
            }

            // Pickup or Delivery specific fields
            if (isPickup) {
                detailsHTML += `
            <div class="detail-row">
                <span class="detail-label">Pickup Type:</span> 
                <span>${delivery.payment}</span>
            </div>
        `;
                if (currentStatus === 'Pickup Pending') {
                    confirmBtn.textContent = "Mark as Picked Up";
                    confirmBtn.onclick = () => updateDeliveryStatus("Picked Up");
                    confirmBtn.style.display = "inline-block";
                    cancelBtn.style.display = "inline-block";
                } else {
                    confirmBtn.style.display = "none";
                    cancelBtn.style.display = "none";
                }
            } else if (currentStatus === "Pending") {
                detailsHTML += `
            <div class="detail-row">
                <span class="detail-label">Shipping Fee:</span>
                <input type="number" id="shippingFee" class="shipping-fee-input" 
                       placeholder="Enter shipping fee" value="${delivery.shipping_fee || ''}" 
                       step="0.01" min="0">
            </div>
            <div class="detail-row">
                <span class="detail-label">Driver Name:</span>
                <input type="text" id="driverName" class="shipping-fee-input" 
                       placeholder="Enter Driver's Name" value="${delivery.driver_name || ''}">
            </div>
        `;
                confirmBtn.textContent = "Confirm Delivery";
                confirmBtn.onclick = () => updateDeliveryStatus("In Transit");
                confirmBtn.style.display = "inline-block";
                cancelBtn.style.display = "inline-block";
            } else if (currentStatus === "In Transit") {
                detailsHTML += `
            <div class="detail-row">
                <span class="detail-label">Shipping Fee:</span> 
                <span>₱${shipFee.toFixed(2)}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Driver Name:</span> 
                <span>${delivery.driver_name || 'N/A'}</span>
            </div>
        `;
                confirmBtn.textContent = "Mark as Delivered";
                confirmBtn.onclick = () => updateDeliveryStatus("Delivered");
                confirmBtn.style.display = "inline-block";
                cancelBtn.style.display = "inline-block";
            } else if ((currentStatus || "").toLowerCase() === "cancelled") {
                if (Number(currentDelivery.retrieved) === 1) {
                    detailsHTML += `
                <div class="detail-row">
                    <span class="detail-label">Retrieved:</span> 
                    <span>${yesRetrieved}</span>
                </div>
            `;
                    cancelBtn.style.display = "none";
                    confirmBtn.style.display = "none";
                } else {
                    detailsHTML += `
                <div class="detail-row">
                    <span class="detail-label">Retrieved:</span> 
                    <span>${yesRetrieved}</span>
                </div>
            `;
                    confirmBtn.textContent = "Retrieve";
                    confirmBtn.disabled = false;
                    confirmBtn.onclick = () => updateDeliveryStatus("retrieve");
                    confirmBtn.style.display = "inline-block";
                    cancelBtn.style.display = "none";
                }
            } else {
                confirmBtn.style.display = "none";
                cancelBtn.style.display = "none";
            }

            // ✅ REFACTORED: Total Price Display (Simple and Clean)
            const isPaidInFull = totalPrice === 0 && amountPaid > 0;

            detailsHTML += `
        <div class="detail-row" style="background: #f8f9fa; padding: 12px; border-radius: 5px; margin-top: 10px;">
            <span class="detail-label total" style="font-size: 16px; font-weight: bold;">
                Total Price:
            </span> 
            <span id="totalPriceDisplay">
                <strong style="font-size: 18px; color: ${isPaidInFull ? '#28a745' : '#dc3545'};">
                    ₱${totalPrice.toFixed(2)}
                </strong>
            </span>
        </div>
    `;

            // ✅ Optional: Show fully paid message
            if (isPaidInFull) {
                detailsHTML += `
            <div class="detail-row" style="background: #d4edda; padding: 10px; border-radius: 5px; margin-top: 10px;">
                <span style="color: #155724; font-size: 13px;">
                    <i class="fas fa-check-circle"></i> 
                    <strong>Fully Paid</strong>
                </span>
            </div>
        `;
            }

            // Current Status
            detailsHTML += `
        <div class="detail-row">
            <span class="detail-label">Current Status:</span> 
            <span>${delivery.delivery_status}</span>
        </div>
    `;

            detailsContainer.innerHTML = detailsHTML;
            modal.style.display = 'block';

            // ✅ Update shipping fee calculation
            const shippingInput = document.getElementById('shippingFee');
            if (shippingInput) {
                const totalDisplay = document.getElementById('totalPriceDisplay');
                shippingInput.addEventListener('input', () => {
                    const shippingVal = parseFloat(shippingInput.value) || 0;
                    let newTotal;

                    if (hasPayLater && !isPayLaterPaid) {
                        // Pay Later PENDING - don't subtract anything yet
                        newTotal = itemPrice + shippingVal;
                    } else {
                        // Regular or Pay Later PAID - subtract amount paid
                        newTotal = itemPrice + shippingVal - amountPaid;
                    }

                    const isFullyPaid = newTotal === 0 && amountPaid > 0;
                    totalDisplay.innerHTML = `
                <strong style="font-size: 18px; color: ${isFullyPaid ? '#28a745' : '#dc3545'};">
                    ₱${newTotal.toFixed(2)}
                </strong>
            `;
                });
            }
        }

        function closeDeliveryModal() {
            document.getElementById('deliveryModal').style.display = 'none';
            currentDelivery = null;
        }

        function updateDeliveryStatus(newStatus) {
            if (!currentDelivery) {
                console.warn('No currentDelivery set');
                showNotification('Error: No delivery data found.');
                return;
            }

            const shippingFeeInput = document.getElementById('shippingFee');
            const driverNameInput = document.getElementById('driverName');

            // Check if this is a pickup order
            const isPickup = (currentDelivery.payment || '').toLowerCase().includes('pickup');

            // Get values safely
            let shippingFee = shippingFeeInput?.value ?? currentDelivery.shipping_fee ?? '';
            let driverName = driverNameInput?.value ?? currentDelivery.driver_name ?? '';
            let checkout_id = currentDelivery.checkout_id ?? null;

            // -------------------------
            // VALIDATION
            // -------------------------

            // For DELIVERY orders: shipping fee and driver name are REQUIRED
            // For PICKUP orders: neither shipping fee nor driver name are required
            if (!isPickup) {
                // shipping fee must not be null, empty, or NaN
                if (shippingFee === '' || isNaN(shippingFee)) {
                    showNotification('Please enter a valid shipping fee.');
                    return;
                }

                // driver name must not be empty
                if (!driverName || driverName.trim() === '') {
                    showNotification('Please enter the driver name.');
                    return;
                }
            }

            // Delivery ID must exist
            if (!currentDelivery.delivery_id) {
                showNotification('Error: Missing delivery ID.');
                return;
            }

            // -------------------------
            // SEND REQUEST
            // -------------------------

            const formData = new FormData();
            formData.append('action', 'update_delivery');
            formData.append('delivery_id', currentDelivery.delivery_id);
            formData.append('new_status', newStatus);
            formData.append('shipping_fee', shippingFee);
            formData.append('driverName', driverName);

            if (checkout_id !== null) {
                formData.append('checkout_id', checkout_id);
            }

            console.log('Sending update_delivery:', {
                delivery_id: currentDelivery.delivery_id,
                newStatus,
                shippingFee,
                driverName,
                checkout_id
            });

            fetch('delivery.php', {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin'
                })
                .then(async res => {
                    const raw = await res.text();
                    try {
                        const data = JSON.parse(raw);

                        if (data.success) {
                            showNotification(data.message);
                            closeDeliveryModal();
                            location.reload();
                        } else {
                            showNotification('Update failed: ' . data.message);
                        }
                    } catch (err) {
                        console.error('Invalid JSON:', raw);
                        showNotification('Server error: response is invalid.');
                    }
                })
                .catch(err => {
                    console.error('Fetch error:', err);
                    showNotification('Network error while updating delivery.');
                });
        }


        function getNotificationIcon(type) {
            const icons = {
                success: 'check-circle',
                error: 'times-circle',
                warning: 'exclamation-triangle',
                info: 'info-circle'
            };
            return icons[type] || 'bell';
        }

        function getNotificationTitle(type) {
            const titles = {
                success: 'Success',
                error: 'Error',
                warning: 'Warning',
                info: 'Information'
            };
            return titles[type] || 'Notification';
        }

        function showNotification(message, type = 'info', duration = 5000) {
            const container = document.getElementById('notificationContainer');

            // Create notification element
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            notification.innerHTML = `
                <div class="notification-icon">
                    <i class="fas fa-${getNotificationIcon(type)}"></i>
                </div>
                <div class="notification-body">
                    <div class="notification-title">${getNotificationTitle(type)}</div>
                    <div class="notification-message">${message}</div>
                </div>
                <button class="notification-close" onclick="closeNotification(this.parentElement)">
                    <i class="fas fa-times"></i>
                </button>
                <div class="notification-progress" style="animation-duration: ${duration}ms;"></div>
            `;

            // Add to container
            container.appendChild(notification);

            // Trigger show animation
            setTimeout(() => {
                notification.classList.add('show');
            }, 10);

            // Auto remove
            const timeout = setTimeout(() => {
                closeNotification(notification);
            }, duration);

            // Store timeout for manual close
            notification.dataset.timeout = timeout;

            return notification;
        }

        function closeNotification(notification) {
            if (!notification) return;

            // Clear timeout if exists
            if (notification.dataset.timeout) {
                clearTimeout(parseInt(notification.dataset.timeout));
            }

            // Add hide animation
            notification.classList.add('hide');
            notification.classList.remove('show');

            // Remove from DOM after animation
            setTimeout(() => {
                if (notification.parentElement) {
                    notification.remove();
                }
            }, 400);
        }
    </script>

</body>

</html>