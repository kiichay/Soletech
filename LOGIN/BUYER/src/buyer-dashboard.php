<?php 
include './db-connect.php'; 
include './Backend/dashboard.php'; // Backend logic for fetching data

// Function to get first image from JSON array and fix path
function getFirstImage($imageJson) {
    if (empty($imageJson)) {
        return './images/placeholder.jpg';
    }
    
    $images = json_decode($imageJson, true);
    if (is_array($images) && !empty($images)) {
        $firstImage = $images[0];
        
        // Debug: Check what the image path looks like
        error_log("Original image path: " . $firstImage);
        
        // Based on your structure, seller uploads are in SellerCodes/uploads/
        // and buyer is in BUYER/src/, so we need to go up two levels and into SellerCodes
        
        if (strpos($firstImage, 'uploads/') === 0) {
            // Path like: uploads/items/image.jpg
            $adjustedPath = '../../SellerCodes/' . $firstImage;
        } else if (strpos($firstImage, './uploads/') === 0) {
            // Path like: ./uploads/items/image.jpg
            $adjustedPath = '../../SellerCodes/' . substr($firstImage, 2);
        } else {
            // Try to construct the path
            $adjustedPath = '../../SellerCodes/uploads/items/' . basename($firstImage);
        }
        
        error_log("Adjusted image path: " . $adjustedPath);
        
        // Check if file exists
        if (file_exists($adjustedPath)) {
            return $adjustedPath;
        } else {
            error_log("Image file not found: " . $adjustedPath);
            return './images/placeholder.jpg';
        }
    }
    
    // If not JSON, treat as single image path and adjust
    $adjustedPath = '../../SellerCodes/' . $imageJson;
    if (file_exists($adjustedPath)) {
        return $adjustedPath;
    }
    
    return './images/placeholder.jpg';
}

// Function to format how long ago an item was created
function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 86400) { // Less than 1 day
        $hours = floor($time / 3600);
        if ($hours < 1) {
            return "Just added";
        } else if ($hours == 1) {
            return "1 hour ago";
        } else {
            return $hours . " hours ago";
        }
    } else { // More than 1 day
        $days = floor($time / 86400);
        if ($days == 1) {
            return "1 day ago";
        } else {
            return $days . " days ago";
        }
    }
}

