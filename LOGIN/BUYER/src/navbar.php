<?php
// navbar.php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

// === Database connection ===
$baseDir = __DIR__;
require_once $baseDir . '/db-connect.php';

// === Buyer Identification ===
$buyer_id = $_SESSION['user_id'];

// === Fetch buyer info ===
$sql = "SELECT buyer_id, buyer_username, buyer_firstname, buyer_lastname, buyer_contactnumber,
               buyer_address, buyer_profileimage, buyer_email
        FROM BUYER WHERE buyer_id = ? LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $buyer_id);
$stmt->execute();
$res = $stmt->get_result();
$buyer = $res->fetch_assoc();
$stmt->close();

// === Fetch unread notification count ===
$notifCountSql = "SELECT COUNT(*) as unread_count FROM buyer_notifications 
                  WHERE buyer_id = ? AND notif_status = 'unread'";
$notifStmt = $conn->prepare($notifCountSql);
$notifStmt->bind_param("i", $buyer_id);
$notifStmt->execute();
$notifResult = $notifStmt->get_result();
$notifData = $notifResult->fetch_assoc();
$unreadCount = $notifData['unread_count'] ?? 0;
$notifStmt->close();

// === Fetch pay later count ===
$payLaterCountSql = "SELECT COUNT(*) as paylater_count 
                     FROM coupon_usage cu
                     JOIN coupons c ON cu.coupon_id = c.coupon_id
                     WHERE cu.buyer_id = ? 
                     AND c.coupon_type = 'pay_later'
                     AND cu.status = 'unpaid'";
                     
$payLaterStmt = $conn->prepare($payLaterCountSql);
$payLaterStmt->bind_param("i", $buyer_id);
$payLaterStmt->execute();
$payLaterResult = $payLaterStmt->get_result();
$payLaterData = $payLaterResult->fetch_assoc();
$payLaterCount = $payLaterData['paylater_count'] ?? 0;
$payLaterStmt->close();

