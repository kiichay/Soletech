<?php
// connected sa buyer-checkout.php
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not authenticated']);
    exit;
}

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

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['checkout_id'])) {
    echo json_encode(['success' => false, 'message' => 'Checkout ID is required']);
    exit;
}

$checkout_id = $input['checkout_id'];

try {
    // First verify that this order belongs to the current user and is in "To Receive" status
    $verify_stmt = $conn->prepare("
        SELECT checkout_id, status, buyer_id 
        FROM checkout 
        WHERE checkout_id = ? AND buyer_id = ? AND status = 'To Receive'
    ");
    $verify_stmt->bind_param("is", $checkout_id, $buyer_id);
    $verify_stmt->execute();
    $verify_result = $verify_stmt->get_result();
    
    if ($verify_result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Order not found or cannot be marked as received']);
        exit;
    }
    
    $verify_stmt->close();
    
    // Update the order status to "Completed"
    $update_stmt = $conn->prepare("
        UPDATE checkout 
        SET status = 'Completed', updated_at = NOW() 
        WHERE checkout_id = ? AND buyer_id = ?
    ");
    $update_stmt->bind_param("is", $checkout_id, $buyer_id);
    
    if ($update_stmt->execute()) {
        if ($update_stmt->affected_rows > 0) {
            echo json_encode([
                'success' => true, 
                'message' => 'Order marked as received successfully',
                'checkout_id' => $checkout_id
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'No changes made to order status']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update order status']);
    }
    
    $update_stmt->close();
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error updating order: ' . $e->getMessage()]);
} finally {
    $conn->close();
}
?>