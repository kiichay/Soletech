<?php
// === Database connection ===
$servername = "localhost";
$db_username = "root";
$db_password = "1234";
$dbname = "capstone";

$conn = new mysqli($servername, $db_username, $db_password, $dbname);
if ($conn->connect_error) {
    die(json_encode(["status" => "error", "message" => "Database connection failed."]));
}

// === PHPMailer setup ===
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../vendor/autoload.php';
include '../../API/log_activity.php';
// === Main logic ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userEmail = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);

    if (!$userEmail) {
        echo json_encode(["status" => "error", "message" => "Invalid email address."]);
        exit;
    }

    // 🔍 Check Buyer table first
    $buyerQuery = $conn->query("SELECT buyer_password AS password, buyer_firstname AS name FROM buyer WHERE buyer_email = '$userEmail'");
    if ($buyerQuery && $buyerQuery->num_rows > 0) {
        $user = $buyerQuery->fetch_assoc();
        $role = "Buyer";
    } else {
        // 🔍 Then check Seller table
        $sellerQuery = $conn->query("SELECT seller_password AS password, seller_firstname AS name FROM seller WHERE seller_email = '$userEmail'");
        if ($sellerQuery && $sellerQuery->num_rows > 0) {
            $user = $sellerQuery->fetch_assoc();
            $role = "Seller";
        } else {
            echo json_encode(["status" => "error", "message" => "Email not found in Buyer or Seller records."]);
            exit;
        }
    }

    // === Send Email ===
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'hansenplanga@gmail.com'; // your Gmail
        $mail->Password   = 'bitdmxgqskdxtozj';       // Gmail App Password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('hansenplanga@gmail.com', 'SoleTech Admin');
        $mail->addAddress($userEmail);

        $mail->isHTML(true);
        $mail->Subject = "Your $role Account Password";
        $mail->Body    = "
            <p>Hello <b>{$user['name']}</b>,</p>
            <p>We received a request to retrieve your password for your <b>$role</b> account.</p>
            <p>Your password is: <b>{$user['password']}</b></p>
            <br>
            <p>Please keep it safe and consider changing it after login.</p>
            <p>— SoleTech Carcar Team</p>
        ";

        $mail->send();
        echo json_encode([
            "status" => "success",
            "message" => "Password sent successfully to $userEmail ($role account)."
        ]);
    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => "Mailer Error: " . $mail->ErrorInfo]);
    }
}
