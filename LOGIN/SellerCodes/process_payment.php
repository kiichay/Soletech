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

// Update user subscription 
$next_billing = date('Y-m-d', strtotime("+1 month"));
$stmt = $pdo->prepare("UPDATE users SET plan_id = ?, next_billing = ?, status = 'active' WHERE id = ?");
$stmt->execute([$plan_id, $next_billing, $user_id]);

echo "<h1>Payment Successful!</h1>";
echo "<p>You are now subscribed to the {$plan['name']} plan.</p>";
echo "<a href='home.php'>Back to Dashboard</a>";
