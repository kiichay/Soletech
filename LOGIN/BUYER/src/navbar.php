<?php
// navbar.php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

// === Database connection ===
$baseDir = __DIR__;
require_once $baseDir . '/db-connect.php'; // make sure this file sets up $conn (MySQLi)

// === Buyer Identification ===
// Use session if available; otherwise fallback for testing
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
    <!-- cart with badge -->
    <div class="cart-icon-wrapper" style="position: relative; display: inline-block;" onclick="openCartModal()">
      <span class="cart-badge" id="cartBadge" style="display: none;">0</span>
      <img src="./img/carrt.png" alt="Cart" class="cart-icon cursor-pointer" id="cartIcon" style="cursor: pointer;">
    </div>
    <img src="<?php echo $imgPath; ?>" alt="Profile" class="profile-icon" id="profileIcon">
  </div>
</header>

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

<script src="<?php echo $scriptPath; ?>"></script>