// Function to prepare complete product data
function prepareProductData($row) {
    return [
        'shoe_id' => $row['shoe_id'] ?? '',
        'shoe_name' => $row['shoe_name'] ?? 'Unknown Product',
        'shoe_description' => $row['shoe_description'] ?? 'No description available',
        'shoe_material' => $row['shoe_material'] ?? 'Not specified',
        'shoe_category' => $row['shoe_category'] ?? 'General',
        'shoe_type' => $row['shoe_type'] ?? 'Shoes',
        'shoe_price' => $row['shoe_price'] ?? '0',
        'shoe_stock' => $row['shoe_stock'] ?? '0',
        'shoe_color' => $row['shoe_color'] ?? '[]',
        'shoe_size' => $row['shoe_size'] ?? '[]',
        'shoe_sale' => $row['shoe_sale'] ?? '0',
        'shoe_image' => $row['shoe_image'] ?? '[]',
        'shoe_status' => $row['shoe_status'] ?? 'Active',
        'shipping_fee' => $row['shipping_fee'] ?? '0',
        'wholesale_price' => $row['wholesale_price'] ?? '0',
        'created_at' => $row['created_at'] ?? date('Y-m-d H:i:s'),
        'seller_id' => $row['seller_id'] ?? '',
        'average_rating' => $row['average_rating'] ?? '0',
        'shoe_sold' => $row['shoe_sold'] ?? '0', 
        'total_sales_quantity' => $row['total_sales_quantity'] ?? '0'
    ];
}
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
                        <?php $productData = prepareProductData($row); ?>
                        <div class="product-item bg-white rounded-lg shadow-lg overflow-hidden transform hover:scale-105 transition-transform duration-300 ease-in-out relative cursor-pointer"
                             onclick="openProductModal(<?php echo htmlspecialchars(json_encode($productData), ENT_QUOTES, 'UTF-8'); ?>)">
                            <?php
                                // Calculate discount price and display sale banner with rounding
                                $originalPrice = floatval($productData['shoe_price']);
                                $salePercentage = floatval($productData['shoe_sale']);
                                
                                if ($salePercentage > 0) {
                                    $discountAmount = $originalPrice * ($salePercentage / 100);
                                    $discountedPrice = round($originalPrice - $discountAmount);
                                } else {
                                    $discountedPrice = round($originalPrice);
                                }

                                // Get the first image from JSON
                                $firstImage = getFirstImage($productData['shoe_image']);
                                
                                // Debug output
                                error_log("Product: " . $productData['shoe_name'] . " - Image: " . $firstImage);
                            ?>

                            <?php if ($salePercentage > 0): ?>
                                <div class="sale-banner absolute top-0 left-0 bg-red-500 text-white px-2 py-1 text-xs font-bold uppercase">
                                    Sale <?php echo round($salePercentage); ?>% OFF
                                </div>
                            <?php endif; ?>

                            <img src="<?php echo htmlspecialchars($firstImage); ?>" 
                                 alt="<?php echo htmlspecialchars($productData['shoe_name']); ?>" 
                                 class="w-full h-48 object-cover" 
                                 onerror="this.src='./images/placeholder.jpg'; console.log('Failed to load: <?php echo $firstImage; ?>');" />

                            <div class="product-info p-4">
                                <h3 class="text-lg font-semibold text-[#3E2723]"><?php echo htmlspecialchars($productData['shoe_name']); ?></h3>

                                <?php if ($salePercentage > 0): ?>
                                    <p class="text-xl font-bold text-[#b08968]">₱<?php echo number_format($discountedPrice); ?></p>
                                    <p class="text-base font-semibold line-through text-gray-500">₱<?php echo number_format(round($originalPrice)); ?></p>
                                <?php else: ?>
                                    <p class="text-base font-bold text-[#3E2723]">₱<?php echo number_format(round($originalPrice)); ?></p>
                                <?php endif; ?>

                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-center text-gray-500">No best-selling products available</p>
                <?php endif; ?>
            </div>

            <!-- Latest Products Section -->
            <div class="section-title text-2xl font-bold mb-2 mt-8">Latest Products</div>
            <div class="text-sm text-gray-200 mt-2 mb-4">New products from the past month</div>

            <div class="product-list grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-6">
                <?php if ($latestProductsResult && $latestProductsResult->num_rows > 0): ?>
                    <?php while($row = $latestProductsResult->fetch_assoc()): ?>
                        <?php $productData = prepareProductData($row); ?>
                        <div class="product-item bg-white rounded-lg shadow-lg overflow-hidden transform hover:scale-105 transition-transform duration-300 ease-in-out relative cursor-pointer"
                             onclick="openProductModal(<?php echo htmlspecialchars(json_encode($productData), ENT_QUOTES, 'UTF-8'); ?>)">
                            <?php
                                // Calculate discount price and display sale banner with rounding
                                $originalPrice = floatval($productData['shoe_price']);
                                $salePercentage = floatval($productData['shoe_sale']);
                                
                                if ($salePercentage > 0) {
                                    $discountAmount = $originalPrice * ($salePercentage / 100);
                                    $discountedPrice = round($originalPrice - $discountAmount);
                                } else {
                                    $discountedPrice = round($originalPrice);
                                }
                                
                                // Get the first image from JSON
                                $firstImage = getFirstImage($productData['shoe_image']);
                            ?>

                            <?php if ($salePercentage > 0): ?>
                                <div class="sale-banner absolute top-0 left-0 bg-red-500 text-white px-2 py-1 text-xs font-bold uppercase">
                                    Sale <?php echo round($salePercentage); ?>% OFF
                                </div>
                            <?php endif; ?>

                            <!-- NEW Badge for items less than 7 days old -->
                            <?php if (strtotime($productData['created_at']) > strtotime('-7 days')): ?>
                                <div class="new-badge absolute top-0 left-0 bg-red-500 text-white px-2 py-1 text-xs font-bold uppercase">
                                    NEW
                                </div>
                            <?php endif; ?>

                            <img src="<?php echo htmlspecialchars($firstImage); ?>" 
                                 alt="<?php echo htmlspecialchars($productData['shoe_name']); ?>" 
                                 class="w-full h-48 object-cover" 
                                 onerror="this.src='./images/placeholder.jpg'; console.log('Failed to load: <?php echo $firstImage; ?>');" />

                            <div class="product-info p-4">
                                <h3 class="text-lg font-semibold text-[#3E2723]"><?php echo htmlspecialchars($productData['shoe_name']); ?></h3>

                                <?php if ($salePercentage > 0): ?>
                                    <p class="text-xl font-bold text-[#b08968]">₱<?php echo number_format($discountedPrice); ?></p>
                                    <p class="text-base font-semibold line-through text-gray-500">₱<?php echo number_format(round($originalPrice)); ?></p>
                                <?php else: ?>
                                    <p class="text-base font-bold text-[#3E2723]">₱<?php echo number_format(round($originalPrice)); ?></p>
                                <?php endif; ?>

                                <!-- Show when the item was added -->
                                <p class="text-xs text-blue-600 mt-2">
                                    Added <?php echo timeAgo($productData['created_at']); ?>
                                </p>

                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-center text-gray-500">No new products available this month</p>
                <?php endif; ?>
            </div>

        </main>
    </div>

    <!-- Product Modal -->
