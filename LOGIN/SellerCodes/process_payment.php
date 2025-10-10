<?php session_start();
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

// Get plan details 
$stmt = $pdo->prepare("SELECT * FROM subscription_plans WHERE id = ?");
$stmt->execute([$plan_id]);
$plan = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$plan) {
    die("Plan not found.");
}

// For now, mock payment as success 
$transaction_id = uniqid("TXN");
$payment_status = "success";

// Save payment record 
$stmt = $pdo->prepare(" INSERT INTO payments (user_id, plan_id, amount, payment_method, payment_status, transaction_id) VALUES (?, ?, ?, ?, ?, ?) ");
$stmt->execute([$user_id, $plan_id, $plan['price'], $payment_method, $payment_status, $transaction_id]);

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
$seller_stmt->execute([$user_id]);
$seller_row = $seller_stmt->fetch(PDO::FETCH_ASSOC);
$seller_name = $seller_row ? $seller_row['seller_name'] : 'Unknown Seller';

// Build message safely
$message = "$seller_name has purchased a $subscription_plan Plan";

// Insert into admin_notification
$stmt = $pdo->prepare("INSERT INTO admin_notifications (title, message, type, link)
                                        VALUES ('New Subscription Payment', ?, 'subscription', '/admin_subscription.php')
                                    ");
$stmt->execute([$message]);

$next_billing = date('Y-m-d', strtotime("+1 month"));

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

echo "<h1>Payment Successful!</h1>";
echo "<p>You are now subscribed to the {$plan['name']} plan.</p>";
echo "<a href='home.php'>Back to Dashboard</a>";
