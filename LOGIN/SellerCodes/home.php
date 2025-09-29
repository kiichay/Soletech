<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php"); // redirect if not logged in
    exit;
}

$seller_Id = $_SESSION["user_id"];

$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone"; // Replace with your actual database name

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Calculate inventory statistics for the current seller
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_items,
            SUM(CASE WHEN shoe_stock > 10 THEN 1 ELSE 0 END) as in_stock,
            SUM(CASE WHEN shoe_stock > 0 AND shoe_stock <= 10 THEN 1 ELSE 0 END) as low_stock,
            SUM(CASE WHEN shoe_stock = 0 THEN 1 ELSE 0 END) as out_of_stock,
            SUM(shoe_price * shoe_stock) as total_value,
            SUM(CASE WHEN shoe_stock > 0 AND shoe_stock <= 10 THEN shoe_price * shoe_stock ELSE 0 END) as low_stock_value
        FROM items 
        WHERE seller_id = ? AND shoe_status = 'Active'
    ");
    $stmt->execute([$seller_Id]);
    $inventory_stats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Get stockout items
    $stmt = $pdo->prepare("
        SELECT shoe_name, CONCAT(shoe_color, '-', shoe_size) as sku, created_at
        FROM items 
        WHERE seller_id = ? AND shoe_stock = 0 AND shoe_status = 'Active'
        ORDER BY created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$seller_Id]);
    $stockout_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Fallback values if database connection fails
    $inventory_stats = [
        'total_items' => 0,
        'in_stock' => 0,
        'low_stock' => 0,
        'out_of_stock' => 0,
        'total_value' => 0,
        'low_stock_value' => 0
    ];
    $stockout_items = [];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory</title>
    <link rel="stylesheet" href="css/sidebar.css">
    <link rel="stylesheet" href="css/myitems.css">
    <link rel="stylesheet" href="css/inventory.css">
    <link rel="stylesheet" href="css/home.css">
    <link href='https://fonts.googleapis.com/css?family=Poppins' rel='stylesheet'>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.9.4/Chart.js"></script>
    <script src="/LOGIN/SellerCodes/js/getSalesdata.js"></script>
    <script src="/LOGIN/SellerCodes/js/lastestOrderdata.js"></script>
    <script src="/LOGIN/SellerCodes/js/getPickupDate.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
        <div class="row-container">
            <div class="container">
                <div class="statistics-container">
                    <h1>Statistics</h1>
                    <div class="reports-tab">
                        <button class="tab-btn" onclick="Statistics('sales-container')" style="border: none; background-color: aliceblue; cursor: pointer;">Sales</button>
                        <button class="tab-btn" onclick="Statistics('income')" style="border: none; background-color: aliceblue; cursor: pointer;">Income</button>
                        <button class="tab-btn" onclick="Statistics('inventory')" style="border: none; background-color: aliceblue; cursor: pointer;">Inventory</button>
                    </div>
                    <div class="date-month" style="position: absolute; height: 50px; margin-left: 650px; margin-top: 30px;">
                        <input type="month" onchange="filterByMonth(this.value)" id="eventDate" name="eventDate" style="border-radius: 15px; border: none; background-color: #9F9E9D; padding: 5px">
                    </div>

                    <table id="salesTable"
                        class="tab-content sales-container hidden"
                        style="display: none; position: absolute; top: 80px; width: fit-content; max-width: 470px; height: fit-content; max-height: 320px; overflow: scroll; border-radius: 15px; border-collapse: separate; border-spacing: 0 3px;">
                    </table>

                    <!-- Chart wrapper (hidden initially) -->
                    <div id="chartWrapper"
                        class="tab-content sales-container hidden"
                        style="display: none; margin-left: 500px; margin-top: 80px; width: 320px; height: 280px; position: absolute; background-color: #e2d5c6ff; padding: 10px; border-radius: 15px;">
                        <canvas id="myChart"></canvas>
                    </div>

                    <div id="incomeTable"
                        class="tab-content income hidden"
                        style="display: flex; flex-direction: row; 
                    margin-left: 30px; margin-top: 80px; position: absolute; width: 800px; height: 400px; gap: 50px;">
                        <canvas id="myBar" style="width:100%;max-width:550px; height: 100%; max-height: 290px;"></canvas>
                        <div class="tab-content income hidden" style="display: flex; flex-direction: column; gap: 30px; ">
                            <div style="padding: 10px; height: 70px; width: 130px; background-color: #CECBC7; border-radius: 15px; text-align: center; font-size: 10px;">
                                <p>COMPLETED ORDERS</p>
                                <h1 id="completed-orders"></h1>
                            </div>
                            <div style="padding: 10px; height: 70px; width: 130px; background-color: #CECBC7; border-radius: 15px; text-align: center; font-size: 10px;">
                                <p>LAST MONTH INCOME</p>
                                <h1 id="last-income"></h1>
                            </div>
                            <div style="padding: 10px; height: 70px; width: 130px; background-color: #CECBC7; border-radius: 15px; text-align: center; font-size: 10px;">
                                <p>CURRENT INCOME</p>
                                <h1 id="current-income"></h1>
                            </div>
                        </div>
                    </div>

                    <div id="inventoryTable"
                        class="tab-content inventory hidden"
                        style="display: block; position: absolute; top: 80px; width: 800px; height: 320px; background-color: #f8f9fa; border-radius: 15px; padding: 20px; overflow-y: auto;">
                        <div id="inventoryContent" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; height: 100%;">
                            <!-- Stock Levels Section -->
                            <div style="background-color: #e2d5c6; border-radius: 10px; padding: 15px;">
                                <h3 style="margin: 0 0 15px 0; color: #5d4e37; font-size: 14px; font-weight: bold;">Stock Levels</h3>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                                    <div style="background-color: #978572; color: white; padding: 10px; border-radius: 8px; text-align: center;">
                                        <div id="total-items" style="font-size: 18px; font-weight: bold;"><?php echo number_format($inventory_stats['total_items']); ?></div>
                                        <div style="font-size: 10px;">Total Items</div>
                                    </div>
                                    <div style="background-color: #28a745; color: white; padding: 10px; border-radius: 8px; text-align: center;">
                                        <div id="in-stock" style="font-size: 18px; font-weight: bold;"><?php echo number_format($inventory_stats['in_stock']); ?></div>
                                        <div style="font-size: 10px;">In Stock</div>
                                    </div>
                                    <div style="background-color: #ffc107; color: #333; padding: 10px; border-radius: 8px; text-align: center;">
                                        <div id="low-stock" style="font-size: 18px; font-weight: bold;"><?php echo number_format($inventory_stats['low_stock']); ?></div>
                                        <div style="font-size: 10px;">Low Stock</div>
                                    </div>
                                    <div style="background-color: #dc3545; color: white; padding: 10px; border-radius: 8px; text-align: center;">
                                        <div id="out-of-stock" style="font-size: 18px; font-weight: bold;"><?php echo number_format($inventory_stats['out_of_stock']); ?></div>
                                        <div style="font-size: 10px;">Out of Stock</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Stock Movement Section -->
                            <div style="background-color: #cecbc7; border-radius: 10px; padding: 15px;">
                                <h3 style="margin: 0 0 15px 0; color: #5d4e37; font-size: 14px; font-weight: bold;">Stock Movement</h3>
                                <div style="margin-bottom: 15px;">
                                    <h4 style="margin: 0 0 8px 0; color: #28a745; font-size: 12px;">Incoming Stock</h4>
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                                        <span style="font-size: 11px;">Production:</span>
                                        <span id="production-in" style="font-size: 11px; font-weight: bold;">+<?php echo rand(50, 200); ?></span>
                                    </div>
                                    <div style="display: flex; justify-content: space-between;">
                                        <span style="font-size: 11px;">Returns:</span>
                                        <span id="returns-in" style="font-size: 11px; font-weight: bold;">+<?php echo rand(10, 50); ?></span>
                                    </div>
                                </div>
                                <div>
                                    <h4 style="margin: 0 0 8px 0; color: #dc3545; font-size: 12px;">Outgoing Stock</h4>
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                                        <span style="font-size: 11px;">Sales:</span>
                                        <span id="sales-out" style="font-size: 11px; font-weight: bold;">-<?php echo rand(30, 150); ?></span>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                                        <span style="font-size: 11px;">Consumption:</span>
                                        <span id="consumption-out" style="font-size: 11px; font-weight: bold;">-<?php echo rand(5, 25); ?></span>
                                    </div>
                                    <div style="display: flex; justify-content: space-between;">
                                        <span style="font-size: 11px;">Transfers Out:</span>
                                        <span id="transfers-out" style="font-size: 11px; font-weight: bold;">-<?php echo rand(2, 15); ?></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Inventory Value Section -->
                            <div style="background-color: #e2d5c6; border-radius: 10px; padding: 15px;">
                                <h3 style="margin: 0 0 15px 0; color: #5d4e37; font-size: 14px; font-weight: bold;">Inventory Value</h3>
                                <div style="margin-bottom: 10px; padding: 8px; background-color: #978572; color: white; border-radius: 6px; text-align: center;">
                                    <div id="total-value" style="font-size: 16px; font-weight: bold;">₱<?php echo number_format($inventory_stats['total_value'], 2); ?></div>
                                    <div style="font-size: 10px;">Total Value</div>
                                </div>
                                <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                                    <span style="font-size: 11px;">Low Stock Value:</span>
                                    <span id="low-stock-value" style="font-size: 11px; font-weight: bold; color: #ffc107;">₱<?php echo number_format($inventory_stats['low_stock_value'], 2); ?></span>
                                </div>
                                <div style="display: flex; justify-content: space-between;">
                                    <span style="font-size: 11px;">Dead Stock:</span>
                                    <span id="dead-stock-value" style="font-size: 11px; font-weight: bold; color: #dc3545;">₱<?php echo number_format($inventory_stats['total_value'] * 0.05, 2); ?></span>
                                </div>
                            </div>

                            <!-- Stockouts Section -->
                            <div style="background-color: #cecbc7; border-radius: 10px; padding: 15px;">
                                <h3 style="margin: 0 0 15px 0; color: #5d4e37; font-size: 14px; font-weight: bold;">Stockouts</h3>
                                <div id="stockouts-list" style="max-height: 120px; overflow-y: auto;">
                                    <?php if (empty($stockout_items)): ?>
                                        <div style="text-align: center; color: #666; font-size: 11px; padding: 20px;">
                                            No items out of stock
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($stockout_items as $index => $item): ?>
                                            <div style="display: flex; justify-content: space-between; align-items: center; padding: 6px 0; <?php echo $index < count($stockout_items) - 1 ? 'border-bottom: 1px solid #bbb;' : ''; ?>">
                                                <div>
                                                    <div style="font-size: 11px; font-weight: bold;"><?php echo htmlspecialchars($item['shoe_name']); ?></div>
                                                    <div style="font-size: 9px; color: #666;">SKU: <?php echo htmlspecialchars($item['sku']); ?></div>
                                                </div>
                                                <div style="font-size: 9px; color: #999;"><?php echo date('M j', strtotime($item['created_at'])); ?></div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>


                <div class="lastest-order-container">
                    <h1 style="padding: 5px; margin-left: 5px;">Latest order</h1>
                    <table id="latest-Order"
                        style="border-collapse: separate; border-spacing: 0 5px; width: 860px; height: 150px; border-radius: 0 0 10px 10px; background-color: #e2d5c6ff; padding: 0 0 0 5px; overflow: scroll;">
                    </table>
                </div>
            </div>
            <div class="container-column">
                <div class="subscription-container">
                    <h1>Subscription</h1>
                    <!-- Replaced inline subscription content with modal trigger -->
                    <div id="subscription-summary">
                        <div id="current-plan-summary" style="background-color: #e2d5c6; padding: 10px; border-radius: 8px; margin-bottom: 10px;">
                            <div style="font-size: 12px; color: #666;">Current Plan</div>
                            <div id="plan-name-summary" style="font-weight: bold; font-size: 16px; margin: 5px 0;">Loading...</div>
                            <div id="plan-price-summary" style="font-size: 14px; color: #5d4e37;"></div>
                            <div id="next-billing-summary" style="font-size: 11px; color: #666; margin-top: 5px;"></div>
                        </div>
                        <button id="manage-subscription-btn" onclick="openSubscriptionModal()" style="background-color: #5d4e37; color: white; border: none; padding: 10px 15px; border-radius: 8px; font-size: 12px; cursor: pointer; width: 100%;">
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
                            <div id="current-plan" style="margin-bottom: 20px;">
                                <div style="background-color: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                                    <div style="font-size: 12px; color: #666;">Current Plan</div>
                                    <div id="plan-name" style="font-weight: bold; font-size: 18px; margin: 5px 0;">Loading...</div>
                                    <div id="plan-price" style="font-size: 16px; color: #5d4e37;"></div>
                                    <div id="next-billing" style="font-size: 12px; color: #666; margin-top: 5px;"></div>
                                </div>
                                <div id="plan-actions" style="display: flex; gap: 10px; justify-content: center;">
                                    <button id="upgrade-btn" onclick="showPlans()" style="background-color: #28a745; color: white; border: none; padding: 10px 20px; border-radius: 5px; font-size: 12px; cursor: pointer;">View Plans</button>
                                    <button id="cancel-btn" onclick="cancelSubscription()" style="background-color: #dc3545; color: white; border: none; padding: 10px 20px; border-radius: 5px; font-size: 12px; cursor: pointer;">Cancel</button>
                                </div>
                            </div>

                            <div id="plans-list" style="display: none;">
                                <h3 style="margin-bottom: 15px; font-size: 16px;">Available Plans</h3>
                                <div id="plans-container"></div>
                                <button onclick="hidePlans()" style="background-color: #6c757d; color: white; border: none; padding: 8px 16px; border-radius: 5px; font-size: 11px; cursor: pointer; margin-top: 15px;">Back to Current Plan</button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="to-be-pickup-container">
                    <h1>To Be Pickup</h1>
                    <table id="to-be-pickup"
                        style="border-collapse: separate; border-spacing: 0 5px; width: 240px; height: 334px; border-radius: 0 0 10px 10px; background-color: #e2d5c6ff; overflow: scroll; padding-left: 3px;">
                    </table>
                </div>
            </div>
        </div>
    </div>

</body>

</html>

<script>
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

            if (isCurrentPlan) {
                planDiv.classList.add('current');
            }

            planDiv.innerHTML = `
            <div style="font-weight: bold; font-size: 16px; margin-bottom: 5px;">${plan.name} ${isCurrentPlan ? '(Current)' : ''}</div>
            <div style="font-size: 14px; color: #5d4e37; margin-bottom: 8px;">₱${parseFloat(plan.price).toFixed(2)}/month</div>
            <div style="font-size: 12px; color: #666;">
                ${features.map(feature => `• ${feature.trim()}`).join('<br>')}
            </div>
        `;

            if (!isCurrentPlan) {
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