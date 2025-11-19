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

// ✅ Handle FormData (from multipart/form-data)
$checkout_id = isset($_POST['checkout_id']) ? intval($_POST['checkout_id']) : 0;
$rating = isset($_POST['rating']) ? floatval($_POST['rating']) : 0;
$review = isset($_POST['comment']) ? trim($_POST['comment']) : '';

// Validate rating (must be between 1 and 5)
if ($checkout_id <= 0 || $rating < 1 || $rating > 5) {
    echo json_encode(['success' => false, 'message' => 'Invalid rating data']);
    exit;
}

// ✅ CORRECTED: Proper path to feedback_reviews folder
$upload_dir = dirname(__DIR__) . '/uploads/feedback_reviews/';

// Create directory if it doesn't exist
if (!file_exists($upload_dir)) {
    if (!mkdir($upload_dir, 0755, true)) {
        echo json_encode([
            'success' => false, 
            'message' => 'Failed to create upload directory',
            'debug' => [
                'upload_dir' => $upload_dir,
                'current_dir' => __DIR__
            ]
        ]);
        exit;
    }
}

// ✅ Handle file uploads - FIXED ARRAY HANDLING
$uploaded_media = [];

// 🔧 FIX: Check if files exist and handle array properly
if (isset($_FILES['media']) && is_array($_FILES['media']['name'])) {
    $file_count = count($_FILES['media']['name']);
    
    $allowed_image_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    $allowed_video_types = ['video/mp4', 'video/mpeg', 'video/quicktime', 'video/x-msvideo'];
    $max_file_size = 10 * 1024 * 1024; // 10MB
    
    for ($i = 0; $i < $file_count; $i++) {
        // Skip if no file or upload error
        if (!isset($_FILES['media']['name'][$i]) || 
            $_FILES['media']['error'][$i] !== UPLOAD_ERR_OK ||
            empty($_FILES['media']['name'][$i])) {
            error_log("Skipping file index $i - No file or upload error");
            continue;
        }
        
        $filename = $_FILES['media']['name'][$i];
        $file_tmp = $_FILES['media']['tmp_name'][$i];
        $file_size = $_FILES['media']['size'][$i];
        $file_type = $_FILES['media']['type'][$i];
        
        // Validate file type
        if (!in_array($file_type, array_merge($allowed_image_types, $allowed_video_types))) {
            error_log("Invalid file type for $filename: $file_type");
            continue;
        }
        
        // Validate file size
        if ($file_size > $max_file_size) {
            error_log("File too large: $filename ($file_size bytes)");
            continue;
        }
        
        // Generate unique filename
        $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $new_filename = 'feedback_' . $buyer_id . '_' . time() . '_' . uniqid() . '.' . $file_ext;
        $destination = $upload_dir . $new_filename;
        
        if (move_uploaded_file($file_tmp, $destination)) {
            // ✅ Store RELATIVE path that works from buyer-checkout.php location
            $uploaded_media[] = [
                'path' => 'uploads/feedback_reviews/' . $new_filename,
                'type' => in_array($file_type, $allowed_image_types) ? 'image' : 'video',
                'size' => $file_size,
                'original_name' => $filename
            ];
            
            error_log("✅ Successfully uploaded: $new_filename");
        } else {
            error_log("❌ Failed to move uploaded file: $filename to $destination");
        }
    }
}

// Convert media array to JSON (or NULL if empty)
$media_json = !empty($uploaded_media) ? json_encode($uploaded_media) : null;

// 🔍 Debug log
error_log("Media JSON to store: " . ($media_json ?? 'NULL'));
error_log("Files uploaded count: " . count($uploaded_media));

try {
    // Step 1: Verify the checkout belongs to this buyer and is in "Completed-Order" status
    $verify_query = "SELECT checkout_id, buyer_id, status, has_feedback FROM checkout 
                     WHERE checkout_id = ? AND buyer_id = ?";
    $verify_stmt = $conn->prepare($verify_query);
    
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
    
    // Check if order status is "Completed-Order"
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
    
    // Step 2: Get all products from this checkout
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
    
    $current_datetime = date('Y-m-d H:i:s');
    
    // Step 3: Insert feedback for each product
    $feedback_count = 0;
    $products_rated = [];
    
    while ($product_row = $products_result->fetch_assoc()) {
        $shoe_id = $product_row['product_id'];
        
        // Check if feedback already exists
        $check_query = "SELECT feedback_id FROM feedbacks 
                        WHERE buyer_id = ? AND shoe_id = ?";
        $check_stmt = $conn->prepare($check_query);
        $check_stmt->bind_param("ii", $buyer_id, $shoe_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            // Update existing feedback
            $update_query = "UPDATE feedbacks 
                            SET rating = ?, review = ?, feedback_media = ?, updated_at = ? 
                            WHERE buyer_id = ? AND shoe_id = ?";
            $update_stmt = $conn->prepare($update_query);
            $update_stmt->bind_param("dsssii", $rating, $review, $media_json, $current_datetime, $buyer_id, $shoe_id);
            
            if ($update_stmt->execute()) {
                $feedback_count++;
                $products_rated[] = $shoe_id;
                error_log("✅ Updated feedback for shoe_id: $shoe_id with media");
            }
            $update_stmt->close();
        } else {
            // Insert new feedback
            $insert_query = "INSERT INTO feedbacks 
                            (buyer_id, shoe_id, rating, review, feedback_media, feedback_date, created_at, updated_at) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $insert_stmt = $conn->prepare($insert_query);
            $insert_stmt->bind_param("iidsssss", 
                $buyer_id, 
                $shoe_id, 
                $rating, 
                $review,
                $media_json,
                $current_datetime, 
                $current_datetime, 
                $current_datetime
            );
            
            if ($insert_stmt->execute()) {
                $feedback_count++;
                $products_rated[] = $shoe_id;
                error_log("✅ Inserted feedback for shoe_id: $shoe_id with media");
            } else {
                error_log("❌ Failed to insert feedback for shoe_id $shoe_id: " . $insert_stmt->error);
            }
            $insert_stmt->close();
        }
        
        $check_stmt->close();
    }
    
    $products_stmt->close();
    
    // Step 4: Mark checkout as rated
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
                'feedback_count' => $feedback_count,
                'media_uploaded' => count($uploaded_media),
                'media_files' => $uploaded_media
            ]
        ]);
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Failed to save feedback. No products were rated.'
        ]);
    }
    
} catch (Exception $e) {
    error_log("Rating submission error: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Error saving feedback: ' . $e->getMessage()
    ]);
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>