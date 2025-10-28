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
      <img src="./img/bell.png" alt="Notifications">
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
        <img id="profileImg" src="<?php echo $imgPath; ?>" alt="Profile photo" class="avatar">
        <div class="handle"><?php echo $handle; ?></div>
        <?php if ($phone): ?><div class="phone"><?php echo $phone; ?></div><?php endif; ?>
      </div>

      <div class="line-divider"></div>

      <div class="account-details">
        <p><strong>Full Name:</strong> <?php echo $fullName ?: '—'; ?></p>
        <p class="email-line"><strong>Email Address:</strong> <?php echo $email ?: '—'; ?></p>
      </div>
    </div>

    <div class="modal-footer">
      <button class="btn" id="editAccountBtn">Edit Account</button>
    </div>
  </div>
</div>

<!-- ============ Edit Account Modal ============ -->
<div id="editAccountModal" class="modal" aria-hidden="true" inert>
  <div class="modal-content edit-card">
    <button class="close" id="closeEditModal" aria-label="Close">×</button>

    <div class="edit-avatar-wrap">
      <img id="avatarPreview" src="<?php echo $imgPath; ?>" alt="Avatar" class="profile-avatar">
      <button type="button" class="change-avatar-btn" id="changeAvatarBtn">Change Avatar</button>
      <input type="file" id="avatarInput" name="avatar" accept="image/*" class="file-input-hidden" form="editAccountForm">
    </div>

    <h2 class="edit-title">Edit Account</h2>

    <form action="./Backend/update_account.php" method="POST" id="editAccountForm" enctype="multipart/form-data">
      <input type="hidden" name="buyer_id" value="<?php echo e($buyer['buyer_id']); ?>">
      <input type="hidden" name="current_avatar" value="<?php echo $imgPath; ?>">

      <div class="form-field">
        <label for="username">Username</label>
        <input id="username" name="username" type="text" required value="<?php echo e($buyer['buyer_username']); ?>">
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
        <label for="address">Address</label>
        <input id="address" name="address" type="text" required value="<?php echo $address; ?>">
      </div>

      <div class="form-row">
        <div class="form-field">
          <label for="contactnumber">Contact Number</label>
          <input id="contactnumber" name="contactnumber" type="text" required value="<?php echo $phone; ?>">
        </div>
        <div class="form-field">
          <label for="email">Email</label>
          <input id="email" name="email" type="email" required value="<?php echo $email; ?>">
        </div>
      </div>

      <div class="form-field">
        <label for="password">Password <span class="muted">(leave blank to keep current)</span></label>
        <input id="password" name="password" type="password" placeholder="************">
      </div>

      <div class="form-actions">
        <button type="button" class="btn btn-secondary" id="backFromEditBtn">Back</button>
        <button type="submit" class="btn">Update Account</button>
      </div>
    </form>
  </div>
</div>

<!-- ============ Alert Banner ============ -->
<div id="alertBanner" class="alert-banner" style="display: none;">
  <span id="alertMessage"></span>
</div>

<script src="<?php echo $scriptPath; ?>"></script>