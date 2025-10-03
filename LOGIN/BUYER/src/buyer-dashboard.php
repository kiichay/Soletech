<?php 
include './db-connect.php'; 
include './Backend/dashboard.php'; // Backend logic for fetching data

// Session management
session_start();

// Check if buyer is logged in
if (!isset($_SESSION['buyer_id']) && !isset($_SESSION['user_id']) && !isset($_SESSION['login'])) {
    header("Location: /LOGIN/login.php");
    exit;
}

// Get the current buyer ID 
$current_buyer_id = null;
if (isset($_SESSION['buyer_id'])) {
    $current_buyer_id = $_SESSION['buyer_id'];
} elseif (isset($_SESSION['user_id'])) {
    $current_buyer_id = $_SESSION['user_id'];
} elseif (isset($_SESSION['login'])) {
    $current_buyer_id = $_SESSION['login'];
}

// Validate buyer exists in database
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if buyer exists
    $stmt = $pdo->prepare("SELECT buyer_id, buyer_username FROM buyer WHERE buyer_id = ?");
    $stmt->execute([$current_buyer_id]);
    $buyer_info = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$buyer_info) {
        session_destroy();
        header("Location: /LOGIN/login.php?error=invalid_session");
        exit;
    }
    
    $buyer_name = $buyer_info['buyer_username'];
    
} catch(PDOException $e) {
    die("DB Connection failed: " . $e->getMessage());
}

// Function to get first image from JSON array and fix path
function getFirstImage($imageJson) {
    if (empty($imageJson)) {
        return './images/placeholder.jpg';
    }
    
    $images = json_decode($imageJson, true);
    if (is_array($images) && !empty($images)) {
        $firstImage = $images[0];
        
        if (strpos($firstImage, 'uploads/') === 0) {
            $adjustedPath = '../../SellerCodes/' . $firstImage;
        } else if (strpos($firstImage, './uploads/') === 0) {
            $adjustedPath = '../../SellerCodes/' . substr($firstImage, 2);
        } else {
            $adjustedPath = '../../SellerCodes/uploads/items/' . basename($firstImage);
        }
        
        if (file_exists($adjustedPath)) {
            return $adjustedPath;
        } else {
            return './images/placeholder.jpg';
        }
    }
    
    $adjustedPath = '../../SellerCodes/' . $imageJson;
    if (file_exists($adjustedPath)) {
        return $adjustedPath;
    }
    
    return './images/placeholder.jpg';
}

// Function to format how long ago an item was created
function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 86400) {
        $hours = floor($time / 3600);
        if ($hours < 1) {
            return "Just now";
        } else if ($hours == 1) {
            return "1 hour ago";
        } else {
            return $hours . " hours ago";
        }
    } else {
        $days = floor($time / 86400);
        if ($days == 1) {
            return "1 day ago";
        } else {
            return $days . " days ago";
        }
    }
}

