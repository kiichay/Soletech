<?php 

include './db-connect.php'; 
session_start();

// Get buyer ID from session
$current_buyer_id = isset($_SESSION['buyer_id']) ? $_SESSION['buyer_id'] : 
                    (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 
                    (isset($_SESSION['id']) ? $_SESSION['id'] : ''));
include './sidebar.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Buyer Checkout</title>
  <link href="./output.css" rel="stylesheet">
  <link href="./styles/buyer-checkout.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  
</head>
<body>
  <!-- Main content -->
  <main class="main-content">
    <div class="page-header">
      <h1 class="page-title">Your Orders</h1>
    </div>

    <!-- Tabs for Order Status -->
    <div class="tabs-container">
      <button class="tab-btn active" id="pending-tab" onclick="filterOrders('pending')">Pending</button>
      <button class="tab-btn" id="toreceive-tab" onclick="filterOrders('toreceive')">To Receive</button>
      <button class="tab-btn" id="completed-tab" onclick="filterOrders('completed')">Completed</button>
      <button class="tab-btn" id="cancelled-tab" onclick="filterOrders('cancelled')">Cancelled</button>
    </div>

    <!-- Orders Container -->
    <div class="orders-container">
      <!-- Pending Orders -->
      <div id="pending-orders" class="order-section active">
        <div class="loading">Loading orders...</div>
      </div>

      <!-- To Receive Orders -->
      <div id="toreceive-orders" class="order-section">
        <div class="loading">Loading orders...</div>
      </div>

      <!-- Completed Orders -->
      <div id="completed-orders" class="order-section">
        <div class="loading">Loading orders...</div>
      </div>

      <!-- Cancelled Orders -->
      <div id="cancelled-orders" class="order-section">
        <div class="loading">Loading orders...</div>
      </div>
    </div>
  </main>

  <!-- Order Details Modal -->
  <div id="orderModal" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h3 id="modal-title" class="modal-title">Order Details</h3>
        <button class="close-btn" onclick="closeCheckoutModal()">&times;</button>
      </div>
      <div class="modal-body">
        <div id="modal-product-details">
          <!-- Product details will be populated by JavaScript -->
        </div>
      </div>
      <div class="modal-actions" id="modal-actions">
        <!-- Action buttons will be populated by JavaScript -->
      </div>
    </div>
  </div>

   <!-- Cancel Order Modal -->
    <div id="cancelModal" class="modal cancel-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="cancel-modal-title">
                    <svg class="cancel-icon" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                    </svg>
                    Cancel Order
                </h3>
                <button class="close-btn" onclick="closeCancelModal()">&times;</button>
            </div>
            <div class="modal-body">
                <p style="margin: 0 0 20px 0; color: #666; font-size: 14px;">
                    Please select a reason for canceling your order:
                </p>
                <form id="cancelReasonForm">
                    <div class="cancel-reasons">
                        <label class="cancel-reason-option">
                            <input type="radio" name="cancel_reason" value="Need to change address">
                            <span class="cancel-reason-text">Need to change address</span>
                        </label>
                        
                        <label class="cancel-reason-option">
                            <input type="radio" name="cancel_reason" value="Need to change payment method">
                            <span class="cancel-reason-text">Need to change payment method</span>
                        </label>
                        
                        <label class="cancel-reason-option">
                            <input type="radio" name="cancel_reason" value="Seller is not responsive to my inquiries">
                            <span class="cancel-reason-text">Seller is not responsive to my inquiries</span>
                        </label>
                        
                        <!-- <label class="cancel-reason-option">
                            <input type="radio" name="cancel_reason" value="Found better price elsewhere">
                            <span class="cancel-reason-text">Found better price elsewhere</span>
                        </label>
                        
                        <label class="cancel-reason-option">
                            <input type="radio" name="cancel_reason" value="Changed my mind">
                            <span class="cancel-reason-text">Changed my mind</span>
                        </label> -->
                        
                        <label class="cancel-reason-option">
                            <input type="radio" name="cancel_reason" value="Others">
                            <span class="cancel-reason-text">Others</span>
                        </label>
                    </div>
                </form>
            </div>
            <div class="modal-actions">
                <!-- <button class="btn-cancel-back" onclick="closeCancelModal()">Back</button> -->
                <button class="btn-cancel-confirm" id="confirmCancelBtn" onclick="confirmCancelOrder()" disabled>
                    Confirm
                </button>
            </div>
        </div>
    </div>

