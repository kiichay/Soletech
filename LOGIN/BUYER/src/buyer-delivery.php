<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php");
    exit;
}

$buyer_id = (int) $_SESSION['user_id'];

$servername = "localhost";
$username   = "root";
$password   = "1234";
$dbname     = "capstone";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

/*
 * Build $all_deliveries array:
 * - Query deliveries joined with checkout for this buyer
 * - For each delivery, fetch checkout_items LEFT JOIN items
 * - Decode items.shoe_image (JSON array) and set 'image' => first image full path
 */

// Query deliveries
$sql = "SELECT
            d.delivery_id,
            c.checkout_id,
            c.payMethod_date AS delivery_date,    -- note: column spelling from your DB earlier
            c.payment_method AS payment,
            c.full_name AS buyer,
            c.total AS total_price,
            CONCAT(c.street_address,', ',c.barangay,', ',c.city,', ',c.province,', ',c.region) AS address,
            d.delivery_status,
            d.shipping_fee,
            d.driver_name,
            pt.amount,
            c.created_at
        FROM deliveries d
        JOIN checkout c ON c.checkout_id = d.checkout_id
        LEFT JOIN payment_transactions pt ON pt.order_id = c.checkout_id
        WHERE c.buyer_id = ?
        ORDER BY c.checkout_id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $buyer_id);
$stmt->execute();
$deliveries = $stmt->get_result();

$all_deliveries = [];

while ($row = $deliveries->fetch_assoc()) {
    $checkout_id = (int)$row['checkout_id'];

    $itemsStmt = $conn->prepare("
        SELECT ci.product_id, ci.product_name, ci.selected_size, ci.selected_color, ci.quantity, ci.product_price,
               i.shoe_image
        FROM checkout_items ci
        LEFT JOIN items i ON i.shoe_id = ci.product_id
        WHERE ci.checkout_id = ?
    ");
    $itemsStmt->bind_param("i", $checkout_id);
    $itemsStmt->execute();
    $itemsResult = $itemsStmt->get_result();

    $items = [];
    while ($it = $itemsResult->fetch_assoc()) {
        // default placeholder
        $image = 'img/logo.png';

        if (!empty($it['shoe_image'])) {
            $decoded = json_decode($it['shoe_image'], true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded) && !empty($decoded)) {
                // DB values look like "uploads/items/filename.jpg"
                // final path you said: ../../SellerCodes/uploads/items/
                // If decoded item already contains "uploads/items/...", we prefix SellerCodes root
                $first = $decoded[0];
                // normalize slashes and remove leading slash
                $first = ltrim(str_replace('\\', '/', $first), '/');

                // If the stored path already contains 'uploads/items', just prefix SellerCodes
                if (strpos($first, 'uploads/items') !== false || strpos($first, 'uploads/') !== false) {
                    $image = '../../SellerCodes/' . $first;
                } else {
                    // fallback: assume filename only
                    $image = '../../SellerCodes/uploads/items/' . $first;
                }
            }
        }

        $items[] = [
            'product_id' => (int)$it['product_id'],
            'product_name' => $it['product_name'],
            'selected_size' => $it['selected_size'],
            'selected_color' => $it['selected_color'],
            'quantity' => (int)$it['quantity'],
            'product_price' => isset($it['product_price']) ? $it['product_price'] : 0,
            'image' => $image
        ];
    }
    $itemsStmt->close();

    $total_qty = 0;
    foreach ($items as $it) $total_qty += $it['quantity'];

    // normalize delivery_status to a string (null-safe)
    $delivery_status = $row['delivery_status'] ?? 'Pending';

    $formattedDate = '';
    if (!empty($row['delivery_date'])) {
        $formattedDate = date("F j, Y", strtotime($row['delivery_date']));
    }

    $all_deliveries[] = [
        'delivery_id' => (int)$row['delivery_id'],
        'checkout_id' => (int)$row['checkout_id'],
        'delivery_date' => $formattedDate,
        'payment' => $row['payment'],
        'buyer' => $row['buyer'],
        'total_price' => $row['total_price'],
        'amount' => $row['amount'],
        'address' => $row['address'],
        'delivery_status' => $delivery_status,
        'shipping_fee' => $row['shipping_fee'],
        'driver_name' => $row['driver_name'],
        'created_at' => $row['created_at'],
        'items' => $items,
        'item_quantity' => $total_qty
    ];
}

