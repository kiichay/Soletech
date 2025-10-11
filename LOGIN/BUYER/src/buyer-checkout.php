<?php 
session_start();

include './db-connect.php'; 
include './sidebar.php';

// session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php"); // redirect if not logged in
    exit;
}

$buyer_id = $_SESSION["user_id"];
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Buyer Checkout</title>
  <link href="./output.css" rel="stylesheet">
  <link href="./styles/buyer-checkout.css" rel="stylesheet">
  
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
          <div class="rating-stars" id="rating-stars">
            <span class="star" data-rating="1">★</span>
            <span class="star" data-rating="2">★</span>
            <span class="star" data-rating="3">★</span>
            <span class="star" data-rating="4">★</span>
            <span class="star" data-rating="5">★</span>
          </div>
          <textarea class="rating-textarea" id="rating-comment" placeholder="Write your thoughts about this product..."></textarea>
        </div>
      </div>
      <div class="modal-actions">
        <button class="btn btn-rate" onclick="submitRating()">Submit Rating</button>
      </div>
    </div>
  </div>

  <script src="./scripts/buyer-checkout.js"></script>
  
  
</body>
</html>