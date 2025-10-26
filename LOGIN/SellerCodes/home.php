<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php"); // redirect if not logged in
    exit;
}

// Let's assume $_SESSION['plan'] is already set from DB (like "Free", "Premium", or "Enterprise")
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
    <title>Inventory</title>
    <link rel="stylesheet" href="css/sidebar.css">
    <link rel="stylesheet" href="css/home.css">
    <link href='https://fonts.googleapis.com/css?family=Poppins' rel='stylesheet'>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.9.4/Chart.js"></script>
    <script src="/LOGIN/SellerCodes/js/getSalesdata.js"></script>
    <script src="/LOGIN/SellerCodes/js/latestOrderdata.js"></script>
    <script src="/LOGIN/SellerCodes/js/getPickupDate.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>
    <div class="app-container">

        <?php include $_SERVER['DOCUMENT_ROOT'] . '/LOGIN/chatbot_widget.php'; ?>
        <?php include 'loyalty_customer.php'; ?>
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="logo">
                <img src="images/logo.png" alt="SoleTech Logo">
            </div>
            <nav class="menu">
                <ul>
                    <li><a href="home.php" class="active">Home</a></li>
                    <li><a href="myitems.php">My Items</a></li>
                    <li><a href="inventory.php">Inventory</a></li>
                    <li><a href="orders.php">Orders</a></li>
                    <li><a href="seller_inbox.php">Inbox</a></li>
                    <li><a href="notification.php">Notification</a></li>
                    <li><a href="delivery.php">Delivery</a></li>
                    <?php if (canAccess('designs')): ?>
                        <li><a href="designs.php">Designs</a></li>
                    <?php else: ?>
                        <li class="disabled-feature"><a href="#" onclick="alert('Upgrade to access Designs'); return false;">Designs 🔒</a></li>
                    <?php endif; ?>
                    <li class="logout-item"><a href="/LOGIN/logout.php">Logout</a></li>
                </ul>
            </nav>
        </aside>
        <div class="row-container">
            <div class="container">
                <div class="statistics-container">
                    <?php if ($is_free): ?>
                        <div onclick="openSubscriptionModal()"
                            style="height: 500px; display: flex; justify-content: center; align-items: center; background-color: #c0b6b7ff; color: #83121dff; border: 2px solid #f5c6cb; font-size: 20px; font-weight: 600; text-align: center; cursor: pointer; border-radius: 10px;">
                            This feature is not available.<br>Upgrade to access Statistics.
                        </div>
                    <?php else: ?>
                        <h1>Statistics</h1>

                        <div class="reports-tab">
                            <button class="tab-btn" onclick="Statistics('sales-container')">Sales</button>
                            <button class="tab-btn" onclick="Statistics('income')">Income</button>
                            <button class="tab-btn" onclick="Statistics('inventory')">Inventory</button>
                        </div>

                        <div class="date-month">
                            <span class="date-label">Select Month:</span>
                            <input type="month" onchange="filterByMonth(this.value)" id="eventDate" name="eventDate">
                        </div>

                        <div class="row-column" style="display: flex; flex-direction: row;">
                            <table id="salesTable" class="tab-content sales-container hidden"></table>

                            <div id="chartWrapper" class="tab-content sales-container hidden">
                                <canvas id="myChart"></canvas>
                            </div>
                        </div>

                        <div id="incomeTable" class="tab-content income hidden">
                            <canvas id="myBar"></canvas>
                            <div class="income-summary">
                                <div class="income-card">
                                    <p>COMPLETED ORDERS</p>
                                    <h1 id="completed-orders"></h1>
                                </div>
                                <div class="income-card">
                                    <p>LAST MONTH INCOME</p>
                                    <h1 id="last-income"></h1>
                                </div>
                                <div class="income-card">
                                    <p>MONTH INCOME</p>
                                    <h1 id="current-income"></h1>
                                </div>
                            </div>
                        </div>

                        <?php
                        $inventory_stats = $inventory_stats ?? [
                            'total_items' => 0,
                            'in_stock' => 0,
                            'low_stock' => 0,
                            'out_of_stock' => 0,
                            'total_value' => 0,
                            'low_stock_value' => 0
                        ];

                        $stock_in = $stock_in ?? ['item_quantity' => 0];
                        $out_delivery = $out_delivery ?? ['out_delivery' => 0];
                        $out_pickup = $out_pickup ?? ['out_pickup' => 0];
                        $stockout_items = $stockout_items ?? [];
                        ?>

                        <div id="inventoryTable" class="tab-content inventory inventory-section">
                            <div id="inventoryContent">
                                <div class="inventory-block levels-block">
                                    <h3>Stock Levels</h3>
                                    <div class="levels-grid">
                                        <div class="level-card level-total">
                                            <div id="total-items" class="level-value">
                                                <?= number_format($inventory_stats['total_items']) ?>
                                            </div>
                                            <div class="level-label">Total Items</div>
                                        </div>
                                        <div class="level-card level-instock">
                                            <div id="in-stock" class="level-value">
                                                <?= number_format($inventory_stats['in_stock']) ?>
                                            </div>
                                            <div class="level-label">In Stock</div>
                                        </div>
                                        <div class="level-card level-lowstock">
                                            <div id="low-stock" class="level-value">
                                                <?= number_format($inventory_stats['low_stock']) ?>
                                            </div>
                                            <div class="level-label">Low Stock</div>
                                        </div>
                                        <div class="level-card level-outstock">
                                            <div id="out-of-stock" class="level-value">
                                                <?= number_format($inventory_stats['out_of_stock']) ?>
                                            </div>
                                            <div class="level-label">Out of Stock</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="inventory-block movement-block">
                                    <h3>Stock Movement</h3>
                                    <div class="movement-in">
                                        <h4 class="movement-in-title">Incoming Stock</h4>
                                        <div class="movement-row">
                                            <span class="movement-label">Production:</span>
                                            <span id="production-in" class="movement-value">
                                                +<?= number_format($stock_in['item_quantity']) ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="movement-out">
                                        <h4 class="movement-out-title">Outgoing Stock</h4>
                                        <div class="movement-row">
                                            <span class="movement-label">Delivered:</span>
                                            <span id="consumption-out" class="movement-value">
                                                -<?= number_format($out_delivery['out_delivery']) ?>
                                            </span>
                                        </div>
                                        <div class="movement-row">
                                            <span class="movement-label">Picked up:</span>
                                            <span id="transfers-out" class="movement-value">
                                                -<?= number_format($out_pickup['out_pickup']) ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <div class="inventory-block value-block">
                                    <h3>Inventory Value</h3>
                                    <div class="value-total">
                                        <div id="total-value" class="value-main">
                                            ₱<?= number_format($inventory_stats['total_value'], 2) ?>
                                        </div>
                                        <div class="value-label">Total Value</div>
                                    </div>
                                    <div class="value-row">
                                        <span class="value-label">Low Stock Value:</span>
                                        <span id="low-stock-value" class="value-low">
                                            ₱<?= number_format($inventory_stats['low_stock_value'], 2) ?>
                                        </span>
                                    </div>
                                    <div class="value-row">
                                        <span class="value-label">Dead Stock:</span>
                                        <span id="dead-stock-value" class="value-dead">
                                            ₱<?= number_format($inventory_stats['total_value'] * 0.05, 2) ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="inventory-block stockout-block">
                                    <h3>Stockouts</h3>
                                    <div id="stockouts-list" class="stockouts-list">
                                        <?php if (empty($stockout_items)): ?>
                                            <div class="stockouts-empty">No items out of stock</div>
                                        <?php else: ?>
                                            <?php foreach ($stockout_items as $index => $item): ?>
                                                <div class="stockout-row <?= $index < count($stockout_items) - 1 ? 'stockout-border' : ''; ?>">
                                                    <div>
                                                        <div class="stockout-name"><?= htmlspecialchars($item['shoe_name']) ?></div>
                                                        <div class="stockout-sku">SKU: <?= htmlspecialchars($item['sku'] ?? 'N/A') ?></div>
                                                    </div>
                                                    <div class="stockout-date">
                                                        <?= !empty($item['created_at']) ? date('M j', strtotime($item['created_at'])) : '' ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>


            <div class="lastest-order-container">
                <h1 class="latest-order-title">Latest order</h1>
                <table id="latest-Order">
                </table>
            </div>
        </div>
        <div class="container-column">
            <div class="subscription-container">
                <h1>Subscription</h1>
                <!-- Replaced inline subscription content with modal trigger -->
                <div id="subscription-summary">
                    <div id="current-plan-summary" class="current-plan-summary">
                        <div class="plan-summary-label">Current Plan</div>
                        <div id="plan-name-summary" class="plan-summary-name">Loading...</div>
                        <div id="plan-price-summary" class="plan-summary-price"></div>
                        <div id="next-billing-summary" class="plan-summary-billing"></div>
                    </div>
                    <button id="manage-subscription-btn" class="btn-primary" onclick="openSubscriptionModal()">
                        Manage Subscription
                    </button>
                </div>
            </div>

            <!-- Added subscription modal -->
            <div id="subscription-modal" class="modal" style="display: none;">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2>Manage Subscription</h2>
                        <span class="close" onclick="closeSubscriptionModal()">&times;</span>
                    </div>
                    <div class="modal-body">
                        <div id="current-plan" class="modal-current-plan">
                            <div class="modal-plan-info">
                                <div class="modal-plan-label">Current Plan</div>
                                <div id="plan-name" class="modal-plan-name">Loading...</div>
                                <div id="plan-price" class="modal-plan-price"></div>
                                <div id="next-billing" class="modal-plan-billing"></div>
                            </div>
                            <div id="plan-actions" class="modal-plan-actions">
                                <button id="upgrade-btn" class="btn-primary" onclick="showPlans()">View Plans</button>
                                <button id="cancel-btn" class="btn-danger" onclick="cancelSubscription()">Cancel</button>
                            </div>
                        </div>

                        <div id="plans-list" style="display: none;">
                            <h3 class="modal-plans-title">Available Plans</h3>
                            <div id="plans-container"></div>
                            <button class="btn-secondary" onclick="hidePlans()">Back to Current Plan</button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="to-be-pickup-container">
                <h1 class="pickup-title">To Be Pickup</h1>
                <table id="to-be-pickup"></table>
            </div>
        </div>
    </div>
    </div>