<!-- Rating Modal -->
<div id="ratingModal" class="modal">
  <div class="modal-content">
    <div class="modal-header">
      <h3 class="modal-title">Rate Your Order</h3>
      <button class="close-btn" onclick="closeRatingModal()">&times;</button>
    </div>
    <div class="modal-body">
      <div class="rating-container">
        <!-- Star Rating -->
        <div class="rating-stars" id="rating-stars">
          <span class="star" data-rating="1">★</span>
          <span class="star" data-rating="2">★</span>
          <span class="star" data-rating="3">★</span>
          <span class="star" data-rating="4">★</span>
          <span class="star" data-rating="5">★</span>
        </div>
        
        <!-- Review Text -->
        <textarea class="rating-textarea" id="rating-comment" 
                  placeholder="Write your thoughts about this product..."></textarea>
        
        <!-- File Upload Section -->
        <div class="media-upload-section">
          <label class="media-upload-label">
            <span style="font-weight: 600; color: #5d4037; margin-bottom: 8px; display: block;">
              📷 Add Photos (Optional)
            </span>
            <div class="media-upload-box">
              <div class="upload-icon">📁</div>
              <div class="upload-text">
                <span class="upload-main-text">Click to upload</span>
                <span class="upload-sub-text">Max 5 images • Max 10MB each</span>
              </div>
            </div>
            <input type="file" 
                   id="ratingMediaInput" 
                   accept="image/jpeg,image/jpg,image/png,image/gif,video/mp4,video/quicktime" 
                   multiple 
                   style="display: none;">
          </label>
          
          <!-- Preview Container -->
          <div id="ratingMediaPreview" class="rating-media-preview"></div>
        </div>
      </div>
    </div>
    <div class="modal-actions">
      <button class="btn btn-rate" onclick="submitRating()">Submit Rating</button>
    </div>
  </div>
