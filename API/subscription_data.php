<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *"); // For mobile app access (adjust for security)
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// --- Optional: If you’re still using PHP session authentication ---
session_start();
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized: No user session found.'
    ]);
    exit;
}

$user_id = $_SESSION['user_id'];

// --- Database connection ---
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // --- Get all subscription plans ---
    $stmt = $pdo->prepare("
        SELECT sp.*, GROUP_CONCAT(sf.feature SEPARATOR '|') AS features
        FROM subscription_plans sp
        LEFT JOIN subscription_features sf ON sp.id = sf.plan_id
        GROUP BY sp.id
        ORDER BY sp.price ASC
    ");
    $stmt->execute();
    $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // --- Get current user subscription ---
    $stmt = $pdo->prepare("
        SELECT 
            u.plan_id, 
            u.next_billing, 
            u.status, 
            sp.name AS plan_name, 
            sp.price
        FROM users u
        LEFT JOIN subscription_plans sp ON u.plan_id = sp.id
        WHERE u.seller_id = ?
    ");
    $stmt->execute([$user_id]);
    $user_subscription = $stmt->fetch(PDO::FETCH_ASSOC);

    // --- Return JSON Response ---
    echo json_encode([
        'success' => true,
        'plans' => $plans,
        'current_subscription' => $user_subscription
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}