function e($s)
{
  return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// === Fallbacks ===
$imgPaths  = !empty($buyer['buyer_profileimage']) ? e($buyer['buyer_profileimage']) : './img/profile.png';
$handle   = !empty($buyer['buyer_username']) ? '@' . e($buyer['buyer_username']) : '@user';
$phone    = e($buyer['buyer_contactnumber'] ?? '');
$fullName = trim(($buyer['buyer_firstname'] ?? '') . ' ' . ($buyer['buyer_lastname'] ?? ''));
$email    = e($buyer['buyer_email'] ?? '');
$address  = e($buyer['buyer_address'] ?? '');

$imgPath = '/LOGIN/' . $imgPaths;

// === Compute relative URL paths ===
$stylePath  = './styles/navbar.css';
$scriptPath = './scripts/navbar.js';
?>

<!-- ============ NAVBAR HTML ============ -->
<link rel="stylesheet" href="<?php echo $stylePath; ?>">

<header class="navbar">
  <div class="left-section">
    <a href="./buyer-notification.php" class="notification-icon" title="Notifications">
      <img src="./img/bell.png" alt="Notifications" class="notification-icon">
      <?php if ($unreadCount > 0): ?>
        <span class="notification-badge" id="notificationBadge"><?php echo $unreadCount > 99 ? '99+' : $unreadCount; ?></span>
      <?php endif; ?>
    </a>

    <form action="<?php echo e($_SERVER['PHP_SELF']); ?>" method="GET" class="search-form" id="searchForm">
      <input
        type="text"
        id="searchInput"
        name="search"
        placeholder="Search"
        class="search-input" />
      <input type="hidden" name="from" value="search_page">
    </form>
  </div>

  <div class="right-section">
    <!-- Pay Later icon with badge -->
    <div class="paylater-icon-wrapper" style="position: relative; display: inline-block;" onclick="openPayLaterModal()">
      <?php if ($payLaterCount > 0): ?>
        <span class="paylater-badge" id="payLaterBadge"><?php echo $payLaterCount > 99 ? '99+' : $payLaterCount; ?></span>
      <?php endif; ?>
      <img src="./img/wallet.png" alt="Pay Later" class="paylater-icon cursor-pointer" id="payLaterIcon" style="cursor: pointer;" title="Pay Later Orders">
    </div>

    <!-- cart with badge -->
    <div class="cart-icon-wrapper" style="position: relative; display: inline-block;" onclick="openCartModal()">
      <span class="cart-badge" id="cartBadge" style="display: none;">0</span>
      <img src="./img/carrt.png" alt="Cart" class="cart-icon cursor-pointer" id="cartIcon" style="cursor: pointer;">
    </div>
    
    <img src="<?php echo $imgPath; ?>" alt="Profile" class="profile-icon" id="profileIcon">
  </div>
</header>

<!-- ============ Pay Later Modal ============ -->
<div id="payLaterModal" class="modal" aria-hidden="true" inert>
  <div class="modal-content paylater-card">
    <button class="close" id="closePayLaterModal" aria-label="Close">×</button>

    <div class="modal-header">
      <h2>My Pay Later Orders</h2>
    </div>

    <div class="modal-body paylater-body">
      <div id="payLaterLoading" class="loading-state">
        <i class="fas fa-spinner fa-spin"></i> Loading your orders...
      </div>
      
      <div id="payLaterContent" style="display: none;">
        <!-- Summary cards -->
        <div class="paylater-summary">
          <div class="summary-card pending">
            <div class="summary-icon">⏳</div>
            <div class="summary-info">
              <div class="summary-count" id="pendingCount">0</div>
              <div class="summary-label">Pending</div>
            </div>
          </div>
          <div class="summary-card overdue">
            <div class="summary-icon">⚠️</div>
            <div class="summary-info">
              <div class="summary-count" id="overdueCount">0</div>
              <div class="summary-label">Overdue</div>
            </div>
          </div>
          <div class="summary-card paid">
            <div class="summary-icon">✅</div>
            <div class="summary-info">
              <div class="summary-count" id="paidCount">0</div>
              <div class="summary-label">Paid</div>
            </div>
          </div>
        </div>

        <!-- Orders list -->
        <div id="payLaterOrders" class="paylater-orders-list">
          <!-- Orders will be populated here -->
        </div>

        <div id="noPayLaterOrders" class="no-orders" style="display: none;">
          <i class="fas fa-receipt"></i>
          <p>No pay later orders found</p>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ============ Account Settings Modal ============ -->
<div id="profileModal" class="modal" aria-hidden="true" inert>
  <div class="modal-content settings-card">
    <button class="close" id="closeProfileModal" aria-label="Close">×</button>

    <div class="modal-header">
      <h2>Account Settings</h2>
    </div>

    <div class="modal-body">
      <div class="profile-info">
        <div class="profile-image-container">
          <img id="profileImg" src="<?php echo $imgPath; ?>" alt="Profile photo" class="avatar">
          <button class="change-photo-btn" onclick="document.getElementById('profileImageInput').click()">
            <i class="fas fa-camera"></i>
          </button>
          <input type="file" id="profileImageInput" accept="image/*" style="display: none;" onchange="handleProfileImageChange(event)">
        </div>
        <div class="handle"><?php echo $handle; ?></div>
        <?php if ($phone): ?><div class="phone"><?php echo $phone; ?></div><?php endif; ?>
      </div>

      <div class="account-details">
        <p>
          <strong>Full Name:</strong>
          <span><?php echo $fullName ?: '—'; ?></span>
        </p>
        <p class="email-line">
          <strong>Email address:</strong>
          <span><?php echo $email ?: '—'; ?></span>
        </p>
        <p>
          <strong>Address:</strong>
          <span><?php echo $address ?: '—'; ?></span>
        </p>
        
        <div class="account-actions">
          <button class="btn btn-primary" id="editAccountBtn">
            <i class="fas fa-edit"></i> Edit Account
          </button>
          <button class="btn btn-danger deactivate-account-btn" id="deactivateAccountBtn">
            <i class="fas fa-user-slash"></i> Deactivate Account
          </button>
        </div>
      </div>
    </div>

    <div class="modal-footer" style="display: none;">
      <!-- Footer hidden - buttons moved to right side -->
    </div>
  </div>
</div>

<!-- ============ Edit Account Modal ============ -->
<div id="editAccountModal" class="modal" aria-hidden="true" inert>
  <div class="modal-content edit-card">
    <button class="close" id="closeEditModal" aria-label="Close">×</button>

    <div class="modal-header">
      <h2>Edit Profile</h2>
    </div>

    <form action="./Backend/update_account.php" method="POST" id="editAccountForm" enctype="multipart/form-data">
      <input type="hidden" name="buyer_id" value="<?php echo e($buyer['buyer_id']); ?>">
      <input type="hidden" name="current_avatar" value="<?php echo $imgPath; ?>">

      <div class="form-field">
        <label for="username">Username</label>
        <input id="username" name="username" type="text" required value="<?php echo e($buyer['buyer_username']); ?>">
        <small class="form-hint">Username must be unique</small>
      </div>

      <div class="form-row">
        <div class="form-field">
          <label for="firstname">First Name</label>
          <input id="firstname" name="firstname" type="text" required value="<?php echo e($buyer['buyer_firstname']); ?>">
        </div>
        <div class="form-field">
          <label for="lastname">Last Name</label>
          <input id="lastname" name="lastname" type="text" required value="<?php echo e($buyer['buyer_lastname']); ?>">
        </div>
      </div>

      <div class="form-field">
        <label for="contactnumber">Contact Number</label>
        <input id="contactnumber" name="contactnumber" type="text" required pattern="[0-9]{11}" maxlength="11" value="<?php echo $phone; ?>" placeholder="09XXXXXXXXX">
      </div>

      <div class="form-field">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" required value="<?php echo $email; ?>">
      </div>

      <div class="form-field">
        <label for="address">Address</label>
        <textarea id="address" name="address" required rows="3"><?php echo $address; ?></textarea>
      </div>

      <!-- Password Section -->
      <div class="form-section-divider">
        <h3 class="section-title">Change Password (Optional)</h3>
        <p class="section-description">Leave blank if you don't want to change your password</p>
      </div>

      <div class="form-field">
        <label for="currentPassword">Current Password</label>
        <div class="password-input-wrapper">
          <input id="currentPassword" name="currentPassword" type="password" placeholder="Enter current password">
          <button type="button" class="toggle-password" onclick="togglePasswordVisibility('currentPassword')">
            <i class="fas fa-eye"></i>
          </button>
        </div>
      </div>

      <div class="form-field">
        <label for="password">New Password</label>
        <div class="password-input-wrapper">
          <input id="password" name="password" type="password" placeholder="Enter new password (min. 8 characters)" minlength="8">
          <button type="button" class="toggle-password" onclick="togglePasswordVisibility('password')">
            <i class="fas fa-eye"></i>
          </button>
        </div>
        <small class="form-hint">Password must be at least 8 characters</small>
      </div>

      <div class="form-field">
        <label for="confirmPassword">Confirm New Password</label>
        <div class="password-input-wrapper">
          <input id="confirmPassword" name="confirmPassword" type="password" placeholder="Confirm new password">
          <button type="button" class="toggle-password" onclick="togglePasswordVisibility('confirmPassword')">
            <i class="fas fa-eye"></i>
          </button>
        </div>
      </div>

      <div class="form-actions">
        <button type="button" class="btn btn-secondary" id="backFromEditBtn">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<!-- ============ Alert Banner ============ -->
<div id="alertBanner" class="alert-banner" style="display: none;">
  <span id="alertMessage"></span>
</div>

<!-- ============ Deactivate Account Confirmation Modal ============ -->
<div id="deactivateAccountModal" class="modal" aria-hidden="true" inert>
  <div class="modal-content">
    <button class="close" id="closeDeactivateModal" aria-label="Close">×</button>
    
    <div class="modal-header">
      <h2>Deactivate Account</h2>
    </div>
    
    <form id="deactivateAccountForm" onsubmit="confirmDeactivateAccount(event)">
      <div class="modal-body">
        <p class="warning-text">
          <i class="fas fa-exclamation-triangle"></i> 
          <span>Are you sure you want to deactivate your account?</span>
        </p>
        
        <div class="form-field">
          <label for="deactivatePassword">ENTER YOUR PASSWORD TO CONFIRM:</label>
          <div class="password-input-wrapper">
            <input 
              type="password" 
              id="deactivatePassword" 
              placeholder="Enter your password" 
              required
              autocomplete="current-password"
            >
            <button type="button" class="toggle-password" onclick="togglePasswordVisibility('deactivatePassword')">
              <i class="fas fa-eye"></i>
            </button>
          </div>
        </div>
        
        <div class="form-actions">
          <button type="button" class="btn btn-secondary" id="cancelDeactivateBtn">Cancel</button>
          <button type="submit" class="btn btn-danger">
            <i class="fas fa-user-slash"></i> Deactivate Account
          </button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- PAY LATER PAYMENT MODAL -->
<style>
    .paylater-payment-modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: rgba(0, 0, 0, 0.7);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 2000;
        animation: fadeIn 0.3s ease-in;
    }

    .paylater-payment-modal-container {
        background: white;
        border-radius: 12px;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
        max-width: 500px;
        width: 90%;
        padding: 30px;
        position: relative;
        animation: slideUp 0.3s ease-out;
    }

    .paylater-payment-modal-close {
        position: absolute;
        top: 15px;
        right: 15px;
        font-size: 28px;
        font-weight: bold;
        color: #999;
        cursor: pointer;
        border: none;
        background: none;
        transition: color 0.2s;
    }

    .paylater-payment-modal-close:hover {
        color: #333;
    }

    .paylater-payment-modal-header {
        text-align: center;
        margin-bottom: 20px;
    }

    .paylater-payment-modal-header h2 {
        margin: 0;
        font-size: 24px;
        color: #333;
        margin-bottom: 5px;
    }

    .paylater-payment-icon {
        width: 80px;
        height: 50px;
        margin: 15px auto;
        background: linear-gradient(135deg, #10b981, #059669);
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        color: white;
        font-size: 18px;
    }

    .paylater-payment-details {
        background: #f8f9fa;
        border-radius: 8px;
        padding: 20px;
        margin: 20px 0;
        border-left: 4px solid #10b981;
    }

    .paylater-payment-details-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 12px;
        font-size: 14px;
    }

    .paylater-payment-details-row:last-child {
        margin-bottom: 0;
        padding-top: 12px;
        border-top: 1px solid #ddd;
        font-weight: bold;
        font-size: 16px;
    }

    .paylater-payment-details-label {
        color: #666;
    }

    .paylater-payment-details-value {
        color: #333;
        font-weight: 500;
    }

    .paylater-seller-info {
        background: #fef3c7;
        border-left: 4px solid #fbbf24;
        padding: 12px;
        border-radius: 4px;
        margin: 15px 0;
        font-size: 13px;
    }

    .paylater-seller-info strong {
        color: #92400e;
    }

    .paylater-payment-buttons {
        display: flex;
        gap: 10px;
        margin-top: 25px;
    }

    .btn-paylater-payment {
        flex: 1;
        padding: 12px 20px;
        border: none;
        border-radius: 6px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .btn-paylater-proceed {
        background: linear-gradient(135deg, #10b981, #059669);
        color: white;
    }

    .btn-paylater-proceed:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(16, 185, 129, 0.4);
    }

    .btn-paylater-proceed:disabled {
        background: #ccc;
        cursor: not-allowed;
        transform: none;
    }

    .btn-paylater-cancel {
        background: #f0f0f0;
        color: #333;
        border: 1px solid #ddd;
    }

    .btn-paylater-cancel:hover {
        background: #e8e8e8;
    }

    .paylater-payment-info {
        background: #dbeafe;
        border-left: 4px solid #3b82f6;
        padding: 12px;
        border-radius: 4px;
        font-size: 13px;
        color: #1e40af;
        margin-top: 15px;
    }
</style>

<div id="payLaterPaymentModal" class="paylater-payment-modal-overlay" style="display: none;">
    <div class="paylater-payment-modal-container">
        <button class="paylater-payment-modal-close" id="closePayLaterPaymentModal">&times;</button>

        <div class="paylater-payment-modal-header">
            <h2>Pay Later Order</h2>
            <div class="paylater-payment-icon">GCASH</div>
        </div>

        <div class="paylater-seller-info">
            <strong>🏪 Seller:</strong> <span id="payLaterSellerName">-</span>
        </div>

        <div class="paylater-payment-details">
            <div class="paylater-payment-details-row">
                <span class="paylater-payment-details-label">Order ID:</span>
                <span class="paylater-payment-details-value" id="payLaterPaymentOrderId">-</span>
            </div>
            <div class="paylater-payment-details-row">
                <span class="paylater-payment-details-label">Amount Due:</span>
                <span class="paylater-payment-details-value" id="payLaterPaymentAmount">₱0.00</span>
            </div>
            <div class="paylater-payment-details-row">
                <span class="paylater-payment-details-label">Due Date:</span>
                <span class="paylater-payment-details-value" id="payLaterDueDate">-</span>
            </div>
            <div class="paylater-payment-details-row">
                <span class="paylater-payment-details-label">Payment Method:</span>
                <span class="paylater-payment-details-value">GCash</span>
            </div>
            <div class="paylater-payment-details-row">
                <span class="paylater-payment-details-label">Total Amount:</span>
                <span class="paylater-payment-details-value" id="payLaterPaymentTotal">₱0.00</span>
            </div>
        </div>

        <div id="payLaterPaymentStatusMessage"></div>

        <div class="paylater-payment-info">
            <strong>📱 Instructions:</strong> You will be redirected to GCash to complete your payment securely.
        </div>

        <div class="paylater-payment-buttons">
            <button class="btn-paylater-payment btn-paylater-cancel" onclick="closePayLaterPaymentModal()">Cancel</button>
            <button class="btn-paylater-payment btn-paylater-proceed" id="btnProceedPayLaterPayment" data-checkout-id="">
                Proceed to Payment
            </button>
        </div>
    </div>
</div>

<script>
// ============================================
// PAY LATER PAYMENT HANDLER - FIXED VERSION
// ============================================

// Pay Later Payment Modal Functions
function openPayLaterPaymentModal(checkoutId, orderData) {
  document.getElementById("payLaterPaymentOrderId").textContent = checkoutId || "-"
  document.getElementById("payLaterPaymentAmount").textContent = `₱${parseFloat(orderData.total_due || 0).toFixed(2)}`
  document.getElementById("payLaterPaymentTotal").textContent = `₱${parseFloat(orderData.total_due || 0).toFixed(2)}`
  document.getElementById("payLaterSellerName").textContent = orderData.seller_name || "Unknown Seller"
  document.getElementById("payLaterDueDate").textContent = formatDate(orderData.due_date)

  // Store checkout ID for payment processing
  document.getElementById("btnProceedPayLaterPayment").dataset.checkoutId = checkoutId

  // Reset status message
  document.getElementById("payLaterPaymentStatusMessage").innerHTML = ""
  document.getElementById("btnProceedPayLaterPayment").disabled = false
  document.getElementById("btnProceedPayLaterPayment").textContent = "Proceed to Payment"

  // Close the pay later modal first
  closePayLaterModal()

  // Show payment modal
  document.getElementById("payLaterPaymentModal").style.display = "flex"
}

function closePayLaterPaymentModal() {
  document.getElementById("payLaterPaymentModal").style.display = "none"
}

// Initialize payment for pay later order - FIXED
async function initiatePayment(checkoutId) {
  try {
    // Show loading state
    const loading = document.getElementById('payLaterLoading');
    if (loading) {
      loading.style.display = 'block';
    }

    // Fetch the order details
    const response = await fetch('./Backend/get_my_paylater_orders.php')
    const data = await response.json()

    // Hide loading
    if (loading) {
      loading.style.display = 'none';
    }

    if (data.success) {
      const order = data.orders.find(o => o.checkout_id === checkoutId)
      
      if (order) {
        // Check if order is already paid
        if (order.status === 'paid') {
          showToast('This order has already been paid', 'info')
          return
        }

        // Open payment modal with order data
        openPayLaterPaymentModal(checkoutId, order)
      } else {
        showToast('Order not found', 'error')
      }
    } else {
      showToast(data.message || 'Failed to load order details', 'error')
    }
  } catch (error) {
    console.error('Error fetching order:', error)
    showToast('Failed to load order details', 'error')
  }
}

// Process Pay Later Payment via Xendit
async function proceedToPayLaterPayment() {
  const button = document.getElementById("btnProceedPayLaterPayment")
  const checkoutId = button.dataset.checkoutId

  if (!checkoutId) {
    showToast("Payment data missing", "error")
    return
  }

  button.disabled = true
  button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...'

  try {
    // Create Xendit invoice for pay later order
    const response = await fetch("./Backend/process_paylater_payment.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        action: "create_paylater_invoice",
        checkout_id: parseInt(checkoutId)
      })
    })

    const invoiceData = await response.json()

    if (!invoiceData.success) {
      throw new Error(invoiceData.message || "Failed to create invoice")
    }

    console.log("[Pay Later] Xendit Invoice Created:", invoiceData)

    // Show success message
    const statusDiv = document.getElementById("payLaterPaymentStatusMessage")
    statusDiv.innerHTML = `
      <div class="payment-status success" style="padding: 12px; background: #d1fae5; border-radius: 6px; color: #065f46; margin: 15px 0;">
        <i class="fas fa-check-circle"></i> Invoice created successfully! Redirecting to payment...
      </div>
    `

    // Store invoice details for verification
    sessionStorage.setItem("paylater_invoice_id", invoiceData.invoice_id)
    sessionStorage.setItem("paylater_checkout_id", checkoutId)

    // Redirect to Xendit payment page
    setTimeout(() => {
      window.location.href = invoiceData.invoice_url
    }, 1500)

  } catch (error) {
    console.error("[Pay Later] Payment Error:", error)

    const statusDiv = document.getElementById("payLaterPaymentStatusMessage")
    statusDiv.innerHTML = `
      <div class="payment-status error" style="padding: 12px; background: #fee2e2; border-radius: 6px; color: #991b1b; margin: 15px 0;">
        <i class="fas fa-exclamation-circle"></i> Payment Error: ${error.message}
      </div>
    `

    button.disabled = false
    button.textContent = "Proceed to Payment"
    showToast(error.message, 'error')
  }
}

