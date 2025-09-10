<?php
// ===== includes & setup =====
include './db-connect.php'; // DB connection ($conn)
include './sidebar.php'; // Left sidebar markup
// Build $result from DB (category + search handled inside)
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
  <link href="./output.css" rel="stylesheet">
  <link href="./styles/buyer-products.css" rel="stylesheet">
</head>

<body class="flex h-screen bg-[#dbc4a1]">
  <div class="flex-1 flex flex-col ml-1/5">
    <?php include './navbar.php'; ?>

    <!-- Category and Shoe Type Filter -->
    <nav class="category-navbar bg-[#d2b58b] p-2 flex justify-between items-center">
      <a href="buyer-products.php" class="category-btn <?= $activeCategory === 'All' ? 'active' : '' ?>" aria-current="<?= $activeCategory === 'All' ? 'page' : 'false' ?>">All Products</a>
      <a href="buyer-products.php?category=Women" class="category-btn <?= $activeCategory === 'Women' ? 'active' : '' ?>" aria-current="<?= $activeCategory === 'Women' ? 'page' : 'false' ?>">Women</a>
      <a href="buyer-products.php?category=Men" class="category-btn <?= $activeCategory === 'Men' ? 'active' : '' ?>" aria-current="<?= $activeCategory === 'Men' ? 'page' : 'false' ?>">Men</a>
      <a href="buyer-products.php?category=Kids" class="category-btn <?= $activeCategory === 'Kids' ? 'active' : '' ?>" aria-current="<?= $activeCategory === 'Kids' ? 'page' : 'false' ?>">Kids</a>
      <a href="buyer-products.php?category=Unisex" class="category-btn <?= $activeCategory === 'Unisex' ? 'active' : '' ?>" aria-current="<?= $activeCategory === 'Unisex' ? 'page' : 'false' ?>">Unisex</a>
    </nav>


    <!-- Display Products -->
    <main class="main-content p-4">
      <div class="product-list grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-6">
        <?php
          if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
              $isOnSale = isset($row['shoe_sale']) && $row['shoe_sale'] > 0 && $row['shoe_sale'] < $row['shoe_price'];
              $discountedPrice = $isOnSale ? $row['shoe_price'] - ($row['shoe_price'] * $row['shoe_sale']) : $row['shoe_price'];
              $discountPercentage = $isOnSale ? ($row['shoe_sale'] * 100) : 0;

              // Split images into an array
              $images = explode(',', $row['shoe_image']);
              $firstImage = trim($images[0]); // Get the first image
        ?>
        <div class="product-item bg-white rounded-lg shadow-lg overflow-hidden transform hover:scale-105 transition-transform duration-300 ease-in-out relative" 
          data-product-id="<?= $row['shoe_id'] ?>" 
          data-product-name="<?= htmlspecialchars($row['shoe_name']) ?>" 
          data-product-image="<?= htmlspecialchars(implode(',', array_map('trim', $images))) ?>" 
          data-product-price="<?= $row['shoe_price'] ?>" 
          data-product-sale="<?= $row['shoe_sale'] ?>" 
          data-product-material="<?= htmlspecialchars($row['shoe_material']) ?>"  
          data-product-rating="<?= $row['average_rating'] ?>" 
          data-product-sales="<?= $row['total_sales_quantity'] ?>" 
          data-product-description="<?= htmlspecialchars($row['shoe_description']) ?>" 
          data-product-size="<?= htmlspecialchars($row['shoe_size']) ?>" 
          data-product-color="<?= htmlspecialchars($row['shoe_color']) ?>" 
          onclick="openProductModal(this)">

            
          
          <!-- Sale Banner -->
          <?php if ($isOnSale): ?>
            <div class="sale-banner absolute top-0 left-0 bg-red-500 text-white px-2 py-1 text-xs font-bold uppercase">Sale <?= number_format($discountPercentage, 0) ?>% OFF</div>
          <?php endif; ?>
          
          <!-- Display the first image -->
          <img src="<?= htmlspecialchars($firstImage) ?>" alt="<?= htmlspecialchars($row['shoe_name']) ?>" class="w-full h-48 object-cover" />
                
          <div class="product-info p-4 text-center">
            <h3 class="product-name text-xl font-bold text-[#3E2723] mb-2"><?= htmlspecialchars($row['shoe_name']) ?></h3>

            <?php if ($isOnSale): ?>
              <p class="sale-price text-xl font-semibold text-[#f39c12]">Php <?= number_format($discountedPrice, 2) ?></p>
              <p class="regular-price text-sm font-semibold line-through text-gray-500">Php <?= number_format($row['shoe_price'], 2) ?></p>
            <?php else: ?>
              <p class="regular-price text-xl font-bold text-[#3E2723]">Php <?= number_format($row['shoe_price'], 2) ?></p>
            <?php endif; ?>

            <!-- <p class="text-sm text-gray-500">Sales: <?= (int)$row['total_sales_quantity'] ?></p>
            <p class="text-sm text-gray-500">Ratings: <?= number_format((float)$row['average_rating'], 2) ?> / 5</p> -->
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


  <!-- Product Modal -->
