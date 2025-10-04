<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php"); // redirect if not logged in
    exit;
}

$seller_id = $_SESSION["user_id"]; // use consistent lowercase

// Database connection
$servername = "localhost";
$username   = "root";
$password   = "1234";
$dbname     = "capstone";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get tab filter
$status = isset($_GET['delivery_status']) ? $_GET['delivery_status'] : 'Pending';
$validTransactions = ['gcash-delivery', 'cash-delivery'];
$validPickup = ['gcash-pickup', 'cash-pickup'];

$deliveries = null;
$pickUp = null;

// For Delivery (gcash-delivery, cash-delivery)
if (in_array($status, ['Pending', 'In Transit', 'Delivered'])) {
    $placeholders = implode(',', array_fill(0, count($validTransactions), '?'));

    $sql = "SELECT 
                d.delivery_id, 
                ci.product_name AS item_name, 
                ci.selected_size AS item_size, 
                ci.selected_color AS item_color, 
                ci.quantity AS item_quantity,
                c.checkout_id AS checkout_id, 
                c.paymethod_date AS delivery_date, 
                c.payment_method AS payment, 
                c.full_name AS buyer, 
                c.total AS total_price,
                CONCAT(c.address_label,', ',c.street_address,', ', c.barangay,', ', c.city,', ', c.province,', ', c.region,', ', c.postal_code) AS address,
                d.delivery_status,
                d.shipping_fee,
                d.driver_name
            FROM deliveries d 
            LEFT JOIN checkout c ON c.checkout_id = d.checkout_id
            LEFT JOIN checkout_items ci ON ci.checkout_id = c.checkout_id
            WHERE d.delivery_status = ? 
              AND d.seller_id = ?
              AND c.payment_method IN ($placeholders)";

    $stmt = $conn->prepare($sql);
    $params = array_merge([$status, $seller_id], $validTransactions);
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $deliveries = $stmt->get_result();
}

// For Pickup (gcash-pickup, cash-pickup)
if (in_array($status, ['Pending', 'Picked Up'])) {
    $pickUpHolders = implode(',', array_fill(0, count($validPickup), '?'));

    $sql = "SELECT 
                d.delivery_id, 
                ci.product_name AS item_name, 
                ci.selected_size AS item_size, 
                ci.selected_color AS item_color, 
                ci.quantity AS item_quantity,
                c.checkout_id AS checkout_id, 
                c.paymethod_date AS delivery_date, 
                c.payment_method AS payment, 
                c.full_name AS buyer, 
                c.total AS total_price,
                d.delivery_status
            FROM deliveries d 
            LEFT JOIN checkout c ON c.checkout_id = d.checkout_id
            LEFT JOIN checkout_items ci ON ci.checkout_id = c.checkout_id
            WHERE d.delivery_status = ?
              AND d.seller_id = ?
              AND c.payment_method IN ($pickUpHolders)";

    $stmt = $conn->prepare($sql);
    $params = array_merge([$status, $seller_id], $validPickup);
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $pickUp = $stmt->get_result();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    if ($_POST['action'] === 'update_delivery') {
        $delivery_id  = intval($_POST['delivery_id']);
        $new_status   = $_POST['new_status'];
        $shipping_fee = isset($_POST['shipping_fee']) ? floatval($_POST['shipping_fee']) : 0;
        $driverName   = $_POST['driverName'] ?? null;
        $checkout_id  = isset($_POST['checkout_id']) ? intval($_POST['checkout_id']) : null;

        // get payment method to determine if it's delivery or pickup
        $method_sql = "SELECT c.payment_method FROM checkout c 
                       JOIN deliveries d ON c.checkout_id = d.checkout_id 
                       WHERE d.delivery_id = ?";
        $method_stmt = $conn->prepare($method_sql);
        $method_stmt->bind_param("i", $delivery_id);
        $method_stmt->execute();
        $method_result = $method_stmt->get_result()->fetch_assoc();
        $payment_method = $method_result ? $method_result['payment_method'] : '';

        // If it's pickup, ignore driver & shipping fee
        if (in_array($payment_method, ['gcash-pickup', 'cash-pickup'])) {
            $shipping_fee = 0;
            $driverName = null;
        }

        // Update deliveries
        $update_sql = "UPDATE deliveries 
                       SET delivery_status = ?, shipping_fee = ?, driver_name = ? 
                       WHERE delivery_id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("sdsi", $new_status, $shipping_fee, $driverName, $delivery_id);

        $response = [];

        if ($update_stmt->execute()) {
            // update checkout if delivered or picked up
            if (in_array($new_status, ['Delivered', 'Picked Up']) && $checkout_id) {
                $checkout_sql = "UPDATE checkout SET status = 'Completed-order' WHERE checkout_id = ?";
                $checkout_stmt = $conn->prepare($checkout_sql);
                $checkout_stmt->bind_param("i", $checkout_id);
                $checkout_stmt->execute();
            }
            $response = ['success' => true, 'message' => 'Status updated successfully'];
        } else {
            $response = ['success' => false, 'message' => 'Failed to update delivery'];
        }

        echo json_encode($response);
        exit;
    }
}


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
    <style>

    </style>
