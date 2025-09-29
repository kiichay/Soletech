<?php
// submit_rating.php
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

// Validate the data
$checkout_id = intval($data['checkout_id'] ?? 0);
$rating = intval($data['rating'] ?? 0);
$comment = trim(strip_tags($data['comment'] ?? ''));

if ($checkout_id <= 0 || $rating <= 0 || $rating > 5) {
    echo json_encode(['success' => false, 'message' => 'Invalid data provided']);
    exit;
}

try {
    // First verify the checkout belongs to this buyer
    $verify_stmt = $conn->prepare("
        SELECT checkout_id FROM checkout 
        WHERE checkout_id = ? AND buyer_id = ? AND status = 'Completed'
    ");
    $verify_stmt->bind_param("is", $checkout_id, $buyer_id);
    $verify_stmt->execute();
    $verify_result = $verify_stmt->get_result();
    
    if ($verify_result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Order not found or not eligible for rating']);
        exit;
    }
    $verify_stmt->close();
    
    // Check if you have a ratings table - if not, create one
    // This is just an example - you would need to create the ratings table in your schema
    
    // For this example, we'll assume you have a ratings table with the following structure:
    // CREATE TABLE ratings (
    //     rating_id INT AUTO_INCREMENT PRIMARY KEY,
    //     checkout_id INT NOT NULL,
    //     buyer_id VARCHAR(100) NOT NULL,
    //     rating INT NOT NULL,
    //     comment TEXT,
    //     created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    //     FOREIGN KEY (checkout_id) REFERENCES checkout(checkout_id)
    // );
    
    $conn->begin_transaction();
    
    // Check if rating already exists
    $check_stmt = $conn->prepare("
        SELECT rating_id FROM ratings 
        WHERE checkout_id = ? AND buyer_id = ?
    ");
    $check_stmt->bind_param("is", $checkout_id, $buyer_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        // Update existing rating
        $row = $check_result->fetch_assoc();
        $rating_id = $row['rating_id'];
        
        $update_stmt = $conn->prepare("
            UPDATE ratings 
            SET rating = ?, comment = ?
            WHERE rating_id = ?
        ");
        $update_stmt->bind_param("isi", $rating, $comment, $rating_id);
        $update_stmt->execute();
        $update_stmt->close();
    } else {
        // Insert new rating
        $insert_stmt = $conn->prepare("
            INSERT INTO ratings (checkout_id, buyer_id, rating, comment) 
            VALUES (?, ?, ?, ?)
        ");
        $insert_stmt->bind_param("isis", $checkout_id, $buyer_id, $rating, $comment);
        $insert_stmt->execute();
        $insert_stmt->close();
    }
    
    $check_stmt->close();
    $conn->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Rating submitted successfully'
    ]);
    
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode([
        'success' => false,
        'message' => 'Error submitting rating: ' . $e->getMessage()
    ]);
} finally {
    $conn->close();
}