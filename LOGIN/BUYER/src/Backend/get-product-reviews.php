<?php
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
            f.feedback_date,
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
    
    $buyer_name = 'Anonymous';
    if (!empty($row['BUYER_USERNAME'])) {
        $buyer_name = $row['BUYER_USERNAME'];
    } elseif (!empty($row['BUYER_FIRSTNAME']) && !empty($row['BUYER_LASTNAME'])) {
        $buyer_name = $row['BUYER_FIRSTNAME'] . ' ' . $row['BUYER_LASTNAME'];
    } elseif (!empty($row['BUYER_FIRSTNAME'])) {
        $buyer_name = $row['BUYER_FIRSTNAME'];
    }
    
    // Path construction for images viewed from LOGIN/BUYER/src/
    $profile_image = null;
    if (!empty($row['BUYER_PROFILEIMAGE'])) {
        $image_path = trim($row['BUYER_PROFILEIMAGE']);
        $image_path = str_replace('\\', '/', $image_path);
        $image_path = ltrim($image_path, './');
        
        // From LOGIN/BUYER/src/ to LOGIN/uploads/ = ../../uploads/
        $profile_image = '../../' . $image_path;
    }
    
    $reviews[] = [
        'feedback_id' => $row['feedback_id'],
        'rating' => floatval($row['rating']),
        'review' => $row['review'] ?: '',
        'feedback_date' => $row['feedback_date'],
        'buyer_id' => $row['buyer_id'],
        'buyer_name' => $buyer_name,
        'buyer_profile_image' => $profile_image
    ];
}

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