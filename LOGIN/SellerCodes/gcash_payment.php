<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/API/log_activity.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php");
    exit;
}

$plan_id = $_GET['plan_id'] ?? null;
if (!$plan_id) die("Invalid plan.");

// Connect DB
try {
    $pdo = new PDO("mysql:host=localhost;dbname=capstone", "root", "1234");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// Get plan details
$stmt = $pdo->prepare("SELECT * FROM subscription_plans WHERE id = ?");
$stmt->execute([$plan_id]);
$plan = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$plan) die("Plan not found.");

// Validate amount
if ($plan['price'] < 100) {
    die("Error: Minimum amount is PHP 100.00. Current plan price: PHP " . $plan['price']);
}

// PayMongo API
$secretKey = trim("sk_test_5wD35dK3tKZtaLLVN5vd4pzK");
$baseUrl = "http://localhost:3000/LOGIN/SellerCodes";

$payload = [
    "data" => [
        "attributes" => [
            "line_items" => [[
                "currency" => "PHP",
                "amount" => intval($plan['price'] * 100), // Ensure integer
                "description" => "Subscription to " . $plan['name'],
                "name" => $plan['name'],
                "quantity" => 1
            ]],
            "payment_method_types" => ["gcash"],
            "success_url" => "$baseUrl/gcash_success.php?plan_id=$plan_id",
            "cancel_url" => "$baseUrl/gcash_cancel.php"
        ]
    ]
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "https://api.paymongo.com/v1/checkout_sessions");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "Authorization: Basic " . base64_encode($secretKey . ":")
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

// Check for cURL errors
if ($curlError) {
    die("cURL Error: " . $curlError);
}

$data = json_decode($response, true);

// Detailed error display
if ($httpCode !== 200 && $httpCode !== 201) {
    echo "<h3>PayMongo API Error</h3>";
    echo "<p><strong>HTTP Code:</strong> $httpCode</p>";
    echo "<p><strong>Response:</strong></p>";
    echo "<pre>" . print_r($data, true) . "</pre>";
    echo "<p><strong>Payload Sent:</strong></p>";
    echo "<pre>" . print_r($payload, true) . "</pre>";
    die();
}

// Success - proceed with checkout
if (isset($data['data']['attributes']['checkout_url'])) {
    $checkout_url = $data['data']['attributes']['checkout_url'];
    $session_id   = $data['data']['id'];
    
    // Save pending payment
    $stmt = $pdo->prepare("
        INSERT INTO payments (user_id, plan_id, amount, payment_method, payment_status, transaction_id, checkout_url) 
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $_SESSION['user_id'],
        $plan_id,
        $plan['price'],
        'gcash',
        'pending',
        $session_id,
        $checkout_url
    ]);
    logActivity(
        $_SESSION['user_id'],
        'seller',
        $_SESSION['username'] ?? 'Unknown',
        'Subscription Payment',
        'Initiated GCash payment for plan ID: ' . $plan_id . ' with session ID: ' . $session_id,
        'Subscription Management',
        'success'
    );
    // Redirect to PayMongo checkout page
    header("Location: $checkout_url");
    exit;
} else {
    echo "<h3>Unexpected Response Structure</h3>";
    echo "<pre>" . print_r($data, true) . "</pre>";
    die();
}
?>