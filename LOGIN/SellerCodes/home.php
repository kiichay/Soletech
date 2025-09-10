<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php"); // redirect if not logged in
    exit;
}

$seller_Id = $_SESSION["user_id"];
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
                        <div style="padding: 10px; height: 70px; width: 130px; background-color: #CECBC7; border-radius: 15px; text-align: center; font-size: 10px;"><p>COMPLETED ORDERS</p><h1 id="completed-orders"></h1></div>
                        <div style="padding: 10px; height: 70px; width: 130px; background-color: #CECBC7; border-radius: 15px; text-align: center; font-size: 10px;"><p>LAST MONTH INCOME</p><h1 id="last-income"></h1></div>
                        <div style="padding: 10px; height: 70px; width: 130px; background-color: #CECBC7; border-radius: 15px; text-align: center; font-size: 10px;"><p>CURRENT INCOME</p><h1 id="current-income"></h1></div>
                    </div>
                    </div>

                    <div id="inventoryTable" 
                    class="tab-content inventory hidden"
                    style="background-color: #978572ff; width: 300px; height: 200px;">
                    </div>
                </div>
            
                <div class="lastest-order-container">
                    <h1 style="padding: 5px; margin-left: 5px;">Lastest order</h1>
                    <table id="latest-Order"
                    style="border-collapse: separate; border-spacing: 0 5px; width: 860px; height: 150px; border-radius: 0 0 10px 10px; background-color: #e2d5c6ff; padding: 0 0 0 5px; overflow: scroll;">
                    </table>
                </div>
            </div>
            <div class="container-column">
                <div class="subscription-container">
                    <h1>Subscription</h1>
                </div>
                <div class="to-be-pickup-container">
                    <h1>To Be Pickup</h1>
                    <table id="to-be-pickup"
                    style="border-collapse: separate; border-spacing: 0 5px; width: 240px; height: 354px; border-radius: 0 0 10px 10px; background-color: #e2d5c6ff; overflow: scroll; padding-left: 3px;">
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

</script>
