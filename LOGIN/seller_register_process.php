<?php
// seller_registration2.php
// Collects registration input, validates (including UNIQUE username/email checks),
// stores a temp registration in session, saves uploaded files to a temp folder,
// sends verification email and sets a one-time flag to show the verification modal.

session_start();
include '../API/log_activity.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../vendor/autoload.php';

$errors = [];

// === Get form inputs ===
$firstname     = trim($_POST['firstname'] ?? '');
$lastname      = trim($_POST['lastname'] ?? '');
$middleinitial = strtoupper(trim($_POST['middleinitial'] ?? ''));
$contactnumber = trim($_POST['contactnumber'] ?? '');
$address       = trim($_POST['address'] ?? '');
$username      = trim($_POST['username'] ?? '');
$password      = trim($_POST['password'] ?? '');
$email         = trim($_POST['email'] ?? '');

// === Basic validation ===
if (empty($firstname)) $errors['firstname'] = 'Please fill out First Name.';
if (empty($lastname)) $errors['lastname'] = 'Please fill out Last Name.';
if (empty($contactnumber) || !preg_match('/^[0-9]+$/', $contactnumber)) $errors['contactnumber'] = 'Enter valid Contact Number.';
if (empty($address)) $errors['address'] = 'Please fill out Address.';
if (empty($username)) $errors['username'] = 'Choose a Username.';
if (empty($password)) $errors['password'] = 'Choose a Password.';
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter valid Email.';

if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    $_SESSION['old'] = $_POST;
    header("Location: seller_register.php");
    exit;
}

// === Database connection (needed for uniqueness checks) ===
$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '1234';
$dbName = 'capstone';

$conn = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
if ($conn->connect_error) {
    // server-side fatal error: report to session and redirect back
    $_SESSION['errors'] = ['general' => 'Database connection failed. Please try again later.'];
    $_SESSION['old'] = $_POST;
    header("Location: seller_register.php");
    exit;
}
$conn->set_charset('utf8mb4');

