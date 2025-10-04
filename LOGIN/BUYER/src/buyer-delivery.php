<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php"); // redirect if not logged in
    exit;
}

$buyer_id = $_SESSION["user_id"];
$buyer = "Hansen";

$servername = "localhost";
$username   = "root";
$password   = "1234";
$dbname     = "capstone";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$sql = "SELECT * FROM deliveries WHERE buyer = ? ORDER BY delivery_date DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $buyer);
$stmt->execute();
$deliveries = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Deliveries - Track Your Orders</title>
    <link href='https://fonts.googleapis.com/css?family=Poppins' rel='stylesheet'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Added sidebar CSS and updated color scheme to match brown/beige theme -->
    <link href="./styles/sidebar.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        /* Updated body background to match sidebar theme */
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #dbc4a1;
            /* soft beige matching sidebar theme */
            color: #333;
        }

        body::before {
            content: "";
            position: fixed;
            top: 0;
            left: 0;
            width: 20%;
            height: 100%;
            background-color: #5a3d2b;
            /* deep brown sidebar */
            z-index: -1;
        }

        /* Added main content wrapper with left margin for sidebar */
        .main-content {
            margin-left: 20%;
            /* Account for sidebar width */
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Updated header colors to match brown theme */
        .header {
            background: linear-gradient(135deg, #5a3d2b 0%, #b08968 100%);
            color: #f0e6d2;
            padding: 30px 0;
            text-align: center;
            margin-bottom: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(90, 61, 43, 0.3);
        }

        .header h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }

        .header p {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .delivery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        /* Updated delivery card styling with brown theme colors */
        .delivery-card {
            background: #f0e6d2;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(90, 61, 43, 0.2);
            transition: transform 0.2s, box-shadow 0.2s;
            cursor: pointer;
            border-left: 5px solid #b08968;
        }

        .delivery-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(90, 61, 43, 0.3);
            background: #e7c9a9;
        }

        .delivery-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        /* Updated delivery ID color to match theme */
        .delivery-id {
            font-weight: bold;
            font-size: 1.1rem;
            color: #5a3d2b;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        /* Updated status badge colors to match brown theme */
        .status-pending {
            background-color: #e7c9a9;
            color: #5a3d2b;
        }

        .status-in-transit {
            background-color: #c3a27f;
            color: #4b341e;
        }

        .status-delivered {
            background-color: #b08968;
            color: #f0e6d2;
        }

        .status-cancelled {
            background-color: #d4a574;
            color: #5a3d2b;
        }

        .delivery-info {
            margin-bottom: 15px;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 0.95rem;
        }

        .info-label {
            color: #7a5a47;
            font-weight: 500;
        }

        .info-value {
            font-weight: 600;
            color: #4b341e;
        }

        .delivery-progress {
            margin-top: 20px;
        }

        /* Updated progress bar colors to match theme */
        .progress-bar {
            width: 100%;
            height: 8px;
            background-color: #d4a574;
            border-radius: 4px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #5a3d2b, #b08968);
            transition: width 0.3s ease;
        }

        .progress-text {
            text-align: center;
            margin-top: 8px;
            font-size: 0.9rem;
            color: #7a5a47;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(90, 61, 43, 0.5);
        }

        /* Updated modal styling with theme colors */
        .modal-content {
            background-color: #f0e6d2;
            margin: 5% auto;
            padding: 30px;
            border-radius: 12px;
            width: 90%;
            max-width: 600px;
            position: relative;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: 0 8px 25px rgba(90, 61, 43, 0.4);
        }

        .close {
            color: #7a5a47;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            line-height: 1;
        }

        .close:hover {
            color: #5a3d2b;
        }

        .modal-header {
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e7c9a9;
        }

        .modal-title {
            font-size: 1.5rem;
            color: #5a3d2b;
            margin-bottom: 5px;
        }

        .detail-section {
            margin-bottom: 25px;
        }

        /* Updated section title color to match theme */
        .section-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: #5a3d2b;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .detail-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        /* Updated detail item background to match theme */
        .detail-item {
            background: #e7c9a9;
            padding: 12px;
            border-radius: 8px;
        }

        .detail-label {
            font-size: 0.85rem;
            color: #7a5a47;
            margin-bottom: 4px;
        }

        .detail-value {
            font-weight: 600;
            color: #4b341e;
        }

        .timeline {
            position: relative;
            padding-left: 30px;
        }

        .timeline::before {
            content: '';
            position: absolute;
            left: 15px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #d4a574;
        }

        .timeline-item {
            position: relative;
            margin-bottom: 20px;
        }

        /* Updated timeline item colors to match theme */
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -23px;
            top: 5px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #b08968;
        }

        .timeline-item.active::before {
            background: #5a3d2b;
        }

        .timeline-content {
            background: #e7c9a9;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #d4a574;
        }

        .timeline-title {
            font-weight: 600;
            margin-bottom: 5px;
            color: #4b341e;
        }

        .timeline-time {
            font-size: 0.85rem;
            color: #7a5a47;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #7a5a47;
            background: #f0e6d2;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(90, 61, 43, 0.1);
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            color: #c3a27f;
        }

        /* Updated responsive design for sidebar */
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
            }

            body::before {
                display: none;
            }

            .delivery-grid {
                grid-template-columns: 1fr;
            }

            .detail-grid {
                grid-template-columns: 1fr;
            }

            .header h1 {
                font-size: 2rem;
            }
        }
    </style>