// Verify payment status after returning from Xendit
async function verifyPayLaterPayment() {
  const checkoutId = sessionStorage.getItem("paylater_checkout_id")

  if (!checkoutId) return

  console.log("[Pay Later] Verifying payment for checkout ID:", checkoutId)

  try {
    const response = await fetch("./Backend/process_paylater_payment.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        action: "verify_payment",
        checkout_id: parseInt(checkoutId)
      })
    })

    const data = await response.json()

    if (data.success && data.is_paid) {
      showToast("Payment successful! Your order has been paid.", "success")
      
      // Clear session storage
      sessionStorage.removeItem("paylater_invoice_id")
      sessionStorage.removeItem("paylater_checkout_id")

      // Reload pay later modal to reflect changes
      setTimeout(() => {
        if (typeof loadPayLaterOrders === 'function') {
          loadPayLaterOrders()
        }
      }, 2000)
    } else if (data.success) {
      console.log("[Pay Later] Payment status:", data.status)
    }

  } catch (error) {
    console.error("[Pay Later] Error verifying payment:", error)
  }
}

// Helper function to format dates
function formatDate(dateString) {
  if (!dateString) return 'N/A'
  const date = new Date(dateString)
  return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' })
}

// Helper function to show toast messages
function showToast(message, type = 'info') {
  // Check if toast container exists, if not create it
  let container = document.getElementById('toastContainer')
  if (!container) {
    container = document.createElement('div')
    container.id = 'toastContainer'
    container.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 9999;'
    document.body.appendChild(container)
  }

  const toast = document.createElement('div')
  toast.className = `toast toast-${type}`
  toast.style.cssText = `
    padding: 12px 20px;
    margin-bottom: 10px;
    border-radius: 6px;
    color: white;
    font-weight: 500;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    opacity: 0;
    transform: translateX(100%);
    transition: all 0.3s ease;
  `
  
  // Set background color based on type
  const colors = {
    success: '#10b981',
    error: '#ef4444',
    warning: '#f59e0b',
    info: '#3b82f6'
  }
  toast.style.backgroundColor = colors[type] || colors.info
  
  toast.textContent = message
  container.appendChild(toast)
  
  // Trigger animation
  setTimeout(() => {
    toast.style.opacity = '1'
    toast.style.transform = 'translateX(0)'
  }, 100)
  
  // Remove toast after delay
  setTimeout(() => {
    toast.style.opacity = '0'
    toast.style.transform = 'translateX(100%)'
    setTimeout(() => toast.remove(), 300)
  }, 3000)
}

