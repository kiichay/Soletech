<?php
//buyer-products.php

// ===== SESSION MANAGEMENT =====
session_start();

// Check if buyer is logged in
if (!isset($_SESSION['buyer_id']) && !isset($_SESSION['user_id']) && !isset($_SESSION['login'])) {
    header("Location: /LOGIN/login.php"); // redirect if not logged in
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
        // Buyer not found, destroy session and redirect
        session_destroy();
        header("Location: /LOGIN/login.php?error=invalid_session");
        exit;
    }
    
    // Store buyer info for use in the page
    $buyer_name = $buyer_info['buyer_username'];
    
} catch(PDOException $e) {
    die("DB Connection failed: " . $e->getMessage());
}


// ===== includes & setup =====
include './Backend/products.php';


// For highlighting the active tab
$activeCategory = isset($_GET['category']) ? $_GET['category'] : 'All';



?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Buyer Products</title>
    
    <link rel="preload" href="./output.css" as="style">
    <link rel="preload" href="./styles/buyer-products.css" as="style">

    <link href="./output.css" rel="stylesheet">
    <link href="./styles/buyer-products.css" rel="stylesheet">
</head>

<body class="flex h-screen bg-[#dbc4a1]">
    <?php include './sidebar.php'; ?>
    <div class="flex-1 flex flex-col ml-1/5">
        <?php include './navbar.php'; ?>

        <nav class="category-navbar bg-[#d2b58b] p-2 flex justify-between items-center">
            <a href="buyer-products.php" class="category-btn <?= $activeCategory === 'All' ? 'active' : '' ?>" aria-current="<?= $activeCategory === 'All' ? 'page' : 'false' ?>">All Products</a>
            <a href="buyer-products.php?category=Women" class="category-btn <?= $activeCategory === 'Women' ? 'active' : '' ?>" aria-current="<?= $activeCategory === 'Women' ? 'page' : 'false' ?>">Women</a>
            <a href="buyer-products.php?category=Men" class="category-btn <?= $activeCategory === 'Men' ? 'active' : '' ?>" aria-current="<?= $activeCategory === 'Men' ? 'page' : 'false' ?>">Men</a>
            <a href="buyer-products.php?category=Kids" class="category-btn <?= $activeCategory === 'Kids' ? 'active' : '' ?>" aria-current="<?= $activeCategory === 'Kids' ? 'page' : 'false' ?>">Kids</a>
            <a href="buyer-products.php?category=Unisex" class="category-btn <?= $activeCategory === 'Unisex' ? 'active' : '' ?>" aria-current="<?= $activeCategory === 'Unisex' ? 'page' : 'false' ?>">Unisex</a>
        </nav>

    <main class="main-content p-4">
            <div class="product-list grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-6">
                <?php
                    if ($result && $result->num_rows > 0) {
                        while ($row = $result->fetch_assoc()) {
                            // Use our shared function to prepare data with defaults
                            $productData = prepareProductData($row);
                            
                            // Decode JSON data from the database
                            $images = json_decode($productData['shoe_image']);
                            $sizes = json_decode($productData['shoe_size']);
                            $colors = json_decode($productData['shoe_color']);

                            $isOnSale = isset($productData['shoe_sale']) && $productData['shoe_sale'] > 0;
                            $discountedPrice = calculateFinalPrice($productData['shoe_price'], $productData['shoe_sale']);
                            $discountPercentage = $isOnSale ? $productData['shoe_sale'] : 0;

                            // Use shared function for image processing
                            $allImages = getAllImages($productData['shoe_image']);
                            $firstImage = getFirstImage($productData['shoe_image']);

                            // Get seller information
                            $sellerDisplayName = getSellerDisplayName($productData);
                            $sellerFullName = getSellerFullName($productData);
                ?>
                <!-- In the product card's data attributes section -->
                <div class="product-item bg-white rounded-lg shadow-lg overflow-hidden transform hover:scale-105 transition-transform duration-300 ease-in-out relative" 
                    data-product-id="<?= htmlspecialchars($productData['shoe_id']) ?>" 
                    data-product-name="<?= htmlspecialchars($productData['shoe_name']) ?>" 
                    data-product-images="<?= htmlspecialchars(json_encode($allImages)) ?>" 
                    data-product-price="<?= htmlspecialchars($productData['shoe_price']) ?>" 
                    data-product-sale="<?= htmlspecialchars($productData['shoe_sale']) ?>" 
                    data-product-material="<?= htmlspecialchars($productData['shoe_material']) ?>"  
                    data-product-rating="<?= htmlspecialchars($productData['average_rating']) ?>" 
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
                    onclick="openProductModal(this)">
                    
                    <?php if ($isOnSale): ?>
                        <div class="sale-banner absolute top-0 left-0 bg-red-500 text-white px-2 py-1 text-xs font-bold uppercase">Sale <?= number_format($discountPercentage, 0) ?>% OFF</div>
                    <?php endif; ?>
                    
                    <img src="<?= htmlspecialchars($firstImage) ?>" alt="<?= htmlspecialchars($productData['shoe_name']) ?>" class="w-full h-48 object-cover" width="300" height="200" />
                                                                   
                    <div class="product-info p-4 text-center">
                        <h3 class="product-name text-xl font-bold text-[#3E2723] mb-2"><?= htmlspecialchars($productData['shoe_name']) ?></h3>

                            <?php if ($isOnSale): ?>
                                <p class="sale-price text-xl font-semibold text-[#f39c12]">Php <?= number_format(round($discountedPrice), 0) ?></p>
                                <p class="regular-price text-sm font-semibold line-through text-gray-500">Php <?= number_format(round($productData['shoe_price']), 0) ?></p>
                            <?php else: ?>
                                <p class="regular-price text-xl font-bold text-[#3E2723]">Php <?= number_format(round($productData['shoe_price']), 0) ?></p>
                            <?php endif; ?>
                        
                        <!-- Add stock indicator -->
                         
                        <!-- Optional: Add seller info preview -->
                            <!-- <div class="seller-preview mt-2 text-xs text-gray-600">
                                <span>by <?= htmlspecialchars($sellerDisplayName) ?></span>
                            </div> -->
                       
                    </div>
                </div>
                <?php
                        }
                    } else {
                        echo "<p class='col-span-full text-center text-gray-600'>No products found.</p>";
                    }
                ?>
            </div>
        </main>
    </div>

    <!-- FOR PRDUCTS POP UP -->
    <div id="productModal" class="modal">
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

                     <!-- ✅ SELLER SECTION HERE -->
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
                          <!-- <button class="btn-view-shop" onclick="openSellerShop(currentProduct?.sellerId)">
                              <i class="fas fa-store"></i> View Shop
                          </button> -->
                      </div>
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
                    <div class="action-buttons">
                        <button class="btn btn-cart" onclick="addToCart()">🛒 ADD TO CART</button>
                        <button class="btn btn-buy" onclick="buyNow()">BUY NOW</button>
                    </div>
                </div>
            </div>
        </div>
    </div>



