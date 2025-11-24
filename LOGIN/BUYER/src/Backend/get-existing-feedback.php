<?php
// get-existing-feedback.php - Fetch buyer's own feedback for editing
header('Content-Type: application/json');
session_start();

// Get buyer ID from session
$buyer_id = null;
if (isset($_SESSION['buyer_id'])) {
    $buyer_id = $_SESSION['buyer_id'];
} elseif (isset($_SESSION['user_id'])) {
    $buyer_id = $_SESSION['user_id'];
} elseif (isset($_SESSION['login'])) {
    $buyer_id = $_SESSION['login'];
}

if (!$buyer_id) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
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
        throw new Exception('Database connection failed');
    }
    $conn->set_charset("utf8mb4");
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit;
}

// Get checkout_id from request
$checkout_id = isset($_GET['checkout_id']) ? intval($_GET['checkout_id']) : 0;

if ($checkout_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid checkout ID']);
    exit;
}

try {
    // Get product IDs from this checkout
    $products_query = "SELECT DISTINCT product_id FROM checkout_items WHERE checkout_id = ?";
    $products_stmt = $conn->prepare($products_query);
    $products_stmt->bind_param("i", $checkout_id);
    $products_stmt->execute();
    $products_result = $products_stmt->get_result();
    
    if ($products_result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'No products found']);
        exit;
    }
    
    $product_ids = [];
    while ($row = $products_result->fetch_assoc()) {
        $product_ids[] = $row['product_id'];
    }
    $products_stmt->close();
    
    // Get existing feedback for the first product
    $feedback_query = "SELECT rating, review, feedback_media, last_edited_at 
                       FROM feedbacks 
                       WHERE buyer_id = ? AND shoe_id = ? 
                       LIMIT 1";
    $feedback_stmt = $conn->prepare($feedback_query);
    $feedback_stmt->bind_param("ii", $buyer_id, $product_ids[0]);
    $feedback_stmt->execute();
    $feedback_result = $feedback_stmt->get_result();
    
    if ($feedback_result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'No feedback found']);
        exit;
    }
    
    $feedback = $feedback_result->fetch_assoc();
    $feedback_stmt->close();
    
    // Parse media JSON
    $media = [];
    if (!empty($feedback['feedback_media'])) {
        $media = json_decode($feedback['feedback_media'], true);
        if (!$media) $media = [];
    }
    
    echo json_encode([
        'success' => true,
        'feedback' => [
            'rating' => floatval($feedback['rating']),
            'review' => $feedback['review'],
            'media' => $media,
            'last_edited_at' => $feedback['last_edited_at']
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Get feedback error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error fetching feedback']);
} finally {
    $conn->close();
}
?>