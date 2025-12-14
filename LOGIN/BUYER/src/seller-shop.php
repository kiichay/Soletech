<?php
// seller-shop-.php - AREA
// ===== SESSION MANAGEMENT =====
session_start();
include '../../../API/log_activity.php';
// Check if buyer is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php"); // redirect if not logged in
    exit;
}

// Get the current buyer ID 
$current_buyer_id = null;
if (isset($_SESSION['user_id'])) {
    $current_buyer_id = $_SESSION['user_id'];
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
    $stmt = $pdo->prepare("SELECT buyer_id, buyer_username, buyer_email FROM buyer WHERE buyer_id = ?");
    $stmt->execute([$current_buyer_id]);
    $buyer_info = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$buyer_info) {
        // Buyer not found, destroy session and redirect
        session_destroy();
        header("Location: /LOGIN/login.php?error=invalid_session");
        exit;
    }

    // Store buyer info for use in the page
    $buyer_name = $buyer_info['buyer_username'];
    $buyer_email = $buyer_info['buyer_email'];
} catch (PDOException $e) {
    die("DB Connection failed: " . $e->getMessage());
}

include './Backend/shop-seller.php';
include './Backend/badge-helpers.php';

// ===== COLLECT ALL SALES DATA FOR FIRE BADGE LOGIC =====
$allProductSales = [];
if (!empty($products)) {
    foreach ($products as $product) {
        $allProductSales[] = (int)$product['total_sales_quantity'];
    }
}


logActivity(
    $current_buyer_id,
    'buyer',
    $buyer_info['buyer_username'] ?? 'Unknown',
    'View Seller Shop',
    "Viewed seller shop: " . ($seller_info['SELLER_USERNAME'] ?? 'Unknown'),
    'Seller Shop Page',
    'success'
);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($seller_info['SELLER_USERNAME']) ?>'s Shop</title>

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Reuse existing styles -->
    <link rel="preload" href="./output.css" as="style">
    <link rel="preload" href="./styles/seller-shop.css" as="style">
    <link href="./output.css" rel="stylesheet">
    <link href="./styles/seller-shop.css" rel="stylesheet">

</head>

