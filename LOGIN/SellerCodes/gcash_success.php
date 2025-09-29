<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$plan_id = $_GET['plan_id'] ?? null;

if (!$plan_id) {
    die("Invalid request.");
}

// DB connection
$pdo = new PDO("mysql:host=localhost;dbname=capstone", "root", "1234");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// ✅ Get the latest checkout_session_id from payments table
$stmt = $pdo->prepare("SELECT transaction_id 
                       FROM payments 
                       WHERE user_id = ? AND plan_id = ? 
                       ORDER BY id DESC LIMIT 1");
$stmt->execute([$user_id, $plan_id]);
$payment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$payment) {
    die("No pending payment found.");
}

$session_id = $payment['transaction_id'];

// PayMongo secret key
$secretKey = "sk_test_5wD35dK3tKZtaLLVN5vd4pzK";

// ✅ Verify checkout session with PayMongo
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

// ✅ Check if valid response
if (isset($data['data']['attributes']['payment_intent']['status'])) {
    $status = $data['data']['attributes']['payment_intent']['status'];

    if ($status === "succeeded") {
        // Mark payment as success
        $stmt = $pdo->prepare("UPDATE payments 
                               SET payment_status = 'success' 
                               WHERE transaction_id = ?");
        $stmt->execute([$session_id]);

        // Activate subscription
        $next_billing = date('Y-m-d', strtotime("+1 month"));
        $stmt = $pdo->prepare("UPDATE users 
                               SET plan_id = ?, next_billing = ?, status = 'active' 
                               WHERE id = ?");
        $stmt->execute([$plan_id, $next_billing, $user_id]);

        echo "<h1>✅ GCash Payment Successful!</h1>";
        echo "<p>You are now subscribed.</p>";
        echo "<a href='home.php'>Back to Dashboard</a>";
    } else {
        echo "<h1>⚠️ Payment not completed!</h1>";
        echo "<p>Status: " . htmlspecialchars($status) . "</p>";
        echo "<a href='home.php'>Back to Dashboard</a>";
    }
} else {
    echo "<h1>⚠️ Could not verify payment with PayMongo.</h1>";
    echo "<pre>" . htmlspecialchars($response) . "</pre>";
}
