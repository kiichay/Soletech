<?php
// buyer-dashboard.php
include './db-connect.php';
include './Backend/dashboard.php';
include './Backend/badge-helpers.php';
include '../../../API/log_activity.php';

// ===== SESSION MANAGEMENT =====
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

logActivity(
    $current_buyer_id,
    'buyer',
    $_SESSION['buyer_username'] ?? ($_SESSION['username'] ?? 'Unknown'),
    'Page Access',
    'Accessed Buyer Dashboard page',
    'Buyer Dashboard',
    'success'
);

// Validate buyer exists in database
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->prepare("SELECT buyer_id, buyer_username FROM buyer WHERE buyer_id = ?");
    $stmt->execute([$current_buyer_id]);
    $buyer_info = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$buyer_info) {
        session_destroy();
        header("Location: /LOGIN/login.php?error=invalid_session");
        exit;
    }

    $buyer_name = $buyer_info['buyer_username'];
} catch (PDOException $e) {
    die("DB Connection failed: " . $e->getMessage());
}

// ===== COLLECT ALL SALES DATA FOR FIRE BADGE LOGIC =====
$allProductSales = [];

// Collect from Best Selling products
if ($bestSellingResult && $bestSellingResult->num_rows > 0) {
    $bestSellingResult->data_seek(0); // Reset pointer to beginning
    while ($row = $bestSellingResult->fetch_assoc()) {
        $allProductSales[] = (int)$row['total_sales_quantity'];
    }
    $bestSellingResult->data_seek(0); // Reset again for display loop
}

// Collect from Latest products
if ($latestProductsResult && $latestProductsResult->num_rows > 0) {
    $latestProductsResult->data_seek(0);
    while ($row = $latestProductsResult->fetch_assoc()) {
        $allProductSales[] = (int)$row['total_sales_quantity'];
    }
    $latestProductsResult->data_seek(0);
}


// Include product helper functions from buyer-products.php Backend
//include './Backend/products.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Buyer Dashboard</title>

    <link rel="preload" href="./output.css" as="style">
    <link rel="preload" href="./styles/buyer-dashboard.css" as="style">


    <link href="./output.css" rel="stylesheet">
    <link href="./styles/buyer-dashboard.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

</head>