// === UNIQUE checks: username and email (early, before saving temp registration) ===
/* Check username across seller and buyer */
$stmtCheck = $conn->prepare("
    SELECT 
        (SELECT COUNT(*) FROM seller WHERE seller_username = ?) +
        (SELECT COUNT(*) FROM buyer WHERE buyer_username = ?) 
    AS totalCount
");
if ($stmtCheck) {
    $stmtCheck->bind_param('ss', $username, $username);
    $stmtCheck->execute();
    $stmtCheck->bind_result($unameCount);
    $stmtCheck->fetch();
    $stmtCheck->close();
    if (!empty($unameCount)) {
        $_SESSION['errors'] = ['username' => 'Username already in use. Please choose a different username.'];
        $_SESSION['old'] = $_POST;
        $conn->close();
        header("Location: seller_register.php");
        exit;
    }
} else {
    error_log("Username check prepare failed: " . $conn->error);
    $_SESSION['errors'] = ['general' => 'Server error during validation. Please try again.'];
    $_SESSION['old'] = $_POST;
    $conn->close();
    header("Location: seller_register.php");
    exit;
}

/* Check email across seller and buyer */
$stmtCheck = $conn->prepare("
    SELECT 
        (SELECT COUNT(*) FROM seller WHERE seller_email = ?) +
        (SELECT COUNT(*) FROM buyer WHERE buyer_email = ?) 
    AS totalCount
");
if ($stmtCheck) {
    $stmtCheck->bind_param('ss', $email, $email);
    $stmtCheck->execute();
    $stmtCheck->bind_result($emailCount);
    $stmtCheck->fetch();
    $stmtCheck->close();
    if (!empty($emailCount)) {
        $_SESSION['errors'] = ['email' => 'Email already in use. Please use a different email.'];
        $_SESSION['old'] = $_POST;
        $conn->close();
        header("Location: seller_register.php");
        exit;
    }
} else {
    error_log("Email check prepare failed: " . $conn->error);
    $_SESSION['errors'] = ['general' => 'Server error during validation. Please try again.'];
    $_SESSION['old'] = $_POST;
    $conn->close();
    header("Location: seller_register.php");
    exit;
}


// === Generate verification code ===
$verification_code = rand(100000, 999999); // 6-digit code

// === Save temp registration in session ===
$_SESSION['temp_registration'] = [
    'firstname' => $firstname,
    'lastname' => $lastname,
    'middleinitial' => $middleinitial,
    'contactnumber' => $contactnumber,
    'address' => $address,
    'username' => $username,
    'password' => $password,
    'email' => $email,
    'verification_code' => $verification_code,
    'profileImage' => null,
    'document' => null,
];

// Set a flag so the registration page shows the verification modal exactly once
$_SESSION['show_verify_modal'] = true;

// === Handle file uploads (temporary storage) ===
$uploadDir = __DIR__ . "/temp_uploads/";
$legitDir  = $uploadDir . "SellersLegit/";
if (!is_dir($uploadDir) && !@mkdir($uploadDir, 0777, true)) {
    $_SESSION['errors'] = ['general' => 'Failed to create temp upload directory.'];
    $_SESSION['old'] = $_POST;
    $conn->close();
    header("Location: seller_register.php");
    exit;
}
if (!is_dir($legitDir) && !@mkdir($legitDir, 0777, true)) {
    $_SESSION['errors'] = ['general' => 'Failed to create temp legitimacy directory.'];
    $_SESSION['old'] = $_POST;
    $conn->close();
    header("Location: seller_register.php");
    exit;
}

// Profile photo (optional)
if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
    $tmp_photo = $_FILES['photo']['tmp_name'];
    $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
    $filename = "temp_profile_" . uniqid() . ($ext ? '.' . $ext : '');
    if (!move_uploaded_file($tmp_photo, $uploadDir . $filename)) {
        // non-fatal: log, but continue (profile is optional)
        error_log("Failed to move profile image to temp dir for user: $username");
    } else {
        $_SESSION['temp_registration']['profileImage'] = $uploadDir . $filename;
    }
}

// Legitimacy document (required)
if (isset($_FILES['document']) && $_FILES['document']['error'] === UPLOAD_ERR_OK) {
    $tmp_doc = $_FILES['document']['tmp_name'];
    $filename = "temp_doc_" . uniqid() . "-" . basename($_FILES['document']['name']);
    if (!move_uploaded_file($tmp_doc, $legitDir . $filename)) {
        $_SESSION['errors'] = ['document' => 'Failed to save uploaded document. Please try again.'];
        $_SESSION['old'] = $_POST;
        // clean up any profile image moved
        if (!empty($_SESSION['temp_registration']['profileImage']) && file_exists($_SESSION['temp_registration']['profileImage'])) {
            @unlink($_SESSION['temp_registration']['profileImage']);
        }
        $conn->close();
        header("Location: seller_register.php");
        exit;
    } else {
        $_SESSION['temp_registration']['document'] = $legitDir . $filename;
    }
} else {
    $errors['document'] = "Please upload a document.";
    $_SESSION['errors'] = $errors;
    $_SESSION['old'] = $_POST;
    // clean up profile image if any
    if (!empty($_SESSION['temp_registration']['profileImage']) && file_exists($_SESSION['temp_registration']['profileImage'])) {
        @unlink($_SESSION['temp_registration']['profileImage']);
    }
    $conn->close();
    header("Location: seller_register.php");
    exit;
}

// === Send verification code via PHPMailer ===
try {
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'hansenplanga@gmail.com';
    $mail->Password = 'bitdmxgqskdxtozj';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;

    $mail->setFrom('hansenplanga@gmail.com', 'SoleTech Carcar');
    $mail->addAddress($email, $firstname . ' ' . $lastname);
    $mail->isHTML(true);
    $mail->Subject = 'Verify Your Email for SoleTech Carcar';
    $mail->Body = "
        <h2>Hello {$firstname}!</h2>
        <p>Thank you for registering on <strong>SoleTech Carcar</strong>.</p>
        <p>Use the verification code below to complete your registration:</p>
        <h3 style='color:#2E86C1;'>{$verification_code}</h3>
        <p>If you did not register, please ignore this email.</p>
        <br><p>— SoleTech Carcar Team</p>
    ";
    $mail->send();
} catch (Exception $e) {
    error_log("Mailer Error: " . ($mail->ErrorInfo ?? $e->getMessage()));
    $_SESSION['errors'] = ['general' => 'Failed to send verification email. Please try again later.'];
    // cleanup temp files
    if (!empty($_SESSION['temp_registration']['profileImage']) && file_exists($_SESSION['temp_registration']['profileImage'])) {
        @unlink($_SESSION['temp_registration']['profileImage']);
    }
    if (!empty($_SESSION['temp_registration']['document']) && file_exists($_SESSION['temp_registration']['document'])) {
        @unlink($_SESSION['temp_registration']['document']);
    }
    unset($_SESSION['temp_registration'], $_SESSION['show_verify_modal']);
    $conn->close();
    header("Location: seller_register.php");
    exit;
}

// === Redirect to modal verification page ===
$conn->close();
header("Location: seller_register.php");
exit;
