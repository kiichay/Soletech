<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php"); // redirect if not logged in
    exit;
}

$admin_id = $_SESSION['user_id'];

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// PHPMailer setup
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../../vendor/autoload.php'; // path to Composer autoload.php

function sendVerificationEmail($email, $seller_name, $is_approved, $decline_reason = '')
{
    $mail = new PHPMailer(true);

    try {
        // SMTP settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'hansenplanga@gmail.com';     // 🔹 your Gmail address
        $mail->Password   = 'bitdmxgqskdxtozj';  // 🔹 Gmail App Password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // Recipients
        $mail->setFrom('hansenplanga@gmail.com', 'SoleTech Admin');
        $mail->addAddress($email, $seller_name);

        // Email format
        $mail->isHTML(true);
        $mail->Subject = $is_approved ? "Account Verified - Welcome!" : "Account Verification Update";

        if ($is_approved) {
            $mail->Body = "
                <h2>Congratulations, {$seller_name}!</h2>
                <p>Your seller account has been successfully verified and approved.</p>
                <p>You can now start selling on our platform. Welcome aboard!</p>
                <p>Best regards,<br>The SoleTech Team</p>
            ";
        } else {
            $mail->Body = "
                <h2>Account Verification Update</h2>
                <p>Dear {$seller_name},</p>
                <p>Unfortunately, your seller account verification has been rejected.</p>
                <p><strong>Reason:</strong> {$decline_reason}</p>
                <p>You may resubmit your application after addressing the mentioned issues.</p>
                <p>Best regards,<br>The SoleTech Team</p>
            ";
        }

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $servername = "localhost";
    $username   = "root";
    $password   = "1234";
    $dbname     = "capstone";

    $conn = new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_error) {
        echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $conn->connect_error]);
        exit;
    }

    if (!isset($_POST['seller_id']) || !isset($_POST['action'])) {
        echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
        exit;
    }

    $seller_id = intval($_POST['seller_id']);
    $action    = trim($_POST['action']);

    if ($seller_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid seller ID']);
        exit;
    }

    // Fetch seller info
    $sellerQuery = "SELECT s.seller_email, s.seller_firstname, s.seller_lastname 
                    FROM seller s 
                    INNER JOIN seller_verification sv ON s.seller_id = sv.SELLER_ID 
                    WHERE sv.SELLER_ID = ?";
    $sellerStmt = $conn->prepare($sellerQuery);
    $sellerStmt->bind_param("i", $seller_id);
    $sellerStmt->execute();
    $sellerResult = $sellerStmt->get_result();

    if ($sellerResult->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Seller not found']);
        exit;
    }

    $sellerData   = $sellerResult->fetch_assoc();
    $seller_email = $sellerData['seller_email'];
    $seller_name  = $sellerData['seller_firstname'] . " " . $sellerData['seller_lastname'];
    $sellerStmt->close();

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
            if ($emailSent) {
                echo json_encode(['success' => true, 'message' => 'Approve successful! Verification email sent.']);
            } else {
                echo json_encode(['success' => true, 'message' => 'Approve successful! (Email sending failed)']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $stmt->error]);
        }
        $stmt->close();
    } elseif ($action === 'decline') {
        $reason = $_POST['reason'] ?? '';

        $conn->begin_transaction();

        try {
            $sqlReason = "INSERT INTO decline_reasons (DECLINE_MESSAGE, DECLINE_CREATED) VALUES (?, NOW())";
            $stmtReason = $conn->prepare($sqlReason);
            if (!$stmtReason) {
                throw new Exception('Prepare failed (decline_reasons): ' . $conn->error);
            }
            $stmtReason->bind_param("s", $reason);
            $stmtReason->execute();
            $decline_id = $stmtReason->insert_id;
            $stmtReason->close();

            $sqlVerification = "UPDATE seller_verification 
                                   SET IS_VERIFIED = 0,
                                       VERIFIED_BY = ?,
                                       VERIFIED_AT = NOW(),
                                       DECLINE_ID = ?
                                 WHERE SELLER_ID = ?";
            $stmtVerification = $conn->prepare($sqlVerification);
            if (!$stmtVerification) {
                throw new Exception('Prepare failed (seller_verification): ' . $conn->error);
            }
            $stmtVerification->bind_param("iii", $admin_id, $decline_id, $seller_id);
            $stmtVerification->execute();
            $stmtVerification->close();

            $emailSent = sendVerificationEmail($seller_email, $seller_name, false, $reason);

            $conn->commit();
            if ($emailSent) {
                echo json_encode(['success' => true, 'message' => 'Decline successful! Notification email sent.']);
            } else {
                echo json_encode(['success' => true, 'message' => 'Decline successful! (Email sending failed)']);
            }
        } catch (Exception $e) {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }

    $conn->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Only POST method allowed']);
}
