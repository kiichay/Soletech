<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php");
    exit;
}

$plan_id = $_GET['plan_id'] ?? null;
if (!$plan_id) die("Invalid plan.");

// Connect DB
$pdo = new PDO("mysql:host=localhost;dbname=capstone", "root", "1234");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Get plan details
$stmt = $pdo->prepare("SELECT * FROM subscription_plans WHERE id = ?");
$stmt->execute([$plan_id]);
$plan = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$plan) die("Plan not found.");

// PayMongo API
$secretKey = "sk_test_5wD35dK3tKZtaLLVN5vd4pzK"; // replace with live when ready

$payload = [
    "data" => [
        "attributes" => [
            "line_items" => [[
                "currency" => "PHP",
                "amount" => $plan['price'] * 100, // PayMongo expects centavos
                "description" => "Subscription to " . $plan['name'],
                "name" => $plan['name'],
                "quantity" => 1
            ]],
            "payment_method_types" => ["gcash"],
            // ✅ just pass plan_id, session id will be looked up from DB
            "success_url" => "http://localhost:3000/LOGIN/SellerCodes/gcash_success.php?plan_id=$plan_id",
            "cancel_url" => "http://localhost:3000/LOGIN/SellerCodes/gcash_cancel.php"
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
curl_close($ch);

$data = json_decode($response, true);

if (isset($data['data']['attributes']['checkout_url'])) {
    $checkout_url = $data['data']['attributes']['checkout_url'];
    $session_id   = $data['data']['id']; // ✅ save this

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
        $session_id,  // ✅ saved
        $checkout_url
    ]);

    // Redirect to PayMongo checkout page
    header("Location: $checkout_url");
    exit;
} else {
    die("Error creating GCash checkout: " . $response);
}
