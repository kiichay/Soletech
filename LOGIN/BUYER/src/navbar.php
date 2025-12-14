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


// ==============================================
// FETCH PENDING PAYMENTS FOR BUYER - FIXED
// ==============================================
function getPendingPayments($pdo, $buyer_id)
{
  try {
    $stmt = $pdo->prepare("
SELECT 
    c.checkout_id,
    c.total,
    c.created_at,
    c.payment_method,
    pt.xendit_invoice_id,
    pt.invoice_url,
    pt.expiry_date,
    pt.status AS payment_status,
    CASE 
        WHEN pt.expiry_date < NOW() THEN 'EXPIRED'
        WHEN pt.status IS NULL THEN 'PENDING'
        ELSE pt.status
    END AS actual_status,
    GROUP_CONCAT(DISTINCT COALESCE(i.shoe_name, ci.product_name) SEPARATOR ', ') AS product_names
FROM checkout c
LEFT JOIN payment_transactions pt ON pt.order_id = c.checkout_id
LEFT JOIN checkout_items ci ON c.checkout_id = ci.checkout_id
LEFT JOIN items i ON ci.product_id = i.shoe_id
WHERE 
    c.buyer_id = ? 
    AND c.payment_method LIKE '%gcash%'
    AND (pt.status = 'PENDING' OR pt.status IS NULL)
    AND c.status != 'Cancelled' 
GROUP BY 
    c.checkout_id,
    pt.xendit_invoice_id,
    pt.invoice_url,
    pt.expiry_date,
    pt.status
ORDER BY 
    c.created_at DESC
    ");
    $stmt->execute([$buyer_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  } catch (Exception $e) {
    error_log("Error fetching pending payments: " . $e->getMessage());
    return [];
  }
}

// Get pending payments
$pendingPayments = getPendingPayments($pdo, $buyer_id);
// Count pending payments for badge
$pendingPaymentsCount = count($pendingPayments);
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
    <?php if ($pendingPaymentsCount > 0): ?>
      <div class="pending-payments-icon-wrapper" onclick="openPendingPaymentsModal()">
        <span class="pending-payments-badge"><?php echo $pendingPaymentsCount > 99 ? '99+' : $pendingPaymentsCount; ?></span>
        <img src="./img/receipt.png" alt="Pending Payments" class="pending-payments-icon" style="width: 24px; height: 24px; cursor: pointer;" title="Pending Payments">
      </div>
    <?php endif; ?>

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
<div id="pendingPaymentsModal" class="modal" aria-hidden="true" inert>
  <div class="modal-content pending-payments-card">
    <button class="close" id="closePendingPaymentsModal" aria-label="Close">×</button>

    <div class="modal-headers">
      <h2>Pending Payments</h2>
      <p class="modal-subtitles">Complete your payments to process your orders</p>
    </div>

    <div class="modal-bodyss pending-payments-body">
      <?php if (!empty($pendingPayments)): ?>
        <div class="payments-summarys">
          <div class="summary-alerts">
            <i class="fas fa-exclamation-triangle"></i>
            <span>You have <?php echo $pendingPaymentsCount; ?> pending payment(s)</span>
          </div>
        </div>

        <div class="pending-payments-lists">
          <?php foreach ($pendingPayments as $payment): ?>
            <?php
            $paymentStatus = ($payment['xendit_invoice_id'] === null);
            $isExpired = ($payment['actual_status'] === 'EXPIRED');
            $cardClass = $isExpired ? 'payment-card expired' : 'payment-card';
            ?>
            <div class="<?php echo $cardClass; ?>">
              <div class="payment-card-headers">
                <div class="order-ids">
                  <i class="fas fa-shopping-bag"></i>
                  <span>Order #<?php echo htmlspecialchars($payment['checkout_id']); ?></span>
                </div>
                <span class="payment-statuss <?php echo $isExpired ? 'expired' : 'pending'; ?>">
                  <?php echo $isExpired ? 'Expired' : 'Pending'; ?>
                </span>
              </div>

              <div class="payment-card-bodys">
                <div class="product-infos">
                  <i class="fas fa-box"></i>
                  <span><?php echo htmlspecialchars($payment['product_names']); ?></span>
                </div>

                <div class="payment-details-grids">
                  <div class="detail-items">
                    <span class="detail-labels">Amount:</span>
                    <span class="detail-values">₱<?php echo number_format($payment['total'], 2); ?></span>
                  </div>

                  <?php if ($payment['expiry_date']): ?>
                    <div class="detail-items">
                      <span class="detail-labels"><?php echo $isExpired ? 'Expired:' : 'Expires:'; ?></span>
                      <span class="detail-values <?php echo $isExpired ? 'expired-date' : ''; ?>">
                        <?php echo date('M d, Y h:i A', strtotime($payment['expiry_date'])); ?>
                      </span>
                    </div>
                  <?php endif; ?>
                </div>
              </div>

              <div class="payment-card-actions">
                <?php if ($paymentStatus): ?>
                  <!-- NO INVOICE YET - Create New Invoice -->
                  <button class="btn-action btn-create-invoice" onclick="createNewInvoice(<?php echo $payment['checkout_id']; ?>)">
                    <i class="fas fa-file-invoice"></i>
                    Create Payment Link
                  </button>
                <?php elseif ($isExpired): ?>
                  <!-- INVOICE EXPIRED - Create New Invoice -->
                  <button class="btn-action btn-create-invoice" onclick="createNewInvoice(<?php echo $payment['checkout_id']; ?>)">
                    <i class="fas fa-redo"></i>
                    Renew Payment Link
                  </button>
                <?php else: ?>
                  <!-- INVOICE EXISTS AND NOT EXPIRED - Continue Payment -->
                  <!-- ✅ FIX: Pass BOTH invoice_url AND checkout_id -->
                  <button class="btn-action btn-continue-payment" onclick="continuePayment('<?php echo htmlspecialchars($payment['invoice_url']); ?>', <?php echo $payment['checkout_id']; ?>)">
                    <i class="fas fa-credit-card"></i>
                    Pay Now
                  </button>

                  <!-- Add manual verify button -->
                  <button class="btn-action btn-verify" onclick="verifyPaymentStatus(<?php echo $payment['checkout_id']; ?>)">
                    <i class="fas fa-sync"></i>
                    Refresh Status
                  </button>
                <?php endif; ?>

                <button class="btn-action btn-cancel" onclick="cancelPendingOrder(<?php echo $payment['checkout_id']; ?>)">
                  <i class="fas fa-times"></i>
                  Cancel Order
                </button>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="no-pending-payments">
          <i class="fas fa-check-circle"></i>
          <p>No pending payments</p>
          <small>All your orders are up to date</small>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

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
          <button class="btn btn-info" onclick="window.location.href='./buyer_logs.php'" style="background-color: #2196F3; border: none; cursor: pointer;">
            <i class="fas fa-history"></i> View Activity Logs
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
        <small class="form-hint">Password must be at least 8 characters and one special character</small>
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
              autocomplete="current-password">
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


<script>
  // ==============================================
  // CONTINUE EXISTING PAYMENT (UPDATED)
  // ==============================================
  function continuePayment(invoiceUrl, orderId) {
    if (!invoiceUrl) {
      showToast('Payment link not available', 'error');
      return;
    }

    // Close pending payments modal first
    if (typeof closePendingPaymentsModal === 'function') {
      closePendingPaymentsModal();
    }

    // Open payment window
    const paymentWindow = window.open(
      invoiceUrl,
      'XenditPayment',
      'width=600,height=800,scrollbars=yes,resizable=yes'
    );

    if (!paymentWindow) {
      showToast('Please allow popups to complete payment. Redirecting...', 'warning');
      setTimeout(() => {
        window.location.href = invoiceUrl;
      }, 2000);
      return;
    }

    // Monitor payment window
    showToast('Payment window opened. Complete your payment to continue.', 'info');

    const checkInterval = setInterval(async () => {
      if (paymentWindow.closed) {
        clearInterval(checkInterval);
        showToast('Checking payment status...', 'info');

        // Verify payment status with backend
        try {
          const response = await fetch(`./Backend/verify-payment-status.php?order_id=${orderId}`);
          const data = await response.json();

          if (data.success) {
            if (data.status === 'PAID') {
              showToast('✅ Payment successful! Your order is confirmed.', 'success');

              // Reload page after success
              setTimeout(() => {
                window.location.reload();
              }, 1500);
            } else if (data.status === 'PENDING') {
              showToast('⏳ Payment is still pending. Please check back later.', 'warning');

              // Still reload to show updated status
              setTimeout(() => {
                window.location.reload();
              }, 2000);
            } else if (data.status === 'EXPIRED') {
              showToast('❌ Payment expired. Please create a new payment.', 'error');

              setTimeout(() => {
                window.location.reload();
              }, 2000);
            } else {
              showToast('Payment status: ' + data.status, 'info');

              setTimeout(() => {
                window.location.reload();
              }, 2000);
            }
          } else {
            throw new Error(data.message || 'Failed to verify payment');
          }
        } catch (error) {
          console.error('Error verifying payment:', error);
          showToast('Unable to verify payment. Reloading...', 'warning');

          // Reload anyway to show current status
          setTimeout(() => {
            window.location.reload();
          }, 2000);
        }
      }
    }, 1000);
  }

  // ==============================================
  // CREATE NEW INVOICE FOR EXPIRED PAYMENT (UPDATED)
  // ==============================================
  async function createNewInvoice(checkoutId) {
    if (!confirm('This will create a new payment invoice for this order. Continue?')) {
      return;
    }

    try {
      showToast('Creating new payment invoice...', 'info');

      // Call backend to create new invoice
      const response = await fetch('./Backend/create-new-invoice.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({
          checkout_id: checkoutId
        })
      });

      const data = await response.json();

      if (!data.success) {
        throw new Error(data.message || 'Failed to create invoice');
      }

      showToast('✅ Invoice created! Opening payment page...', 'success');

      // Close modal and open new invoice
      if (typeof closePendingPaymentsModal === 'function') {
        closePendingPaymentsModal();
      }

      setTimeout(() => {
        // Pass both invoice_url and checkout_id
        continuePayment(data.invoice_url, data.checkout_id);
      }, 1000);

    } catch (error) {
      console.error('Error creating invoice:', error);
      showToast('Error: ' + error.message, 'error');
    }
  }

  // ==============================================
  // VERIFY PAYMENT STATUS (NEW HELPER FUNCTION)
  // ==============================================
  async function verifyPaymentStatus(orderId) {
    try {
      showToast('Verifying payment status...', 'info');

      const response = await fetch(`./Backend/verify-payment-status.php?order_id=${orderId}`);
      const data = await response.json();

      if (!data.success) {
        throw new Error(data.message || 'Failed to verify payment');
      }

      console.log('Payment Status:', data);

      // Handle different payment statuses
      switch (data.status) {
        case 'PAID':
          showToast('✅ Payment confirmed! Your order is being processed.', 'success');
          break;

        case 'PENDING':
          showToast('⏳ Payment is still pending. Please complete the payment.', 'warning');
          break;

        case 'EXPIRED':
          showToast('❌ Payment expired. Please create a new payment.', 'error');
          break;

        case 'FAILED':
          showToast('❌ Payment failed. Please try again.', 'error');
          break;

        default:
          showToast('Payment status: ' + data.status, 'info');
      }

      // Reload to show updated status
      setTimeout(() => {
        window.location.reload();
      }, 2000);

      return data;
    } catch (error) {
      console.error('Error verifying payment:', error);
      showToast('Error verifying payment: ' + error.message, 'error');
      return null;
    }
  }

  // ==============================================
  // CANCEL PENDING ORDER
  // ==============================================
  async function cancelPendingOrder(checkoutId) {
    if (!confirm('Are you sure you want to cancel this order? This action cannot be undone.')) {
      return;
    }

    try {
      showToast('Cancelling order...', 'info');

      const response = await fetch('./Backend/cancel-pending-order.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({
          checkout_id: checkoutId
        })
      });

      const data = await response.json();

      if (!data.success) {
        throw new Error(data.message || 'Failed to cancel order');
      }

      showToast('✅ Order cancelled successfully', 'success');

      // Close modal and reload
      if (typeof closePendingPaymentsModal === 'function') {
        closePendingPaymentsModal();
      }

      setTimeout(() => {
        window.location.reload();
      }, 1500);

    } catch (error) {
      console.error('Error cancelling order:', error);
      showToast('Error: ' + error.message, 'error');
    }
  }

  // ==============================================
  // PENDING PAYMENTS MODAL FUNCTIONS
  // ==============================================
  function openPendingPaymentsModal() {
    const modal = document.getElementById('pendingPaymentsModal');
    if (modal) {
      modal.style.display = 'flex';
      modal.removeAttribute('inert');
      modal.setAttribute('aria-hidden', 'false');
      document.body.style.overflow = 'hidden';
    }
  }

  function closePendingPaymentsModal() {
    const modal = document.getElementById('pendingPaymentsModal');
    if (modal) {
      modal.style.display = 'none';
      modal.setAttribute('inert', '');
      modal.setAttribute('aria-hidden', 'true');
      document.body.style.overflow = '';
    }
  }

  // ==============================================
  // EVENT LISTENERS
  // ==============================================
  document.addEventListener('DOMContentLoaded', function() {
    // Close button event
    const closeBtn = document.getElementById('closePendingPaymentsModal');
    if (closeBtn) {
      closeBtn.addEventListener('click', closePendingPaymentsModal);
    }

    // Close when clicking outside modal
    const modal = document.getElementById('pendingPaymentsModal');
    if (modal) {
      modal.addEventListener('click', function(e) {
        if (e.target === this) {
          closePendingPaymentsModal();
        }
      });
    }

    // Escape key to close modal
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        closePendingPaymentsModal();
      }
    });
  });

  // Export functions globally
  window.continuePayment = continuePayment;
  window.createNewInvoice = createNewInvoice;
  window.verifyPaymentStatus = verifyPaymentStatus;
  window.cancelPendingOrder = cancelPendingOrder;
  window.openPendingPaymentsModal = openPendingPaymentsModal;
  window.closePendingPaymentsModal = closePendingPaymentsModal;
