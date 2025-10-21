<?php
session_start();

// Immediately redirect if the page is accessed without a POST request.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: seller_register.php");
    exit;
}

// === DATABASE CONNECTION ===
$host = "localhost";
$user = "root";
$pass = "1234";
$db   = "capstone";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

$errors = [];

// === FORM INPUTS & BASIC VALIDATION ===
$firstname     = trim($_POST['firstname'] ?? '');
$lastname      = trim($_POST['lastname'] ?? '');
$middleinitial = strtoupper(trim($_POST['middleinitial'] ?? ''));
$contactnumber = trim($_POST['contactnumber'] ?? '');
$address       = trim($_POST['address'] ?? '');
$username      = trim($_POST['username'] ?? '');
$password      = trim($_POST['password'] ?? '');
$email         = trim($_POST['email'] ?? '');

// Check for empty required fields
if (empty($firstname))     { $errors['firstname'] = 'Please fill out the First name field.'; }
if (empty($lastname))      { $errors['lastname'] = 'Please fill out the Last name field.'; }
if (empty($contactnumber)) { $errors['contactnumber'] = 'Please fill out the Contact number field.'; }
if (empty($address))       { $errors['address'] = 'Please fill out the Address field.'; }
if (empty($username))      { $errors['username'] = 'Please choose a Username.'; }
if (empty($password))      { $errors['password'] = 'Please choose a Password.'; }
if (empty($email))         { $errors['email'] = 'Please fill out the Email address field.'; }

// === SPECIFIC FORMAT VALIDATION ===
if (!empty($contactnumber) && !preg_match('/^[0-9]+$/', $contactnumber)) {
    $errors['contactnumber'] = 'Contact number must contain only digits.';
}

// === UNIQUE USERNAME CHECK ===
if (empty($errors['username'])) {
    $stmt = $conn->prepare("SELECT 1 FROM seller WHERE seller_username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $errors['username'] = "That username is already taken.";
    }
    $stmt->close();
}

// === UPLOAD HANDLING ===
$uploadDir = __DIR__ . "/uploads/";
$legitDir  = $uploadDir . "Sellers Legitimacy Files/";

if (!is_dir($legitDir)) {
    mkdir($legitDir, 0777, true);
}

$profileImagePath = null;
$documentPath     = null;

// Profile photo (optional)
if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
    $tmp_photo = $_FILES['photo']['tmp_name'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $tmp_photo);
    finfo_close($finfo);

    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp'];
    if (!in_array($mime, $allowed_types, true)) {
        $errors['photo'] = 'Only image files are allowed (JPG, PNG, GIF, etc.).';
    } else {
        $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $filename = "seller_" . uniqid('', true) . "." . $ext;
        if (move_uploaded_file($tmp_photo, $uploadDir . $filename)) {
            $profileImagePath = "uploads/" . $filename;
        } else {
            $errors['photo'] = "Failed to save profile image.";
        }
    }
} elseif (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
    $errors['photo'] = "There was an error uploading the profile photo.";
}

// Legitimacy document (required)
if (!isset($_FILES['document']) || $_FILES['document']['error'] !== UPLOAD_ERR_OK) {
    // The front-end 'required' attribute should catch this, but this is a server-side fallback.
    $errors['document'] = "Please select a file.";
} else {
    $tmp_doc = $_FILES['document']['tmp_name'];
    $orig_doc_name = basename($_FILES['document']['name']);
    $filename = "legit_" . uniqid('', true) . "-" . $orig_doc_name;
    if (move_uploaded_file($tmp_doc, $legitDir . $filename)) {
        $documentPath = "uploads/Sellers Legitimacy Files/" . $filename;
    } else {
        $errors['document'] = "Failed to save legitimacy file.";
    }
}

// === INSERT INTO DATABASE ===
if (empty($errors)) {

    $sql = "INSERT INTO seller (seller_username, seller_password, seller_firstname, seller_lastname, seller_middleInitial, seller_contactnumber, seller_address, seller_profileImage, seller_legitimacy, seller_email) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    
    // WARNING: Storing passwords as plain text is a major security risk.
    // (Reminder: Use password_hash() for security.)
    
    $stmt->bind_param("ssssssssss", 
        $username, 
        $password, 
        $firstname, 
        $lastname, 
        $middleinitial, 
        $contactnumber, 
        $address, 
        $profileImagePath, 
        $documentPath,
        $email // <-- This is the value for seller_email
    );
    
    // This is line 117
    if ($stmt->execute()) {

        $seller_id = $stmt->insert_id;

        // ✅ Step 2: Insert into seller_verification
        $sqlVerification = "INSERT INTO seller_verification 
                                    (SELLER_ID, IS_VERIFIED, VERIFIED_BY, VERIFIED_AT, DECLINE_ID)
                                VALUES (?, 0, NULL, NULL, NULL)";
        $stmtVerification = $conn->prepare($sqlVerification);
        if ($stmtVerification) {
            $stmtVerification->bind_param("i", $seller_id);
            $stmtVerification->execute();
            $stmtVerification->close();
        }

        $sellerPlan = "INSERT INTO users 
                                    (seller_id, plan_id, status, next_billing)
                                VALUES (?, 1, 'active', NULL)";
        $stmtPlan = $conn->prepare($sellerPlan);
        if ($stmtPlan) {
            $stmtPlan->bind_param("i", $seller_id);
            $stmtPlan->execute();
            $stmtPlan->close();
        }

        $notifVerification = "INSERT INTO admin_notifications (title, message, type, link)
                              VALUES ('New Seller Verification Request', 'A new seller has submitted documents for verification.', 'verification', '/admin_verification.php'
                            )";
        $Verification = $conn->prepare($notifVerification);
        $Verification->execute();
        $Verification->close();

        $_SESSION['success'] = "Seller account created successfully! You may now log in.";
        $stmt->close();
        $conn->close();
        header("Location: login.php");
        exit;
    } else {
        // Generic error for database insertion failure
        $errors['general'] = "Could not create account. Please try again later. Database Error: " . $stmt->error;
    }
}


// === REDIRECT WITH ERRORS ===
// If we reach here, it means there were errors.
$_SESSION['errors'] = $errors;
$_SESSION['old'] = $_POST; // Store the original POST data to repopulate the form
$conn->close();
header("Location: seller_register.php");
exit;