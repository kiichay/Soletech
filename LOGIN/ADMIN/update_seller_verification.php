<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/API/log_activity.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php");
    exit;
}

$admin_id = $_SESSION['user_id'];
    
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../../vendor/autoload.php'; // adjust if needed

function sendVerificationEmail($email, $seller_name, $is_approved, $decline_reason = '')
{
    $mail = new PHPMailer(true);

    try {
        // SMTP settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'hansenplanga@gmail.com';     // Gmail
        $mail->Password   = 'bitdmxgqskdxtozj';          // App password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // Recipients
        $mail->setFrom('hansenplanga@gmail.com', 'SoleTech Admin');
        $mail->addAddress($email, $seller_name);

        $mail->isHTML(true);
        $mail->Subject = $is_approved ? "Account Verified - Welcome!" : "Account Verification Update";

        if ($is_approved) {
            $mail->Body = "
                <h2>Congratulations, {$seller_name}!</h2>
                <p>Your account has been successfully verified and approved.</p>
                <p>You can now start selling on our platform. Welcome aboard!</p>
                <p>Best regards,<br>The SoleTech Carcar Team</p>
            ";
        } else {
            $mail->Body = "
                <h2>Account Verification Update</h2>
                <p>Dear {$seller_name},</p>
                <p>We regret to inform you that your account verification has been rejected.</p>
                <p><strong>Reason:</strong> {$decline_reason}</p>
                <p>Please address the issues mentioned above and resubmit your application by sending the required documents to <strong>hansenplanga@gmail.com</strong>.</p>
                <p>Best regards,<br>The SoleTech Carcar Team</p>
            ";
        }

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Only POST requests allowed']);
    exit;
}

// Database connection
$conn = new mysqli("localhost", "root", "1234", "capstone");
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $conn->connect_error]);
    exit;
}

$seller_id = intval($_POST['seller_id'] ?? 0);
$action    = trim($_POST['action'] ?? '');

if ($seller_id <= 0 || !in_array($action, ['approve', 'decline'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit;
}

// Fetch seller info
$sellerQuery = "SELECT s.seller_email, s.seller_firstname, s.seller_lastname
                FROM seller s
                INNER JOIN seller_verification sv ON s.seller_id = sv.SELLER_ID
                WHERE sv.SELLER_ID = ?";
$stmt = $conn->prepare($sellerQuery);
$stmt->bind_param("i", $seller_id);
$stmt->execute();
$sellerData = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$sellerData) {
    echo json_encode(['success' => false, 'message' => 'Seller not found']);
    exit;
}

$seller_email = $sellerData['seller_email'];
$seller_name  = $sellerData['seller_firstname'] . " " . $sellerData['seller_lastname'];

if ($action === 'approve') {
    $sql = "UPDATE seller_verification
               SET IS_VERIFIED = 1,
                   VERIFIED_BY = ?,
                   VERIFIED_AT = NOW(),
                   DECLINE_ID = NULL
             WHERE SELLER_ID = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $admin_id, $seller_id);

    if ($stmt->execute()) {
        $emailSent = sendVerificationEmail($seller_email, $seller_name, true);
        echo json_encode([
            'success' => true,
            'message' => $emailSent ? 'Seller approved and email sent.' : 'Seller approved, but email failed.'
        ]);

        logActivity(
            $admin_id,
            'admin',
            $_SESSION['username'] ?? 'Unknown',
            'Seller Verification Approved',
            'Approved verification for seller ID: ' . $seller_id,
            'Verification Management',
            'success'
        );
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $stmt->error]);
    }
    $stmt->close();
} elseif ($action === 'decline') {
    $decline_reason = trim($_POST['reason'] ?? '');
    if (empty($decline_reason)) {
        echo json_encode(['success' => false, 'message' => 'Decline reason is required']);
        exit;
    }

    $conn->begin_transaction();
    try {
        // Insert decline reason
        $stmt = $conn->prepare("INSERT INTO decline_reasons (DECLINE_MESSAGE, DECLINE_CREATED) VALUES (?, NOW())");
        $stmt->bind_param("s", $decline_reason);
        $stmt->execute();
        $decline_id = $stmt->insert_id;
        $stmt->close();

        // Update verification
        $stmt = $conn->prepare("UPDATE seller_verification
                                   SET IS_VERIFIED = 0,
                                       VERIFIED_BY = ?,
                                       VERIFIED_AT = NOW(),
                                       DECLINE_ID = ?
                                 WHERE SELLER_ID = ?");
        $stmt->bind_param("iii", $admin_id, $decline_id, $seller_id);
        $stmt->execute();
        $stmt->close();

        $emailSent = sendVerificationEmail($seller_email, $seller_name, false, $decline_reason);

        $conn->commit();
        echo json_encode([
            'success' => true,
            'message' => $emailSent ? 'Seller declined and email sent.' : 'Seller declined, but email failed.'
        ]);


        logActivity(
            $admin_id,
            'admin',
            $_SESSION['username'] ?? 'Unknown',
            'Seller Verification Declined',
            'Declined verification for seller ID: ' . $seller_id . ' Reason: ' . $decline_reason,
            'Verification Management',
            'success'
        );

    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Transaction failed: ' . $e->getMessage()]);
    }
}

$conn->close();
