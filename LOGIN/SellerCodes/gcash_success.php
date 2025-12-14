<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/API/log_activity.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php");
    exit;
}

// === SEND EMAIL NOTIFICATION (PHPMailer) ===
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../../vendor/autoload.php'; // adjust path to your PHPMailer autoload


$seller_id = $_SESSION['user_id'];

$user_id = $_SESSION['user_id'];
$plan_id = $_GET['plan_id'] ?? null;

if (!$plan_id) {
    die("<div class='card error'><h2>Invalid request.</h2></div>");
}

// DB connection
$pdo = new PDO("mysql:host=localhost;dbname=capstone", "root", "1234");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Check if plan exists
$planCheck = $pdo->prepare("SELECT id FROM subscription_plans WHERE id = ?");
$planCheck->execute([$plan_id]);
if (!$planCheck->fetch()) {
    echo "<div class='card error'><h2>Subscription plan not found. Please contact admin support.</h2></div>";
    exit;
}

// Get latest checkout_session_id from payments table
$stmt = $pdo->prepare("SELECT transaction_id 
                       FROM payments 
                       WHERE user_id = ? AND plan_id = ? 
                       ORDER BY id DESC LIMIT 1");
$stmt->execute([$user_id, $plan_id]);
$payment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$payment) {
    echo "<div class='card error'><h2>No pending payment found.</h2></div>";
    exit;
}

$session_id = $payment['transaction_id'];

// PayMongo secret key
$secretKey = "sk_test_5wD35dK3tKZtaLLVN5vd4pzK";

// Verify checkout session with PayMongo
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "https://api.paymongo.com/v1/checkout_sessions/$session_id");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "Authorization: Basic " . base64_encode($secretKey . ":")
]);
$response = curl_exec($ch);
curl_close($ch);

$data = json_decode($response, true);

logActivity(
    $seller_id,
    'seller',
    $_SESSION['username'] ?? 'Unknown',
    'Subscription Payment',
    'Subscription payment verified for plan ID: ' . $plan_id . ' with session ID: ' . $session_id,
    'Subscription Management',
    'success'
);

// HTML & CSS for design
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Subscription Verification</title>
    <link href="https://fonts.googleapis.com/css?family=Poppins:400,600&display=swap" rel="stylesheet">
    <style>
        body {
            background: #f6f4f2;
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
            margin: 0;
        }

        .center {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 80vh;
        }

        .card {
            background: #fff;
            box-shadow: 0 4px 20px rgba(90, 61, 43, 0.1);
            border-radius: 16px;
            padding: 2.5rem 2rem;
            max-width: 400px;
            margin: auto;
            text-align: center;
            border-left: 6px solid #b08968;
        }

        .card h1 {
            color: #5a3d2b;
            font-size: 1.65rem;
            margin-bottom: 10px;
        }

        .card p {
            color: #7a5a47;
            margin-bottom: 1.2rem;
            font-size: 1.1rem;
        }

        .card a {
            display: inline-block;
            padding: 10px 22px;
            background: #b08968;
            color: #fff;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: background 0.2s;
        }

        .card a:hover {
            background: #5a3d2b;
        }

        .error h2 {
            color: #c0392b;
            margin-bottom: 0.8em;
        }

        .error {
            border-left-color: #c0392b;
        }

        .status-completed {
            color: #2ecc71;
            font-weight: 600;
        }

        .status-pending {
            color: #e67e22;
            font-weight: 600;
        }

        .status-cancelled {
            color: #c0392b;
            font-weight: 600;
        }

        pre {
            text-align: left;
            background: #f0e6d2;
            padding: 1em;
            border-radius: 6px;
            font-size: 0.95em;
            margin-top: 1em;
            overflow-x: auto;
        }
    </style>
</head>

