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

                            // Build placeholders for the SQL IN clause dynamically
                            $placeholders = implode(',', array_fill(0, count($validTransactions), '?'));

                            // SQL query
                            $sql = "SELECT 
            d.delivery_id, 
            ci.product_name AS item_name, 
            ci.selected_size AS item_size, 
            ci.selected_color AS item_color, 
            ci.quantity AS item_quantity, 
            c.paymethod_date AS delivery_date, 
            c.payment_method AS payment, 
            c.full_name AS buyer, 
            c.total AS total_price,
            d.delivery_status,
            d.shipping_fee
        FROM deliveries d 
        LEFT JOIN checkout c ON c.checkout_id = d.checkout_id
        LEFT JOIN checkout_items ci ON ci.checkout_id = c.checkout_id
        WHERE d.delivery_status = ? 
          AND d.seller_id = ?
          AND c.payment_method IN ($placeholders)";

                            // Prepare statement
                            $stmt = $conn->prepare($sql);

                            // Bind parameters dynamically
                            $params = array_merge([$status, $seller_id], $validTransactions);

                            // MySQLi requires types string
                            $types = str_repeat('s', count($params)); // all strings

                            $stmt->bind_param($types, ...$params);
                            $stmt->execute();
                            $deliveries = $stmt->get_result();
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
        /* Added modal styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
        }

        .modal-content {
            background-color: #fefefe;
            margin: 5% auto;
            padding: 20px;
            border-radius: 8px;
            width: 80%;
            max-width: 600px;
            position: relative;
        }

        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }

        .close:hover {
            color: black;
        }

        .delivery-details {
            margin: 20px 0;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            margin: 10px 0;
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }

        .detail-label {
            font-weight: bold;
            color: #333;
        }

        .shipping-fee-input {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin: 10px 0;
        }

        .modal-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
        }

        .btn-confirm {
            background-color: #28a745;
            color: white;
        }

        .btn-cancel {
            background-color: #dc3545;
            color: white;
        }

        .btn-close {
            background-color: #6c757d;
            color: white;
        }

        .delivery-table tbody tr {
            cursor: pointer;
        }

        .delivery-table tbody tr:hover {
            background-color: #f8f9fa;
        }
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

                <!-- Delivery Table -->
                <div class="delivery-tabs">
                    <a href="delivery.php?delivery_status=Pending" class="delivery-tab <?= ($status == 'Pending' ? 'active' : '') ?>">Pending Delivery</a>
                    <a href="delivery.php?delivery_status=In Transit" class="delivery-tab <?= ($status == 'In Transit' ? 'active' : '') ?>">In Transit</a>
                    <a href="delivery.php?delivery_status=Delivered" class="delivery-tab <?= ($status == 'Delivered' ? 'active' : '') ?>">Delivered</a>
                </div>

                <!-- Card Container -->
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
                                <th>Total Price</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($deliveries && $deliveries->num_rows > 0): ?>
                                <?php while ($row = $deliveries->fetch_assoc()): ?>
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
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="10">No deliveries found for <?= htmlspecialchars($status) ?> status.</td>
                                </tr>
                            <?php endif; ?>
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
                <!-- Details will be populated by JavaScript -->
            </div>
            <div>
                <label for="shippingFee" class="detail-label">Shipping Fee:</label>
                <input type="number" id="shippingFee" class="shipping-fee-input" placeholder="Enter shipping fee" step="0.01" min="0">
            </div>
            <div class="modal-actions">
                <button class="btn btn-confirm" onclick="updateDeliveryStatus('In Transit')">Confirm Delivery</button>
                <button class="btn btn-cancel" onclick="updateDeliveryStatus('Cancelled')">Cancel Delivery</button>
                <button class="btn btn-close" onclick="closeDeliveryModal()">Close</button>
            </div>
        </div>
    </div>

    <script>
        let currentDelivery = null;

        function openDeliveryModal(delivery) {
            currentDelivery = delivery;
            const modal = document.getElementById('deliveryModal');
            const detailsContainer = document.getElementById('deliveryDetails');
            const shippingFeeInput = document.getElementById('shippingFee');

            // Populate delivery details
            detailsContainer.innerHTML = `
                <div class="detail-row">
                    <span class="detail-label">Delivery ID:</span>
                    <span>#${delivery.delivery_id}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Item Name:</span>
                    <span>${delivery.item_name}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Size:</span>
                    <span>${delivery.item_size}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Color:</span>
                    <span>${delivery.item_color}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Quantity:</span>
                    <span>${delivery.item_quantity}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Delivery Date:</span>
                    <span>${delivery.delivery_date}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Payment Method:</span>
                    <span>${delivery.payment}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Buyer:</span>
                    <span>${delivery.buyer}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Total Price:</span>
                    <span>₱${parseFloat(delivery.total_price).toFixed(2)}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Current Status:</span>
                    <span>${delivery.delivery_status || 'Pending'}</span>
                </div>
            `;

            // Set current shipping fee if exists
            shippingFeeInput.value = delivery.shipping_fee || '';

            modal.style.display = 'block';
        }

        function closeDeliveryModal() {
            document.getElementById('deliveryModal').style.display = 'none';
            currentDelivery = null;
        }

        function updateDeliveryStatus(newStatus) {
            if (!currentDelivery) return;

            const shippingFee = document.getElementById('shippingFee').value;

            const formData = new FormData();
            formData.append('action', 'update_delivery');
            formData.append('delivery_id', currentDelivery.delivery_id);
            formData.append('new_status', newStatus);
            formData.append('shipping_fee', shippingFee);

            fetch('delivery.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        closeDeliveryModal();
                        location.reload(); // Refresh the page to show updated data
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while updating the delivery.');
                });
        }

        // Close modal when clicking outside of it
        window.onclick = function(event) {
            const modal = document.getElementById('deliveryModal');
            if (event.target === modal) {
                closeDeliveryModal();
            }
        }
    </script>
</body>

</html>