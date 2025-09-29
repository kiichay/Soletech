<?php
// cancel_order.php - Updated to handle cancel reasons
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

// Get the buyer ID
$buyer_id = $_SESSION['user_id'];

// Database connection
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_error) {
        throw new Exception('Database connection failed: ' . $conn->connect_error);
    }
    $conn->set_charset("utf8mb4");
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database connection error: ' . $e->getMessage()]);
    exit;
}

// Get and decode the JSON data from the request body
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode(['success' => false, 'message' => 'Invalid JSON: ' . json_last_error_msg()]);
    exit;
}

// Validate the checkout ID
$checkout_id = intval($data['checkout_id'] ?? 0);
if ($checkout_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid checkout ID']);
    exit;
}

// Get the cancel reason (optional)
$cancel_reason = trim($data['cancel_reason'] ?? '');

try {
    // First verify the checkout belongs to this buyer
    $verify_stmt = $conn->prepare("
        SELECT checkout_id FROM checkout 
        WHERE checkout_id = ? AND buyer_id = ?
    ");
    $verify_stmt->bind_param("is", $checkout_id, $buyer_id);
    $verify_stmt->execute();
    $verify_result = $verify_stmt->get_result();
    
    if ($verify_result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Order not found or not authorized']);
        exit;
    }
    $verify_stmt->close();
    
    // Update the checkout status with cancel reason
    $conn->begin_transaction();
    
    if (!empty($cancel_reason)) {
        $update_stmt = $conn->prepare("
            UPDATE checkout 
            SET status = 'Cancelled', 
                cancel_reason = ?,
                updated_at = CURRENT_TIMESTAMP
            WHERE checkout_id = ?
        ");
        $update_stmt->bind_param("si", $cancel_reason, $checkout_id);
    } else {
        $update_stmt = $conn->prepare("
            UPDATE checkout 
            SET status = 'Cancelled', updated_at = CURRENT_TIMESTAMP
            WHERE checkout_id = ?
        ");
        $update_stmt->bind_param("i", $checkout_id);
    }
    
    $update_stmt->execute();
    $update_stmt->close();
    
    $conn->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Order cancelled successfully'
    ]);
    
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode([
        'success' => false,
        'message' => 'Error cancelling order: ' . $e->getMessage()
    ]);
} finally {
    $conn->close();
}
?>