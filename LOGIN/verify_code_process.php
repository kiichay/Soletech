<?php
// verify_code.php
// Accepts POST 'code' and completes registration if the code matches.
// Returns JSON { success: bool, message: string }

session_start();
include '../API/log_activity.php';
header('Content-Type: application/json; charset=utf-8');

function json_error($msg, $httpStatus = 400)
{
    http_response_code($httpStatus);
    echo json_encode(['success' => false, 'message' => $msg]);
    exit;
}
function json_success($msg, $data = [])
{
    echo json_encode(array_merge(['success' => true, 'message' => $msg], $data));
    exit;
}

// 1) Validate input
$input_code = trim($_POST['code'] ?? '');
if ($input_code === '') {
    json_error('No code provided', 400);
}

// 2) Ensure temp registration exists
if (empty($_SESSION['temp_registration']) || !is_array($_SESSION['temp_registration'])) {
    json_error('No pending registration found. Please register first.', 400);
}
$temp = $_SESSION['temp_registration'];

// 3) Validate code
$expected = (string)($temp['verification_code'] ?? '');
if ($expected === '' || $input_code !== (string)$expected) {
    // log mismatch server-side for debugging (do NOT expose the code to client)
    error_log("verify_code mismatch: expected={$expected}, received={$input_code}, session_exists=" . (isset($_SESSION['temp_registration']) ? '1' : '0'));
    json_error('Invalid verification code', 400);
}

// 4) DB connection
$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '1234';
$dbName = 'capstone';

$conn = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
if ($conn->connect_error) {
    json_error('Database connection failed: ' . $conn->connect_error, 500);
}
$conn->set_charset('utf8mb4');

// 6) Prepare filesystem destinations (create directories if needed)
$publicUploadsDir = __DIR__ . '/uploads/'; // server-side path
$legitDirName = 'Sellers Legitimacy Files/';
$permanentLegitDir = $publicUploadsDir . $legitDirName;

if (!is_dir($publicUploadsDir) && !@mkdir($publicUploadsDir, 0777, true)) {
    json_error('Failed to create uploads directory on server', 500);
}
if (!is_dir($permanentLegitDir) && !@mkdir($permanentLegitDir, 0777, true)) {
    json_error('Failed to create legality documents directory', 500);
}

// 7) Move files from temp storage to permanent storage
$finalProfilePath = null;
if (!empty($temp['profileImage']) && file_exists($temp['profileImage'])) {
    $ext = pathinfo($temp['profileImage'], PATHINFO_EXTENSION);
    $newName = 'profile_' . uniqid() . ($ext ? '.' . $ext : '');
    $dest = $publicUploadsDir . $newName;
    if (!@rename($temp['profileImage'], $dest)) {
        if (!@copy($temp['profileImage'], $dest)) {
            json_error('Failed to move profile image', 500);
        }
        @unlink($temp['profileImage']);
    }
    // store relative web path (adjust if your public path differs)
    $finalProfilePath = 'uploads/' . $newName;
}

// Document (required)
if (empty($temp['document']) || !file_exists($temp['document'])) {
    json_error('Verification document missing on server. Please re-upload and register again.', 500);
}
$docExt = pathinfo($temp['document'], PATHINFO_EXTENSION);
$docName = 'legit_' . uniqid() . ($docExt ? '.' . $docExt : '');
$docDest = $permanentLegitDir . $docName;
if (!@rename($temp['document'], $docDest)) {
    if (!@copy($temp['document'], $docDest)) {
        json_error('Failed to move legitimacy document', 500);
    }
    @unlink($temp['document']);
}
$finalDocumentPath = 'uploads/' . $legitDirName . $docName;

// 8) Insert seller into DB (prepared statement)
// $hashedPassword = password_hash($temp['password'], PASSWORD_DEFAULT);
$hashedPassword = $temp['password'];

$insertSql = "INSERT INTO seller (seller_username, seller_password, seller_firstname, seller_lastname, seller_middleInitial, seller_contactnumber, seller_address, seller_profileImage, seller_legitimacy, seller_email)
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = $conn->prepare($insertSql);
if (!$stmt) {
    json_error('Database error (prepare insert): ' . $conn->error, 500);
}

$profileValue = $finalProfilePath ?? null;
$docValue = $finalDocumentPath;

