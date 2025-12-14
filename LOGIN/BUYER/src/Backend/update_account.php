<?php
// /src/Backend/update_account.php
// Make sure uploads dir exists: /src/uploads/avatars (writable)
require __DIR__ . '/../db-connect.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/API/log_activity.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  exit('Method Not Allowed');
}

$buyer_id        = $_POST['buyer_id']         ?? '';
$username        = $_POST['username']         ?? '';
$firstname       = $_POST['firstname']        ?? '';
$lastname        = $_POST['lastname']         ?? '';
$address         = $_POST['address']          ?? '';
$contactnumber   = $_POST['contactnumber']    ?? '';
$email           = $_POST['email']            ?? '';
$currentPassword = $_POST['currentPassword']  ?? '';
$password        = $_POST['password']         ?? '';
$confirmPassword = $_POST['confirmPassword']  ?? '';
$currentAvatar   = $_POST['current_avatar']   ?? '';

// 1) Get current record (for keeping password/avatar when missing)
$stmt = $conn->prepare("SELECT buyer_password, buyer_profileimage FROM BUYER WHERE buyer_id=? LIMIT 1");
$stmt->bind_param("s", $buyer_id);
$stmt->execute();
$cur = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$cur) { 
  http_response_code(404); 
  exit('Buyer not found'); 
}

// 2) Handle password change validation
$newPassword = $cur['buyer_password']; // Default: keep existing

if (!empty(trim($currentPassword)) || !empty(trim($password)) || !empty(trim($confirmPassword))) {
  // User is trying to change password
  
  // Validate current password
  if (empty(trim($currentPassword))) {
    $back = $_SERVER['HTTP_REFERER'] ?? '../buyer-dashboard.php';
    $sep  = (strpos($back, '?') === false) ? '?' : '&';
    header("Location: {$back}{$sep}error=" . urlencode('Please enter your current password'));
    exit;
  }
  
  // Check if current password is correct
  $isHashed = (strlen($cur['buyer_password']) === 60 && strpos($cur['buyer_password'], '$2y$') === 0);
  $passwordCorrect = false;
  
  if ($isHashed) {
    $passwordCorrect = password_verify($currentPassword, $cur['buyer_password']);
  } else {
    $passwordCorrect = ($currentPassword === $cur['buyer_password']);
  }
  
  if (!$passwordCorrect) {
    $back = $_SERVER['HTTP_REFERER'] ?? '../buyer-dashboard.php';
    $sep  = (strpos($back, '?') === false) ? '?' : '&';
    header("Location: {$back}{$sep}error=" . urlencode('Current password is incorrect'));
    exit;
  }
  
  // Validate new password
  if (empty(trim($password))) {
    $back = $_SERVER['HTTP_REFERER'] ?? '../buyer-dashboard.php';
    $sep  = (strpos($back, '?') === false) ? '?' : '&';
    header("Location: {$back}{$sep}error=" . urlencode('Please enter a new password'));
    exit;
  }
  
  if (strlen($password) < 8) {
    $back = $_SERVER['HTTP_REFERER'] ?? '../buyer-dashboard.php';
    $sep  = (strpos($back, '?') === false) ? '?' : '&';
    header("Location: {$back}{$sep}error=" . urlencode('New password must be at least 8 characters'));
    exit;
  }
  
  // Validate confirm password
  if ($password !== $confirmPassword) {
    $back = $_SERVER['HTTP_REFERER'] ?? '../buyer-dashboard.php';
    $sep  = (strpos($back, '?') === false) ? '?' : '&';
    header("Location: {$back}{$sep}error=" . urlencode('New passwords do not match'));
    exit;
  }
  
  // Use new password (plain text - NOT SECURE, but matching your system)
  $newPassword = $password;
}

// 3) Handle avatar upload (optional)
$avatarPathForDB = $cur['buyer_profileimage']; // default keep
if (isset($_FILES['avatar']) && is_uploaded_file($_FILES['avatar']['tmp_name'])) {
  $finfo = new finfo(FILEINFO_MIME_TYPE);
  $mime  = $finfo->file($_FILES['avatar']['tmp_name']);
  $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
  if (isset($allowed[$mime])) {
    $ext = $allowed[$mime];
    // Save to LOGIN/uploads folder
    $uploadDirFs = __DIR__ . '/../../../uploads/';
    if (!is_dir($uploadDirFs)) {
      @mkdir($uploadDirFs, 0775, true);
    }
    $filename = 'buyer_' . $buyer_id . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destFs = $uploadDirFs . $filename;
    if (move_uploaded_file($_FILES['avatar']['tmp_name'], $destFs)) {
      // Path for browser (DB)
      $avatarPathForDB = 'uploads/' . $filename;
    }
  }
}

// 4) Update DB
$sql = "UPDATE BUYER
        SET buyer_username=?, buyer_firstname=?, buyer_lastname=?, buyer_contactnumber=?,
            buyer_address=?, buyer_email=?, buyer_password=?, buyer_profileimage=?
        WHERE buyer_id=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param(
  "sssssssss",
  $username, $firstname, $lastname, $contactnumber,
  $address, $email, $newPassword, $avatarPathForDB, $buyer_id
);
$ok = $stmt->execute();
$stmt->close();

logActivity(
    $buyer_id,
    'buyer',
    $username,
    'Account Update',
    'Updated account information for buyer ID: ' . $buyer_id,
    'Account Update',
    $ok ? 'success' : 'failure'
    );

// 5) Redirect back (with status)
$back = $_SERVER['HTTP_REFERER'] ?? '../buyer-dashboard.php';
$sep  = (strpos($back, '?') === false) ? '?' : '&';
header("Location: {$back}{$sep}updated=" . ($ok ? '1' : '0'));
exit;
?>