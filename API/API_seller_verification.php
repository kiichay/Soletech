<?php
// api/seller/verify.php
declare(strict_types=1);

session_start();

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../vendor/autoload.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

function respond($success, $message, $extra = [])
{
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message
    ], $extra));
    exit;
}

// ====== READ INPUT ======
$raw = file_get_contents('php://input');
$body = json_decode($raw, true);
if (!is_array($body)) $body = $_POST;

$input_code = trim((string)($body['code'] ?? ''));
$temp_token = trim((string)($body['temp_token'] ?? ''));

if ($input_code === '' || $temp_token === '') {
    respond(false, "Code and temp_token are required.");
}

// Locate session registration
$key = 'temp_registration_' . $temp_token;

if (empty($_SESSION[$key]) || !is_array($_SESSION[$key])) {
    respond(false, "No pending registration found. Please register again.");
}

$temp = $_SESSION[$key];

// Verify code
$expected = (string)($temp['verification_code'] ?? '');
if ($expected === '' || !hash_equals($expected, $input_code)) {
    respond(false, "Invalid verification code.");
}

// ====== CONNECT DATABASE ======
$conn = new mysqli('localhost', 'root', '1234', 'capstone');
if ($conn->connect_error) {
    respond(false, "DB connection failed: " . $conn->connect_error);
}
$conn->set_charset('utf8mb4');

// Extract data from session
$username       = $temp['username']       ?? null;
$passwordHash   = $temp['password_hash']  ?? null;
$firstname      = $temp['firstname']      ?? null;
$lastname       = $temp['lastname']       ?? null;
$middleinitial  = $temp['middleinitial']  ?? null;
$contactnumber  = $temp['contactnumber']  ?? null;
$address        = $temp['address']        ?? null;
$email          = $temp['email']          ?? null;
$profileTemp    = $temp['profile']        ?? null;
$docTemp        = $temp['document']       ?? null;

if (!$username || !$passwordHash || !$firstname || !$lastname || !$email) {
    respond(false, "Incomplete registration data on server.");
}
if (empty($docTemp) || !file_exists($docTemp)) {
    respond(false, "Verification document missing on server. Please re-upload and register again.");
}

// ====== START DB TRANSACTION ======
$conn->begin_transaction();