</head>

<body>
    <div class="app-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="logo">
                <img src="images/logo.png" alt="SoleTech Logo">
            </div>
            <nav class="menu">
                <ul>
                    <li><a href="home.php">Home</a></li>
                    <li><a href="myitems.php">My Items</a></li>
                    <li><a href="inventory.php" class="active">Inventory</a></li>
                    <li><a href="orders.php">Orders</a></li>
                    <li><a href="seller_inbox.php">Inbox</a></li>
                    <li><a href="notification.php">Notification</a></li>
                    <li><a href="delivery.php">Delivery</a></li>
                    <li><a href="designs.php">Designs</a></li>
                    <li class="logout-item"><a href="/LOGIN/logout.php">Logout</a></li>
                </ul>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="content-container">
                <!-- Header -->
                <header class="page-header">
                    <h1>Delivery</h1>
                    <div class="header-actions">
                        <div class="profile-circle">
                            <img src="images/profile.jpg" alt="Profile" class="profile-img">
                        </div>
                    </div>
                </header>

                <!-- Tabs -->
                <div class="delivery-tabs">
                    <a href="delivery.php?delivery_status=Pending" class="delivery-tab <?= ($status == 'Pending' ? 'active' : '') ?>">Pending Delivery</a>
                    <a href="delivery.php?delivery_status=In Transit" class="delivery-tab <?= ($status == 'In Transit' ? 'active' : '') ?>">In Transit</a>
                    <a href="delivery.php?delivery_status=Delivered" class="delivery-tab <?= ($status == 'Delivered' ? 'active' : '') ?>">Delivered</a>
                    <a href="delivery.php?delivery_status=Pickup Pending" class="delivery-tab <?= ($status == 'Pickup Pending' ? 'active' : '') ?>">To be Pick up</a>
                    <a href="delivery.php?delivery_status=Picked Up" class="delivery-tab <?= ($status == 'Picked Up' ? 'active' : '') ?>">Picked up</a>
                </div>

                <!-- Delivery Table -->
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
                            // If viewing delivery statuses
                            if (in_array($status, ['Pending', 'In Transit', 'Delivered'])):
                                if ($deliveries && $deliveries->num_rows > 0):
                                    while ($row = $deliveries->fetch_assoc()): ?>
                                        <tr onclick="openDeliveryModal(<?= htmlspecialchars(json_encode($row)) ?>)">
                                            <td>#<?= htmlspecialchars($row['delivery_id']) ?></td>
                                            <td><?= htmlspecialchars($row['item_name']) ?></td>
                                            <td><?= htmlspecialchars($row['item_size']) ?></td>
                                            <td><?= htmlspecialchars($row['item_color']) ?></td>
                                            <td><?= htmlspecialchars($row['item_quantity']) ?></td>
                                            <td><?= htmlspecialchars($row['delivery_date']) ?></td>
                                            <td><?= htmlspecialchars($row['payment']) ?></td>
                                            <td><?= htmlspecialchars($row['buyer']) ?></td>
                                            <td><?= htmlspecialchars($row['address']) ?></td>
                                            <td>₱<?= number_format($row['total_price'], 2) ?></td>
                                            <td>
                                                <button class="delivery-action-btn" onclick="event.stopPropagation()">
                                                    <i class="fas fa-ellipsis-h"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endwhile;
                                else: ?>
                                    <tr>
                                        <td colspan="11">No deliveries found for <?= htmlspecialchars($status) ?> status.</td>
                                    </tr>
                                    <?php endif;

                            // If viewing pickup statuses
                            elseif (in_array($status, ['Pending', 'Picked Up'])):
                                if ($pickUp && $pickUp->num_rows > 0):
                                    while ($row = $pickUp->fetch_assoc()): ?>
                                        <tr onclick="openDeliveryModal(<?= htmlspecialchars(json_encode($row)) ?>)">
                                            <td>#<?= htmlspecialchars($row['delivery_id']) ?></td>
                                            <td><?= htmlspecialchars($row['item_name']) ?></td>
                                            <td><?= htmlspecialchars($row['item_size']) ?></td>
                                            <td><?= htmlspecialchars($row['item_color']) ?></td>
                                            <td><?= htmlspecialchars($row['item_quantity']) ?></td>
                                            <td><?= htmlspecialchars($row['delivery_date']) ?></td>
                                            <td><?= htmlspecialchars($row['payment']) ?></td>
                                            <td><?= htmlspecialchars($row['buyer']) ?></td>
                                            <td>₱<?= number_format($row['total_price'], 2) ?></td>
                                            <td>
                                                <button class="delivery-action-btn" onclick="event.stopPropagation()">
                                                    <i class="fas fa-ellipsis-h"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endwhile;
                                else: ?>
                                    <tr>
                                        <td colspan="11">No pickups found for <?= htmlspecialchars($status) ?> status.</td>
                                    </tr>
                            <?php endif;
                            endif;
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>


    </div>

    <!-- Added delivery details modal -->
    <div id="deliveryModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeDeliveryModal()">&times;</span>
            <h2>Delivery Details</h2>
            <div class="delivery-details" id="deliveryDetails">
                <!-- Filled by JavaScript -->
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
        const currentStatus = "<?= $status ?>"; // Injected from PHP

        function openDeliveryModal(delivery) {
            currentDelivery = delivery;

            const modal = document.getElementById('deliveryModal');
            const detailsContainer = document.getElementById('deliveryDetails');
            const confirmBtn = document.querySelector('.btn-confirm');

            const itemPrice = parseFloat(delivery.total_price) || 0;
            const shipFee = parseFloat(delivery.shipping_fee) || 0;
            let totalPrice = itemPrice + shipFee;

            // --- Basic Details ---
            let detailsHTML = `
        <div class="detail-row"><span class="detail-label">Delivery ID:</span> <span>#${delivery.delivery_id}</span></div>
        <div class="detail-row"><span class="detail-label">Item:</span> <span>${delivery.item_name}</span></div>
        <div class="detail-row"><span class="detail-label">Size:</span> <span>${delivery.item_size}</span></div>
        <div class="detail-row"><span class="detail-label">Color:</span> <span>${delivery.item_color}</span></div>
        <div class="detail-row"><span class="detail-label">Quantity:</span> <span>${delivery.item_quantity}</span></div>
        <div class="detail-row"><span class="detail-label">Payment:</span> <span>${delivery.payment}</span></div>
        <div class="detail-row"><span class="detail-label">Buyer:</span> <span>${delivery.buyer}</span></div>
        <div class="detail-row"><span class="detail-label">Address:</span> <span>${delivery.address || 'N/A'}</span></div>
        <div class="detail-row"><span class="detail-label">Item Price:</span> <span>₱${itemPrice.toFixed(2)}</span></div>
    `;

            // --- Determine behavior by current status ---
            if (["Pending"].includes(currentStatus)) {
                const isPickup = delivery.payment.includes('pickup');

                if (!isPickup) {
                    // Delivery (show fee + driver)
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
                        } else {
                            // Pickup (no driver or fee)
                            detailsHTML += `
                    <div class="detail-row"><span class="detail-label">Pickup Type:</span> 
                        <span>${delivery.payment}</span>
                    </div>
                `;
                            confirmBtn.textContent = "Confirm Pickup";
                            confirmBtn.onclick = () => updateDeliveryStatus("Picked Up");
                        }


            } else if (currentStatus === "In Transit") {
                // Delivery in progress
                detailsHTML += `
            <div class="detail-row"><span class="detail-label">Shipping Fee:</span> <span>₱${shipFee.toFixed(2)}</span></div>
            <div class="detail-row"><span class="detail-label">Driver Name:</span> <span>${delivery.driver_name || 'N/A'}</span></div>
        `;
                confirmBtn.textContent = "Mark as Delivered";
                confirmBtn.onclick = () => updateDeliveryStatus("Delivered");

            } else if (currentStatus === "Picked Up") {
                // Already picked up
                detailsHTML += `
            <div class="detail-row"><span class="detail-label">Shipping Fee:</span> <span>₱${shipFee.toFixed(2)}</span></div>
            <div class="detail-row"><span class="detail-label">Driver Name:</span> <span>${delivery.driver_name || 'N/A'}</span></div>
        `;
                confirmBtn.style.display = "none";

            } else {
                // Delivered or cancelled
                detailsHTML += `
            <div class="detail-row"><span class="detail-label">Shipping Fee:</span> <span>₱${shipFee.toFixed(2)}</span></div>
            <div class="detail-row"><span class="detail-label">Driver Name:</span> <span>${delivery.driver_name || 'N/A'}</span></div>
        `;
                confirmBtn.style.display = "none";
            }

            // --- Add total + status ---
            detailsHTML += `
        <div class="detail-row"><span class="detail-label total">Total Price:</span> 
            <span id="totalPriceDisplay"><strong>₱${totalPrice.toFixed(2)}</strong></span>
        </div>
        <div class="detail-row"><span class="detail-label">Current Status:</span> <span>${delivery.delivery_status}</span></div>
    `;

            detailsContainer.innerHTML = detailsHTML;
            confirmBtn.style.display = (["Delivered", "Cancelled", "Picked Up"].includes(currentStatus)) ? "none" : "inline-block";
            modal.style.display = 'block';

            // --- Real-time total update ---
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
            if (!currentDelivery) return;

            const shippingFeeInput = document.getElementById('shippingFee');
            const driverNameInput = document.getElementById('driverName');
            const shippingFee = shippingFeeInput ? shippingFeeInput.value : currentDelivery.shipping_fee;
            const driverName = driverNameInput ? driverNameInput.value : currentDelivery.driver_name;
            const checkout_id = currentDelivery.checkout_id;

            const formData = new FormData();
            formData.append('action', 'update_delivery');
            formData.append('delivery_id', currentDelivery.delivery_id);
            formData.append('new_status', newStatus);
            formData.append('shipping_fee', shippingFee);
            formData.append('driverName', driverName);
            formData.append('checkout_id', checkout_id);

            fetch('delivery.php', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    alert(data.message);
                    if (data.success) {
                        closeDeliveryModal();
                        location.reload();
                    }
                })
                .catch(err => {
                    console.error('Error:', err);
                    alert('An error occurred while updating the delivery.');
                });
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('deliveryModal');
            if (event.target === modal) closeDeliveryModal();
        };
    </script>


</body>

</html>