<body class="flex h-screen bg-[#dbc4a1]">
    <?php include './sidebar.php'; ?>
    <?php include './welcome_back_notification.php'; ?>

    <div class="flex-1 flex flex-col ml-1/5">
        <?php include './navbar.php'; ?>
        <main class="main-content flex-grow p-8">
            <!-- Single product grid for BOTH sections -->
            <div class="product-list grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-6">

                <!-- ========== BEST SELLING SECTION HEADER ========== -->
                <div class="section-header col-span-2 sm:col-span-3 md:col-span-4 mb-4">
                    <div class="section-title text-2xl font-bold mb-2">Best Selling Products</div>
                    <div class="text-sm text-gray-200 mt-2">Recommended Products</div>
                </div>

                <!-- Best Selling Products -->
                <?php if ($bestSellingResult && $bestSellingResult->num_rows > 0): ?>
                    <?php while ($row = $bestSellingResult->fetch_assoc()): ?>
                        <?php
                        $productData = prepareProductData($row);
                        $isOnSale = isset($productData['shoe_sale']) && $productData['shoe_sale'] > 0;
                        $discountedPrice = calculateFinalPrice($productData['shoe_price'], $productData['shoe_sale']);
                        $discountPercentage = $isOnSale ? $productData['shoe_sale'] : 0;
                        $allImages = getAllImages($productData['shoe_image']);
                        $firstImage = getFirstImage($productData['shoe_image']);
                        $sellerDisplayName = getSellerDisplayName($productData);

                        $averageRating = (float)($productData['average_rating'] ??  0);
                        $totalReviews = (int)($productData['total_reviews'] ?? 0);
                        $isNew = (strtotime($productData['created_at']) > strtotime('-7 days'));
                        $showMostRated = ($averageRating >= 4.5 && $totalReviews >= 5);
                        ?>


                        <!-- Product Card -->
                        <div class="product-item bg-white rounded-lg shadow-lg overflow-hidden transform hover:scale-105 transition-transform duration-300 ease-in-out relative"
                            data-product-id="<?= htmlspecialchars($productData['shoe_id']) ?>"
                            data-product-name="<?= htmlspecialchars($productData['shoe_name']) ?>"
                            data-product-images="<?= htmlspecialchars(json_encode($allImages)) ?>"
                            data-product-price="<?= htmlspecialchars($productData['shoe_price']) ?>"
                            data-product-sale="<?= htmlspecialchars($productData['shoe_sale']) ?>"
                            data-product-material="<?= htmlspecialchars($productData['shoe_material']) ?>"
                            data-product-rating="<?= htmlspecialchars($productData['average_rating']) ?>"
                            data-product-reviews="<?= htmlspecialchars($productData['total_reviews']) ?>"
                            data-product-sales="<?= htmlspecialchars($productData['total_sales_quantity']) ?>"
                            data-product-description="<?= htmlspecialchars($productData['shoe_description']) ?>"
                            data-product-sizes="<?= htmlspecialchars($productData['shoe_size']) ?>"
                            data-product-colors="<?= htmlspecialchars($productData['shoe_color']) ?>"
                            data-product-stock="<?= htmlspecialchars($productData['shoe_stock']) ?>"
                            data-wholesale-tiers="<?= htmlspecialchars($productData['wholesale_tiers'] ?? '') ?>"
                            data-seller-id="<?= htmlspecialchars($productData['seller_id']) ?>"
                            data-seller-name="<?= htmlspecialchars($productData['seller_username']) ?>"
                            data-seller-firstname="<?= htmlspecialchars($productData['seller_firstname']) ?>"
                            data-seller-lastname="<?= htmlspecialchars($productData['seller_lastname']) ?>"
                            data-seller-image="<?= htmlspecialchars($productData['seller_profileimage']) ?>"
                            data-seller-contact="<?= htmlspecialchars($productData['seller_contactnumber']) ?>"
                            data-seller-address="<?= htmlspecialchars($productData['seller_address']) ?>"
                            data-seller-status="<?= htmlspecialchars($productData['seller_status']) ?>"
                            onclick="openProductModal(this)">

                            <!-- MOST RATED BADGE  -->
                            <?php if ($showMostRated): ?>
                                <div class="most-rated-badge">MOST RATED</div>
                            <?php endif; ?>

                            <!-- NEW BADGE (Stacked below if Most Rated exists, otherwise Top-Left) -->
                            <?php if ($isNew && ! $showMostRated): ?>
                                <div class="new-badge">NEW</div>
                            <?php elseif ($isNew && $showMostRated): ?>
                                <div class="new-badge-stacked">NEW</div>
                            <?php endif; ?>

                            <!-- FIRE BADGE -->
                            <?php if (shouldShowFireBadge($productData['total_sales_quantity'], $allProductSales)): ?>
                                <div class="fire-badge">HOT</div>
                            <?php endif; ?>

                            <?php if ($isOnSale): ?>
                                <div class="sale-banner absolute top-0 left-0 bg-red-500 text-white px-2 py-1 text-xs font-bold uppercase">
                                    <?= number_format($discountPercentage, 0) ?>% OFF
                                </div>
                            <?php endif; ?>

                            <img src="<?= htmlspecialchars($firstImage) ?>"
                                alt="<?= htmlspecialchars($productData['shoe_name']) ?>"
                                class="w-full h-48 object-cover"
                                width="300" height="200"
                                onerror="this.src='./images/placeholder.jpg';" />

                            <div class="product-info p-4 text-center">
                                <h3 class="product-name text-xl font-bold text-[#3E2723] mb-2">
                                    <?= htmlspecialchars($productData['shoe_name']) ?>
                                </h3>

                                <?php if ($isOnSale): ?>
                                    <p class="sale-price text-xl font-semibold text-[#f39c12]">
                                        Php <?= number_format(round($discountedPrice), 0) ?>
                                    </p>
                                    <p class="regular-price text-sm font-semibold line-through text-gray-500">
                                        Php <?= number_format(round($productData['shoe_price']), 0) ?>
                                    </p>
                                <?php else: ?>
                                    <p class="regular-price text-xl font-bold text-[#3E2723]">
                                        Php <?= number_format(round($productData['shoe_price']), 0) ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="col-span-full text-center text-gray-600">No best-selling products available</p>
                <?php endif; ?>

                <!-- ========== LATEST PRODUCTS SECTION HEADER ========== -->
                <div class="section-header col-span-2 sm:col-span-3 md:col-span-4 mt-8 mb-4">
                    <div class="section-title text-2xl font-bold mb-2">Latest Products</div>
                    <div class="text-sm text-gray-200 mt-2">New products from the past month</div>
                </div>

                <!-- Latest Products -->
                <?php if ($latestProductsResult && $latestProductsResult->num_rows > 0): ?>
                    <?php while ($row = $latestProductsResult->fetch_assoc()): ?>
                        <?php
                        $productData = prepareProductData($row);
                        $isOnSale = isset($productData['shoe_sale']) && $productData['shoe_sale'] > 0;
                        $discountedPrice = calculateFinalPrice($productData['shoe_price'], $productData['shoe_sale']);
                        $discountPercentage = $isOnSale ? $productData['shoe_sale'] : 0;
                        $allImages = getAllImages($productData['shoe_image']);
                        $firstImage = getFirstImage($productData['shoe_image']);

                        $averageRating = (float)($productData['average_rating'] ??  0);
                        $totalReviews = (int)($productData['total_reviews'] ?? 0);
                        $isNew = (strtotime($productData['created_at']) > strtotime('-7 days'));
                        $showMostRated = ($averageRating >= 4.5 && $totalReviews >= 5);

                        ?>

                        <div class="product-item bg-white rounded-lg shadow-lg overflow-hidden transform hover:scale-105 transition-transform duration-300 ease-in-out relative"
                            data-product-id="<?= htmlspecialchars($productData['shoe_id']) ?>"
                            data-product-name="<?= htmlspecialchars($productData['shoe_name']) ?>"
                            data-product-images="<?= htmlspecialchars(json_encode($allImages)) ?>"
                            data-product-price="<?= htmlspecialchars($productData['shoe_price']) ?>"
                            data-product-sale="<?= htmlspecialchars($productData['shoe_sale']) ?>"
                            data-product-material="<?= htmlspecialchars($productData['shoe_material']) ?>"
                            data-product-rating="<?= htmlspecialchars($productData['average_rating']) ?>"
                            data-product-reviews="<?= htmlspecialchars($productData['total_reviews']) ?>"
                            data-product-sales="<?= htmlspecialchars($productData['total_sales_quantity']) ?>"
                            data-product-description="<?= htmlspecialchars($productData['shoe_description']) ?>"
                            data-product-sizes="<?= htmlspecialchars($productData['shoe_size']) ?>"
                            data-product-colors="<?= htmlspecialchars($productData['shoe_color']) ?>"
                            data-product-stock="<?= htmlspecialchars($productData['shoe_stock']) ?>"
                            data-wholesale-tiers="<?= htmlspecialchars($productData['wholesale_tiers'] ?? '') ?>"
                            data-seller-id="<?= htmlspecialchars($productData['seller_id']) ?>"
                            data-seller-name="<?= htmlspecialchars($productData['seller_username']) ?>"
                            data-seller-firstname="<?= htmlspecialchars($productData['seller_firstname']) ?>"
                            data-seller-lastname="<?= htmlspecialchars($productData['seller_lastname']) ?>"
                            data-seller-image="<?= htmlspecialchars($productData['seller_profileimage']) ?>"
                            data-seller-contact="<?= htmlspecialchars($productData['seller_contactnumber']) ?>"
                            data-seller-address="<?= htmlspecialchars($productData['seller_address']) ?>"
                            data-seller-status="<?= htmlspecialchars($productData['seller_status']) ?>"
                            onclick="openProductModal(this)">

                            <!-- FIRE BADGE HERE -->
                            <!-- <?php if (shouldShowFireBadge($productData['total_sales_quantity'], $allProductSales)): ?>
                                <div class="fire-badge"></div>
                            <?php endif; ?> -->

                            <!-- MOST RATED BADGE  -->
                            <?php if ($showMostRated): ?>
                                <div class="most-rated-badge">MOST RATED</div>
                            <?php endif; ?>

                            <!-- NEW BADGE (Stacked below if Most Rated exists, otherwise Top-Left) -->
                            <?php if ($isNew && ! $showMostRated): ?>
                                <div class="new-badge">NEW</div>
                            <?php elseif ($isNew && $showMostRated): ?>
                                <div class="new-badge-stacked">NEW</div>
                            <?php endif; ?>

                            <!-- FIRE BADGE (Top-Right) -->
                            <?php if (shouldShowFireBadge($productData['total_sales_quantity'], $allProductSales)): ?>
                                <div class="fire-badge">HOT</div>
                            <?php endif; ?>

                            <?php if ($isOnSale): ?>
                                <div class="sale-banner absolute top-0 left-0 bg-red-500 text-white px-2 py-1 text-xs font-bold uppercase">
                                    <?= number_format($discountPercentage, 0) ?>% OFF
                                </div>
                            <?php endif; ?>

                            <!-- <?php if (strtotime($productData['created_at']) > strtotime('-7 days')): ?>
                                <div class="new-badge absolute top-0 right-0 bg-red-500 text-white px-2 py-1 text-xs font-bold uppercase">
                                    new
                                </div>
                            <?php endif; ?> -->

                            <img src="<?= htmlspecialchars($firstImage) ?>"
                                alt="<?= htmlspecialchars($productData['shoe_name']) ?>"
                                class="w-full h-48 object-cover"
                                width="300" height="200"
                                onerror="this.src='./images/placeholder.jpg';" />

                            <div class="product-info p-4 text-center">
                                <h3 class="product-name text-xl font-bold text-[#3E2723] mb-2">
                                    <?= htmlspecialchars($productData['shoe_name']) ?>
                                </h3>

                                <?php if ($isOnSale): ?>
                                    <p class="sale-price text-xl font-semibold text-[#f39c12]">
                                        Php <?= number_format(round($discountedPrice), 0) ?>
                                    </p>
                                    <p class="regular-price text-sm font-semibold line-through text-gray-500">
                                        Php <?= number_format(round($productData['shoe_price']), 0) ?>
                                    </p>
                                <?php else: ?>
                                    <p class="regular-price text-xl font-bold text-[#3E2723]">
                                        Php <?= number_format(round($productData['shoe_price']), 0) ?>
                                    </p>
                                <?php endif; ?>

                                <p class="text-xs text-blue-600 mt-2">
                                    Added <?= timeAgo($productData['created_at']) ?>
                                </p>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="col-span-full text-center text-gray-600">No new products available this month</p>
                <?php endif; ?>

            </div>
            <!-- Pagination will automatically appear here by JavaScript -->
        </main>

        <!-- ========================================== -->
        <!-- THE SAME MODALS OF buyer-products.php -->
        <!-- ========================================== -->

        <!-- PRODUCT MODAL -->
        <div id="productModal" class="modals">
            <div class="modal-contents">
                <button class="close-btn" onclick="closeProductModal()">&times;</button>
                <div class="modal-bodys">
                    <div class="product-images">
                        <div class="main-image">
                            <img id="mainProductImage" src="" alt="Product Image">
                            <button class="nav-btn prev" onclick="previousImage()"></button>
                            <button class="nav-btn next" onclick="nextImage()"></button>
                        </div>
                        <div class="thumbnail-images" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-top: 15px; padding: 0 10px;"></div>
                    </div>

                    <div class="product-details">
                        <h2 class="product-title" id="modalProductName">Product Name Will Appear Here</h2>
                        <div class="rating-section">
                            <div class="stars" id="modalStars"></div>
                            <span class="rating-info" id="modalRatingText">0 Reviews | 0 Sold</span>
                        </div>

                        <div class="seller-info-section">
                            <div class="seller-avatar">
                                <img id="modalSellerImage" src="" alt="Seller" class="seller-img" style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover;">
                                <div id="modalSellerInitials" class="seller-initials" style="display: none; width: 50px; height: 50px; border-radius: 50%; background: #8B4513; color: white; display: flex; align-items: center; justify-content: center; font-weight: bold;">S</div>
                            </div>
                            <div class="seller-details">
                                <h4 class="seller-name" id="modalSellerName" onclick="openSellerShop(currentProduct?.sellerId, this.textContent)" style="cursor: pointer; color: #8B4513; text-decoration: underline;">
                                    Loading seller...
                                </h4>
                            </div>
                            <div class="seller-actions">
                                <button class="btn-message" onclick="messageSeller(currentProduct?.sellerId)">
                                    <i class="fas fa-comment"></i> Message
                                </button>
                            </div>
                        </div>

                        <div class="product-description">
                            <h3 class="description-title">Product Details</h3>
                            <p id="modalProductDescription">This is a placeholder for product description.</p>
                        </div>

                        <div class="price-section">
                            <span class="current-price" id="modalCurrentPrice">₱ 0.00</span>
                            <span class="original-price" id="modalOriginalPrice" style="display: none;">₱ 0.00</span>
                        </div>

                        <div class="material-tag">
                            <span>Material:</span>
                            <span id="modalMaterial">Premium Leather</span>
                        </div>

                        <div class="option-group">
                            <label class="option-label">COLOR</label>
                            <div class="color-options" id="colorOptions"></div>
                        </div>

                        <div class="option-group">
                            <label class="option-label">SIZE</label>
                            <div class="size-options" id="sizeOptions"></div>
                        </div>

                        <div class="option-group">
                            <label class="option-label">QUANTITY</label>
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
                            <button class="btn btn-cart" onclick="addToCart()">🛒 ADD TO CART</button>
                            <button class="btn btn-buy" onclick="buyNow()">BUY NOW</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- CART MODAL -->
        <div id="cartViewModal" class="cart-modal">
            <div class="cart-modal-overlay" onclick="closeCartViewModal()"></div>

            <div class="cart-modal-container">
                <div class="cart-header">
                    <h3 class="cart-title">
                        <i class="fas fa-shopping-bag"></i>
                        Shopping Cart
                    </h3>
                    <button class="cart-close" onclick="closeCartViewModal()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <div class="cart-body">
                    <div id="cartLoading" class="cart-state">
                        <div class="loading-spinner"></div>
                        <p>Loading cart...</p>
                    </div>

                    <div id="cartEmpty" class="cart-state" style="display: none;">
                        <i class="fas fa-shopping-cart cart-empty-icon"></i>
                        <h4>Your cart is empty</h4>
                        <p>Add some products to get started</p>
                    </div>

                    <div id="cartItems" class="cart-items" style="display: none;"></div>

                    <div id="cartError" class="cart-state" style="display: none;">
                        <i class="fas fa-exclamation-circle cart-error-icon"></i>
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
                        <button class="btn-checkout" id="btnCheckout" disabled>
                            <i class="fas fa-credit-card"></i>
                            Checkout
                        </button>
                        <button class="btn-continue" onclick="closeCartViewModal()">
                            Continue Shopping
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- REMOVE ITEM MODAL -->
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

        <?php include 'payment_modal.php'; ?>

        <!-- CHECKOUT MODAL -->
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
                    </div>
                    <div class="form-row">
                        <select name="barangay" id="barangay" required>
                            <option value="">Select Barangay</option>
                        </select>
                        <input type="text" name="street_address" placeholder="Street Name, Building, House No. (or Purok)" required>
                    </div>
                    <!-- <input type="text" name="street_address" placeholder="Street Name, Building, House No. (or Purok)" required> -->
                    <!-- <div class="address-label">
                    <label>Label As:</label>
                    <input type="radio" name="address_label" value="Home" checked> Home
                    <input type="radio" name="address_label" value="Work"> Work
                </div> -->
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
                
                <div id="deliveryNote"></div>
                <div class="checkout-section">
                    <h3>Payment & Delivery Method</h3>
                    <div class="form-row" style="grid-template-columns: 1fr;">
                        <div class="form-field">
                            <label for="paymentMethod">Select Payment and Delivery Option</label>
                           <select id="paymentMethod" name="payment_method" required onchange="toggleAddressSection(); showDeliveryNote();">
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

                <!-- Coupon Discount -->
                <div class="checkout-section">
                    <h3>Coupon Discount</h3>
                    <div class="coupon-row" style="grid-template-columns: 1fr;">
                        <div class="coupon-field">
                            <label for="Coupon">Select Coupon Discount</label>
                            <select id="Coupon" name="coupons">
                                <option value="">Select a coupon...</option>
                            </select>
                        </div>
                    </div>
                </div>
                <hr>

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

        <!-- Set global buyer ID -->
        <script>
            window.currentUserId = '<?= $current_buyer_id ?>';
            window.currentBuyerId = '<?= $current_buyer_id ?>';
            console.log('Current buyer ID set:', window.currentUserId);
        </script>


        <script src="./scripts/buyer-products.js"></script>
        <!-- <script src="./scripts/buyer-dashboard.js"></script> -->
</body>

</html>

<?php
if (isset($result) && $result instanceof mysqli_result) {
    $result->free();
}
$conn->close();
?>