// Event listeners
document.addEventListener("DOMContentLoaded", () => {
  // Attach event listeners to buttons
  const closeButton = document.getElementById("closePayLaterPaymentModal")
  if (closeButton) {
    closeButton.addEventListener("click", closePayLaterPaymentModal)
  }

  const proceedButton = document.getElementById("btnProceedPayLaterPayment")
  if (proceedButton) {
    proceedButton.addEventListener("click", proceedToPayLaterPayment)
  }

  // Close modal when clicking outside
  const modal = document.getElementById("payLaterPaymentModal")
  if (modal) {
    modal.addEventListener("click", function(e) {
      if (e.target === this) {
        closePayLaterPaymentModal()
      }
    })
  }

  // Verify payment if returning from Xendit
  verifyPayLaterPayment()
})

// Pay Later Modal Functions
function openPayLaterModal() {
  const modal = document.getElementById('payLaterModal');
  modal.style.display = 'flex';
  modal.removeAttribute('inert');
  modal.setAttribute('aria-hidden', 'false');
  loadPayLaterOrders();
}

function closePayLaterModal() {
  const modal = document.getElementById('payLaterModal');
  modal.style.display = 'none';
  modal.setAttribute('inert', '');
  modal.setAttribute('aria-hidden', 'true');
}

document.getElementById('closePayLaterModal')?.addEventListener('click', closePayLaterModal);