</div>

  <!-- Receipt Upload Modal -->
  <div id="receiptModal" class="modal">
    <div class="modal-content receipt-modal-content">
      <div class="modal-header">
        <h3 class="modal-title">
          <span style="color: #28a745; margin-right: 8px;"></span>
          Receipt & Proof of Order
        </h3>
        <button class="close-btn" onclick="closeReceiptModal()">&times;</button>
      </div>
      <div class="modal-body">
        <div class="receipt-order-summary">
          <div class="receipt-detail-row">
            <span class="receipt-label">Order ID:</span>
            <span class="receipt-value" id="receiptOrderId">#0</span>
          </div>
          <div class="receipt-detail-row">
            <span class="receipt-label">Total Amount:</span>
            <span class="receipt-value" id="receiptTotal">₱0.00</span>
          </div>
          <div class="receipt-detail-row">
            <span class="receipt-label">Payment Method:</span>
            <span class="receipt-value" id="receiptPaymentMethod">N/A</span>
          </div>
        </div>

        <div class="receipt-upload-container">
          <div class="receipt-upload-header">
            <h4>Upload a Screenshot</h4>
            <p>Please upload a clear screenshot of your receipt or proof for confirmation</p>
          </div>

          <div id="receiptUploadSection" class="receipt-upload-section">
            <label for="receiptFileInput" class="receipt-upload-label">
              <div class="receipt-upload-icon">📁</div>
              <div class="receipt-upload-text">
                <span class="receipt-upload-title">Click to upload image</span>
                <span class="receipt-upload-subtitle">JPG, PNG or GIF (Max 5MB)</span>
              </div>
            </label>
            <input 
              type="file" 
              id="receiptFileInput" 
              accept="image/jpeg,image/jpg,image/png,image/gif" 
              onchange="handleReceiptImageSelect(event)"
              style="display: none;">
          </div>

          <div id="receiptImageContainer" class="receipt-image-container" style="display: none;">
            <img id="receiptImagePreview" src="" alt="Receipt Preview" class="receipt-image-preview">
            <button type="button" class="receipt-remove-btn" onclick="removeReceiptImage()">
              Remove Image
            </button>
          </div>

          <div id="receiptExistingContainer" class="receipt-existing-container" style="display: none;">
          <div class="receipt-uploaded-badge">
            <span style="color: #28a745; font-size: 20px; margin-right: 8px;">✓</span>
            <span style="font-weight: 600; color: #28a745;">Proof Submitted</span>
          </div>
          <img id="receiptExistingImage" src="" alt="Uploaded Receipt" class="receipt-image-preview">
          <p class="receipt-uploaded-text">
            Your proof has been uploaded and is being reviewed by the seller.
          </p>
        </div>

          <!-- <div class="receipt-notice">
            <span style="color: #ff9800; margin-right: 6px;">ℹ️</span>
            <span>Make sure your payment details are clearly visible in the screenshot</span>
          </div> -->
        </div>
      </div>
      <div class="modal-actions">
        <button class="btn btn-submit-receipt" id="btnSubmitReceipt" onclick="submitReceipt()">
          Submit
        </button>
      </div>
    </div>
  </div>

  <!-- Open reorder modal -->
    <div id="reorderProductModal" class="reorder-modal">
    <div class="reorder-modal-content">
        
         
        <!-- hidden input -->
        <input type="hidden" id="reorderBuyerId" value="<?php echo htmlspecialchars($current_buyer_id); ?>">

        <button class="reorder-close-btn" onclick="closeReorderProductModal()">&times;</button>
        
        <!-- Reorder Badge -->
        <!-- <div class="reorder-badge-indicator">🔄 Reordering</div> -->
        
        <div class="reorder-modal-body">
            <!-- LEFT SIDE - Product Images -->
            <div class="reorder-product-images">
                <div class="reorder-main-image">
                    <img id="reorderMainProductImage" src="" alt="Product Image">
                    <button class="reorder-nav-btn prev" onclick="previousReorderImage()"></button>
                    <button class="reorder-nav-btn next" onclick="nextReorderImage()"></button>
                </div>
                <div class="reorder-thumbnail-images" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-top: 15px; padding: 0 10px;"></div>
            </div>

            <!-- RIGHT SIDE - Product Details -->
            <div class="reorder-product-details">
                <h2 class="reorder-product-title" id="reorderProductName">Product Name</h2>
                
                <div class="reorder-rating-section">
                    <div class="reorder-stars" id="reorderStars"></div>
                    <span class="reorder-rating-info" id="reorderRatingText">0 Sold</span>
                </div>

                <!-- Seller Section -->
                <div class="reorder-seller-info-section">
                    <div class="reorder-seller-avatar">
                        <img id="reorderSellerImage" src="" alt="Seller" class="reorder-seller-img" style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover;">
                        <div id="reorderSellerInitials" class="reorder-seller-initials" style="display: none; width: 50px; height: 50px; border-radius: 50%; background: #8B4513; color: white; display: flex; align-items: center; justify-content: center; font-weight: bold;">S</div>
                    </div>
                    <div class="reorder-seller-details">
                        <h4 class="reorder-seller-name" id="reorderSellerName">Loading seller...</h4>
                    </div>
                    <div class="reorder-seller-actions">
                        <button class="reorder-btn-message" onclick="messageReorderSeller()">
                            <i class="fas fa-comment"></i> Message
                        </button>
                    </div>
                </div>

                <div class="reorder-product-description">
                    <h3 class="reorder-description-title">Product Details</h3>
                    <p id="reorderProductDescription">Product description...</p>
                </div>

                <div class="reorder-price-section">
                    <span class="reorder-current-price" id="reorderCurrentPrice">₱ 0.00</span>
                    <span class="reorder-original-price" id="reorderOriginalPrice" style="display: none;">₱ 0.00</span>
                </div>
                
                <div class="reorder-material-tag">
                    <span>Material:</span>
                    <span id="reorderMaterial">Premium Leather</span>
                </div>
                  
                <div class="reorder-option-group">
                    <label class="reorder-option-label">COLOR</label>
                    <div class="reorder-color-options" id="reorderColorOptions"></div>
                </div>
                
                <div class="reorder-option-group">
                    <label class="reorder-option-label">SIZE (EU)</label>
                    <div class="reorder-size-options" id="reorderSizeOptions"></div>
                </div>
                
                <div class="reorder-option-group">
                    <label class="reorder-option-label">QUANTITY</label>
                    <div class="reorder-quantity-controls">
                        <button class="reorder-qty-btn minus" onclick="decreaseReorderQuantity()">-</button>
                        <input type="number" id="reorderQuantity" class="reorder-qty-input" value="1" min="1" max="99" oninput="validateReorderQuantity(this)">
                        <button class="reorder-qty-btn plus" onclick="increaseReorderQuantity()">+</button>
                    </div>
                    <div class="reorder-stock-info">
                        <span class="reorder-stock-label">Stock:</span>
                        <span id="reorderStockQuantity" class="reorder-stock-quantity">0</span>
                        <span class="reorder-stock-unit">pcs</span>
                    </div>
                </div>
                
                <div class="reorder-option-group">
                    <label class="reorder-option-label">CUSTOMIZATION <span style="color: #666; font-weight: normal;">(optional)</span></label>
                    
                    <div style="background: #fffbf0; border: 1px solid #ffd966; padding: 10px 12px; margin-bottom: 10px; border-radius: 6px; display: flex; gap: 10px; align-items: start;">
                        <span style="color: #ff9800; font-size: 16px; flex-shrink: 0;">💰</span>
                        <p style="margin: 0; font-size: 12px; color: #7d5c00; line-height: 1.4;">
                            <strong>Customization Notice:</strong> Additional fees may apply. The seller will contact you to confirm pricing and details before processing your order.
                        </p>
                    </div>
                    
                    <textarea class="reorder-customization-input" placeholder="Describe your customization request..."></textarea>
                </div>
                
                <div class="reorder-action-buttons">
                    <button class="reorder-btn reorder-btn-cart" onclick="addReorderToCart()">🛒 ADD TO CART</button>
                    <button class="reorder-btn reorder-btn-buy" onclick="buyReorderNow()">BUY NOW</button>
                </div>
            </div>
        </div>
    </div>