<div id="productModal" class="modal">
  <div class="modal-content">
    <button class="close-btn" onclick="closeProductModal()">&times;</button>
    <div class="modal-body">
      <!-- Left Side - Images -->
      <div class="product-images">
        <div class="main-image">
          <img id="mainProductImage" src="" alt="Product Image">
          <button class="nav-btn prev" onclick="previousImage()">❮</button>
          <button class="nav-btn next" onclick="nextImage()">❯</button>
        </div>
        <div class="thumbnail-images" id="thumbnailContainer">
          <!-- Thumbnails will be dynamically generated here -->
        </div>
      </div>

      <!-- Right Side - Product Details -->
      <div class="product-details">

        <h2 class="product-title" id="modalProductName">Product Name</h2>

        <!-- Rating Section -->
        <div class="rating-section">
          <div class="stars" id="modalStars">
            <span class="star">★★★★★</span>
            <span class="rating-value" id="modalRatingValue">0.0</span>
          </div>
          <span class="rating-info" id="modalRatingText">0 Reviews|0 Sold</span>
        </div>

        <!-- Product Description Section -->
        <div class="product-description">
          <h3 class="description-title">Product Details</h3>
          <div class="description-content" id="modalProductDescription">
            <p></p>
          </div>
        </div>

        <!-- Price Section -->
        <div class="price-section">
          <span class="current-price" id="modalCurrentPrice">₱ 0.00</span>
          <span class="original-price" id="modalOriginalPrice" style="display: none;">₱ 0.00</span>
        </div>

        <div class="material-tag">
          <span>Material:</span>
          <span id="modalMaterial"></span>
        </div>

          <!-- Product Options -->
          <div class="option-group">
            <label class="option-label">COLOR</label>
            <div class="color-options" id="colorOptions"></div>
          </div>

          <!-- Size Selection -->
        <div class="option-group">
          <label class="option-label">SIZE (EU)</label>
          <div class="size-options" id="sizeOptions"></div>
        </div>

      <!-- Quantity Selection -->
      <div class="option-group">
        <label class="option-label">QUANTITY</label>
        <div class="quantity-stock-info">
    <div class="quantity-controls">
      <button class="qty-btn minus" onclick="decreaseQuantity()">-</button>
      <input type="number" id="quantity" class="qty-input" value="1" min="1" max="99" oninput="validateQuantity(this)">
      <button class="qty-btn plus" onclick="increaseQuantity()">+</button>
    </div>
    <div class="stock-info">
      <span class="stock-label">Stock:</span>
      <span id="modalStockQuantity" class="stock-quantity">0</span>
      <span class="stock-unit">pcs</span>
    </div>
  </div>
      </div>

          <!-- Special Requests -->
          <div class="option-group">
            <label class="option-label">customization <span style="color: #666; font-weight: normal;">(optional)</span></label>
            <textarea class="customization-input" placeholder="Any special customization requests..."></textarea>
          </div>

          <div class="action-buttons">
          <button class="btn btn-cart" onclick="addToCart()">
            🛒ADD TO CART
          </button>
          <button class="btn btn-buy" onclick="buyNow()">
            BUY NOW
          </button>
        </div>
        </div>
      </div>
    </div>
  </div>
</div>


    <script src="./scripts/buyer-dashboard.js"></script>
</body>
</html>

<?php $conn->close(); ?>