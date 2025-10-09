<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION["user_id"];
$input = json_decode(file_get_contents('php://input'), true);

$action = $input['action'] ?? 'subscribe'; // subscribe, cancel, reactivate
$plan_id = $input['plan_id'] ?? null;

$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($action === 'cancel') {
        // Cancel subscription (keep plan_id but set status)
        $stmt = $pdo->prepare("
            UPDATE users 
            SET status = 'cancelled', next_billing = NULL 
            WHERE seller_id = ?
        ");
        $stmt->execute([$user_id]);
    } elseif ($action === 'reactivate') {
        // Get current plan_id
        $stmt = $pdo->prepare("SELECT plan_id FROM users WHERE seller_id = ?");
        $stmt->execute([$user_id]);
        $currentPlan = $stmt->fetchColumn();

        if (!$currentPlan) {
            http_response_code(400);
            echo json_encode(['error' => 'No plan to reactivate']);
            exit;
        }

        $next_billing = date('Y-m-d', strtotime('+1 month'));
        $stmt = $pdo->prepare("
            UPDATE users 
            SET status = 'active', next_billing = ? 
            WHERE seller_id = ?
        ");
        $stmt->execute([$next_billing, $user_id]);
    } else {
        // Subscribe to new plan
        if (!$plan_id) {
            http_response_code(400);
            echo json_encode(['error' => 'Plan ID required for subscription']);
            exit;
        }

        $next_billing = date('Y-m-d', strtotime('+1 month'));
        $stmt = $pdo->prepare("
            UPDATE users 
            SET plan_id = ?, status = 'active', next_billing = ? 
            WHERE seller_id = ?
        ");
        $stmt->execute([$plan_id, $next_billing, $user_id]);
    }

    echo json_encode(['success' => true, 'message' => 'Subscription updated successfully']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