</head>

<body>
    <?php include './sidebar.php'; ?>
    <!-- Wrapped main content in container with left margin for sidebar -->
    <div class="main-content">
        <div class="container">
            <div class="header">
                <h1><i class="fas fa-truck"></i> My Deliveries</h1>
                <p>Track your orders and delivery status</p>
            </div>

            <?php if ($deliveries && $deliveries->num_rows > 0): ?>
                <div class="delivery-grid">
                    <?php while ($delivery = $deliveries->fetch_assoc()): ?>
                        <?php
                        $status = $delivery['delivery_status'] ?? 'Pending';
                        $progress = 0;
                        switch ($status) {
                            case 'Pending':
                                $progress = 25;
                                break;
                            case 'In Transit':
                                $progress = 75;
                                break;
                            case 'Delivered':
                                $progress = 100;
                                break;
                            case 'Cancelled':
                                $progress = 0;
                                break;
                        }
                        ?>
                        <div class="delivery-card" onclick="openDeliveryModal(<?= htmlspecialchars(json_encode($delivery)) ?>)">
                            <div class="delivery-header">
                                <div class="delivery-id">#<?= htmlspecialchars($delivery['delivery_id']) ?></div>
                                <div class="status-badge status-<?= strtolower(str_replace(' ', '-', $status)) ?>">
                                    <?= htmlspecialchars($status) ?>
                                </div>
                            </div>

                            <div class="delivery-info">
                                <div class="info-row">
                                    <span class="info-label">Item:</span>
                                    <span class="info-value"><?= htmlspecialchars($delivery['item_name']) ?></span>
                                </div>
                                <div class="info-row">
                                    <span class="info-label">Quantity:</span>
                                    <span class="info-value"><?= htmlspecialchars($delivery['item_quantity']) ?></span>
                                </div>
                                <div class="info-row">
                                    <span class="info-label">Delivery Date:</span>
                                    <span class="info-value"><?= htmlspecialchars($delivery['delivery_date']) ?></span>
                                </div>
                                <div class="info-row">
                                    <span class="info-label">Total:</span>
                                    <span class="info-value">₱<?= number_format($delivery['total_price'], 2) ?></span>
                                </div>
                            </div>

                            <div class="delivery-progress">
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?= $progress ?>%"></div>
                                </div>
                                <div class="progress-text">
                                    <?php if ($status == 'Delivered'): ?>
                                        Order completed successfully
                                    <?php elseif ($status == 'Cancelled'): ?>
                                        Order was cancelled
                                    <?php elseif ($status == 'In Transit'): ?>
                                        Your order is on the way
                                    <?php else: ?>
                                        Waiting for seller confirmation
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-box-open"></i>
                    <h3>No deliveries found</h3>
                    <p>You haven't placed any orders yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Added detailed modal for buyer tracking -->
    <div id="deliveryModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeDeliveryModal()">&times;</span>
            <div class="modal-header">
                <h2 class="modal-title" id="modalTitle">Delivery Details</h2>
            </div>

            <div class="detail-section">
                <div class="section-title">
                    <i class="fas fa-box"></i>
                    Order Information
                </div>
                <div class="detail-grid" id="orderDetails">
                    <!-- Populated by JavaScript -->
                </div>
            </div>

            <div class="detail-section">
                <div class="section-title">
                    <i class="fas fa-credit-card"></i>
                    Payment & Pricing
                </div>
                <div class="detail-grid" id="paymentDetails">
                    <!-- Populated by JavaScript -->
                </div>
            </div>

            <div class="detail-section">
                <div class="section-title">
                    <i class="fas fa-route"></i>
                    Delivery Timeline
                </div>
                <div class="timeline" id="deliveryTimeline">
                    <!-- Populated by JavaScript -->
                </div>
            </div>
        </div>
    </div>

    <script>
        function openDeliveryModal(delivery) {
            const modal = document.getElementById('deliveryModal');
            const modalTitle = document.getElementById('modalTitle');
            const orderDetails = document.getElementById('orderDetails');
            const paymentDetails = document.getElementById('paymentDetails');
            const timeline = document.getElementById('deliveryTimeline');

            modalTitle.textContent = `Delivery #${delivery.delivery_id}`;

            orderDetails.innerHTML = `
                <div class="detail-item">
                    <div class="detail-label">Item Name</div>
                    <div class="detail-value">${delivery.item_name}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Size</div>
                    <div class="detail-value">${delivery.item_size}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Color</div>
                    <div class="detail-value">${delivery.item_color}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Quantity</div>
                    <div class="detail-value">${delivery.item_quantity}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Delivery Date</div>
                    <div class="detail-value">${delivery.delivery_date}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Current Status</div>
                    <div class="detail-value">
                        <span class="status-badge status-${(delivery.delivery_status || 'Pending').toLowerCase().replace(' ', '-')}">
                            ${delivery.delivery_status || 'Pending'}
                        </span>
                    </div>
                </div>
            `;

            paymentDetails.innerHTML = `
                <div class="detail-item">
                    <div class="detail-label">Payment Method</div>
                    <div class="detail-value">${delivery.payment}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Item Price</div>
                    <div class="detail-value">₱${parseFloat(delivery.total_price).toFixed(2)}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Shipping Fee</div>
                    <div class="detail-value">₱${delivery.shipping_fee ? parseFloat(delivery.shipping_fee).toFixed(2) : '0.00'}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Total Amount</div>
                    <div class="detail-value">₱${(parseFloat(delivery.total_price) + (parseFloat(delivery.shipping_fee) || 0)).toFixed(2)}</div>
                </div>
            `;

            const status = delivery.delivery_status || 'Pending';
            const timelineItems = [{
                    title: 'Order Placed',
                    status: 'completed',
                    time: 'Order received'
                },
                {
                    title: 'Order Confirmed',
                    status: status !== 'Pending' ? 'completed' : 'pending',
                    time: status !== 'Pending' ? 'Confirmed by seller' : 'Waiting for confirmation'
                },
                {
                    title: 'In Transit',
                    status: status === 'In Transit' || status === 'Delivered' ? 'completed' : 'pending',
                    time: status === 'In Transit' || status === 'Delivered' ? 'Package shipped' : 'Not yet shipped'
                },
                {
                    title: 'Delivered',
                    status: status === 'Delivered' ? 'completed' : 'pending',
                    time: status === 'Delivered' ? 'Package delivered' : 'Not yet delivered'
                }
            ];

            if (status === 'Cancelled') {
                timelineItems[1] = {
                    title: 'Order Cancelled',
                    status: 'cancelled',
                    time: 'Order was cancelled'
                };
                timelineItems[2].status = 'cancelled';
                timelineItems[3].status = 'cancelled';
            }

            timeline.innerHTML = timelineItems.map(item => `
                <div class="timeline-item ${item.status === 'completed' ? 'active' : ''}">
                    <div class="timeline-content">
                        <div class="timeline-title">${item.title}</div>
                        <div class="timeline-time">${item.time}</div>
                    </div>
                </div>
            `).join('');

            modal.style.display = 'block';
        }

        function closeDeliveryModal() {
            document.getElementById('deliveryModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('deliveryModal');
            if (event.target === modal) {
                closeDeliveryModal();
            }
        }
    </script>
</body>

</html>