</body>

</html>

<script>
    // Inventory tab show/hide based on month selection
    document.addEventListener('DOMContentLoaded', function() {
        // Hide inventory table initially
        document.getElementById('inventoryTable').classList.remove('active');
        // Listen to month picker changes
        document.getElementById('eventDate').addEventListener('change', function() {
            if (this.value) {
                document.getElementById('inventoryTable').classList.add('active');
            } else {
                document.getElementById('inventoryTable').classList.remove('active');
            }
        });

        // If user switches tabs, also hide inventory if no month selected
        document.querySelectorAll('.tab-btn').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                if (btn.textContent.trim().toLowerCase() === 'inventory') {
                    const monthVal = document.getElementById('eventDate').value;
                    if (!monthVal) {
                        document.getElementById('inventoryTable').classList.remove('active');
                    }
                }
            });
        });
    });

    function Statistics(tabName) {
        const contents = document.querySelectorAll('.tab-content');
        contents.forEach(content => content.classList.add('hidden'));

        const activeContents = document.querySelectorAll('.' + tabName);
        activeContents.forEach(content => content.classList.remove('hidden'));

        const buttons = document.querySelectorAll('.tab-btn');
        buttons.forEach(btn => btn.classList.remove('active-btn'));

        event.target.classList.add('active-btn');
    }
    let subscriptionData = null;

    // Load subscription data when page loads
    document.addEventListener('DOMContentLoaded', function() {
        loadSubscriptionData();
    });

    async function loadSubscriptionData() {
        try {
            const response = await fetch('get_subscription_data.php');
            const data = await response.json();

            if (data.error) {
                console.error('Error loading subscription data:', data.error);
                return;
            }

            subscriptionData = data;
            displayCurrentSubscription(data.current_subscription);
            displaySubscriptionSummary(data.current_subscription);

        } catch (error) {
            console.error('Error:', error);
        }
    }

    function displaySubscriptionSummary(subscription) {
        const planNameEl = document.getElementById('plan-name-summary');
        const planPriceEl = document.getElementById('plan-price-summary');
        const nextBillingEl = document.getElementById('next-billing-summary');

        if (subscription && subscription.plan_id) {
            planNameEl.textContent = subscription.plan_name;
            planPriceEl.textContent = `₱${parseFloat(subscription.price).toFixed(2)}/month`;

            if (subscription.status === 'cancelled') {
                nextBillingEl.textContent = 'Cancelled - Click to manage';
            } else if (subscription.next_billing) {
                const billingDate = new Date(subscription.next_billing);
                nextBillingEl.textContent = `Next billing: ${billingDate.toLocaleDateString()}`;
            }
        } else {
            planNameEl.textContent = 'No active plan';
            planPriceEl.textContent = '';
            nextBillingEl.textContent = 'Choose a plan to get started';
        }
    }

    function displayCurrentSubscription(subscription) {
        const planNameEl = document.getElementById('plan-name');
        const planPriceEl = document.getElementById('plan-price');
        const nextBillingEl = document.getElementById('next-billing');
        const cancelBtn = document.getElementById('cancel-btn');

        if (subscription && subscription.plan_id) {
            planNameEl.textContent = subscription.plan_name;
            planPriceEl.textContent = `₱${parseFloat(subscription.price).toFixed(2)}/month`;

            if (subscription.status === 'cancelled') {
                nextBillingEl.textContent = 'Cancelled';
                cancelBtn.textContent = 'Reactivate';
                cancelBtn.onclick = () => reactivateSubscription();
            } else if (subscription.next_billing) {
                const billingDate = new Date(subscription.next_billing);
                nextBillingEl.textContent = `Next billing: ${billingDate.toLocaleDateString()}`;
            }
        } else {
            planNameEl.textContent = 'No active plan';
            planPriceEl.textContent = '';
            nextBillingEl.textContent = 'Choose a plan to get started';
            cancelBtn.style.display = 'none';
        }
    }

    function openSubscriptionModal() {
        document.getElementById('subscription-modal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }

    function closeSubscriptionModal() {
        document.getElementById('subscription-modal').style.display = 'none';
        document.body.style.overflow = 'auto';
        hidePlans();
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('subscription-modal');
        if (event.target === modal) {
            closeSubscriptionModal();
        }
    }

    function showPlans() {
        const plansList = document.getElementById('plans-list');
        const currentPlan = document.getElementById('current-plan');
        const plansContainer = document.getElementById('plans-container');

        plansContainer.innerHTML = '';

        subscriptionData.plans.forEach(plan => {
            const features = plan.features ? plan.features.split('|') : [];
            const planDiv = document.createElement('div');
            planDiv.className = 'plan-card';

            const isCurrentPlan = subscriptionData.current_subscription &&
                subscriptionData.current_subscription.plan_id == plan.id;

            planDiv.innerHTML = `
            <div class="plan-title">${plan.name}</div>
            <div class="plan-price">₱${parseFloat(plan.price).toFixed(2)}/month</div>
            <div class="plan-features">
                ${features.map(feature => `• ${feature.trim()}`).join('<br>')}
            </div>
            ${isCurrentPlan ? '<span class="current-badge">Current Plan</span>' : ''}
        `;

            if (isCurrentPlan) {
                planDiv.classList.add('current');
                planDiv.style.cursor = "default";
            } else {
                planDiv.onclick = () => subscribeToPlan(plan.id, plan.name);
            }

            plansContainer.appendChild(planDiv);
        });

        plansList.style.display = 'block';
        currentPlan.style.display = 'none';
    }

    function hidePlans() {
        document.getElementById('plans-list').style.display = 'none';
        document.getElementById('current-plan').style.display = 'block';
    }

    async function subscribeToPlan(planId, planName) {
        if (confirm(`Subscribe to ${planName} plan?`)) {
            try {
                const response = await fetch('update_subscription.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        plan_id: planId,
                        action: 'subscribe'
                    })
                });

                const result = await response.json();

                if (result.success) {
                    alert('Subscription updated successfully!');
                    loadSubscriptionData();
                    hidePlans();
                } else {
                    alert('Error updating subscription: ' + result.error);
                }

            } catch (error) {
                console.error('Error:', error);
                alert('Error updating subscription');
            }
        }
    }

    async function cancelSubscription() {
        if (confirm('Are you sure you want to cancel your subscription?')) {
            try {
                const response = await fetch('update_subscription.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        plan_id: null,
                        action: 'cancel'
                    })
                });

                const result = await response.json();

                if (result.success) {
                    alert('Subscription cancelled successfully!');
                    loadSubscriptionData();
                } else {
                    alert('Error cancelling subscription: ' + result.error);
                }

            } catch (error) {
                console.error('Error:', error);
                alert('Error cancelling subscription');
            }
        }
    }

    async function reactivateSubscription() {
        if (confirm('Reactivate your subscription?')) {
            try {
                const response = await fetch('update_subscription.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        plan_id: null,
                        action: 'reactivate'
                    })
                });

                const result = await response.json();

                if (result.success) {
                    alert('Subscription reactivated successfully!');
                    loadSubscriptionData();
                } else {
                    alert('Error reactivating subscription: ' + result.error);
                }

            } catch (error) {
                console.error('Error:', error);
                alert('Error reactivating subscription');
            }
        }
    }

    async function subscribeToPlan(planId, planName) {
        if (confirm(`Proceed to payment for ${planName} plan?`)) {
            // Example: Redirect to payment page
            window.location.href = `payment.php?plan_id=${planId}`;
        }
    }
</script>