<div class="toast-container" id="toastContainer"></div>


<!-- pop up sa seller view products -->
 
<!--  -->





  <!-- Cart Modal HTML -->
<div id="cartViewModal" class="cart-modal">
    <div class="cart-modal-overlay" onclick="closeCartViewModal()"></div>
    
    <div class="cart-modal-container">
        <!-- Header -->
        <div class="cart-header">
            <h3 class="cart-title">
                <i class="fas fa-shopping-bag"></i>
                Shopping Cart
            </h3>
            <button class="cart-close" onclick="closeCartViewModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- Content -->
        <div class="cart-body">
            <!-- Loading State -->
            <div id="cartLoading" class="cart-state">
                <div class="loading-spinner"></div>
                <p>Loading cart...</p>
            </div>

            <!-- Empty State -->
            <div id="cartEmpty" class="cart-state" style="display: none;">
                <i class="fas fa-shopping-cart cart-empty-icon"></i>
                <h4>Your cart is empty</h4>
                <p>Add some products to get started</p>
            </div>

            <!-- Items List -->
            <div id="cartItems" class="cart-items" style="display: none;">
                <!-- Items will be populated here -->
            </div>

            <!-- Error State -->
            <div id="cartError" class="cart-state" style="display: none;">
                <i class="fas fa-exclamation-circle cart-error-icon"></i>
                <h4>Unable to load cart</h4>
                <p id="cartErrorMsg">Please try again</p>
                <button class="btn-retry" onclick="loadCartItems()">Retry</button>
            </div>
        </div>

        <!-- Footer/Summary -->
        <div id="cartFooter" class="cart-footer" style="display: none;">
            <div class="cart-summary">
                <!-- <div class="summary-line">
                    <span>Subtotal:</span>
                    <span id="cartSubtotal">₱0.00</span>
                </div> -->
                <!-- Removed shipping line as requested -->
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