<body class="bg-brown-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <span class="text-brown-700 cursor-pointer hover:text-brown-800 transition-colors" onclick="window.location.href='./buyer-products.php?from_seller=<?= $seller_id ?>'">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Products
                </span>

                <h1 class="text-xl font-bold text-brown-800">
                    <?= htmlspecialchars($seller_info['SELLER_USERNAME']) ?>'s Shop
                </h1>

                <div class="flex items-center space-x-4">
                    <span class="text-sm text-brown-600">
                        <?= number_format($total_seller_products) ?> Products
                    </span>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Seller Header -->
        <div class="seller-header rounded-lg shadow-md p-6 mb-8">
            <div class="flex items-start space-x-6">
                <div class="flex-shrink-0">
                    <?php if (!empty($seller_info['SELLER_PROFILEIMAGE'])): ?>
                        <?php
                        // Fix the seller profile image path
                        $profileImagePath = $seller_info['SELLER_PROFILEIMAGE'];

                        // Construct correct path from LOGIN/BUYER/src/ to LOGIN/uploads/
                        if (strpos($profileImagePath, 'uploads/') === 0) {
                            $profileImagePath = '../../' . $profileImagePath;  // Go up 2 levels: src -> BUYER -> LOGIN, then into uploads
                        } elseif (!strpos($profileImagePath, '../../') && !strpos($profileImagePath, '../') && !strpos($profileImagePath, './') && !strpos($profileImagePath, '/')) {
                            // If it's just a filename, assume it's in uploads folder
                            $profileImagePath = '../../uploads/' . $profileImagePath;
                        }
                        ?>
                        <img src="<?= htmlspecialchars($profileImagePath) ?>"
                            alt="Seller Profile"
                            class="w-24 h-24 rounded-full object-cover border-4 border-white/20"
                            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                        <div class="w-24 h-24 rounded-full bg-white/20 flex items-center justify-center text-4xl font-bold" style="display: none;">
                            <?= strtoupper(substr($seller_info['SELLER_FIRSTNAME'], 0, 1) . substr($seller_info['SELLER_LASTNAME'], 0, 1)) ?>
                        </div>
                    <?php else: ?>
                        <div class="w-24 h-24 rounded-full bg-white/20 flex items-center justify-center text-4xl font-bold">
                            <?= strtoupper(substr($seller_info['SELLER_FIRSTNAME'], 0, 1) . substr($seller_info['SELLER_LASTNAME'], 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="flex-1 min-w-0">
                    <h1 class="text-3xl font-bold mb-2">
                        <?= htmlspecialchars($seller_info['SELLER_FIRSTNAME'] . ' ' . $seller_info['SELLER_LASTNAME']) ?>
                    </h1>

                    <div class="flex items-center space-x-6 text-white/90">
                        <div class="flex items-center">
                            <i class="fas fa-box mr-2"></i>
                            <?= number_format($total_seller_products) ?> Products
                        </div>

                        <?php if (!empty($seller_info['SELLER_CONTACTNUMBER'])): ?>
                            <div class="flex items-center">
                                <i class="fas fa-phone mr-2"></i>
                                <?= htmlspecialchars($seller_info['SELLER_CONTACTNUMBER']) ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($seller_info['SELLER_ADDRESS'])): ?>
                            <div class="flex items-center">
                                <i class="fas fa-map-marker-alt mr-2"></i>
                                <?= htmlspecialchars($seller_info['SELLER_ADDRESS']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="flex items-center mt-8">
                    <button
                        class="btn-secondary px-6 py-2 rounded-lg font-semibold"
                        onclick="window.location.href='/LOGIN/BUYER/src/buyer_start_chat.php?seller_id=<?= $seller_info['SELLER_ID'] ?>'">
                        <i class="fas fa-comment mr-2"></i>Message Seller
                    </button>

                </div>
            </div>
        </div>

        <!-- Filters and Search -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-8">
            <form method="GET" class="flex flex-wrap items-center gap-4">
                <input type="hidden" name="seller_id" value="<?= $seller_id ?>">

                <!-- Search -->
                <div class="flex-1 min-w-64">
                    <div class="relative">
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                            placeholder="Search products..."
                            class="w-full pl-5 pr-4 py-2 border rounded-lg focus:ring-2 focus:border-transparent placeholder-brown-500">
                    </div>
                </div>

                <!-- Category Filter -->
                <select name="category" class="px-4 py-2 border rounded-lg focus:ring-2 appearance-none bg-white">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= htmlspecialchars($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>>
                            <?= htmlspecialchars(ucfirst($cat)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <!-- Sort -->
                <select name="sort" class="px-4 py-2 border rounded-lg focus:ring-2">
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest First</option>
                    <option value="price_low" <?= $sort === 'price_low' ? 'selected' : '' ?>>Price: Low to High</option>
                    <option value="price_high" <?= $sort === 'price_high' ? 'selected' : '' ?>>Price: High to Low</option>
                    <option value="name_az" <?= $sort === 'name_az' ? 'selected' : '' ?>>Name: A-Z</option>
                    <option value="name_za" <?= $sort === 'name_za' ? 'selected' : '' ?>>Name: Z-A</option>
                    <option value="stock_high" <?= $sort === 'stock_high' ? 'selected' : '' ?>>Highest Stock</option>
                </select>

                <button type="submit" class="btn-primary px-6 py-2 rounded-lg font-semibold">
                    <i class="fas fa-filter mr-2"></i>Filter
                </button>

                <?php if ($search || $category): ?>
                    <a href="?seller_id=<?= $seller_id ?>" class="px-4 py-2 bg-brown-100 text-brown-700 rounded-lg hover:bg-brown-200">
                        <i class="fas fa-times mr-1"></i>Clear
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Products Section -->
        <div class="mb-6">
            <div class="flex justify-between items-center">
                <h2 class="text-2xl font-bold text-brown-800">
                    Products
                    <?php if ($search): ?>
                        <span class="text-lg font-normal text-brown-600">for "<?= htmlspecialchars($search) ?>"</span>
                    <?php endif; ?>
                </h2>
                <span class="text-brown-600"><?= number_format($total_products) ?> items found</span>
            </div>
        </div>

        <?php if (empty($products)): ?>
            <div class="bg-white rounded-lg shadow-md p-12 text-center">
                <i class="fas fa-box-open text-6xl text-brown-300 mb-4"></i>
                <h3 class="text-xl font-semibold text-brown-600 mb-2">No Products Found</h3>
                <p class="text-brown-500">
                    <?php if ($search || $category): ?>
                        No products match your search criteria. Try different keywords or clear filters.
                    <?php else: ?>
                        This seller doesn't have any products available right now.
                    <?php endif; ?>
                </p>
                <?php if ($search || $category): ?>
                    <a href="?seller_id=<?= $seller_id ?>" class="inline-block mt-4 btn-primary px-6 py-2 rounded-lg">
                        View All Products
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 mb-8">
                <?php foreach ($products as $row): ?>
                    <?php
                    $productData = prepareProductData($row);
                    $firstImage = getFirstImage($productData['shoe_image']);
                    $allImages = getAllImages($productData['shoe_image']);
                    $sizes = getSizes($productData['shoe_size']);
                    $colors = getColors($productData['shoe_color']);

                    $isOnSale = $productData['shoe_sale'] > 0;
                    $finalPrice = calculateFinalPrice($productData['shoe_price'], $productData['shoe_sale']);
                    // ===== SOLD OUT CHECK: Define if product is sold out =====
                    $isSoldOut = $productData['shoe_stock'] <= 0;

                    $averageRating = (float)($productData['average_rating'] ??  0);
                    $totalReviews = (int)($productData['total_reviews'] ?? 0);
                    $isNew = (strtotime($productData['created_at']) > strtotime('-7 days'));
                    $showMostRated = ($averageRating >= 4.5 && $totalReviews >= 5);

                    ?>

                    <div class="product-card bg-white rounded-lg shadow-md overflow-hidden <?= $isSoldOut ? 'opacity-75' : '' ?>"
                        onclick="openProductModal(this)"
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
                        data-is-sold-out="<?= $isSoldOut ? '1' : '0' ?>">

                        <!-- <?php if (shouldShowFireBadge($productData['total_sales_quantity'], $allProductSales)): ?>
                            <div class="fire-badge">HOT</div>
                        <?php endif; ?> -->

                        <div class="relative">
                            <!-- SOLD OUT BADGE (Top-Left of Image) -->
                            <?php if ($isSoldOut): ?>
                                <div class="sold-out-badge">
                                    SOLD OUT
                                </div>
                                <!-- SALE BADGE (Bottom-Left - Following Dashboard Design) -->

                            <?php endif; ?>

                            <!-- MOST RATED BADGE (Top-Left) -->
                            <?php if (! $isSoldOut && $showMostRated): ?>
                                <div class="most-rated-badge">MOST RATED</div>
                            <?php endif; ?>

                            <!-- NEW BADGE (Below Most Rated if both exist) -->
                            <?php if (! $isSoldOut && $isNew && ! $showMostRated): ?>
                                <div class="new-badge">NEW</div>
                            <?php elseif (!$isSoldOut && $isNew && $showMostRated): ?>
                                <div class="new-badge-stacked">NEW</div>
                            <?php endif; ?>

                            <!-- FIRE BADGE (Top-Right) -->
                            <?php if (!$isSoldOut && shouldShowFireBadge($productData['total_sales_quantity'], $allProductSales)): ?>
                                <div class="fire-badge">HOT</div>
                            <?php endif; ?>

                            <?php if (!$isSoldOut && $productData['shoe_stock'] <= 5): ?>
                                <!-- <div class="absolute top-2 right-2 bg-orange-500 text-white px-2 py-1 text-xs font-bold rounded z-10">
                                    Low Stock
                                </div> -->
                            <?php endif; ?>

                            <img src="<?= htmlspecialchars($firstImage) ?>"
                                alt="<?= htmlspecialchars($productData['shoe_name']) ?>"
                                class="w-full h-48 object-cover <?= $isSoldOut ? 'grayscale' : '' ?>"
                                loading="lazy">
                        </div>

                        <div class="p-4">
                            <div class="product-name-container">
                                <h3 class="product-name-with-sale">
                                    <?= htmlspecialchars($productData['shoe_name']) ?>
                                </h3>
                                <?php if (!$isSoldOut && $isOnSale): ?>
                                    <span class="sale-tag-inline">
                                        <?= number_format($productData['shoe_sale'], 0) ?>% OFF
                                    </span>
                                <?php endif; ?>
                            </div>

                            <div class="flex items-center justify-between mb-2">
                                <div>
                                    <?php if ($isOnSale && !$isSoldOut): ?>
                                        <div class="text-lg font-bold text-brown-600">
                                            ₱<?= formatPrice($finalPrice) ?>
                                        </div>
                                        <div class="text-sm text-brown-400 line-through">
                                            ₱<?= formatPrice($productData['shoe_price']) ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-lg font-bold text-brown-800">
                                            ₱<?= formatPrice($productData['shoe_price']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="text-right">
                                    <div class="text-sm text-brown-500">Stock:</div>
                                    <div class="text-sm font-semibold <?= $isSoldOut ? 'text-gray-600' : ($productData['shoe_stock'] <= 5 ? 'text-red-600' : 'text-green-600') ?>">
                                        <?= $isSoldOut ? 'Out of Stock' : $productData['shoe_stock'] . ' pcs' ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="flex justify-center items-center space-x-2 bg-white rounded-lg">
                    <?php if ($page > 1): ?>
                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>"
                            class="px-3 py-2 bg-brown-100 text-brown-600 rounded hover:bg-brown-200 transition-colors">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>

                    <?php
                    $start = max(1, $page - 2);
                    $end = min($total_pages, $page + 2);

                    for ($i = $start; $i <= $end; $i++):
                    ?>
                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"
                            class="px-3 py-2 <?= $i === $page ? 'bg-brown-600 text-white' : 'bg-brown-100 text-brown-600 hover:bg-brown-200' ?> rounded transition-colors">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $total_pages): ?>
                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>"
                            class="px-3 py-2 bg-brown-100 text-brown-600 rounded hover:bg-brown-200 transition-colors">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>

                    <span class="ml-4 text-sm text-brown-600">
                        <!-- Page <?= $page ?> of <?= $total_pages ?> (<?= number_format($total_products) ?> total) -->
                    </span>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <?php include 'payment_modal.php'; ?>

    <!-- Product Modal -->
    <div id="productModal" class="modal" style="z-index: 990;">
        <div class="modal-content">
            <button class="close-btn" onclick="closeProductModal()">&times;</button>
            <div class="modal-body">
                <div class="product-images">
                    <div class="main-image">
                        <img id="mainProductImage" src="" alt="Product Image">
                        <button class="nav-btn prev" onclick="previousImage()"></button>
                        <button class="nav-btn next" onclick="nextImage()"></button>
                    </div>
                    <div class="thumbnail-images"></div>
                </div>

                <div class="product-details">
                    <h2 class="product-title" id="modalProductName">Product Name Will Appear Here</h2>
                    <div class="rating-section">
                        <div class="stars" id="modalStars"></div>
                        <span class="rating-info" id="modalRatingText">0 Reviews | 0 Sold</span>
                    </div>

                    <div class="product-description">
                        <h3 class="description-title">Product Details</h3>
                        <p id="modalProductDescription">This is a placeholder for product description. Replace with actual product description dynamically.</p>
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
                        <label class="option-label">SIZE (EU)</label>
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

                    <div class="action-buttons" id="actionButtons">
                        <button class="btn btn-cart" onclick="addToCart()">🛒 ADD TO CART</button>
                        <button class="btn btn-buy" onclick="buyNow()">BUY NOW</button>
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

    <!-- Checkout Modal -->
    <div id="checkoutModal" class="checkout-modal-overlay" style="display: none;">
        <div class="checkout-modal-container">
            <span class="checkout-modal-close" onclick="closeCheckoutModal()">&times;</span>
            <h2>Checkout</h2>
            <hr>

            <!-- Address Form -->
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

                <div class="form-actions">
                    <button type="submit" class="btn-submit">Save Address</button>
                </div>
            </form>
            <hr>

            <!-- Products Ordered -->
            <div class="checkout-section" id="productsOrdered">
                <h3>Products Ordered</h3>
                <div id="orderedItems"></div>
            </div>
            <hr>

            <!-- Payment & Delivery Method -->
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
                <h3>Coupons</h3>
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

    <!-- Toast Container -->
    <div class="toast-container" id="toastContainer"></div>
    <script>
        // ✅ CRITICAL: Pass the correct buyer ID from PHP to JavaScript
        window.currentBuyerId = <?= json_encode($current_buyer_id) ?>;
        window.currentUserId = <?= json_encode($current_buyer_id) ?>;
        window.buyerId = <?= json_encode($current_buyer_id) ?>;
        window.buyerName = <?= json_encode($buyer_name) ?>;
        window.buyerEmail = <?= json_encode($buyer_email) ?>;

        console.log('✅ Buyer ID initialized:', window.currentBuyerId);
    </script>
    <!-- Import existing buyer-products.js for full functionality -->
    <script src="./scripts/buyer-products.js"></script>


</body>

</html>