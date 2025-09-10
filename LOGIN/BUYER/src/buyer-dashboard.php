<?php 
include './db-connect.php'; 
include './Backend/dashboard.php'; // Backend logic for fetching data
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Buyer Dashboard</title>
    <link href="./output.css" rel="stylesheet">
    <link href="./styles/buyer-dashboard.css" rel="stylesheet">
</head>
<body class="flex h-screen bg-[#dbc4a1]">
    <!-- Sidebar -->
    <?php include './sidebar.php'; ?>

    <div class="flex-1 flex flex-col ml-1/5">
        <!-- Navbar -->
        <?php include './navbar.php'; ?>

        <main class="main-content flex-grow p-8">

            <!-- Best Selling Products Section -->
            <div class="section-title text-2xl font-bold mb-2">Best Selling Products</div>
            <div class="text-sm text-gray-200 mt-2 mb-4">Recommended Products</div>

            <div class="product-list grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-6">
                <?php if ($bestSellingResult && $bestSellingResult->num_rows > 0): ?>
                    <?php while($row = $bestSellingResult->fetch_assoc()): ?>
                        <div class="product-item bg-white rounded-lg shadow-lg overflow-hidden transform hover:scale-105 transition-transform duration-300 ease-in-out relative">
                            <?php
                                // Calculate discount price and display sale banner
                                $discountedPrice = $row['shoe_price'] - ($row['shoe_price'] * $row['shoe_sale']);
                                $discountPercentage = $row['shoe_sale'] * 100;
                            ?>

                            <?php if ($row['shoe_sale'] > 0): ?>
                                <div class="sale-banner absolute top-0 left-0 bg-red-500 text-white px-2 py-1 text-xs font-bold uppercase">Sale <?php echo number_format($discountPercentage, 0); ?>% OFF</div>
                            <?php endif; ?>

                            <img src="<?php echo htmlspecialchars($row['shoe_image']); ?>" alt="<?php echo htmlspecialchars($row['shoe_name']); ?>" class="w-full h-48 object-cover" />

                            <div class="product-info p-4">
                                <h3 class="text-lg font-semibold text-[#3E2723]"><?php echo htmlspecialchars($row['shoe_name']); ?></h3>

                                <?php if ($row['shoe_sale'] > 0): ?>
                                    <p class="text-xl font-bold text-[#b08968]">Php <?php echo number_format($discountedPrice, 2); ?></p>
                                    <p class="text-base font-semibold line-through text-gray-500">Php <?php echo number_format($row['shoe_price'], 2); ?></p>
                                <?php else: ?>
                                    <p class="text-base font-bold text-[#3E2723]">Php <?php echo number_format($row['shoe_price'], 2); ?></p>
                                <?php endif; ?>

                                <!-- <p class="text-sm text-gray-500">Checkouts: <?php echo htmlspecialchars($row['total_sales_quantity']); ?></p>
                                <p class="text-sm text-gray-500">Rating: <?php echo htmlspecialchars(number_format($row['average_rating'], 2)); ?> / 5</p> -->
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-center text-gray-500">No best-selling products available</p>
                <?php endif; ?>
            </div>

            <!-- Latest Products Section -->
            <div class="section-title text-2xl font-bold mb-2 mt-8">Latest Products</div>
            <div class="text-sm text-gray-200 mt-2 mb-4">Top picks</div>

            <div class="product-list grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-6">
                <?php if ($latestProductsResult && $latestProductsResult->num_rows > 0): ?>
                    <?php while($row = $latestProductsResult->fetch_assoc()): ?>
                        <div class="product-item bg-white rounded-lg shadow-lg overflow-hidden transform hover:scale-105 transition-transform duration-300 ease-in-out relative">
                            <?php
                                // Calculate discount price and display sale banner
                                $discountedPrice = $row['shoe_price'] - ($row['shoe_price'] * $row['shoe_sale']);
                                $discountPercentage = $row['shoe_sale'] * 100;
                            ?>

                            <?php if ($row['shoe_sale'] > 0): ?>
                                <div class="sale-banner absolute top-0 left-0 bg-red-500 text-white px-2 py-1 text-xs font-bold uppercase">Sale <?php echo number_format($discountPercentage, 0); ?>% OFF</div>
                            <?php endif; ?>

                            <img src="<?php echo htmlspecialchars($row['shoe_image']); ?>" alt="<?php echo htmlspecialchars($row['shoe_name']); ?>" class="w-full h-48 object-cover" />

                            <div class="product-info p-4">
                                <h3 class="text-lg font-semibold text-[#3E2723]"><?php echo htmlspecialchars($row['shoe_name']); ?></h3>
                                
                                <?php if ($row['shoe_sale'] > 0): ?>
                                    <p class="text-xl font-bold text-[#b08968]">Php <?php echo number_format($discountedPrice, 2); ?></p>
                                    <p class="text-base font-semibold line-through text-gray-500">Php <?php echo number_format($row['shoe_price'], 2); ?></p>
                                <?php else: ?>
                                    <p class="text-base font-bold text-[#3E2723]">Php <?php echo number_format($row['shoe_price'], 2); ?></p>
                                <?php endif; ?>

                                <!-- <p class="text-sm text-gray-500">Sales: <?php echo htmlspecialchars($row['total_sales_quantity']); ?></p>
                                <p class="text-sm text-gray-500">Rating: <?php echo htmlspecialchars(number_format($row['average_rating'], 2)); ?> / 5</p> -->
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-center text-gray-500">No latest products available</p>
                <?php endif; ?>
            </div>

        </main>
    </div>

    <script src="./scripts/buyer-dashboard.js"></script>
</body>
</html>

<?php $conn->close(); ?>
