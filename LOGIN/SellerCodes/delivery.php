<?php
session_start();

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

$seller_id = $_SESSION["user_id"];

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$servername = "localhost";
$username   = "root";
$password   = "1234";
$dbname     = "capstone";
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// ---- Status filter ----
$status = isset($_GET['delivery_status']) ? $_GET['delivery_status'] : 'Pending';
$validTransactions = ['gcash-delivery', 'cash-delivery'];
$validPickup = ['gcash-pickup', 'cash-pickup'];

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

// --- DELIVERY-LIKE TAB LOGIC (Pending, In Transit, Delivered) ---
if (in_array($status, ['Pending', 'In Transit', 'Delivered'])) {
    $placeholders = implode(',', array_fill(0, count($validTransactions), '?'));
    $sql = "SELECT 
                d.delivery_id, 
                ci.product_name AS item_name, 
                ci.selected_size AS item_size, 
                ci.selected_color AS item_color, 
                ci.quantity AS item_quantity,
                c.checkout_id, 
                c.paymethod_date AS delivery_date, 
                c.payment_method AS payment, 
                c.full_name AS buyer, 
                c.total AS total_price,
                CONCAT(c.street_address,', ',c.barangay,', ',c.city,', ',c.province,', ',c.region) AS address,
                d.delivery_status,
                d.shipping_fee,
                d.driver_name
            FROM deliveries d
            JOIN checkout c ON c.checkout_id = d.checkout_id
            JOIN checkout_items ci ON ci.checkout_id = c.checkout_id
            WHERE d.delivery_status = ?
              AND d.seller_id = ?
              AND c.payment_method IN ($placeholders)";
    $stmt = $conn->prepare($sql);
    $params = array_merge([$status, $seller_id], $validTransactions);
    $types = 'si' . str_repeat('s', count($validTransactions));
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
    $pickupStatus = ($status === 'Pickup Pending') ? 'Pending' : 'Picked Up';

    // Use the potentially filtered list $methods_to_check for the query
    $placeholders = implode(',', array_fill(0, count($methods_to_check), '?'));

    $sql = "SELECT 
                d.delivery_id, 
                ci.product_name AS item_name, 
                ci.selected_size AS item_size, 
                ci.selected_color AS item_color, 
                ci.quantity AS item_quantity,
                c.checkout_id, 
                c.paymethod_date AS delivery_date, 
                c.payment_method AS payment, 
                c.full_name AS buyer, 
                c.total AS total_price,
                d.delivery_status,
                d.shipping_fee,
                d.driver_name
            FROM deliveries d
            JOIN checkout c ON c.checkout_id = d.checkout_id
            JOIN checkout_items ci ON ci.checkout_id = c.checkout_id
            WHERE d.delivery_status = ?
              AND d.seller_id = ?
              AND c.payment_method IN ($placeholders)";
    $stmt = $conn->prepare($sql);
    // Combine status, seller_id, and the methods to check
    $params = array_merge([$pickupStatus, $seller_id], $methods_to_check);
    $types = 'si' . str_repeat('s', count($methods_to_check));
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
    $sql = "SELECT 
                d.delivery_id, 
                ci.product_name AS item_name, 
                ci.selected_size AS item_size, 
                ci.selected_color AS item_color, 
                ci.quantity AS item_quantity,
                c.checkout_id, 
                c.paymethod_date AS delivery_date, 
                c.payment_method AS payment, 
                c.full_name AS buyer, 
                c.total AS total_price,
                d.delivery_status
            FROM deliveries d
            JOIN checkout c ON c.checkout_id = d.checkout_id
            JOIN checkout_items ci ON ci.checkout_id = c.checkout_id
            WHERE d.delivery_status = 'Cancelled'
              AND d.seller_id = ?
              AND c.payment_method IN ($placeholders)";
    $stmt = $conn->prepare($sql);
    $params = array_merge([$seller_id], $allPayments);
    $types = 'i' . str_repeat('s', count($allPayments));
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

        // Update checkout.status appropriately
        if (in_array($new_status, ['Delivered', 'Picked Up']) && $checkout_id) {
            $checkout_sql = "UPDATE checkout SET status = 'Completed-order' WHERE checkout_id = ?";
            if ($checkout_stmt = $conn->prepare($checkout_sql)) {
                $checkout_stmt->bind_param("i", $checkout_id);
                $checkout_stmt->execute();

                // ========== STOCK OUT OPERATION ==========
                try {
                    // Get ordered items from checkout_items table
                    $itemsQuery = $conn->prepare("
                       SELECT ci.product_id, ci.quantity, i.shoe_stock, i.shoe_name
                        FROM checkout_items ci
                        JOIN items i ON ci.product_id = i.shoe_id
                        WHERE ci.checkout_id = ? AND i.seller_id = ?
                    ");
                    $itemsQuery->bind_param("ii", $checkout_id, $seller_id);
                    $itemsQuery->execute();
                    $itemsResult = $itemsQuery->get_result();

                    while ($row = $itemsResult->fetch_assoc()) {
                        $shoe_id = $row['product_id'];
                        $quantity = $row['quantity'];

                        // 1️⃣ INSERT OUT movement in stock_in_out
                        $insertStock = $conn->prepare("
                            INSERT INTO stock_in_out (shoe_id, seller_id, movement_type, restock_quantity, created_at)
                            VALUES (?, ?, 'OUT', ?, NOW())
                        ");
                        $insertStock->bind_param("iii", $shoe_id, $seller_id, $quantity);
                        $insertStock->execute();

                        // 2️⃣ UPDATE shoe stock in items table
                        $updateStock = $conn->prepare("
                            UPDATE items SET shoe_stock = shoe_stock - ? WHERE shoe_id = ?
                        ");
                        $updateStock->bind_param("ii", $quantity, $shoe_id);
                        $updateStock->execute();
                    }
                } catch (Exception $e) {
                    error_log("Stock update error: " . $e->getMessage());
                }

                // ========== CREATE BUYER NOTIFICATION ==========
                try {
                    $buyerStmt = $conn->prepare("SELECT buyer_id FROM checkout WHERE checkout_id = ?");
                    $buyerStmt->bind_param("i", $checkout_id);
                    $buyerStmt->execute();
                    $buyerResult = $buyerStmt->get_result();
                    $buyerData = $buyerResult->fetch_assoc();

                    if ($buyerData) {
                        $checkBuyerNotif = $conn->prepare("
                    SELECT notif_id FROM buyer_notifications 
                    WHERE buyer_id = ? AND checkout_id = ? AND notif_type = 'order_received'
                ");
                        $checkBuyerNotif->bind_param("ii", $buyerData['buyer_id'], $checkout_id);
                        $checkBuyerNotif->execute();
                        $checkResult = $checkBuyerNotif->get_result();

                        if ($checkResult->num_rows == 0) {
                            $buyerMessage = "Thank you for your order #{$checkout_id}! We hope you love your purchase. Please take a moment to rate your experience and share your feedback.";
                            $insertBuyerNotif = $conn->prepare("
                        INSERT INTO buyer_notifications 
                        (buyer_id, checkout_id, notif_message, notif_type, notif_status, created_at) 
                        VALUES (?, ?, ?, 'order_received', 'unread', NOW())
                    ");
                            $insertBuyerNotif->bind_param("iis", $buyerData['buyer_id'], $checkout_id, $buyerMessage);
                            $insertBuyerNotif->execute();
                        }
                    }
                } catch (Exception $e) {
                    error_log("Buyer notification creation error: " . $e->getMessage());
                }
                
            } else {
                error_log('Prepare failed (checkout complete): ' . $conn->error);
            }

        // CREATE BUYER NOTIFICATION when status changes to "In Transit"
        if ($new_status == 'In Transit' && $checkout_id) {
                try {
                    // Get buyer_id and payment method from checkout
                    $buyerStmt = $conn->prepare("SELECT buyer_id, payment_method FROM checkout WHERE checkout_id = ?");
                    $buyerStmt->bind_param("i", $checkout_id);
                    $buyerStmt->execute();
                    $buyerResult = $buyerStmt->get_result();
                    $buyerData = $buyerResult->fetch_assoc();

                    if ($buyerData) {
                        // Check if notification already exists
                        $checkBuyerNotif = $conn->prepare("
                            SELECT notif_id FROM buyer_notifications 
                            WHERE buyer_id = ? AND checkout_id = ? AND notif_type = 'order_in_transit'
                        ");
                        $checkBuyerNotif->bind_param("ii", $buyerData['buyer_id'], $checkout_id);
                        $checkBuyerNotif->execute();
                        $checkResult = $checkBuyerNotif->get_result();

                        if ($checkResult->num_rows == 0) {
                            $buyerMessage = "Your order #" . $checkout_id . " is now in transit! It's on its way to you. Please keep your phone nearby for delivery updates.";

                            $insertBuyerNotif = $conn->prepare("
                                INSERT INTO buyer_notifications 
                                (buyer_id, checkout_id, notif_message, notif_type, notif_status, created_at) 
                                VALUES (?, ?, ?, 'order_in_transit', 'unread', NOW())
                            ");
                            $insertBuyerNotif->bind_param("iis", $buyerData['buyer_id'], $checkout_id, $buyerMessage);
                            $insertBuyerNotif->execute();
                        }
                    }
                } catch (Exception $e) {
                    error_log("Buyer notification creation error: " . $e->getMessage());
                }
            }
        } else if ($new_status === 'Cancelled' && $checkout_id) {
            $checkout_sql = "UPDATE checkout SET status = 'Cancelled-order' WHERE checkout_id = ?";
            if ($checkout_stmt = $conn->prepare($checkout_sql)) {
                $checkout_stmt->bind_param("i", $checkout_id);
                $checkout_stmt->execute();
                $checkout_stmt->close();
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
    <link href='https://fonts.googleapis.com/css?family=Poppins' rel='stylesheet'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>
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
                    <li><a href="orders.php">Orders</a></li>
                    <li><a href="seller_inbox.php">Inbox</a></li>
                    <li><a href="notification.php">Notification</a></li>
                    <li><a href="delivery.php" class="active">Delivery</a></li>
                    <?php if (canAccess('designs')): ?>
                        <li><a href="designs.php">Designs</a></li>
                    <?php else: ?>
                        <li class="disabled-feature"><a href="#" onclick="alert('Upgrade to access Designs'); return false;">Designs 🔒</a></li>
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
                        <div class="profile-circle">
                            <img src="images/profile.jpg" alt="Profile" class="profile-img">
                        </div>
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
                                <th>Name</th>
                                <th>Size</th>
                                <th>Color</th>
                                <th>Quantity</th>
                                <th>Delivery Date</th>
                                <th>Payment</th>
                                <th>Buyer</th>
                                <th>Address</th>
                                <th>Total Price</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Render rows based on the selected tab.
                            // 1) Cancelled tab
                            if ($status === 'Cancelled') {
                                if ($cancelledResults && $cancelledResults->num_rows > 0) {
                                    while ($row = $cancelledResults->fetch_assoc()) {
                                        // Use base64 encoded JSON in a data attribute to avoid JS parsing/quoting issues
                                        $encoded = base64_encode(json_encode($row));
                                        echo '<tr data-delivery="' . $encoded . '" onclick="openDeliveryModal(this)">';
                                        echo '<td>#' . htmlspecialchars($row['delivery_id']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['item_name']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['item_size']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['item_color']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['item_quantity']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['delivery_date']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['payment']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['buyer']) . '</td>';
                                        echo '<td>—</td>';
                                        echo '<td>₱' . number_format($row['total_price'], 2) . '</td>';
                                        echo '<td><button class="delivery-action-btn" onclick="event.stopPropagation()"><i class="fas fa-ellipsis-h"></i></button></td>';
                                        echo '</tr>';
                                    }
                                } else {
                                    echo '<tr><td colspan="11">No cancelled deliveries or pickups found.</td></tr>';
                                }
                                // 2) Pickup tabs
                            } elseif (in_array($status, ['Pickup Pending', 'Picked Up'])) {
                                if ($pickUp && $pickUp->num_rows > 0) {
                                    while ($row = $pickUp->fetch_assoc()) {
                                        $encoded = base64_encode(json_encode($row));
                                        echo '<tr data-delivery="' . $encoded . '" onclick="openDeliveryModal(this)">';
                                        echo '<td>#' . htmlspecialchars($row['delivery_id']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['item_name']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['item_size']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['item_color']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['item_quantity']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['delivery_date']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['payment']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['buyer']) . '</td>';
                                        // Address intentionally omitted for pickup rows
                                        echo '<td>—</td>';
                                        echo '<td>₱' . number_format($row['total_price'], 2) . '</td>';
                                        echo '<td><button class="delivery-action-btn" onclick="event.stopPropagation()"><i class="fas fa-ellipsis-h"></i></button></td>';
                                        echo '</tr>';
                                    }
                                } else {
                                    echo '<tr><td colspan="11">No pickups found for ' . htmlspecialchars($status) . ' status.</td></tr>';
                                }
                                // 3) Delivery-like tabs (Pending, In Transit, Delivered)
                            } else {
                                if ($deliveries && $deliveries->num_rows > 0) {
                                    while ($row = $deliveries->fetch_assoc()) {
                                        $encoded = base64_encode(json_encode($row));
                                        echo '<tr data-delivery="' . $encoded . '" onclick="openDeliveryModal(this)">';
                                        echo '<td>#' . htmlspecialchars($row['delivery_id']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['item_name']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['item_size']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['item_color']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['item_quantity']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['delivery_date']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['payment']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['buyer']) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['address']) . '</td>';
                                        echo '<td>₱' . number_format($row['total_price'], 2) . '</td>';
                                        echo '<td><button class="delivery-action-btn" onclick="event.stopPropagation()"><i class="fas fa-ellipsis-h"></i></button></td>';
                                        echo '</tr>';
                                    }
                                } else {
                                    echo '<tr><td colspan="11">No deliveries found for ' . htmlspecialchars($status) . ' status.</td></tr>';
                                }
                            }
                            ?>
                        </tbody>
                    </table>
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

    <script>
        let currentDelivery = null;
        const currentStatus = "<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>";
        // Pass the array of valid pickup methods from PHP to JS
        const validPickupMethods = <?= json_encode($validPickup) ?>;

        function openDeliveryModal(elementOrObj) {
            // elementOrObj will typically be the <tr> element we clicked (this)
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

            // ✅ FIX: Simplify pickup check: is the payment method string a pickup method?
            // This is the simplest and most robust way given your payment method naming convention.
            const isPickup = (delivery.payment || '').toLowerCase().includes('pickup');

            modalTitle.textContent = isPickup ? 'Pickup Details' : 'Delivery Details';

            const itemPrice = parseFloat(delivery.total_price) || 0;
            const shipFee = parseFloat(delivery.shipping_fee) || 0;
            let totalPrice = itemPrice + shipFee;

            let detailsHTML = `
            <div class="detail-row"><span class="detail-label">Delivery ID:</span> <span>#${delivery.delivery_id}</span></div>
            <div class="detail-row"><span class="detail-label">Item:</span> <span>${delivery.item_name}</span></div>
            <div class="detail-row"><span class="detail-label">Size:</span> <span>${delivery.item_size}</span></div>
            <div class="detail-row"><span class="detail-label">Color:</span> <span>${delivery.item_color}</span></div>
            <div class="detail-row"><span class="detail-label">Quantity:</span> <span>${delivery.item_quantity}</span></div>
            <div class="detail-row"><span class="detail-label">Payment:</span> <span>${delivery.payment}</span></div>
            <div class="detail-row"><span class="detail-label">Buyer:</span> <span>${delivery.buyer}</span></div>
        `;

            if (!isPickup && delivery.address) {
                detailsHTML += `<div class="detail-row"><span class="detail-label">Address:</span> <span>${delivery.address}</span></div>`;
            }

            detailsHTML += `<div class="detail-row"><span class="detail-label">Item Price:</span> <span>₱${itemPrice.toFixed(2)}</span></div>`;

            // ✅ FIX: Corrected Pickup logic
            if (isPickup) {
                detailsHTML += `
                    <div class="detail-row"><span class="detail-label">Pickup Type:</span> <span>${delivery.payment}</span></div>
                `;
                if (currentStatus === 'Pickup Pending') {
                    confirmBtn.textContent = "Mark as Picked Up";
                    // The updateDeliveryStatus handles setting the status to 'Picked Up' correctly.
                    confirmBtn.onclick = () => updateDeliveryStatus("Picked Up");
                    confirmBtn.style.display = "inline-block";
                    cancelBtn.style.display = "inline-block";
                } else { // Picked Up or Cancelled (from the current delivery status, which is not the tab status)
                    confirmBtn.style.display = "none";
                    cancelBtn.style.display = "none";
                }
            }
            // Delivery Logic (Pending)
            else if (currentStatus === "Pending") {
                detailsHTML += `
                    <div class="detail-row"><span class="detail-label">Shipping Fee:</span>
                        <input type="number" id="shippingFee" class="shipping-fee-input" placeholder="Enter shipping fee"
                            value="${delivery.shipping_fee || ''}" step="0.01" min="0">
                    </div>
                    <div class="detail-row"><span class="detail-label">Driver Name:</span>
                        <input type="text" id="driverName" class="shipping-fee-input" placeholder="Enter Driver's Name"
                            value="${delivery.driver_name || ''}">
                    </div>
                `;
                confirmBtn.textContent = "Confirm Delivery";
                confirmBtn.onclick = () => updateDeliveryStatus("In Transit");
                confirmBtn.style.display = "inline-block";
                cancelBtn.style.display = "inline-block";
            }
            // Delivery Logic (In Transit)
            else if (currentStatus === "In Transit") {
                detailsHTML += `
                    <div class="detail-row"><span class="detail-label">Shipping Fee:</span> <span>₱${shipFee.toFixed(2)}</span></div>
                    <div class="detail-row"><span class="detail-label">Driver Name:</span> <span>${delivery.driver_name || 'N/A'}</span></div>
                `;
                confirmBtn.textContent = "Mark as Delivered";
                confirmBtn.onclick = () => updateDeliveryStatus("Delivered");
                confirmBtn.style.display = "inline-block";
                cancelBtn.style.display = "inline-block";
            }
            // Final Statuses (Picked Up, Delivered, Cancelled)
            else {
                // All other tabs (Delivered, Picked Up, Cancelled) should hide buttons
                confirmBtn.style.display = "none";
                cancelBtn.style.display = "none";
            }

            detailsHTML += `
            <div class="detail-row"><span class="detail-label total">Total Price:</span> 
                <span id="totalPriceDisplay"><strong>₱${totalPrice.toFixed(2)}</strong></span>
            </div>
            <div class="detail-row"><span class="detail-label">Current Status:</span> <span>${delivery.delivery_status}</span></div>
        `;

            detailsContainer.innerHTML = detailsHTML;
            modal.style.display = 'block';

            const shippingInput = document.getElementById('shippingFee');
            if (shippingInput) {
                const totalDisplay = document.getElementById('totalPriceDisplay');
                shippingInput.addEventListener('input', () => {
                    const shippingVal = parseFloat(shippingInput.value) || 0;
                    const newTotal = itemPrice + shippingVal;
                    totalDisplay.innerHTML = `<strong>₱${newTotal.toFixed(2)}</strong>`;
                });
            }
        }

        function closeDeliveryModal() {
            document.getElementById('deliveryModal').style.display = 'none';
            currentDelivery = null;
        }

        function updateDeliveryStatus(newStatus) {
            if (!currentDelivery) return console.warn('No currentDelivery set');

            const shippingFeeInput = document.getElementById('shippingFee');
            const driverNameInput = document.getElementById('driverName');
            const shippingFee = shippingFeeInput ? shippingFeeInput.value : (currentDelivery.shipping_fee || 0);
            const driverName = driverNameInput ? driverNameInput.value : (currentDelivery.driver_name || '');
            const checkout_id = (typeof currentDelivery.checkout_id !== 'undefined' && currentDelivery.checkout_id !== null) ? currentDelivery.checkout_id : null;

            const formData = new FormData();
            formData.append('action', 'update_delivery');
            formData.append('delivery_id', currentDelivery.delivery_id);
            formData.append('new_status', newStatus);
            formData.append('shipping_fee', shippingFee);
            formData.append('driverName', driverName);
            if (checkout_id) formData.append('checkout_id', checkout_id);

            console.log('Sending update_delivery for', currentDelivery.delivery_id, 'newStatus=', newStatus);

            fetch('delivery.php', {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin' // ensures cookies/session sent (important)
                })
                .then(async res => {
                    const text = await res.text();
                    try {
                        const data = JSON.parse(text);
                        console.log('Server response', data);
                        if (data.success) {
                            // show a nicer UX than alert if you want, but keep simple for now
                            alert(data.message);
                            closeDeliveryModal();
                            location.reload();
                        } else {
                            alert('Update failed: ' + data.message);
                        }
                    } catch (err) {
                        console.error('Invalid JSON from server:', text);
                        alert('Server error: check console / network tab.');
                    }
                })
                .catch(err => {
                    console.error('Fetch error', err);
                    alert('Network error while updating delivery. See console.');
                });
        }
    </script>

</body>

</html>