</div>

    <!-- Sa buynow nga pop up -->
    <div id="reorderCheckoutModal" class="reorder-checkout-modal-overlay" style="display: none;">
    <div class="reorder-checkout-modal-container">
        <span class="reorder-checkout-modal-close" onclick="closeReorderCheckoutModal()">&times;</span>
        <h2>Checkout</h2>
        <hr>
        
        <!-- Address Form -->
        <form id="reorderAddressForm" class="reorder-checkout-section">
            <h3>Delivery Address</h3>
            <div class="form-row">
                <input type="text" id="reorderFullName" placeholder="Full Name">
                <input type="tel" id="reorderPhoneNumber" placeholder="Phone Number">
            </div>
            <div class="form-row">
                <select name="region" id="reorderRegion" required>
                    <option value="">Select Region</option>
                </select>
                <select name="province" id="reorderProvince" required>
                    <option value="">Select Province</option>
                </select>
                <select name="city" id="reorderCity" required>
                    <option value="">Select City</option>
                </select>

                <select name="barangay" id="reorderBarangay" required>
                    <option value="">Select Barangay</option>
                </select>
                
            </div>
             <div> 
              <input type="text" name="street_address" id="reorderStreetAddress" placeholder="Street Name, Building, House No. (or Purok)" required>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn-submit">Save Address</button>
            </div>
        </form>
        <hr>
        
        <!-- Products Ordered -->
        <div class="reorder-checkout-section" id="reorderProductsOrdered">
            <h3>Products Ordered</h3>
            <div id="reorderOrderedItems"></div>
        </div>
        <hr>
        
        <!-- Payment & Delivery Method -->
        <div class="reorder-checkout-section">
            <h3>Payment & Delivery Method</h3>
            <div class="form-row" style="grid-template-columns: 1fr;">
                <div class="form-field">
                    <label for="reorderPaymentMethod">Select Payment and Delivery Option</label>
                    <select id="reorderPaymentMethod" name="payment_method" required onchange="toggleReorderAddressSection()">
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
        <div class="reorder-checkout-section">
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
        <div class="reorder-checkout-section">
            <h3>Order Summary</h3>
            <div class="summary-row"><span>Subtotal:</span><span id="reorderCheckoutSubtotal">₱0.00</span></div>
            <div id="reorderDiscountBreakdown" style="display: none;"></div>
            <div class="summary-row total"><span>Total:</span><span id="reorderCheckoutTotal">₱0.00</span></div>
            <button id="btnReorderPlaceOrder" class="btn-placeorder" onclick="placeReorderOrder()">Place Order</button>
        </div>
    </div> 
</div>

<div class="reorder-toast-container" id="reorderToastContainer"></div>
  
  <script src="./scripts/buyer-checkout.js"></script>

  <script>
    // Set buyer ID globally
    window.currentUserId = '<?= $current_buyer_id ?>';
    window.currentBuyerId = '<?= $current_buyer_id ?>';
    window.buyerId = '<?= $current_buyer_id ?>';
    
    // Store in sessionStorage as backup
    if (window.currentBuyerId && window.currentBuyerId !== '') {
        sessionStorage.setItem('buyer_id', window.currentBuyerId);
        console.log('✅ Current buyer ID set:', window.currentBuyerId);
    } else {
        console.error('❌ No buyer ID found in session!');
    }
</script>
  
  
</body>
</html>