<!-- Product Modal -->
<!-- Replace your modal HTML with this improved structure -->
<div id="productModal" class="modal">
  <div class="modal-content">
    <button class="close-btn" onclick="closeProductModal()">&times;</button>
    <div class="modal-body">
      <!-- Left Side - Images -->
      <div class="product-images">
        <div class="main-image">
          <img id="mainProductImage" src="" alt="Product Image">
          <button class="nav-btn prev" onclick="previousImage()"></button>
          <button class="nav-btn next" onclick="nextImage()"></button>
        </div>
        <div class="thumbnail-images">
          <div class="thumbnail active" onclick="setActiveImage(0)"></div>
          <div class="thumbnail" onclick="setActiveImage(1)"></div>
          <div class="thumbnail" onclick="setActiveImage(2)"></div>
          <div class="thumbnail" onclick="setActiveImage(3)"></div>
          <div class="thumbnail" onclick="setActiveImage(4)"></div>
        </div>
        
        <!-- Product Description Section (Added under images) -->
        <div class="product-description">
          <h3 class="description-title">Product Details</h3>
          <div class="description-content" id="modalProductDescription">
            <p>Step into comfort and style with these premium handcrafted shoes...</p>
          </div>
        </div>
      </div>

      <!-- Right Side - Product Details -->
      <div class="product-details">
        <!-- Product Title -->
        <h2 class="product-title" id="modalProductName">Product Name Will Appear Here</h2>

        <!-- Rating Section -->
        <div class="rating-section">
          <div class="stars" id="modalStars">
            <span class="star">★★★★★</span>
            <span class="rating-value" id="modalRatingValue">0.0</span>
          </div>
          <span class="rating-info" id="modalRatingText">0 Reviews | 0 Sold</span>
        </div>

        <!-- Price Section -->
        <div class="price-section">
          <span class="current-price" id="modalCurrentPrice">₱ 0.00</span>
          <span class="original-price" id="modalOriginalPrice" style="display: none;">₱ 0.00</span>
        </div>

        <!-- Material Tag -->
        <div class="material-tag">
          <span>Material:</span>
          <span id="modalMaterial">Premium Leather</span>
        </div>

          <!-- Product Options -->
          <div class="option-group">
            <label class="option-label">COLOR</label>
            <div class="color-options" id="colorOptions"></div>
          </div>

          <!-- Size Selection -->
          <!-- Size Selection -->
        <div class="option-group">
          <label class="option-label">SIZE (EU)</label>
          <div class="size-options" id="sizeOptions"></div>
        </div>

      <!-- Quantity Selection -->

      <!-- Quantity Selection -->
      <!-- <div class="option-group">
          <label class="option-label">QUANTITY</label>
          <div class="quantity-controls">
              <input type="number" id="quantity" class="qty-input" value="1" min="1" max="99" oninput="validateQuantity(this)">
          </div>
      </div> -->

      <div class="option-group">
        <label class="option-label">QUANTITY</label>
        <div class="quantity-controls">
          <button class="qty-btn minus" onclick="decreaseQuantity()">-</button>
          <input type="number" id="quantity" class="qty-input" value="1" min="1" max="99" oninput="validateQuantity(this)">
          <button class="qty-btn plus" onclick="increaseQuantity()">+</button>
        </div>
      </div>


          <!-- Special Requests -->
          <div class="option-group">
            <label class="option-label">SPECIAL REQUESTS <span style="color: #666; font-weight: normal;">(optional)</span></label>
            <textarea class="customization-input" placeholder="Any special customization requests..."></textarea>
          </div>

          <div class="action-buttons">
          <button class="btn btn-cart" onclick="addToCart()">
            🛒 ADD TO CART
          </button>
          <button class="btn btn-buy" onclick="buyNow()">
            BUY NOW
          </button>
        </div>
        </div>

        <!-- Action Buttons -->
        
      </div>
    </div>
  </div>
</div>



<script src="./scripts/buyer-products.js"></script>


  <?php
  // Free the result and close connection
  if (isset($result) && $result instanceof mysqli_result) { $result->free(); }
  $conn->close();
  ?>
</body>
</html>