$stmt->close();

?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>My Deliveries & Pickups</title>
    <link href="https://fonts.googleapis.com/css?family=Poppins:400,600,700" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="./styles/buyer-delivery.css">
</head>

<body>
    <?php include './sidebar.php';
    $conn->close(); ?>
    <div class="main-content">
        <div class="container">
            <div class="header">
                <h1><i class="fas fa-truck"></i> My Deliveries & Pickups</h1>
                <p>Track your deliveries and pick up orders here.</p>
            </div>

            <div class="delivery-tabs">
                <button class="tab active" data-status="all">All</button>
                <button class="tab" data-status="pending">Pending</button>
                <button class="tab" data-status="ready for pickup">Ready for Pickup</button>
                <button class="tab" data-status="in transit">In Transit</button>
                <button class="tab" data-status="delivered">Delivered</button>
                <button class="tab" data-status="picked up">Picked Up</button>
                <button class="tab" data-status="cancelled">Cancelled</button>
            </div>

            <?php if (!empty($all_deliveries)): ?>
                <div class="delivery-grid" id="deliveryGrid" aria-live="polite"></div>
                <script>
                    // provide data for the UI
                    const allDeliveries = <?= json_encode($all_deliveries, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                </script>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-box-open" style="font-size:40px; color:#c3a27f;"></i>
                    <h3>No deliveries found</h3>
                    <p>You haven't placed any orders yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal (hidden by default) -->
    <div id="deliveryModal" class="modal" role="dialog" aria-modal="true" aria-hidden="true">
        <div class="modal-content" role="document">
            <div class="modal-header">
                <div>
                    <div class="modal-title" id="modalTitle">Delivery Details</div>
                    <div style="font-size:.9rem; color:#7a5a47;" id="modalSub"></div>
                </div>
                <div class="close" aria-label="Close modal" onclick="closeDeliveryModal()">&times;</div>
            </div>

            <div class="detail-section">
                <div class="section-title"><i class="fas fa-box"></i> Order Information</div>
                <div class="detail-grid" id="orderDetails"></div>
            </div>

            <div class="detail-section">
                <div class="section-title"><i class="fas fa-credit-card"></i> Payment & Pricing</div>
                <div class="detail-grid" id="paymentDetails"></div>
            </div>

            <div class="detail-section">
                <div class="section-title"><i class="fas fa-route"></i> Delivery / Pickup Timeline</div>
                <div class="timeline" id="deliveryTimeline"></div>
            </div>
        </div>
    </div>

    <script>
        document.querySelectorAll(".delivery-tabs .tab").forEach(tab => {
            tab.addEventListener("click", () => {

                // Remove active tab highlight
                document.querySelectorAll(".delivery-tabs .tab")
                    .forEach(t => t.classList.remove("active"));

                tab.classList.add("active");

                const status = tab.dataset.status.toLowerCase();
                filterByStatus(status);

            });
        });

        function filterByStatus(filterStatus) {
            const cards = document.querySelectorAll(".delivery-card");

            cards.forEach(card => {
                const cardStatus = card.dataset.status.toLowerCase();

                if (filterStatus === "all" || cardStatus === filterStatus) {
                    card.style.display = "block";
                } else {
                    card.style.display = "none";
                }
            });
        }

        /* Helper functions */
        function normalizeStatus(status) {
            status = status ? String(status).toLowerCase() : 'pending';
            if (status.includes('pickup pending')) return 'ready for pickup';
            if (status.includes('picked up')) return 'picked up';
            if (status.includes('in transit')) return 'in transit';
            if (status.includes('delivered')) return 'delivered';
            if (status.includes('cancelled')) return 'cancelled';
            if (status.includes('pending')) return 'pending';
            return status;
        }

        function prettyStatus(norm) {
            switch (norm) {
                case 'pickup pending':
                    return 'Ready for pickup';
                case 'picked up':
                    return 'Picked Up';
                case 'in transit':
                    return 'In Transit';
                case 'delivered':
                    return 'Delivered';
                case 'cancelled':
                    return 'Cancelled';
                case 'pending':
                    return 'Pending';
                default:
                    return norm.split(' ').map(s => s.charAt(0).toUpperCase() + s.slice(1)).join(' ');
            }
        }

        function escapeHtml(s) {
            if (s === null || typeof s === 'undefined') return '';
            return String(s)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        /* Render functions (DOM-based, not innerHTML templates where possible) */
        function renderDeliveries(deliveries) {
            const grid = document.getElementById('deliveryGrid');
            grid.innerHTML = '';
            if (!Array.isArray(deliveries) || deliveries.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'empty-state';
                empty.innerHTML = '<i class="fas fa-box-open" style="font-size:36px; color:#c3a27f;"></i><h3>No deliveries found</h3><p>There are no orders matching this filter.</p>';
                grid.appendChild(empty);
                return;
            }

            deliveries.forEach((delivery, idx) => {
                const normStatus = normalizeStatus(delivery.delivery_status || 'pending');
                const displayStatus = prettyStatus(normStatus);
                const payment = (delivery.payment || "").toLowerCase();
                const isPickup = payment.includes("pickup");
                const amount = (delivery.amount || 0);

                // Card
                const card = document.createElement('div');
                card.className = 'delivery-card';
                card.tabIndex = 0;
                card.setAttribute('role', 'button');
                card.dataset.status = normStatus;
                card.addEventListener('click', () => openDeliveryModal(idx));
                card.addEventListener('keypress', (e) => {
                    if (e.key === 'Enter') openDeliveryModal(idx);
                });

                // Thumb
                const thumbCol = document.createElement('div');
                thumbCol.className = 'thumb-col';
                const img = document.createElement('img');
                img.className = 'card-thumb';
                img.src = (delivery.items && delivery.items[0] && delivery.items[0].image) ? delivery.items[0].image : 'img/logo.png';
                img.alt = delivery.items && delivery.items[0] ? delivery.items[0].product_name : 'product';
                img.onerror = function() {
                    this.src = 'img/logo.png';
                };
                thumbCol.appendChild(img);

                // Info
                const info = document.createElement('div');
                info.className = 'delivery-info';

                const header = document.createElement('div');
                header.className = 'delivery-header';
                const idDiv = document.createElement('div');
                idDiv.className = 'delivery-id';
                idDiv.textContent = '#' + (delivery.checkout_id ?? delivery.checkout_id ?? '—');

                const statusSpan = document.createElement('div');
                statusSpan.className = 'status-badge ' + ('status-' + normStatus.replace(/\s+/g, '-'));
                // safe fallback
                const statusClass = 'status-' + normStatus.replace(/\s+/g, '-');
                if (['status-pending', 'status-pickup-pending', 'status-in-transit', 'status-delivered', 'status-picked-up', 'status-cancelled'].includes(statusClass)) {
                    statusSpan.classList.add(statusClass);
                } else {
                    statusSpan.classList.add('status-other');
                }
                statusSpan.textContent = displayStatus;

                header.appendChild(idDiv);
                header.appendChild(statusSpan);

                const itemRow = document.createElement('div');
                itemRow.className = 'info-row';
                const lblItem = document.createElement('div');
                lblItem.className = 'info-label';
                lblItem.textContent = 'Item:';
                const valItem = document.createElement('div');
                valItem.className = 'info-value';
                const firstName = (delivery.items && delivery.items[0]) ? delivery.items[0].product_name : 'No items';
                const extra = delivery.items && delivery.items.length > 1 ? ` + ${delivery.items.length - 1} more` : '';
                valItem.textContent = firstName + extra;
                itemRow.appendChild(lblItem);
                itemRow.appendChild(valItem);

                const qtyRow = document.createElement('div');
                qtyRow.className = 'info-row';
                const lblQty = document.createElement('div');
                lblQty.className = 'info-label';
                lblQty.textContent = 'Quantity:';
                const valQty = document.createElement('div');
                valQty.className = 'info-value';
                valQty.textContent = delivery.item_quantity || 0;
                qtyRow.appendChild(lblQty);
                qtyRow.appendChild(valQty);

                const dateRow = document.createElement('div');
                dateRow.className = 'info-row';
                const lblDate = document.createElement('div');
                lblDate.className = 'info-label';
                lblDate.textContent = isPickup ? 'Pickup Date:' : 'Delivery Date:';
                const valDate = document.createElement('div');
                valDate.className = 'info-value';
                valDate.textContent = delivery.delivery_date || '';
                dateRow.appendChild(lblDate);
                dateRow.appendChild(valDate);

                const totalRow = document.createElement('div');
                totalRow.className = 'info-row';

                const lblTotal = document.createElement('div');
                lblTotal.className = 'info-label';
                lblTotal.textContent = 'Total:';

                const valTotal = document.createElement('div');
                valTotal.className = 'info-value';

                // Parse numbers safely
                const subtotal = parseFloat(delivery.total_price || 0);
                const shippingFee = parseFloat(delivery.shipping_fee || 0);

                // If pickup → no shipping fee
                const finalTotal = isPickup ? subtotal : subtotal + shippingFee - amount;

                valTotal.textContent = '₱' + Math.round(finalTotal).toFixed(2);

                totalRow.appendChild(lblTotal);
                totalRow.appendChild(valTotal);

                info.appendChild(header);
                info.appendChild(itemRow);
                info.appendChild(qtyRow);
                info.appendChild(dateRow);
                info.appendChild(totalRow);

                // Progress
                const progressWrap = document.createElement('div');
                progressWrap.className = 'delivery-progress';
                const progressBar = document.createElement('div');
                progressBar.className = 'progress-bar';
                const progressFill = document.createElement('div');
                progressFill.className = 'progress-fill';

                let progressVal = 25;
                switch (normStatus) {
                    case 'pending':
                        progressVal = 20;
                        break;
                    case 'pickup pending':
                        progressVal = 60;
                        break;
                    case 'picked up':
                        progressVal = 100;
                        break;
                    case 'in transit':
                        progressVal = 75;
                        break;
                    case 'delivered':
                        progressVal = 100;
                        break;
                    case 'cancelled':
                        progressVal = 0;
                        break;
                    default:
                        progressVal = isPickup ? 25 : 25;
                }
                progressFill.style.width = progressVal + '%';
                progressBar.appendChild(progressFill);

                const progressText = document.createElement('div');
                progressText.className = 'progress-text';
                let pText = 'Waiting for seller confirmation';
                if (normStatus === 'delivered' || normStatus === 'picked up') pText = 'Order completed successfully';
                else if (normStatus === 'cancelled') pText = 'Order was cancelled';
                else if (normStatus === 'in transit') pText = 'Your order is on the way';
                else if (isPickup && normStatus === 'pickup pending') pText = "Ready for pickup at the seller's location";
                progressText.textContent = pText;

                progressWrap.appendChild(progressBar);
                progressWrap.appendChild(progressText);

                card.appendChild(thumbCol);
                card.appendChild(info);
                card.appendChild(progressWrap);

                grid.appendChild(card);
            });
        }
        /* Open modal using index (safe) */
        // Declare variables before using them

        function openDeliveryModal(index) {
            const delivery = allDeliveries[index]
            if (!delivery) return console.error("Delivery not found", index)

            const modal = document.getElementById("deliveryModal")
            const modalTitle = document.getElementById("modalTitle")
            const modalSub = document.getElementById("modalSub")
            const orderDetails = document.getElementById("orderDetails")
            const paymentDetails = document.getElementById("paymentDetails")
            const timeline = document.getElementById("deliveryTimeline")

            modalTitle.textContent = `Delivery #${delivery.checkout_id}`
            modalSub.textContent = `Checkout #${delivery.checkout_id} · ${delivery.payment || ""}`

            const shippingFee = Number.parseFloat(delivery.shipping_fee || 0)
            const rawStatus = delivery.delivery_status || "Pending"
            const normStatus = normalizeStatus(rawStatus)

            // ✅ FIXED PICKUP LOGIC
            const payment = (delivery.payment || "").toLowerCase()
            const isPickup =
                payment.includes("pickup") ||
                normStatus.includes("pickup pending") ||
                normStatus.includes("picked up")

            // Order details (left/right)
            orderDetails.innerHTML = ""
            const left = document.createElement("div")
            const right = document.createElement("div")
            const items = delivery.items || []

            // LEFT column (product items)
            const productsList = document.createElement("div")
            productsList.className = "products-list"

            if (items.length === 0) {
                productsList.innerHTML = '<div style="padding:12px;">No item details</div>'
            } else {
                items.forEach((it) => {
                    const pi = document.createElement("div")
                    pi.className = "product-item"

                    const img = document.createElement("img")
                    img.className = "product-item-image"
                    img.src = it.image || "img/logo.png"
                    img.alt = it.product_name || "item"
                    img.onerror = function() {
                        this.src = "img/logo.png"
                    }

                    const info = document.createElement("div")
                    info.className = "product-item-info"
                    const name = document.createElement("div")
                    name.className = "product-item-name"
                    name.textContent = it.product_name || ""
                    const details = document.createElement("div")
                    details.className = "product-item-details"
                    const size = it.selected_size ? "Size: " + it.selected_size : ""
                    const color = it.selected_color ? (it.selected_size ? " | " : "") + "Color: " + it.selected_color : ""
                    details.textContent = size + color
                    const qty = document.createElement("div")
                    qty.className = "product-item-quantity"
                    qty.textContent = "Qty: " + (it.quantity || 0)

                    const price = document.createElement("div")
                    price.className = "product-item-price"
                    price.textContent = "₱" + Number.parseFloat(it.product_price || 0).toFixed(2)

                    info.appendChild(name)
                    info.appendChild(details)
                    info.appendChild(qty)

                    pi.appendChild(img)
                    pi.appendChild(info)
                    pi.appendChild(price)

                    productsList.appendChild(pi)
                })
            }

            left.appendChild(productsList)

            // RIGHT COLUMN details
            const rightDetails = document.createElement("div")
            rightDetails.style.display = "grid"
            rightDetails.style.gridTemplateColumns = "1fr"
            rightDetails.style.gap = "10px"

            function makeDetail(label, value) {
                const el = document.createElement("div")
                el.className = "detail-item"
                const lbl = document.createElement("div")
                lbl.className = "detail-label"
                lbl.textContent = label
                const val = document.createElement("div")
                val.className = "detail-value"
                val.textContent = value
                el.appendChild(lbl)
                el.appendChild(val)
                return el
            }

            const addressVal = isPickup ?
                delivery.address || "Seller location (check order)" :
                delivery.address || "No address provided"

            rightDetails.appendChild(makeDetail("Total Quantity", delivery.item_quantity || 0))
            rightDetails.appendChild(makeDetail(isPickup ? "Pickup Date" : "Delivery Date", delivery.delivery_date || ""))
            rightDetails.appendChild(makeDetail("Current Status", prettyStatus(normStatus)))
            rightDetails.appendChild(makeDetail(isPickup ? "Pickup Location" : "Delivery Address", addressVal))

            // Hide driver on pickup
            if (!isPickup) rightDetails.appendChild(makeDetail("Delivery Driver", delivery.driver_name || "To be assigned"))

            orderDetails.appendChild(left)
            orderDetails.appendChild(rightDetails)

            // PAYMENT DETAILS
            paymentDetails.innerHTML = ""
            paymentDetails.appendChild(makeDetail("Payment Method", delivery.payment || "-"))
            paymentDetails.appendChild(makeDetail("Item Price", "₱" + Number.parseFloat(delivery.total_price || 0).toFixed(2)))

            const shippingFeeVal = Number.parseFloat(delivery.shipping_fee || 0)
            paymentDetails.appendChild(makeDetail("Shipping Fee", shippingFeeVal > 0 ? "₱" + shippingFeeVal.toFixed(2) : "₱0.00"))

            const amountPaid = Number.parseFloat(delivery.amount || 0)
            paymentDetails.appendChild(makeDetail("Amount Paid", amountPaid > 0 ? "₱" + Math.round(amountPaid).toFixed(2) : "₱0.00"))

            const grandTotal = Number.parseFloat(delivery.total_price || 0) + shippingFeeVal - amountPaid
            paymentDetails.appendChild(makeDetail("Grand Total", "₱" + Math.round(grandTotal).toFixed(2)))

            // TIMELINE
            timeline.innerHTML = ""
            const timelineItems = []

            if (isPickup) {
                timelineItems.push({
                    title: "Order Placed",
                    active: true,
                    time: "Order received"
                })
                timelineItems.push({
                    title: "Order Confirmed",
                    active: rawStatus.toLowerCase() !== "pending",
                    time: rawStatus.toLowerCase() !== "pending" ? "Confirmed by seller" : "Waiting for confirmation",
                })
                timelineItems.push({
                    title: "Ready for Pickup",
                    active: rawStatus.toLowerCase().includes("pickup pending"),
                    time: rawStatus.toLowerCase().includes("pickup pending") ? "Ready at pickup location" : "Not yet ready",
                })
                timelineItems.push({
                    title: "Picked Up",
                    active: rawStatus.toLowerCase().includes("picked"),
                    time: rawStatus.toLowerCase().includes("picked") ? "Package picked up" : "Not yet picked up",
                })
                timelineItems.push({
                    title: "Completed",
                    active: normStatus.includes("picked up"),
                    time: normStatus.includes("picked up") ? "Order completed" : "Waiting for pickup",
                })
            } else {
                timelineItems.push({
                    title: "Order Placed",
                    active: true,
                    time: "Order received"
                })
                timelineItems.push({
                    title: "Order Confirmed",
                    active: rawStatus.toLowerCase() !== "pending",
                    time: rawStatus.toLowerCase() !== "pending" ? "Confirmed by seller" : "Waiting for confirmation",
                })
                timelineItems.push({
                    title: "In Transit",
                    active: rawStatus.toLowerCase() === "in transit" || rawStatus.toLowerCase() === "delivered",
                    time: rawStatus.toLowerCase() === "in transit" || rawStatus.toLowerCase() === "delivered" ?
                        "Package shipped" : "Not yet shipped",
                })
                timelineItems.push({
                    title: "Delivered",
                    active: rawStatus.toLowerCase() === "delivered",
                    time: rawStatus.toLowerCase() === "delivered" ? "Package delivered" : "Not yet delivered",
                })
            }

            timelineItems.forEach((it) => {
                const el = document.createElement("div")
                el.className = "timeline-item" + (it.active ? " active" : "")
                el.innerHTML = `<div class="timeline-title">${escapeHtml(it.title)}</div>
                        <div class="timeline-time">${escapeHtml(it.time)}</div>`
                timeline.appendChild(el)
            })

            modal.style.display = "flex"
            modal.setAttribute("aria-hidden", "false")
        }


        /* Close modal */
        function closeDeliveryModal() {
            const modal = document.getElementById('deliveryModal');
            modal.style.display = 'none';
            modal.setAttribute('aria-hidden', 'true');
        }

        /* Close when clicking outside content */
        window.addEventListener('click', function(e) {
            const modal = document.getElementById('deliveryModal');
            if (!modal) return;
            if (e.target === modal) closeDeliveryModal();
        });

        /* initial render */
        if (typeof allDeliveries !== 'undefined') renderDeliveries(allDeliveries);
    </script>
</body>

</html>