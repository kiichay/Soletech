<?php
// get-product-reviews.php
session_start();
header('Content-Type: application/json');

include '../db-connect.php';

$product_id = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;

if ($product_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
    exit;
}

$query = "SELECT 
            f.feedback_id,
            f.rating,
            f.review,
            f.feedback_media,
            f.feedback_date,
            f.created_at,
            f.updated_at,
            f.last_edited_at,
            f.buyer_id,
            b.BUYER_FIRSTNAME,
            b.BUYER_LASTNAME,
            b.BUYER_USERNAME,
            b.BUYER_PROFILEIMAGE
          FROM feedbacks f
          LEFT JOIN buyer b ON f.buyer_id = b.BUYER_ID
          WHERE f.shoe_id = ?
          ORDER BY f.feedback_date DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();

$reviews = [];

while ($row = $result->fetch_assoc()) {
    
    // Determine buyer name
    $buyer_name = 'Anonymous';
    if (!empty($row['BUYER_USERNAME'])) {
        $buyer_name = $row['BUYER_USERNAME'];
    } elseif (!empty($row['BUYER_FIRSTNAME']) && !empty($row['BUYER_LASTNAME'])) {
        $buyer_name = $row['BUYER_FIRSTNAME'] . ' ' . $row['BUYER_LASTNAME'];
    } elseif (!empty($row['BUYER_FIRSTNAME'])) {
        $buyer_name = $row['BUYER_FIRSTNAME'];
    }
    
    // Path construction for profile images
    $profile_image = null;
    if (!empty($row['BUYER_PROFILEIMAGE'])) {
        $image_path = trim($row['BUYER_PROFILEIMAGE']);
        $image_path = str_replace('\\', '/', $image_path);
        $image_path = ltrim($image_path, './');
        $profile_image = '../../' . $image_path;
    }
    
    // Parse feedback media
    $media = [];
    if (!empty($row['feedback_media'])) {
        $decoded_media = json_decode($row['feedback_media'], true);
        if (is_array($decoded_media)) {
            foreach ($decoded_media as $item) {
                if (isset($item['path']) && isset($item['type'])) {
                    $media[] = [
                        'path' => $item['path'],
                        'type' => $item['type'],
                        'size' => $item['size'] ?? 0
                    ];
                }
            }
        }
    }
    
    // If last_edited_at exists and is different from created_at, show edited date
    $display_date = $row['feedback_date'];
    $is_edited = false;
    
    if (!empty($row['last_edited_at']) && $row['last_edited_at'] !== $row['created_at']) {
        $display_date = $row['last_edited_at'];
        $is_edited = true;
    }
    
    $reviews[] = [
        'feedback_id' => $row['feedback_id'],
        'rating' => floatval($row['rating']),
        'review' => $row['review'] ?: '',
        'feedback_date' => $row['feedback_date'],
        'created_at' => $row['created_at'],
        'updated_at' => $row['updated_at'],
        'last_edited_at' => $row['last_edited_at'],
        'display_date' => $display_date, // to display the correct date
        'is_edited' => $is_edited,       // Flag to show "Edited" badge
        'buyer_id' => $row['buyer_id'],
        'buyer_name' => $buyer_name,
        'buyer_profile_image' => $profile_image,
        'media' => $media
    ];
}

// Calculate average rating
$avg_query = "SELECT AVG(rating) as avg_rating FROM feedbacks WHERE shoe_id = ?";
$avg_stmt = $conn->prepare($avg_query);
$avg_stmt->bind_param("i", $product_id);
$avg_stmt->execute();
$avg_result = $avg_stmt->get_result();
$avg_row = $avg_result->fetch_assoc();
$average_rating = $avg_row['avg_rating'] ? round($avg_row['avg_rating'], 1) : 0;

echo json_encode([
    'success' => true,
    'product_id' => $product_id,
    'reviews' => $reviews,
    'average_rating' => $average_rating,
    'total_reviews' => count($reviews)
], JSON_UNESCAPED_SLASHES);

$conn->close();
?>