try {
    // Double-check unique username/email
    $checkStmt = $conn->prepare("
        SELECT
            (SELECT COUNT(*) FROM seller WHERE seller_username = ?) +
            (SELECT COUNT(*) FROM buyer  WHERE buyer_username  = ?) AS unameCount,
            (SELECT COUNT(*) FROM seller WHERE seller_email    = ?) +
            (SELECT COUNT(*) FROM buyer  WHERE buyer_email     = ?) AS emailCount
    ");
    if (!$checkStmt) throw new Exception("DB prepare failed: " . $conn->error);

    $checkStmt->bind_param('ssss', $username, $username, $email, $email);
    $checkStmt->execute();
    $checkStmt->bind_result($unameCount, $emailCount);
    $checkStmt->fetch();
    $checkStmt->close();

    if ($unameCount > 0) throw new Exception("Username already taken.");
    if ($emailCount > 0) throw new Exception("Email already in use.");

    // Prepare directories
    $publicUploadsDir = __DIR__ . '/../LOGIN/uploads/';
    $permanentLegitDirName = 'Sellers Legitimacy Files/';
    $permanentLegitDir = $publicUploadsDir . $permanentLegitDirName;

    @mkdir($publicUploadsDir, 0777, true);
    @mkdir($permanentLegitDir, 0777, true);

    // Move profile image (optional)
    $finalProfileWebPath = null;
    if (!empty($profileTemp) && file_exists($profileTemp)) {
        $ext = pathinfo($profileTemp, PATHINFO_EXTENSION);
        $newName = 'profile_' . uniqid() . ($ext ? '.' . $ext : '');
        $dest = $publicUploadsDir . $newName;

        if (!@rename($profileTemp, $dest)) {
            if (!@copy($profileTemp, $dest)) throw new Exception('Failed to move profile image.');
            @unlink($profileTemp);
        }

        $finalProfileWebPath = 'uploads/' . $newName;
    }

    // Move legitimacy document
    $docExt = pathinfo($docTemp, PATHINFO_EXTENSION);
    $docName = 'legit_' . uniqid() . ($docExt ? '.' . $docExt : '');
    $docDest = $permanentLegitDir . $docName;

    if (!@rename($docTemp, $docDest)) {
        if (!@copy($docTemp, $docDest)) throw new Exception('Failed to move document.');
        @unlink($docTemp);
    }
    $finalDocumentWebPath = 'uploads/' . $permanentLegitDirName . $docName;

    // Insert seller
    $insertSql = "
        INSERT INTO seller (
            seller_username, seller_password, seller_firstname,
            seller_lastname, seller_middleInitial, seller_contactnumber,
            seller_address, seller_profileImage, seller_legitimacy, seller_email
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ";

    $stmt = $conn->prepare($insertSql);
    if (!$stmt) throw new Exception("DB prepare failed (insert): " . $conn->error);

    $stmt->bind_param(
        "ssssssssss",
        $username,
        $passwordHash,
        $firstname,
        $lastname,
        $middleinitial,
        $contactnumber,
        $address,
        $finalProfileWebPath,
        $finalDocumentWebPath,
        $email
    );

    if (!$stmt->execute()) {
        throw new Exception("Failed to create seller account: " . $stmt->error);
    }

    $seller_id = $stmt->insert_id;
    $stmt->close();

    // Insert seller_verification (best effort)
    $vStmt = $conn->prepare(
        "INSERT INTO seller_verification 
        (SELLER_ID, IS_VERIFIED, VERIFIED_BY, VERIFIED_AT, DECLINE_ID)
        VALUES (?, 0, NULL, NULL, NULL)"
    );
    if ($vStmt) {
        $vStmt->bind_param('i', $seller_id);
        $vStmt->execute();
        $vStmt->close();
    }

    // Insert plan (best effort)
    $planStmt = $conn->prepare("INSERT INTO users (seller_id, plan_id, status, next_billing)
                                VALUES (?, 1, 'active', NULL)");
    if ($planStmt) {
        $planStmt->bind_param('i', $seller_id);
        $planStmt->execute();
        $planStmt->close();
    }

    // Admin notification
    $notif = $conn->prepare("
        INSERT INTO admin_notifications (title, message, type, link)
        VALUES ('New Seller Verification Request',
                'A new seller has submitted documents for verification.',
                'verification', 'admin_verification.php')
    ");
    if ($notif) $notif->execute();

    // Remove temp registration
    unset($_SESSION[$key]);
    session_regenerate_id(true);

    // Commit
    $conn->commit();
} catch (Exception $e) {
    $conn->rollback();
    error_log("verify.php error: " . $e->getMessage());
    respond(false, "Verification failed: " . $e->getMessage());
}

// ====== SEND WELCOME EMAIL ======
try {
    $smtpHost = 'smtp.gmail.com';
    $smtpUser = 'hansenplanga@gmail.com';
    $smtpPass = 'bitdmxgqskdxtozj';
    $smtpPort = 587;
    $smtpName = 'SoleTech Carcar';

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $smtpHost;
    $mail->SMTPAuth = true;
    $mail->Username = $smtpUser;
    $mail->Password = $smtpPass;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = $smtpPort;

    $mail->setFrom($smtpUser, $smtpName);
    $mail->addAddress($email, $firstname . ' ' . $lastname);
    $mail->isHTML(true);
    $mail->Subject = 'Welcome to SoleTech Carcar!';
    $mail->Body = "
        <h3>Hello " . htmlspecialchars($firstname) . "!</h3>
        <p>Your account has been created. Our team will verify your documents and activate your account soon.</p>
        <p>— SoleTech Carcar Team</p>
    ";
    $mail->send();
} catch (Exception $ex) {
    error_log("Welcome email failed for seller_id={$seller_id}: " . $ex->getMessage());
}

// Close DB
$conn->close();

// SUCCESS
respond(true, "Verification successful. Account created.", [
    'seller_id' => $seller_id
]);
