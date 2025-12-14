<?php
// submit-rating.php
ini_set('display_errors', 1);
ini_set('log_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/API/log_activity.php';

// Get the buyer ID from session
$buyer_id = null;
if (isset($_SESSION['buyer_id'])) {
    $buyer_id = $_SESSION['buyer_id'];
} elseif (isset($_SESSION['user_id'])) {
    $buyer_id = $_SESSION['user_id'];
} elseif (isset($_SESSION['login'])) {
    $buyer_id = $_SESSION['login'];
}

if (!$buyer_id) {
    echo json_encode([
        'success' => false, 
        'message' => 'User not logged in'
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
        throw new Exception('Database connection failed: ' .  $conn->connect_error);
    }
    $conn->set_charset("utf8mb4");
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database connection error']);
    exit;
}

// Handle FormData
$checkout_id = isset($_POST['checkout_id']) ?  intval($_POST['checkout_id']) : 0;
$rating = isset($_POST['rating']) ? floatval($_POST['rating']) : 0;
$review = isset($_POST['comment']) ? trim($_POST['comment']) : '';
$is_edit = isset($_POST['is_edit']) && $_POST['is_edit'] === 'true';

// Validate rating
if ($checkout_id <= 0 || $rating < 1 || $rating > 5) {
    echo json_encode(['success' => false, 'message' => 'Invalid rating data']);
    exit;
}

// Upload directory
$upload_dir = dirname(__DIR__) . '/uploads/feedback_reviews/';

if (!file_exists($upload_dir)) {
    if (!mkdir($upload_dir, 0755, true)) {
        echo json_encode(['success' => false, 'message' => 'Failed to create upload directory']);
        exit;
    }
}

// Handle file uploads
$uploaded_media = [];

if (isset($_FILES['media']) && is_array($_FILES['media']['name'])) {
    $file_count = count($_FILES['media']['name']);
    
    $allowed_image_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    $allowed_video_types = ['video/mp4', 'video/mpeg', 'video/quicktime', 'video/x-msvideo'];
    $max_file_size = 10 * 1024 * 1024; // 10MB
    
    for ($i = 0; $i < $file_count; $i++) {
        if (! isset($_FILES['media']['name'][$i]) || 
            $_FILES['media']['error'][$i] !== UPLOAD_ERR_OK ||
            empty($_FILES['media']['name'][$i])) {
            continue;
        }
        
        $filename = $_FILES['media']['name'][$i];
        $file_tmp = $_FILES['media']['tmp_name'][$i];
        $file_size = $_FILES['media']['size'][$i];
        $file_type = $_FILES['media']['type'][$i];
        
        if (!in_array($file_type, array_merge($allowed_image_types, $allowed_video_types))) {
            continue;
        }
        
        if ($file_size > $max_file_size) {
            continue;
        }
        
        $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $new_filename = 'feedback_' . $buyer_id . '_' . time() . '_' . uniqid() . '.' . $file_ext;
        $destination = $upload_dir . $new_filename;
        
        if (move_uploaded_file($file_tmp, $destination)) {
            $uploaded_media[] = [
                'path' => 'uploads/feedback_reviews/' .  $new_filename,
                'type' => in_array($file_type, $allowed_image_types) ? 'image' : 'video',
                'size' => $file_size,
                'original_name' => $filename
            ];
        }
    }
}

// Handle media merging for edits
// $final_media_json = null;

// if ($is_edit) {
//     // Get existing media
//     $existing_media_query = "SELECT feedback_media FROM feedbacks WHERE buyer_id = ? AND shoe_id IN (SELECT product_id FROM checkout_items WHERE checkout_id = ?) LIMIT 1";
//     $existing_stmt = $conn->prepare($existing_media_query);
//     $existing_stmt->bind_param("ii", $buyer_id, $checkout_id);
//     $existing_stmt->execute();
//     $existing_result = $existing_stmt->get_result();
    
//     if ($existing_result->num_rows > 0) {
//         $existing_row = $existing_result->fetch_assoc();
//         $existing_media = json_decode($existing_row['feedback_media'], true);
        
//         if (is_array($existing_media) && !empty($existing_media)) {
//             // Merge existing media with new uploads
//             $uploaded_media = array_merge($existing_media, $uploaded_media);
//         }
//     }
//     $existing_stmt->close();
// }

// $final_media_json = ! empty($uploaded_media) ? json_encode($uploaded_media) : null;

// Get existing media to keep (if editing)
$existing_media_to_keep = [];
if ($is_edit && isset($_POST['existing_media'])) {
    $decoded = json_decode($_POST['existing_media'], true);
    if (is_array($decoded)) {
        foreach ($decoded as $path) {
            // Reconstruct the media object
            $existing_media_to_keep[] = [
                'path' => $path,
                'type' => strpos($path, '.mp4') !== false ? 'video' : 'image',
                'size' => 0
            ];
        }
    }
}

// Merge existing media to keep + new uploads
$final_media_json = null;
$all_media = array_merge($existing_media_to_keep, $uploaded_media);

if (!empty($all_media)) {
    $final_media_json = json_encode($all_media);
}

try {
    // Verify checkout
    $verify_query = "SELECT checkout_id, buyer_id, status, has_feedback FROM checkout 
                     WHERE checkout_id = ? AND buyer_id = ? ";
    $verify_stmt = $conn->prepare($verify_query);
    
    $buyer_id_str = (string)$buyer_id;
    $verify_stmt->bind_param("is", $checkout_id, $buyer_id_str);
    $verify_stmt->execute();
    $verify_result = $verify_stmt->get_result();
    
    if ($verify_result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Order not found']);
        exit;
    }
    
    $order = $verify_result->fetch_assoc();
    $verify_stmt->close();
    
    // Get all products from this checkout
    $products_query = "SELECT DISTINCT product_id FROM checkout_items WHERE checkout_id = ?";
    $products_stmt = $conn->prepare($products_query);
    $products_stmt->bind_param("i", $checkout_id);
    $products_stmt->execute();
    $products_result = $products_stmt->get_result();
    
    if ($products_result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'No products found']);
        exit;
    }
    
    $current_datetime = date('Y-m-d H:i:s');
    $feedback_count = 0;
    $products_rated = [];
    // Track if we actually updated existing feedback (not just what frontend sent)
    $was_actually_edited = false;
    
    while ($product_row = $products_result->fetch_assoc()) {
        $shoe_id = $product_row['product_id'];
        
        // Check if feedback exists
        $check_query = "SELECT feedback_id FROM feedbacks WHERE buyer_id = ? AND shoe_id = ? ";
        $check_stmt = $conn->prepare($check_query);
        $check_stmt->bind_param("ii", $buyer_id, $shoe_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
        // UPDATE existing feedback
        $was_actually_edited = true;
        
        $update_query = "UPDATE feedbacks 
                        SET rating = ?, review = ?, feedback_media = ?, 
                            last_edited_at = ? 
                        WHERE buyer_id = ?  AND shoe_id = ?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param("dsssii", 
            $rating, 
            $review, 
            $final_media_json, 
            $current_datetime,
            $buyer_id, 
            $shoe_id
        );
            
            if ($update_stmt->execute()) {
                $feedback_count++;
                $products_rated[] = $shoe_id;
            }
            $update_stmt->close();
        } else {
            $insert_query = "INSERT INTO feedbacks 
                    (buyer_id, shoe_id, rating, review, feedback_media, feedback_date, created_at, updated_at, last_edited_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NULL)";
            $insert_stmt = $conn->prepare($insert_query);
            $insert_stmt->bind_param("iidsssss", 
                $buyer_id, 
                $shoe_id, 
                $rating, 
                $review,
                $final_media_json,
                $current_datetime,  // feedback_date = now
                $current_datetime,  // created_at = now
                $current_datetime   // updated_at = now
                // last_edited_at is NULL for new reviews
            );
                    
            if ($insert_stmt->execute()) {
                $feedback_count++;
                $products_rated[] = $shoe_id;
            }
            $insert_stmt->close();
        }
        
        $check_stmt->close();
    }
    
    $products_stmt->close();
    
    // Mark checkout as rated if set has_feedback = 1
    if ($feedback_count > 0) {
        $update_checkout_query = "UPDATE checkout SET has_feedback = 1 WHERE checkout_id = ?";
        $update_checkout_stmt = $conn->prepare($update_checkout_query);
        $update_checkout_stmt->bind_param("i", $checkout_id);
        $update_checkout_stmt->execute();
        $update_checkout_stmt->close();
    }
    
    // Use $was_actually_edited instead of $is_edit for accurate message
    if ($feedback_count > 0) {
        echo json_encode([
            'success' => true, 
            // Show "Feedback updated successfully!" if editing, "Thank you for your feedback!" if new
            'message' => $was_actually_edited ? 'Feedback updated successfully!' : 'Thank you for your feedback!',
            'data' => [
                'is_edit' => $was_actually_edited, // Return actual edit status
                'products_rated' => $products_rated,
                'feedback_count' => $feedback_count,
                'media_uploaded' => count($uploaded_media)
            ]
        ]);

        logActivity(
            $buyer_id,
            'buyer',
            $_SESSION['username'] ?? 'Unknown',
            'Submit Rating',
            'Submitted feedback for Checkout ID: ' . $checkout_id . ', Products Rated: ' . implode(', ', $products_rated),
            'Rating Item',
            'success'
        );
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to save feedback']);
    }
    
} catch (Exception $e) {
    error_log("Rating error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
} finally {
    $conn->close();
}
?>