// Function to prepare complete product data with seller info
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
        'wholesale_tiers' => $row['wholesale_tiers'] ?? '',
        'created_at' => $row['created_at'] ?? date('Y-m-d H:i:s'),
        'seller_id' => $row['seller_id'] ?? '',
        'average_rating' => $row['average_rating'] ?? '0',
        'shoe_sold' => $row['shoe_sold'] ?? '0', 
        'total_sales_quantity' => $row['total_sales_quantity'] ?? '0',
        // Seller information
        'seller_username' => $row['seller_username'] ?? '',
        'seller_firstname' => $row['seller_firstname'] ?? '',
        'seller_lastname' => $row['seller_lastname'] ?? '',
        'seller_profileimage' => $row['seller_profileimage'] ?? '',
        'seller_contactnumber' => $row['seller_contactnumber'] ?? '',
        'seller_address' => $row['seller_address'] ?? ''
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
    <link href="./output.css" rel="stylesheet">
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
                             onclick="openDashboardProductModal(<?php echo htmlspecialchars(json_encode($productData), ENT_QUOTES, 'UTF-8'); ?>)">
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

                            <img src="<?php echo htmlspecialchars($firstImage); ?>" 
                                 alt="<?php echo htmlspecialchars($productData['shoe_name']); ?>" 
                                 class="w-full h-48 object-cover" 
                                 onerror="this.src='./images/placeholder.jpg';" />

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
                             onclick="openDashboardProductModal(<?php echo htmlspecialchars(json_encode($productData), ENT_QUOTES, 'UTF-8'); ?>)">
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
                                <div class="new-badge absolute top-0 right-0 bg-green-500 text-white px-2 py-1 text-xs font-bold uppercase">
                                    NEW
                                </div>
                            <?php endif; ?>

                            <img src="<?php echo htmlspecialchars($firstImage); ?>" 
                                 alt="<?php echo htmlspecialchars($productData['shoe_name']); ?>" 
                                 class="w-full h-48 object-cover" 
                                 onerror="this.src='./images/placeholder.jpg';" />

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

    <!-- Dashboard Product Modal -->
    <div id="dashboardproductModal" class="modal">
        <div class="modal-content">
            <button class="close-btn" onclick="closeDashboardProductModal()">&times;</button>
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

                    <!-- Seller Section -->
                    <div class="seller-info-section">
                        <div class="seller-avatar">
                            <img id="modalSellerImage" src="" alt="Seller" class="seller-img" style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover;">
                            <div id="modalSellerInitials" class="seller-initials" style="display: none; width: 50px; height: 50px; border-radius: 50%; background: #8B4513; color: white; display: flex; align-items: center; justify-content: center; font-weight: bold;">S</div>
                        </div>
                        <div class="seller-details">
                            <h4 class="seller-name" id="modalSellerName" onclick="openSellerShop()" style="cursor: pointer; color: #8B4513; text-decoration: underline;">
                                Loading seller...
                            </h4>
                        </div>
                        <div class="seller-actions">
                            <button class="btn-message" onclick="messageSeller()">
                                <i class="fas fa-comment"></i> Message
                            </button>
                        </div>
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
                        
                        <div style="background: #fffbf0; border: 1px solid #ffd966; padding: 10px 12px; margin-bottom: 10px; border-radius: 6px; display: flex; gap: 10px; align-items: start;">
                            <span style="color: #ff9800; font-size: 16px; flex-shrink: 0;">💰</span>
                            <p style="margin: 0; font-size: 12px; color: #7d5c00; line-height: 1.4;">
                                <strong>Customization Notice:</strong> Additional fees may apply. The seller will contact you to confirm pricing and details before processing your order.
                            </p>
                        </div>
                        
                        <textarea class="customization-input" placeholder="Describe your customization request..."></textarea>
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

    <!-- Cart Modal -->
    <div id="cartViewModal" class="cart-modal">
        <div class="cart-modal-overlay" onclick="closeCartViewModal()"></div>
        <div class="cart-modal-container">
            <div class="cart-header">
                <h3 class="cart-title">Shopping Cart</h3>
                <button class="cart-close" onclick="closeCartViewModal()">×</button>
            </div>
            <div class="cart-body">
                <div id="cartLoading" class="cart-state">
                    <div class="loading-spinner"></div>
                    <p>Loading cart...</p>
                </div>
                <div id="cartEmpty" class="cart-state" style="display: none;">
                    <h4>Your cart is empty</h4>
                    <p>Add some products to get started</p>
                </div>
                <div id="cartItems" class="cart-items" style="display: none;"></div>
                <div id="cartError" class="cart-state" style="display: none;">
                    <h4>Unable to load cart</h4>
                    <p id="cartErrorMsg">Please try again</p>
                    <button class="btn-retry" onclick="loadCartItems()">Retry</button>
                </div>
            </div>
            <div id="cartFooter" class="cart-footer" style="display: none;">
                <div class="cart-summary">
                    <div class="summary-line total">
                        <span>Total:</span>
                        <span id="cartTotal">₱0.00</span>
                    </div>
                </div>
                <div class="cart-actions">
                    <button class="btn-checkout" id="btnCheckout" disabled>Checkout</button>
                    <button class="btn-continue" onclick="closeCartViewModal()">Continue Shopping</button>
                </div>
            </div>
        </div>
    </div>
    
   <!-- Remove item modal -->
      <div id="removeItemModal" class="remove-modal-overlay" style="display: none;">
        <div class="remove-modal-container">
            <h3 class="remove-modal-title">Remove Item</h3>
            <p class="remove-modal-message">Are you sure you want to remove this item from your cart?</p>
            <div class="remove-modal-actions">
                <button class="btn-cancel-remove" onclick="closeRemoveModal()">Cancel</button>
                <button class="btn-confirm-remove" onclick="confirmRemoveItem()">Remove</button>
            </div>
        </div>
    </div>