</script>
<!-- PAY LATER PAYMENT MODAL -->
<style>
  /* =========================
   PENDING PAYMENTS ICON & BADGE
   ========================= */
  .pending-payments-icon-wrapper {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    flex-shrink: 0;
  }

  .pending-payments-icon {
    width: 30px;
    height: 30px;
    cursor: pointer;
    display: block;
    transition: transform 0.2s ease;
  }

  .pending-payments-icon:hover {
    transform: scale(1.05);
  }

  .pending-payments-badge {
    position: absolute;
    top: -5px;
    right: -5px;
    background: linear-gradient(135deg, #ef4444, #dc2626);
    color: white;
    font-size: 11px;
    font-weight: 700;
    padding: 2px 6px;
    border-radius: 10px;
    min-width: 18px;
    text-align: center;
    box-shadow: 0 2px 8px rgba(239, 68, 68, 0.4);
    z-index: 10;
    animation: pendingPulse 2s infinite;
  }

  @keyframes pendingPulse {

    0%,
    100% {
      transform: scale(1);
    }

    50% {
      transform: scale(1.1);
    }
  }

  /* =========================
   PENDING PAYMENTS MODAL
   ========================= */
  .pending-payments-card {
    max-width: 1100px !important;
    max-height: 90vh;
    background: #F5E6D3 !important;
  }

  .pending-payments-card .modal-headers {
    background: #F5E6D3;
    border-bottom: none;
    padding: 30px 30px 10px 30px;
  }

  .pending-payments-card .modal-headers h2 {
    font-size: 28px;
    font-weight: 700;
    color: #3D2817;
    text-align: center;
    margin: 0 0 5px 0;
  }

  .modal-subtitles {
    color: #6B5847;
    font-size: 14px;
    text-align: center;
    margin: 0;
  }

  /* Modal Body Container */
  .modal-bodyss {
    padding: 0 !important;
    background: #F5E6D3 !important;
    display: flex;
    flex-direction: column;
  }

  .pending-payments-body {
    max-height: calc(90vh - 150px);
    overflow-y: auto;
    padding: 0 !important;
    background: #F5E6D3 !important;
  }

  .pending-payments-body::-webkit-scrollbar {
    width: 8px;
  }

  .pending-payments-body::-webkit-scrollbar-track {
    background: #E8D4BF;
    border-radius: 4px;
  }

  .pending-payments-body::-webkit-scrollbar-thumb {
    background: #C9A86A;
    border-radius: 4px;
  }

  .pending-payments-body::-webkit-scrollbar-thumb:hover {
    background: #B89860;
  }

  /* Summary Alert Section */
  .payments-summarys {
    padding: 20px 30px;
    background: linear-gradient(135deg, #fff3cd, #ffeaa7);
    border-bottom: 2px solid #ffc107;
  }

  .summary-alerts {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    color: #856404;
    font-weight: 600;
    font-size: 16px;
  }

  .summary-alerts i {
    font-size: 24px;
    animation: pendingShake 2s infinite;
  }

  @keyframes pendingShake {

    0%,
    100% {
      transform: rotate(0deg);
    }

    10%,
    30%,
    50%,
    70%,
    90% {
      transform: rotate(-10deg);
    }

    20%,
    40%,
    60%,
    80% {
      transform: rotate(10deg);
    }
  }

  /* Pending Payments List - VERTICAL SCROLL WITH 2 COLUMNS */
  .pending-payments-lists {
    padding: 25px 30px 30px 30px;
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
    background: #F5E6D3;
    max-height: 600px;
    overflow-y: auto;
    overflow-x: hidden;
  }

  .pending-payments-lists::-webkit-scrollbar {
    width: 8px;
  }

  .pending-payments-lists::-webkit-scrollbar-track {
    background: #E8D4BF;
    border-radius: 4px;
  }

  .pending-payments-lists::-webkit-scrollbar-thumb {
    background: #C9A86A;
    border-radius: 4px;
  }

  .pending-payments-lists::-webkit-scrollbar-thumb:hover {
    background: #B89860;
  }

  /* Payment Card - CARD STYLE */
  .payment-cards {
    background: white;
    border: 2px solid #C9A86A;
    border-radius: 16px;
    overflow: hidden;
    transition: all 0.3s ease;
    box-shadow: 0 4px 12px rgba(61, 40, 23, 0.1);
    display: flex;
    flex-direction: column;
    height: fit-content;
  }

  .payment-cards:hover {
    box-shadow: 0 8px 20px rgba(61, 40, 23, 0.15);
    transform: translateY(-4px);
  }

  .payment-cards.expired {
    border-color: #ef4444;
    background: #fef2f2;
  }

  /* Payment Card Header */
  .payment-card-headers {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding: 20px;
    background: linear-gradient(135deg, #f9fafb, #f3f4f6);
    border-bottom: 2px solid #E8D4BF;
  }

  .payment-cards.expired .payment-card-headers {
    background: linear-gradient(135deg, #fee2e2, #fecaca);
    border-bottom-color: #fca5a5;
  }

  .payment-card-headers .order-ids {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 700;
    color: #3D2817;
    font-size: 17px;
  }

  .payment-card-headers .order-ids i {
    color: #6B5847;
    font-size: 18px;
  }

  .payment-card-headers .payment-statuss {
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    align-self: flex-start;
  }

  .payment-statuss.pending {
    background: #fff3e0;
    color: #f57c00;
    border: 1px solid #ffa726;
  }

  .payment-statuss.expired {
    background: #ffebee;
    color: #c62828;
    border: 1px solid #ef5350;
  }

  /* Payment Card Body */
  .payment-card-bodys {
    padding: 20px;
    background: white;
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 15px;
  }

  .product-infos {
    display: flex;
    align-items: start;
    gap: 10px;
    padding-bottom: 15px;
    border-bottom: 2px solid #E8D4BF;
  }

  .product-infos i {
    color: #6B5847;
    margin-top: 2px;
    font-size: 16px;
    flex-shrink: 0;
  }

  .product-infos span {
    flex: 1;
    color: #3D2817;
    line-height: 1.5;
    font-size: 14px;
    font-weight: 500;
  }

  .payment-details-grids {
    display: flex;
    flex-direction: column;
    gap: 12px;
  }

  .payment-details-grids .detail-items {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    padding: 10px 0;
  }

  .payment-details-grids .detail-items:not(:last-child) {
    border-bottom: 1px solid #E8D4BF;
  }

  .payment-details-grids .detail-labels {
    color: #6B5847;
    font-size: 14px;
    font-weight: 600;
  }

  .payment-details-grids .detail-values {
    color: #3D2817;
    font-weight: 700;
    font-size: 16px;
    text-align: right;
  }

  .payment-details-grids .detail-values.amount-highlight {
    color: #2e7d32;
    font-size: 18px;
  }

  .payment-details-grids .expired-dates {
    color: #ef4444;
  }

  /* Payment Card Actions */
  .payment-card-actions {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding: 20px;
    background: linear-gradient(135deg, #f9fafb, #f3f4f6);
    border-top: 2px solid #E8D4BF;
  }

  .payment-card.expired .payment-card-actions {
    background: linear-gradient(135deg, #fee2e2, #fecaca);
    border-top-color: #fca5a5;
  }

  .btn-action {
    width: 100%;
    padding: 12px 20px;
    border: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
  }

  .btn-action i {
    font-size: 14px;
  }

  .btn-continue-payment {
    background: #5B8DB8;
    color: white;
  }

  .btn-continue-payment:hover {
    background: #4A7BA7;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(91, 141, 184, 0.4);
  }

  .btn-create-invoice {
    background: #3b82f6;
    color: white;
  }

  .btn-create-invoice:hover {
    background: #2563eb;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
  }

  .btn-cancel {
    background: white;
    color: #D14343;
    border: 2px solid #D14343;
  }

  .btn-cancel:hover {
    background: #D14343;
    color: white;
  }

  /* No Pending Payments State */
  .no-pending-payments {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 60px 20px;
    color: #6B5847;
    background: #F5E6D3;
  }

  .no-pending-payments i {
    font-size: 64px;
    color: #C9A86A;
    margin-bottom: 20px;
  }

  .no-pending-payments p {
    font-size: 18px;
    font-weight: 600;
    margin-bottom: 5px;
    color: #3D2817;
  }

  .no-pending-payments small {
    font-size: 14px;
    color: #6B5847;
  }

  /* Add style for verify button */
  .btn-verify {
    background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
    color: white;
  }

  .btn-verify:hover {
    background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%);
    transform: translateY(-2px);
  }

  .btn-create-invoice {
    background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
  }

  .btn-continue-payment {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
  }

  .btn-cancel {
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
  }

  /* =========================
   RESPONSIVE - PENDING PAYMENTS
   ========================= */

  /* Tablet */
  @media (max-width: 1024px) {
    .pending-payments-card {
      max-width: 95% !important;
    }

    .payments-summary {
      padding: 18px 25px;
    }

    .pending-payments-list {
      padding: 20px 25px 25px 25px;
      max-height: 500px;
    }
  }

  /* Mobile - Stack Cards Vertically */
  @media (max-width: 768px) {
    .pending-payments-icon {
      width: 26px;
      height: 26px;
    }

    .pending-payments-card {
      max-width: 96% !important;
      margin: 10px;
    }

    .pending-payments-card .modal-headers {
      padding: 25px 20px 10px 20px;
    }

    .pending-payments-card .modal-headers h2 {
      font-size: 24px;
    }

    .payments-summary {
      padding: 15px 20px;
    }

    .summary-alert {
      font-size: 14px;
    }

    .summary-alert i {
      font-size: 20px;
    }

    /* SINGLE COLUMN LAYOUT ON MOBILE */
    .pending-payments-list {
      padding: 15px 20px 20px 20px;
      grid-template-columns: 1fr;
      max-height: 400px;
    }

    .payment-card-header {
      padding: 15px;
    }

    .payment-card-header .order-id {
      font-size: 16px;
    }

    .payment-card-body {
      padding: 15px;
    }

    .payment-card-actions {
      padding: 15px;
    }

    .btn-action {
      padding: 11px 18px;
    }
  }

  /* Small Mobile */
  @media (max-width: 480px) {
    .pending-payments-icon {
      width: 24px;
      height: 24px;
    }

    .pending-payments-badge {
      font-size: 10px;
      padding: 2px 5px;
      min-width: 16px;
      top: -4px;
      right: -4px;
    }

    .pending-payments-card .modal-headers h2 {
      font-size: 22px;
    }

    .modal-subtitle {
      font-size: 13px;
    }

    .payments-summary {
      padding: 12px 15px;
    }

    .summary-alert {
      font-size: 13px;
      gap: 8px;
    }

    .pending-payments-list {
      padding: 12px 15px 15px 15px;
    }

    .payment-card {
      border-width: 1px;
    }

    .payment-card-header {
      padding: 12px;
    }

    .payment-card-header .order-id {
      font-size: 15px;
    }

    .payment-card-header .payment-status {
      padding: 4px 10px;
      font-size: 11px;
    }

    .payment-card-body {
      padding: 12px;
    }

    .product-info {
      font-size: 13px;
    }

    .payment-details-grid .detail-label,
    .payment-details-grid .detail-value {
      font-size: 13px;
    }

    .payment-card-actions {
      padding: 12px;
    }

    .btn-action {
      font-size: 13px;
      padding: 10px 16px;
    }

    .no-pending-payments i {
      font-size: 48px;
    }

    .no-pending-payments p {
      font-size: 16px;
    }

    .no-pending-payments small {
      font-size: 13px;
    }
  }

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
        headers: {
          "Content-Type": "application/json"
        },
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
        headers: {
          "Content-Type": "application/json"
        },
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
    return date.toLocaleDateString('en-US', {
      year: 'numeric',
      month: 'short',
      day: 'numeric'
    })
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