<!-- PARA SA CHECKOUT POP UP -->

<!-- Checkout Button (to open modal) -->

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
        
        <!-- Products Ordered -->
        <div class="checkout-section" id="productsOrdered">
            <h3>Products Ordered</h3>
            <div id="orderedItems"></div>
        </div>
        <hr>
        
        <!-- Payment & Delivery Method -->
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

<!-- JavaScript to handle dynamic location selection -->

<script>

// Get all the select elements
const regionSelect = document.getElementById('region');
const provinceSelect = document.getElementById('province');
const citySelect = document.getElementById('city');
const barangaySelect = document.getElementById('barangay');

// A helper function to clear and populate a select element
function populateSelect(selectElement, data, placeholder) {
  selectElement.innerHTML = `<option value="">${placeholder}</option>`;
  if (data) {
    data.forEach(item => {
      const option = document.createElement('option');
      option.value = item.code;
      option.textContent = item.name;
      selectElement.appendChild(option);
    });
  }
}

// 1. Fetch and populate regions on page load
function fetchRegions() {
  fetch("https://psgc.gitlab.io/api/regions/")
    .then(response => response.json())
    .then(data => {
      populateSelect(regionSelect, data, 'Select Region');
    })
    .catch(error => console.error('Error fetching regions:', error));
}

// 2. Fetch and populate provinces when a region is selected
function fetchProvinces(regionCode) {
  fetch(`https://psgc.gitlab.io/api/regions/${regionCode}/provinces/`)
    .then(response => response.json())
    .then(data => {
      populateSelect(provinceSelect, data, 'Select Province');
      // Reset lower-level dropdowns
      populateSelect(citySelect, null, 'Select City');
      populateSelect(barangaySelect, null, 'Select Barangay');
    })
    .catch(error => console.error('Error fetching provinces:', error));
}

// 3. Fetch and populate cities when a province is selected
function fetchCities(provinceCode) {
  fetch(`https://psgc.gitlab.io/api/provinces/${provinceCode}/cities-municipalities/`)
    .then(response => response.json())
    .then(data => {
      populateSelect(citySelect, data, 'Select City');
      // Reset lower-level dropdown
      populateSelect(barangaySelect, null, 'Select Barangay');
    })
    .catch(error => console.error('Error fetching cities:', error));
}

// 4. Fetch and populate barangays when a city is selected
function fetchBarangays(cityCode) {
  fetch(`https://psgc.gitlab.io/api/cities-municipalities/${cityCode}/barangays/`)
    .then(response => response.json())
    .then(data => {
      populateSelect(barangaySelect, data, 'Select Barangay');
    })
    .catch(error => console.error('Error fetching barangays:', error));
}

// Add event listeners to trigger the functions
regionSelect.addEventListener('change', (e) => {
  const selectedRegionCode = e.target.value;
  if (selectedRegionCode) {
    fetchProvinces(selectedRegionCode);
  } else {
    // If no region is selected, reset all dependent dropdowns
    populateSelect(provinceSelect, null, 'Select Province');
    populateSelect(citySelect, null, 'Select City');
    populateSelect(barangaySelect, null, 'Select Barangay');
  }
});

provinceSelect.addEventListener('change', (e) => {
  const selectedProvinceCode = e.target.value;
  if (selectedProvinceCode) {
    fetchCities(selectedProvinceCode);
  } else {
    // If no province is selected, reset lower dropdowns
    populateSelect(citySelect, null, 'Select City');
    populateSelect(barangaySelect, null, 'Select Barangay');
  }
});

citySelect.addEventListener('change', (e) => {
  const selectedCityCode = e.target.value;
  if (selectedCityCode) {
    fetchBarangays(selectedCityCode);
  } else {
    // If no city is selected, reset the barangay dropdown
    populateSelect(barangaySelect, null, 'Select Barangay');
  }
});

// Initial call to load the regions when the page is ready
document.addEventListener('DOMContentLoaded', fetchRegions);

// Make buyer ID available globally for JavaScript
window.currentUserId = '<?php echo $current_buyer_id; ?>';
window.currentBuyerId = '<?php echo $current_buyer_id; ?>';
console.log('Current buyer ID set:', window.currentUserId);

</script>
  
    <script src="./scripts/buyer-products.js"></script>
   

    <?php
    if (isset($result) && $result instanceof mysqli_result) { $result->free(); }
    $conn->close();
    ?>

</body>
</html>