<!-- Checkout Modal -->
<div id="checkoutModal" class="checkout-modal-overlay" style="display: none;">
    <div class="checkout-modal-container">
        <span class="checkout-modal-close" onclick="closeCheckoutModal()">&times;</span>
        <h2>Checkout</h2>
        <hr>
        <form id="addressForm" class="checkout-section">
            <h3>Delivery Address</h3>
            <div class="form-row">
                <input type="text" id="fullName" placeholder="Full Name">
                <input type="tel" id="phoneNumber" placeholder="Phone Number">
            </div>
            <div class="form-row">
                <select name="region" id="region" required>
                    <option value="">Select Region</option>
                </select>
                <select name="province" id="province" required>
                    <option value="">Select Province</option>
                </select>
                <select name="city" id="city" required>
                    <option value="">Select City</option>
                </select>
                <select name="barangay" id="barangay" required>
                    <option value="">Select Barangay</option>
                </select>
                <input type="text" name="postal_code" placeholder="Postal Code" required>
            </div>
            <input type="text" name="street_address" placeholder="Street Name, Building, House No. (or Purok)" required>
            <div class="address-label">
                <label>Label As:</label>
                <input type="radio" name="address_label" value="Home" checked> Home
                <input type="radio" name="address_label" value="Work"> Work
            </div>
            <div class="form-actions">
                <button type="submit" class="btn-submit">Save Address</button>
            </div>
        </form>
        <hr>
        <div class="checkout-section" id="productsOrdered">
            <h3>Products Ordered</h3>
            <div id="orderedItems"></div>
        </div>
        <hr>
        <div class="checkout-section">
            <h3>Payment & Delivery Method</h3>
            <div class="form-row" style="grid-template-columns: 1fr;">
                <div class="form-field">
                    <label for="paymentMethod">Select Payment and Delivery Option</label>
                    <select id="paymentMethod" name="payment_method" required onchange="toggleAddressSection()">
                        <option value="">Select Payment Method</option>
                        <option value="gcash-delivery">GCash - Delivery</option>
                        <option value="gcash-pickup">GCash - Pick-up</option>
                        <option value="cash-delivery">Cash - Delivery</option>
                        <option value="cash-pickup">Cash - Pick-up</option>
                    </select>
                </div>
            </div>
        </div>
        <hr>
        <!-- Order Summary -->
        <div class="checkout-section">
            <h3>Order Summary</h3>
            <div class="summary-row"><span>Subtotal:</span><span id="checkoutSubtotal">₱0.00</span></div>
            <div id="discountBreakdown" style="display: none;"></div>
            <div class="summary-row total"><span>Total:</span><span id="checkoutTotal">₱0.00</span></div>
            <button id="btnPlaceOrder" class="btn-placeorder" onclick="placeOrder()">Place Order</button>
        </div>
    </div> 
</div> 

    <div class="toast-container" id="toastContainer"></div>

    <script>
    window.currentUserId = '<?php echo $current_buyer_id; ?>';
    window.currentBuyerId = '<?php echo $current_buyer_id; ?>';
    console.log('Current buyer ID set:', window.currentUserId);
    </script>

    <script src="./scripts/buyer-dashboard.js"></script>
</body>
</html>

<?php $conn->close(); ?>