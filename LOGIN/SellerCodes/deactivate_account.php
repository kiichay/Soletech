<?php
session_start();

// Check if user is logged in as seller
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'seller') {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Not authenticated as seller']);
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

$seller_id = $_SESSION['user_id'];
$passwordInput = $input['password'];

try {
    // Verify password (plain text comparison)
    $stmt = $pdo->prepare("SELECT seller_password FROM seller WHERE seller_id = ?");
    $stmt->execute([$seller_id]);
    $seller = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$seller) {
        echo json_encode(['success' => false, 'error' => 'User not found']);
        exit;
    }
    
    // Plain text password comparison
    if ($passwordInput !== $seller['seller_password']) {
        echo json_encode(['success' => false, 'error' => 'Incorrect password']);
        exit;
    }
    
    // Check if seller already has an active deactivation record
    $checkStmt = $pdo->prepare("
        SELECT account_status_id 
        FROM status_account 
        WHERE seller_id = ? AND status = 'Inactive' 
        ORDER BY status_date DESC 
        LIMIT 1
    ");
    $checkStmt->execute([$seller_id]);
    $existingRecord = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existingRecord) {
        echo json_encode(['success' => false, 'error' => 'Account is already deactivated']);
        exit;
    }
    
    // Insert deactivation record into status_account table
    // Use NULL for buyer_id since this is a seller deactivation
    $stmt = $pdo->prepare("
        INSERT INTO status_account (status, status_date, seller_id, buyer_id) 
        VALUES ('Inactive', NOW(), ?, NULL)
    ");
    $stmt->execute([$seller_id]);
    
    // Get the inserted account_status_id
    $account_status_id = $pdo->lastInsertId();
    
    // Clear session
    session_destroy();
    
    echo json_encode([
        'success' => true,
        'message' => 'Your account has been deactivated successfully. You can reactivate it by logging in again.',
        'account_status_id' => $account_status_id
    ]);
    
} catch (Exception $e) {
    error_log("Deactivation error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Failed to deactivate account: ' . $e->getMessage()]);
}
?>