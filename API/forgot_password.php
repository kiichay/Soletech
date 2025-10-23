<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$servername = "localhost";
$db_username = "root";
$db_password = "1234";
$dbname = "capstone";

$conn = new mysqli($servername, $db_username, $db_password, $dbname);
if ($conn->connect_error) {
    echo json_encode(["status" => "error", "message" => "Database connection failed."]);
    exit();
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../vendor/autoload.php';

// Get JSON or form data
$input = json_decode(file_get_contents("php://input"), true);
$email = $input['email'] ?? $_POST['email'] ?? '';

if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(["status" => "error", "message" => "Invalid or missing email."]);
    exit();
}

// 🧍 Check in buyer table
$buyerQuery = $conn->query("SELECT buyer_password AS password, buyer_firstname AS name FROM buyer WHERE buyer_email = '$email'");
if ($buyerQuery && $buyerQuery->num_rows > 0) {
    $user = $buyerQuery->fetch_assoc();
    $role = "Buyer";
} else {
    // 🏪 Check in seller table
    $sellerQuery = $conn->query("SELECT seller_password AS password, seller_firstname AS name FROM seller WHERE seller_email = '$email'");
    if ($sellerQuery && $sellerQuery->num_rows > 0) {
        $user = $sellerQuery->fetch_assoc();
        $role = "Seller";
    } else {
        echo json_encode(["status" => "error", "message" => "Email not found in records."]);
        exit();
    }
}

// 📧 Send password via email
$mail = new PHPMailer(true);
try {
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'hansenplanga@gmail.com';
    $mail->Password   = 'bitdmxgqskdxtozj'; // ⚠️ Use Gmail App Password
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;

    $mail->setFrom('hansenplanga@gmail.com', 'SoleTech Support');
    $mail->addAddress($email);

    $mail->isHTML(true);
    $mail->Subject = "Your $role Account Password";
    $mail->Body    = "
        <p>Hello <b>{$user['name']}</b>,</p>
        <p>We received a request to retrieve your password for your <b>$role</b> account.</p>
        <p>Your password is: <b>{$user['password']}</b></p>
        <br>
        <p>Please keep it safe and consider changing it once you log in.</p>
        <p>— SoleTech Team</p>
    ";

    $mail->send();
    echo json_encode([
        "status" => "success",
        "message" => "Password sent successfully to $email for your $role account."
    ]);
} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => "Email sending failed: " . $mail->ErrorInfo]);
}