<body>
    <div class="center">
        <?php
        // Check if valid response from PayMongo
        if (isset($data['data']['attributes']['payment_intent']['attributes']['status'])) {
            $status = $data['data']['attributes']['payment_intent']['attributes']['status'];

            if ($status === "succeeded") {
                // Mark payment as success
                $stmt = $pdo->prepare("UPDATE payments 
                               SET payment_status = 'success' 
                               WHERE transaction_id = ?");
                $stmt->execute([$session_id]);

                // Fetch subscription plan name
                $plan_stmt = $pdo->prepare("SELECT name FROM subscription_plans WHERE id = ?");
                $plan_stmt->execute([$plan_id]);
                $plan_row = $plan_stmt->fetch(PDO::FETCH_ASSOC);
                $subscription_plan = $plan_row ? $plan_row['name'] : 'Unknown';

                // Fetch seller name
                $seller_stmt = $pdo->prepare("SELECT CONCAT(
                                                UCASE(LEFT(seller_firstname, 1)), 
                                                LCASE(SUBSTRING(seller_firstname, 2)), 
                                                ' ', 
                                                UCASE(LEFT(seller_lastname, 1)), 
                                                LCASE(SUBSTRING(seller_lastname, 2))
                                            ) AS seller_name
                                            FROM seller
                                            WHERE seller_id = ?
                                        ");
                $seller_stmt->execute([$seller_id]);
                $seller_row = $seller_stmt->fetch(PDO::FETCH_ASSOC);
                $seller_name = $seller_row ? $seller_row['seller_name'] : 'Unknown Seller';

                // Build message safely
                $message = "$seller_name has purchased a $subscription_plan Plan";

                // Insert into admin_notification
                $stmt = $pdo->prepare("INSERT INTO admin_notifications (title, message, type, link)
                                        VALUES ('New Subscription Payment', ?, 'subscription', 'admin_subscription.php')
                                    ");
                $stmt->execute([$message]);



                // Calculate next billing date
                $next_billing = date('Y-m-d', strtotime("+1 month"));

                // Check if user exists
                $userCheck = $pdo->prepare("SELECT seller_id FROM users WHERE seller_id = ?");
                $userCheck->execute([$user_id]);
                if ($userCheck->fetch()) {
                    // Update existing user
                    $stmt = $pdo->prepare("UPDATE users 
                                   SET plan_id = ?, next_billing = ?, status = 'active' 
                                   WHERE seller_id = ?");
                    $stmt->execute([$plan_id, $next_billing, $user_id]);
                } else {
                    // Insert new user (minimal fields, expand if needed)
                    $stmt = $pdo->prepare("INSERT INTO users (seller_id, plan_id, next_billing, status) VALUES (?, ?, ?, 'active')");
                    $stmt->execute([$user_id, $plan_id, $next_billing]);
                }
                // Fetch seller email
                $email_stmt = $pdo->prepare("SELECT seller_email FROM seller WHERE seller_id = ?");
                $email_stmt->execute([$seller_id]);
                $email_row = $email_stmt->fetch(PDO::FETCH_ASSOC);
                $seller_email = $email_row ? $email_row['seller_email'] : null;

                if ($seller_email) {
                    $mail = new PHPMailer(true);
                    try {
                        // Server settings
                        $mail->isSMTP();
                        $mail->Host       = 'smtp.gmail.com';
                        $mail->SMTPAuth   = true;
                        $mail->Username   = 'hansenplanga@gmail.com'; // your Gmail
                        $mail->Password   = 'bitdmxgqskdxtozj'; // Gmail App Password
                        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                        $mail->Port       = 587;

                        // Sender & recipient
                        $mail->setFrom('hansenplanga@gmail.com', 'SoleTech Carcar');
                        $mail->addAddress($seller_email, $seller_name);

                        // Email content
                        $mail->isHTML(true);
                        $mail->Subject = 'Thank You for Subscribing to SoleTech Carcar!';
                        $mail->Body    = "
                    <div style='font-family: Poppins, sans-serif; background: #f8f5f2; padding: 20px; border-radius: 12px;'>
                        <h2 style='color: #5a3d2b;'>Subscription Confirmation</h2>
                        <p>Dear <strong>{$seller_name}</strong>,</p>
                        <p>We’re thrilled to inform you that your payment was successfully processed.</p>
                        <p>You are now subscribed to the <strong>{$subscription_plan}</strong> Plan. 🎉</p>
                        <p>Your next billing date is on <strong>{$next_billing}</strong>.</p>
                        <br>
                        <p style='color: #7a5a47;'>Thank you for trusting <strong>SoleTech Carcar</strong>!<br>
                        We look forward to helping you grow your business.</p>
                        <br>
                        <p>Best regards,<br>
                        <strong>The SoleTech Carcar Team</strong></p>
                    </div>
                ";

                        $mail->send();
                    } catch (Exception $e) {
                        error_log("PHPMailer Error: " . $mail->ErrorInfo);
                    }
                }
                echo "<div class='card'>
            <h1 class='status-completed'>✅ GCash Payment Successful!</h1>
            <p>You are now subscribed to this plan.<br>Thank you for your payment.</p>
            <a href='home.php'>Back to Dashboard</a>
        </div>";
            } else {
                $pretty = "<div class='card'>
            <h1 class='status-pending'>⚠️ Payment not completed!</h1>
            <p>Status: <span class='status-pending'>" . htmlspecialchars($status) . "</span></p>
            <a href='home.php'>Back to Dashboard</a>
        </div>";
                echo $pretty;
            }
        } else {
            $resp = htmlspecialchars($response);
            echo "<div class='card error'>
        <h2>⚠️ Could not verify payment with PayMongo.</h2>
        <pre>{$resp}</pre>
    </div>";
        }
        ?>
    </div>
</body>

</html>