$stmt->bind_param(
    "ssssssssss",
    $temp['username'],
    $hashedPassword,
    $temp['firstname'],
    $temp['lastname'],
    $temp['middleinitial'],
    $temp['contactnumber'],
    $temp['address'],
    $profileValue,
    $docValue,
    $temp['email']
);

if (!$stmt->execute()) {
    // cleanup moved files on failure
    if ($finalProfilePath && file_exists($publicUploadsDir . basename($finalProfilePath))) {
        @unlink($publicUploadsDir . basename($finalProfilePath));
    }
    if ($docDest && file_exists($docDest)) {
        @unlink($docDest);
    }
    json_error('Failed to create account: ' . $stmt->error, 500);
}

// Get inserted seller id
$seller_id = $stmt->insert_id;

// 9) Insert into seller_verification table (read-only verification record)
$sqlVerification = "INSERT INTO seller_verification (SELLER_ID, IS_VERIFIED, VERIFIED_BY, VERIFIED_AT, DECLINE_ID) VALUES (?, 0, NULL, NULL, NULL)";
$stmtVerification = $conn->prepare($sqlVerification);
if ($stmtVerification) {
    $stmtVerification->bind_param("i", $seller_id);
    $stmtVerification->execute();
    $stmtVerification->close();
} // non-fatal if fails; we'll log server-side
else {
    error_log("seller_verification prepare failed: " . $conn->error);
}

// 10) Insert default plan into users (if table exists)
$sellerPlanSql = "INSERT INTO users (seller_id, plan_id, status, next_billing) VALUES (?, 1, 'active', NULL)";
$stmtPlan = $conn->prepare($sellerPlanSql);
if ($stmtPlan) {
    $stmtPlan->bind_param("i", $seller_id);
    $stmtPlan->execute();
    $stmtPlan->close();
} else {
    error_log("users plan insert prepare failed: " . $conn->error);
}

// 11) Notify admin: insert into admin_notifications
$notifSql = "INSERT INTO admin_notifications (title, message, type, link) VALUES (?, ?, ?, ?)";
$notifTitle = 'New Seller Verification Request';
$notifMessage = 'A new seller has submitted documents for verification.';
$notifType = 'verification';
$notifLink = 'admin_verification.php';
$stmtNotif = $conn->prepare($notifSql);
if ($stmtNotif) {
    $stmtNotif->bind_param("ssss", $notifTitle, $notifMessage, $notifType, $notifLink);
    $stmtNotif->execute();
    $stmtNotif->close();
} else {
    error_log("admin_notifications insert failed: " . $conn->error);
}

// ---------------------- Send welcome/greeting email (best-effort) ----------------------
try {
    // load PHPMailer if installed via composer
    if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
        require_once __DIR__ . '/../vendor/autoload.php';
    }

    // Only attempt if PHPMailer class exists
    if (class_exists('\PHPMailer\PHPMailer\PHPMailer')) {
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'hansenplanga@gmail.com';
        $mail->Password = 'bitdmxgqskdxtozj';
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('hansenplanga@gmail.com', 'SoleTech Carcar');
        $mail->addAddress($temp['email'], $temp['firstname'] . ' ' . $temp['lastname']);
        $mail->isHTML(true);
        $mail->Subject = 'Welcome to SoleTech Carcar!';
        $mail->Body = "
            <h2>Hello " . htmlspecialchars($temp['firstname']) . "!</h2>
            <p>Your account has been successfully registered on <strong>SoleTech Carcar</strong>.</p>
            <p>Please wait for our team to verify your account before you can log in and start using the platform.</p>
            <p>We’re excited to have you on board!</p>
            <br><p>— The SoleTech Carcar Team</p>
        ";
        $mail->send();
    } else {
        error_log('PHPMailer not installed; skipping welcome email.');
    }
} catch (Exception $e) {
    // Log error but do not fail the user flow
    error_log("Welcome email failed: " . ($e->getMessage() ?? 'unknown'));
}
// -------------------------------------------------------------------------------------

logActivity(
    0,
    'guest',
    $temp['username'],
    'Seller Registration',
    'New seller registered with username: ' . $temp['username'],
    'Seller Registration Page',
    'success'
);

// 12) Finalize: cleanup session and set success message
unset($_SESSION['temp_registration'], $_SESSION['show_verify_modal']);
$_SESSION['success'] = "Seller account created successfully! You may now log in.";

// close seller insert stmt and conn
$stmt->close();
$conn->close();

// 13) Return JSON success
json_success('Verification successful. Account created.');
