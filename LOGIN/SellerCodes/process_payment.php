<?php
session_start();
include '../../API/log_activity.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$plan_id = $_POST['plan_id'] ?? null;
$payment_method = $_POST['payment_method'] ?? null;

if (!$plan_id || !$payment_method) {
    die("Invalid request.");
}

$pdo = new PDO("mysql:host=localhost;dbname=capstone", "root", "1234");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// === 1. Get Plan Details ===
$stmt = $pdo->prepare("SELECT * FROM subscription_plans WHERE id = ?");
$stmt->execute([$plan_id]);
$plan = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$plan) {
    die("Plan not found.");
}

// === 2. Mock Payment Success ===
$transaction_id = uniqid("TXN");
$payment_status = "success";

// === 3. Save Payment Record ===
$stmt = $pdo->prepare("
    INSERT INTO payments (user_id, plan_id, amount, payment_method, payment_status, transaction_id) 
    VALUES (?, ?, ?, ?, ?, ?)
");
$stmt->execute([$user_id, $plan_id, $plan['price'], $payment_method, $payment_status, $transaction_id]);

// Log payment
logActivity(
    $user_id,
    'seller',
    $_SESSION['username'] ?? 'Unknown',
    'Payment',
    'Paid ₱' . $plan['price'] . ' for subscription plan: ' . $plan['name'] . ' - Method: ' . $payment_method,
    'process_payment.php',
    'success'
);

// === 4. Get Plan Name for Notifications ===
$subscription_plan = $plan['name'] ?? 'Unknown';

// === 5. Fetch Seller Name ===
$seller_stmt = $pdo->prepare("
    SELECT CONCAT(
        UCASE(LEFT(seller_firstname, 1)), 
        LCASE(SUBSTRING(seller_firstname, 2)), 
        ' ', 
        UCASE(LEFT(seller_lastname, 1)), 
        LCASE(SUBSTRING(seller_lastname, 2))
    ) AS seller_name
    FROM seller
    WHERE seller_id = ?
");
$seller_stmt->execute([$user_id]);
$seller_row = $seller_stmt->fetch(PDO::FETCH_ASSOC);
$seller_name = $seller_row ? $seller_row['seller_name'] : 'Unknown Seller';

// === 6. Create Admin Notification ===
$message = "$seller_name has purchased a $subscription_plan Plan";
$stmt = $pdo->prepare("
    INSERT INTO admin_notifications (title, message, type, link)
    VALUES ('New Subscription Payment', ?, 'subscription', '/admin_subscription.php')
");
$stmt->execute([$message]);

// === 7. Update or Insert User Subscription ===
$next_billing = date('Y-m-d', strtotime("+1 month"));

$userCheck = $pdo->prepare("SELECT seller_id FROM users WHERE seller_id = ?");
$userCheck->execute([$user_id]);

if ($userCheck->fetch()) {
    // Update existing subscription
    $stmt = $pdo->prepare("
        UPDATE users 
        SET plan_id = ?, next_billing = ?, status = 'active' 
        WHERE seller_id = ?
    ");
    $stmt->execute([$plan_id, $next_billing, $user_id]);
} else {
    // Insert new user subscription
    $stmt = $pdo->prepare("
        INSERT INTO users (seller_id, plan_id, next_billing, status) 
        VALUES (?, ?, ?, 'active')
    ");
    $stmt->execute([$user_id, $plan_id, $next_billing]);
}

// === 8. Update Session Plan Immediately ===
$_SESSION['plan'] = $subscription_plan;

// === 9. Display Confirmation ===
// === 9. Display Confirmation with Design ===
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful</title>

    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: #f4f6f9;
            margin: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }

        .success-card {
            background: #ffffff;
            width: 420px;
            padding: 35px;
            border-radius: 20px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.10);
            text-align: center;
            animation: fadeIn 0.5s ease-in-out;
        }

        .success-icon {
            font-size: 65px;
            color: #28a745;
            margin-bottom: 10px;
        }

        h1 {
            margin: 10px 0;
            font-size: 28px;
            color: #333;
            font-weight: 700;
        }

        p {
            font-size: 16px;
            color: #555;
            margin-bottom: 25px;
        }

        a.button {
            background: #28a745;
            color: #fff;
            padding: 12px 24px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 600;
            transition: background 0.3s ease;
        }

        a.button:hover {
            background: #218838;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>

</head>

<body>

    <div class="success-card">
        <div class="success-icon">✔</div>
        <h1>Payment Successful!</h1>
        <p>You are now subscribed to the <strong><?= htmlspecialchars($plan['name']); ?></strong> plan.</p>
        <a href="home.php" class="button">Back to Dashboard</a>
    </div>

</body>

</html>
<?php
exit;
