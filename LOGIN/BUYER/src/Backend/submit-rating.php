<?php
// submit-rating.php
ini_set('display_errors', 1);
ini_set('log_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');
session_start();

// Get the buyer ID from session - CHECK ALL POSSIBLE SESSION VARIABLES
$buyer_id = null;
if (isset($_SESSION['buyer_id'])) {
    $buyer_id = $_SESSION['buyer_id'];
} elseif (isset($_SESSION['user_id'])) {
    $buyer_id = $_SESSION['user_id'];
} elseif (isset($_SESSION['login'])) {
    $buyer_id = $_SESSION['login'];
}

// Check if user is logged in
if (!$buyer_id) {
    echo json_encode([
        'success' => false, 
        'message' => 'User not logged in',
        'debug' => [
            'session_exists' => session_id() ? true : false,
            'session_vars' => array_keys($_SESSION)
        ]
    ]);
    exit;
}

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

// Get JSON data from request
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Check if JSON is valid
if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode(['success' => false, 'message' => 'Invalid request data']);
    exit;
}

// Get and validate the data
$checkout_id = isset($data['checkout_id']) ? intval($data['checkout_id']) : 0;
$rating = isset($data['rating']) ? floatval($data['rating']) : 0;
$review = isset($data['comment']) ? trim($data['comment']) : '';

// Validate rating (must be between 1 and 5)
if ($checkout_id <= 0 || $rating < 1 || $rating > 5) {
    echo json_encode(['success' => false, 'message' => 'Invalid rating data']);
    exit;
}

try {
    // Step 1: Verify the checkout belongs to this buyer and is in "Completed-Order" status
    $verify_query = "SELECT checkout_id, buyer_id, status, has_feedback FROM checkout 
                     WHERE checkout_id = ? AND buyer_id = ?";
    $verify_stmt = $conn->prepare($verify_query);
    
    // Determine if buyer_id is string or integer
    $buyer_id_str = (string)$buyer_id;
    $verify_stmt->bind_param("is", $checkout_id, $buyer_id_str);
    $verify_stmt->execute();
    $verify_result = $verify_stmt->get_result();
    
    if ($verify_result->num_rows === 0) {
        echo json_encode([
            'success' => false, 
            'message' => 'Order not found',
            'debug' => [
                'checkout_id' => $checkout_id,
                'buyer_id' => $buyer_id
            ]
        ]);
        $verify_stmt->close();
        exit;
    }
    
    $order = $verify_result->fetch_assoc();
    $order_status = $order['status'];
    $has_feedback = $order['has_feedback'];
    
    // Check if already rated
    if ($has_feedback == 1) {
        echo json_encode([
            'success' => false, 
            'message' => 'You have already rated this order'
        ]);
        $verify_stmt->close();
        exit;
    }
    
    // Check if order status is "Completed-Order" (the status after clicking "Received")
    if ($order_status !== 'Completed-order') {
        echo json_encode([
            'success' => false, 
            'message' => 'Order not completed yet. Current status: ' . $order_status,
            'debug' => [
                'checkout_id' => $checkout_id,
                'current_status' => $order_status,
                'expected_status' => 'Completed-order'
            ]
        ]);
        $verify_stmt->close();
        exit;
    }
    
    $verify_stmt->close();
    
    // Step 2: Get all products (shoe_ids) from this checkout
    $products_query = "SELECT DISTINCT product_id FROM checkout_items 
                       WHERE checkout_id = ?";
    $products_stmt = $conn->prepare($products_query);
    $products_stmt->bind_param("i", $checkout_id);
    $products_stmt->execute();
    $products_result = $products_stmt->get_result();
    
    if ($products_result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'No products found in this order']);
        $products_stmt->close();
        exit;
    }
    
    // Get current datetime
    $current_datetime = date('Y-m-d H:i:s');
    
    // Step 3: Insert feedback for each product in the order
    $feedback_count = 0;
    $products_rated = [];
    
    while ($product_row = $products_result->fetch_assoc()) {
        $shoe_id = $product_row['product_id'];
        
        // Check if feedback already exists for this buyer and product
        $check_query = "SELECT feedback_id FROM feedbacks 
                        WHERE buyer_id = ? AND shoe_id = ?";
        $check_stmt = $conn->prepare($check_query);
        $check_stmt->bind_param("ii", $buyer_id, $shoe_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            // Update existing feedback
            $update_query = "UPDATE feedbacks 
                            SET rating = ?, review = ?, updated_at = ? 
                            WHERE buyer_id = ? AND shoe_id = ?";
            $update_stmt = $conn->prepare($update_query);
            $update_stmt->bind_param("dssii", $rating, $review, $current_datetime, $buyer_id, $shoe_id);
            
            if ($update_stmt->execute()) {
                $feedback_count++;
                $products_rated[] = $shoe_id;
            }
            $update_stmt->close();
        } else {
            // Insert new feedback
            $insert_query = "INSERT INTO feedbacks 
                            (buyer_id, shoe_id, rating, review, feedback_date, created_at, updated_at) 
                            VALUES (?, ?, ?, ?, ?, ?, ?)";
            $insert_stmt = $conn->prepare($insert_query);
            $insert_stmt->bind_param("iidssss", 
                $buyer_id, 
                $shoe_id, 
                $rating, 
                $review, 
                $current_datetime, 
                $current_datetime, 
                $current_datetime
            );
            
            if ($insert_stmt->execute()) {
                $feedback_count++;
                $products_rated[] = $shoe_id;
            } else {
                error_log("Failed to insert feedback for shoe_id $shoe_id: " . $insert_stmt->error);
            }
            $insert_stmt->close();
        }
        
        $check_stmt->close();
    }
    
    $products_stmt->close();
    
    // Step 4: Mark the checkout as rated (has_feedback = 1)
    if ($feedback_count > 0) {
        $update_checkout_query = "UPDATE checkout SET has_feedback = 1 WHERE checkout_id = ?";
        $update_checkout_stmt = $conn->prepare($update_checkout_query);
        $update_checkout_stmt->bind_param("i", $checkout_id);
        $update_checkout_stmt->execute();
        $update_checkout_stmt->close();
    }
    
    // Success response
    if ($feedback_count > 0) {
        echo json_encode([
            'success' => true, 
            'message' => 'Thank you for your feedback!',
            'data' => [
                'buyer_id' => $buyer_id,
                'checkout_id' => $checkout_id,
                'products_rated' => $products_rated,
                'feedback_count' => $feedback_count
            ]
        ]);
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Failed to save feedback. No products were rated.'
        ]);
    }
    
} catch (Exception $e) {
    // Error response
    error_log("Rating submission error: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Error saving feedback: ' . $e->getMessage()
    ]);
} finally {
    // Close database connection
    if (isset($conn)) {
        $conn->close();
    }
}
?>