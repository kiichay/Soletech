<?php
// API_seller_register_process.php
declare(strict_types=1);
session_start();

require __DIR__ . '/../vendor/autoload.php'; // adjust if needed

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header("Content-Type: application/json; charset=utf-8");
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

// helper
function respond($success, $message, $extra = [])
{
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $extra));
    exit;
}

$firstname     = trim($_POST['firstname'] ?? '');
$lastname      = trim($_POST['lastname'] ?? '');
$middleinitial = trim($_POST['middleinitial'] ?? '');
$contactnumber = trim($_POST['contactnumber'] ?? '');
$address       = trim($_POST['address'] ?? '');
$username      = trim($_POST['username'] ?? '');
$password      = trim($_POST['password'] ?? '');
$email         = trim($_POST['email'] ?? '');

$errors = [];

if ($firstname === '') $errors['firstname'] = "Firstname required";
if ($lastname === '')  $errors['lastname']  = "Lastname required";
if ($contactnumber === '' || !preg_match("/^[0-9]+$/", $contactnumber)) $errors['contactnumber'] = "Valid contact number required";
if ($address === '') $errors['address'] = "Address required";
if ($username === '') $errors['username'] = "Username required";
if ($password === '') $errors['password'] = "Password required";
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = "Valid email required";

if (!empty($errors)) respond(false, "Validation error", ["errors" => $errors]);

// DB connection (use envs in production)
$conn = new mysqli("localhost", "root", "1234", "capstone");
if ($conn->connect_error) respond(false, "Database error: " . $conn->connect_error);
$conn->set_charset("utf8mb4");

// check username/email uniqueness
$stmt = $conn->prepare("
    SELECT
        (SELECT COUNT(*) FROM seller WHERE seller_username = ?) +
        (SELECT COUNT(*) FROM buyer  WHERE buyer_username = ?) AS ucount,
        (SELECT COUNT(*) FROM seller WHERE seller_email = ?) +
        (SELECT COUNT(*) FROM buyer  WHERE buyer_email = ?) AS ecount
");
$stmt->bind_param("ssss", $username, $username, $email, $email);
$stmt->execute();
$stmt->bind_result($ucount, $ecount);
$stmt->fetch();
$stmt->close();

if ($ucount > 0) respond(false, "Username already exists");
if ($ecount > 0) respond(false, "Email already exists");

// Prepare temp dirs
$tempDir = __DIR__ . "/../LOGIN/temp_uploads/";
$legitTemp = $tempDir . "SellersLegit/";

@mkdir($tempDir, 0777, true);
@mkdir($legitTemp, 0777, true);

$profileTempPath = null;
$documentTempPath = null;

// Handle profile (optional)
if (!empty($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
    $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
    $name = "p_" . uniqid() . ($ext ? "." . $ext : "");
    $dest = $tempDir . $name;
    if (!move_uploaded_file($_FILES['photo']['tmp_name'], $dest)) {
        respond(false, "Failed to save profile image.");
    }
    $profileTempPath = $dest;
}

// Handle document (required)
if (empty($_FILES['document']) || $_FILES['document']['error'] !== 0) {
    respond(false, "Document upload required");
}

$allowedExt = ['pdf', 'jpg', 'jpeg', 'png'];
$docExt = strtolower(pathinfo($_FILES['document']['name'], PATHINFO_EXTENSION));
if (!in_array($docExt, $allowedExt)) {
    respond(false, "Unsupported document type. Allowed: pdf, jpg, jpeg, png");
}

$docName = "d_" . uniqid() . "." . $docExt;
$docDest = $legitTemp . $docName;
if (!move_uploaded_file($_FILES['document']['tmp_name'], $docDest)) {
    respond(false, "Failed to save document.");
}
$documentTempPath = $docDest;

// generate secure code and token
$code = random_int(100000, 999999);
$token = bin2hex(random_bytes(16));

// hash password now (store hashed in session)
// $passwordHash = password_hash($password, PASSWORD_DEFAULT);

$passwordHash = $password;

// store in session under token
$_SESSION['temp_registration_' . $token] = [
    "firstname" => $firstname,
    "lastname" => $lastname,
    "middleinitial" => $middleinitial,
    "contactnumber" => $contactnumber,
    "address" => $address,
    "username" => $username,
    "password_hash" => $passwordHash,
    "email" => $email,
    "verification_code" => (string)$code,
    "profile" => $profileTempPath,
    "document" => $documentTempPath,
    "created_at" => time()
];

// send verification email (PHPMailer) - use env for credentials in prod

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
        <h3 style='color:#2E86C1;'>{$code}</h3>
        <p>If you did not register, please ignore this email.</p>
        <br><p>— SoleTech Carcar Team</p>
    ";
    $mail->send();
} catch (Exception $e) {
    // Log and continue — we still keep the registration in session so user can ask to resend
    error_log("Mail send failed: " . ($e->getMessage() ?? 'unknown'));
    // optionally respond false here if you want email required
    // respond(false, "Failed sending email");
}

// success: return token (client stores it temporarily)
respond(true, "Verification code sent", ['temp_token' => $token]);
