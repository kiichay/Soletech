<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php");
    exit;
}

$user_id = $_SESSION["user_id"];

$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Get all subscription plans with their features
    $stmt = $pdo->prepare("
        SELECT sp.*, GROUP_CONCAT(sf.feature SEPARATOR '|') as features
        FROM subscription_plans sp
        LEFT JOIN subscription_features sf ON sp.id = sf.plan_id
        GROUP BY sp.id
        ORDER BY sp.price ASC
    ");
    $stmt->execute();
    $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get current user subscription info
    $stmt = $pdo->prepare("
        SELECT u.plan_id, u.next_billing, u.status, sp.name as plan_name, sp.price
        FROM users u
        LEFT JOIN subscription_plans sp ON u.plan_id = sp.id
        WHERE u.seller_id = ?
    ");
    $stmt->execute([$user_id]);
    $user_subscription = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        'plans' => $plans,
        'current_subscription' => $user_subscription
    ]);
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