// Close modal when clicking outside
document.getElementById('payLaterModal')?.addEventListener('click', function(e) {
  if (e.target === this) {
    closePayLaterModal();
  }
});

// Load Pay Later Orders
async function loadPayLaterOrders() {
  const loading = document.getElementById('payLaterLoading');
  const content = document.getElementById('payLaterContent');
  const ordersList = document.getElementById('payLaterOrders');
  const noOrders = document.getElementById('noPayLaterOrders');

  loading.style.display = 'block';
  content.style.display = 'none';

  try {
    const response = await fetch('./Backend/get_my_paylater_orders.php');
    const data = await response.json();

    loading.style.display = 'none';
    content.style.display = 'block';

    if (data.success && data.orders.length > 0) {
      // Update summary counts
      document.getElementById('pendingCount').textContent = data.pending_count || 0;
      document.getElementById('overdueCount').textContent = data.overdue_count || 0;
      document.getElementById('paidCount').textContent = data.paid_count || 0;

      // Render orders
      ordersList.innerHTML = data.orders.map(order => `
        <div class="paylater-order-card status-${order.status || 'unknown'}">
          <div class="order-header">
            <div class="seller-info">
              <h3>${escapeHtml(order.seller_name || 'Unknown Seller')}</h3>
              ${order.shop_name ? `<p class="shop-name">${escapeHtml(order.shop_name)}</p>` : ''}
            </div>
            <span class="status-badge ${order.status_color || 'secondary'}">${order.status || 'Unknown'}</span>
          </div>
          
          <div class="order-details">
            <div class="detail-row">
              <span class="label">Order ID:</span>
              <span class="value">#${order.checkout_id || 'N/A'}</span>
            </div>
            <div class="detail-row">
              <span class="label">Order Date:</span>
              <span class="value">${formatDate(order.order_date)}</span>
            </div>
            <div class="detail-row">
              <span class="label">Amount Due:</span>
              <span class="value amount">₱${parseFloat(order.total_due || 0).toFixed(2)}</span>
            </div>
            <div class="detail-row">
              <span class="label">Due Date:</span>
              <span class="value ${order.is_overdue ? 'overdue-text' : ''}">${formatDate(order.due_date)}</span>
            </div>
            ${order.is_overdue && order.days_overdue ? `
              <div class="detail-row overdue-warning">
                <span class="label">⚠️ Overdue by:</span>
                <span class="value">${order.days_overdue} day(s)</span>
              </div>
            ` : order.days_until_due !== undefined ? `
              <div class="detail-row">
                <span class="label">Days until due:</span>
                <span class="value">${order.days_until_due} day(s)</span>
              </div>
            ` : ''}
          </div>

          <div class="order-footer">
            <div class="seller-contact">
              <small>📧 ${escapeHtml(order.seller_email || '')}</small>
              ${order.seller_contactnumber ? `<small>📞 ${escapeHtml(order.seller_contactnumber)}</small>` : ''}
            </div>
            ${order.status !== 'paid' ? `
              <button class="btn-pay" onclick="initiatePayment(${order.checkout_id})">
                <i class="fas fa-credit-card"></i> Pay Now
              </button>
            ` : `
              <span class="paid-label" style="color: #10b981; font-weight: 600;">
                <i class="fas fa-check-circle"></i> Paid
              </span>
            `}
          </div>
        </div>
      `).join('');

      noOrders.style.display = 'none';
    } else {
      ordersList.innerHTML = '';
      noOrders.style.display = 'flex';
      
      // Reset counts
      document.getElementById('pendingCount').textContent = '0';
      document.getElementById('overdueCount').textContent = '0';
      document.getElementById('paidCount').textContent = '0';
    }
  } catch (error) {
    console.error('Error loading pay later orders:', error);
    loading.style.display = 'none';
    content.style.display = 'block';
    ordersList.innerHTML = '<div class="error-message" style="padding: 20px; text-align: center; color: #ef4444;">Failed to load orders. Please try again.</div>';
  }
}

function escapeHtml(text) {
  const div = document.createElement('div');
  div.textContent = text;
  return div.innerHTML;
}
</script>

<script src="<?php echo $scriptPath; ?>"></script>
