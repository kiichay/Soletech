<?php
// File: forgotpass.php


$servername = "localhost";
$db_username = "root";
$db_password = "1234";
$dbname = "capstone";

$conn = new mysqli($servername, $db_username, $db_password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require __DIR__ . '/../vendor/autoload.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userEmail = filter_var($_POST['email'], FILTER_VALIDATE_EMAIL);

    if ($userEmail) {
        $result = $conn->query("SELECT buyer_password FROM buyer WHERE buyer_email = '$userEmail'");
        $password = $result->fetch_assoc()['buyer_password'] ?? null;

        if ($password) {
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'hansenplanga@gmail.com';
                $mail->Password   = 'bitdmxgqskdxtozj';
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = 587;

                $mail->setFrom('hansenplanga@gmail.com', 'Admin');
                $mail->addAddress($userEmail);

                $mail->isHTML(true);
                $mail->Subject = 'Your Password';
                $mail->Body    = "Hello,<br><br>Your password is: <b>$password</b>";

                $mail->send();
                echo json_encode(["status" => "success", "message" => "Password sent successfully to $userEmail"]);
            } catch (Exception $e) {
                echo json_encode(["status" => "error", "message" => $mail->ErrorInfo]);
            }
        } else {
            echo json_encode(["status" => "error", "message" => "Email not found in records."]);
        }
    } else {
        echo json_encode(["status" => "error", "message" => "Invalid email address."]);
    }
}
?>
