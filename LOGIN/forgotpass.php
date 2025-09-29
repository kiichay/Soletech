
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>

<?php
// File: send_password.php

$servername = "localhost";
$db_username = "root"; // Your database username
$db_password = "1234";     // Your database password
$dbname = "capstone"; // Your database name

// Create connection
$conn = new mysqli($servername, $db_username, $db_password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}



use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../vendor/autoload.php';



// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userEmail = filter_var($_POST['email'], FILTER_VALIDATE_EMAIL);

    
    if ($userEmail) {
        // Generate random password
        $result = "SELECT buyer_password FROM buyer WHERE buyer_email = '$userEmail'";
        $password = $conn->query($result);
        $password = $password->fetch_assoc()['buyer_password'];

        $mail = new PHPMailer(true);

        try {
            // SMTP config
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'hansenplanga@gmail.com'; // Replace
            $mail->Password   = 'bitdmxgqskdxtozj';   // Use Gmail App Password
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;

            // Sender/recipient
            $mail->setFrom('hansenplanga@gmail.com', 'Admin');
            $mail->addAddress($userEmail);

            // Content
            $mail->isHTML(true);
            $mail->Subject = 'Your Password';
            $mail->Body    = "Hello,<br><br>Your new password is: <b>$password</b>";

            $mail->send();
            $msg = "Password sent successfully to $userEmail";
        } catch (Exception $e) {
            $msg = "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
        }
    } else {
        $msg = "Invalid email address.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Send Password</title>
</head>
<body>
    <h2>Send Password via Email</h2>
    <form method="post">
        <label for="email">Enter Gmail:</label>
        <input type="email" name="email" id="email" required>
        <button type="submit">Send Password</button>
    </form>
    <?php if (!empty($msg)) echo "<p>$msg</p>"; ?>
</body>
</html>
