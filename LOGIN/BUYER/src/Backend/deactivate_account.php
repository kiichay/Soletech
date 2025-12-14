<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/API/log_activity.php';
// Check if user is logged in as buyer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'buyer') {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Not authenticated as buyer']);
    exit;
}

// Database connection
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['password'])) {
    echo json_encode(['success' => false, 'error' => 'Password is required']);
    exit;
}

$buyer_id = $_SESSION['user_id'];
$passwordInput = $input['password'];

try {
    // Verify password
    $stmt = $pdo->prepare("SELECT buyer_password FROM buyer WHERE buyer_id = ?");
    $stmt->execute([$buyer_id]);
    $buyer = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$buyer) {
        echo json_encode(['success' => false, 'error' => 'User not found']);
        exit;
    }
    
    // Check if password is hashed or plain text
    $isHashed = (strlen($buyer['buyer_password']) === 60 && strpos($buyer['buyer_password'], '$2y$') === 0);
    
    $passwordCorrect = false;
    
    if ($isHashed) {
        // Use password_verify for hashed passwords
        $passwordCorrect = password_verify($passwordInput, $buyer['buyer_password']);
    } else {
        // Direct comparison for plain text passwords
        $passwordCorrect = ($passwordInput === $buyer['buyer_password']);
    }
    
    if (!$passwordCorrect) {
        echo json_encode(['success' => false, 'error' => 'Incorrect password']);
        exit;
    }
    
    // Begin transaction
    $pdo->beginTransaction();
    
    try {
        // Update buyer account_status to 'Inactive'
        $updateStmt = $pdo->prepare("UPDATE buyer SET account_status = 'Inactive' WHERE buyer_id = ?");
        $updateStmt->execute([$buyer_id]);
        
        // Insert deactivation record into status_account for tracking
        $trackStmt = $pdo->prepare("
            INSERT INTO status_account (status, status_date, seller_id, buyer_id) 
            VALUES ('Inactive', NOW(), NULL, ?)
        ");
        $trackStmt->execute([$buyer_id]);
        
        // Commit transaction
        $pdo->commit();
        
        // Clear session
        session_destroy();
        
        logActivity(
            $buyer_id,
            'buyer',
            $_SESSION['username'] ?? 'Unknown',
            'Account Deactivation',
            'Deactivated account for buyer ID: ' . $buyer_id,
            'Account Deactivation',
            'success'
            );

        echo json_encode([
            'success' => true,
            'message' => 'Your account has been deactivated successfully. You can reactivate it by logging in again.'
        ]);
        
    } catch (Exception $e) {
        // Rollback on error
        $pdo->rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    error_log("Deactivation error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Failed to deactivate account: ' . $e->getMessage()]);
}
?>