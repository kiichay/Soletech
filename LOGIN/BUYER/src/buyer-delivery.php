<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php"); // redirect if not logged in
    exit;
}

$buyer_id = (int) $_SESSION["user_id"];

$servername = "localhost";
$username   = "root";
$password   = "1234";
$dbname     = "capstone";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

/*
 * Query deliveries for the logged-in buyer.
 * Using a prepared statement to avoid injection and properly bind the buyer id.
 * We also select shipping_fee and delivery_status so we can infer whether this
 * order is a delivery or a pickup (if shipping_fee is 0/null or status contains 'Pick').
 */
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
            WHERE c.buyer_id = ?
            ORDER BY d.delivery_id DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $buyer_id);
$stmt->execute();
$deliveries = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Deliveries & Pickups</title>
    <link href='https://fonts.googleapis.com/css?family=Poppins' rel='stylesheet'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Added sidebar CSS and updated color scheme to match brown/beige theme -->
    <link href="./styles/buyer-delivery.css" rel="stylesheet">
</head>

<body>
    <?php include './sidebar.php'; ?>
    <!-- Wrapped main content in container with left margin for sidebar -->
    <div class="main-content">
        <div class="container">
            <div class="header">
                <h1><i class="fas fa-truck"></i> My Deliveries & Pickups</h1>
            </div>

            <div class="filter-bar">
                <label for="statusFilter"><i class="fas fa-filter"></i> Filter by status:</label>
                <select id="statusFilter" onchange="filterDeliveries()">
                    <option value="all">All</option>
                    <option value="pending">Pending</option>>
                    <option value="in transit">In Transit</option>
                    <option value="delivered">Delivered</option>
                    <option value="picked up">Picked Up</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>


            <?php if ($deliveries && $deliveries->num_rows > 0): ?>
                <div class="delivery-grid" id="deliveryGrid"></div>
                <script>
                    // Export all deliveries to JS array
                    const allDeliveries = <?php
                                            $all_deliveries = [];
                                            while ($delivery = $deliveries->fetch_assoc()) {
                                                $all_deliveries[] = $delivery;
                                            }
                                            echo json_encode($all_deliveries, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_APOS);
                                            ?>;
                </script>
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
                    Delivery / Pickup Timeline
                </div>
                <div class="timeline" id="deliveryTimeline">
                    <!-- Populated by JavaScript -->
                </div>
            </div>
        </div>
    </div>

    <script>
        function normalizeStatus(status) {
            status = status ? status.toString().toLowerCase() : 'pending';
            // Map possible variants to canonical status strings
            if (status.includes('pending')) return 'pending';
            if (status.includes('ready for pickup')) return 'ready for pickup';
            if (status.includes('picked up')) return 'picked up';
            if (status.includes('in transit')) return 'in transit';
            if (status.includes('delivered')) return 'delivered';
            if (status.includes('cancelled')) return 'cancelled';
            return status;
        }

        function renderDeliveries(deliveries) {
            const grid = document.getElementById('deliveryGrid');
            grid.innerHTML = '';
            if (!deliveries.length) {
                grid.innerHTML = `
            <div class="empty-state">
                <i class="fas fa-box-open"></i>
                <h3>No deliveries found</h3>
                <p>There are no orders matching this filter.</p>
            </div>
        `;
                return;
            }
            deliveries.forEach(delivery => {
                // You can reuse your card-building PHP logic here, rewritten in JS.
                const status = delivery.delivery_status || 'Pending';
                const normStatus = normalizeStatus(status);
                const isPickup = (!delivery.shipping_fee || parseFloat(delivery.shipping_fee) === 0) || normStatus.includes('pick');
                const progress = (() => {
                    switch (normStatus) {
                        case 'pending':
                            return 20;
                        case 'pickup pending':
                            return 25;
                        case 'ready for pickup':
                            return 60;
                        case 'picked up':
                            return 100;
                        case 'in transit':
                            return 75;
                        case 'delivered':
                            return 100;
                        case 'cancelled':
                            return 0;
                        default:
                            return isPickup ? 25 : 25;
                    }
                })();
                const statusClass = 'status-' + normStatus.replace(/ /g, '-');
                grid.innerHTML += `
            <div class="delivery-card" onclick='openDeliveryModal(${JSON.stringify(delivery)})'>
                <div class="delivery-header">
                    <div class="delivery-id">#${delivery.delivery_id}</div>
                    <div class="status-badge ${statusClass}">
                        ${status}
                    </div>
                </div>
                <div class="delivery-info">
                    <div class="info-row">
                        <span class="info-label">Item:</span>
                        <span class="info-value">${delivery.item_name}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Quantity:</span>
                        <span class="info-value">${delivery.item_quantity}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">${isPickup ? 'Pickup Date:' : 'Delivery Date:'}</span>
                        <span class="info-value">${delivery.delivery_date}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Total:</span>
                        <span class="info-value">₱${parseFloat(delivery.total_price).toFixed(2)}</span>
                    </div>
                </div>
                <div class="delivery-progress">
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: ${progress}%"></div>
                    </div>
                    <div class="progress-text">
                        ${
                            normStatus === 'delivered' || normStatus === 'picked up'
                                ? 'Order completed successfully'
                                : normStatus === 'cancelled'
                                ? 'Order was cancelled'
                                : normStatus === 'in transit'
                                ? 'Your order is on the way'
                                : isPickup && normStatus === 'ready for pickup'
                                ? "Ready for pickup at the seller's location"
                                : isPickup && normStatus.includes('pick')
                                ? 'Waiting for pickup'
                                : 'Waiting for seller confirmation'
                        }
                    </div>
                </div>
            </div>
        `;
            });
        }

        function filterDeliveries() {
            const filter = document.getElementById('statusFilter').value;
            if (filter === 'all') {
                renderDeliveries(allDeliveries);
            } else {
                renderDeliveries(allDeliveries.filter(delivery => {
                    const status = normalizeStatus(delivery.delivery_status);
                    return status === filter;
                }));
            }
        }

        // Initial render
        if (typeof allDeliveries !== 'undefined') {
            renderDeliveries(allDeliveries);
        }

        /**
         * openDeliveryModal expects a delivery object.
         * We infer whether it's a pickup by checking shipping_fee and the delivery_status text.
         */
        function openDeliveryModal(delivery) {
            const modal = document.getElementById('deliveryModal');
            const modalTitle = document.getElementById('modalTitle');
            const orderDetails = document.getElementById('orderDetails');
            const paymentDetails = document.getElementById('paymentDetails');
            const timeline = document.getElementById('deliveryTimeline');

            modalTitle.textContent = `Delivery #${delivery.delivery_id}`;

            // Determine pickup vs delivery
            const shippingFee = parseFloat(delivery.shipping_fee) || 0;
            const statusText = (delivery.delivery_status || 'Pending').toString();
            const isPickup = (shippingFee === 0) || statusText.toLowerCase().includes('pick');

            // Order details
            orderDetails.innerHTML = `
                    <div class="detail-item">
                        <div class="detail-label">Item Name</div>
                        <div class="detail-value">${delivery.item_name || ''}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Size</div>
                        <div class="detail-value">${delivery.item_size || '-'}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Color</div>
                        <div class="detail-value">${delivery.item_color || '-'}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Quantity</div>
                        <div class="detail-value">${delivery.item_quantity || 1}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">${isPickup ? 'Pickup Date' : 'Delivery Date'}</div>
                        <div class="detail-value">${delivery.delivery_date || ''}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Current Status</div>
                        <div class="detail-value">
                            <span class="status-badge status-${(delivery.delivery_status || 'Pending').toLowerCase().replace(/ /g, '-')}">
                                ${delivery.delivery_status || 'Pending'}
                            </span>
                        </div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">${isPickup ? 'Pickup Location' : 'Delivery Address'}</div>
                        <div class="detail-value">${isPickup ? (delivery.address || 'Seller location (check order)') : (delivery.address || 'No address provided')}</div>
                    </div>
                    ${
                        !isPickup
                            ? `
                                <div class="detail-item">
                                    <div class="detail-label">Delivery Driver</div>
                                    <div class="detail-value">${delivery.driver_name || 'To be assigned'}</div>
                                </div>
                            `
                            : ''
                    }
                `;


            // Payment details
            const totalPrice = parseFloat(delivery.total_price) || 0;
            paymentDetails.innerHTML = `
                <div class="detail-item">
                    <div class="detail-label">Payment Method</div>
                    <div class="detail-value">${delivery.payment || '-'}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Item Price</div>
                    <div class="detail-value">₱${totalPrice.toFixed(2)}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Shipping Fee</div>
                    <div class="detail-value">₱${shippingFee.toFixed(2)}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Total Amount</div>
                    <div class="detail-value">₱${(totalPrice + shippingFee).toFixed(2)}</div>
                </div>
            `;

            // Build timeline differently for pickup vs delivery
            let timelineItems = [];
            if (isPickup) {
                // Pickup process
                timelineItems = [{
                        title: 'Order Placed',
                        status: 'completed',
                        time: 'Order received'
                    },
                    {
                        title: 'Order Confirmed',
                        status: statusText.toLowerCase() !== 'pending' ? 'completed' : 'pending',
                        time: statusText.toLowerCase() !== 'pending' ? 'Confirmed by seller' : 'Waiting for confirmation'
                    },
                    {
                        title: 'Ready for Pickup',
                        status: (statusText.toLowerCase().includes('ready') || statusText.toLowerCase().includes('ready for pickup')) ? 'completed' : (statusText.toLowerCase().includes('pickup') ? 'completed' : 'pending'),
                        time: (statusText.toLowerCase().includes('ready') ? 'Ready at the pickup location' : 'Not yet ready')
                    },
                    {
                        title: 'Picked Up',
                        status: (statusText.toLowerCase().includes('picked') || statusText.toLowerCase().includes('picked up')) ? 'completed' : 'pending',
                        time: (statusText.toLowerCase().includes('picked') ? 'Package picked up' : 'Not yet picked up')
                    },
                    {
                        title: 'Completed',
                        status: (statusText.toLowerCase().includes('picked') || statusText.toLowerCase().includes('completed') || statusText.toLowerCase().includes('delivered')) ? 'completed' : 'pending',
                        time: (statusText.toLowerCase().includes('picked') ? 'Order completed' : 'Waiting for pickup')
                    }
                ];

                if (statusText.toLowerCase() === 'cancelled') {
                    timelineItems = [{
                            title: 'Order Placed',
                            status: 'completed',
                            time: 'Order received'
                        },
                        {
                            title: 'Order Cancelled',
                            status: 'cancelled',
                            time: 'Order was cancelled'
                        }
                    ];
                }
            } else {
                // Delivery process
                timelineItems = [{
                        title: 'Order Placed',
                        status: 'completed',
                        time: 'Order received'
                    },
                    {
                        title: 'Order Confirmed',
                        status: statusText.toLowerCase() !== 'pending' ? 'completed' : 'pending',
                        time: statusText.toLowerCase() !== 'pending' ? 'Confirmed by seller' : 'Waiting for confirmation'
                    },
                    {
                        title: 'In Transit',
                        status: (statusText.toLowerCase() === 'in transit' || statusText.toLowerCase() === 'delivered') ? 'completed' : 'pending',
                        time: (statusText.toLowerCase() === 'in transit' || statusText.toLowerCase() === 'delivered' ? 'Package shipped' : 'Not yet shipped')
                    },
                    {
                        title: 'Delivered',
                        status: (statusText.toLowerCase() === 'delivered') ? 'completed' : 'pending',
                        time: (statusText.toLowerCase() === 'delivered' ? 'Package delivered' : 'Not yet delivered')
                    }
                ];

                if (statusText.toLowerCase() === 'cancelled') {
                    timelineItems = [{
                            title: 'Order Placed',
                            status: 'completed',
                            time: 'Order received'
                        },
                        {
                            title: 'Order Cancelled',
                            status: 'cancelled',
                            time: 'Order was cancelled'
                        }
                    ];
                }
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