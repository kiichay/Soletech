<?php
require_once 'configs.php';

header('Content-Type: application/json');

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // Get shoe details
    $sql = "SELECT * FROM shoes WHERE id = $id";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $shoe = $result->fetch_assoc();

        // Get all images
        $img_sql = "SELECT * FROM shoes_images WHERE shoe_id = $id ORDER BY is_primary DESC, id ASC";
        $img_result = $conn->query($img_sql);

        $images = [];
        while ($img = $img_result->fetch_assoc()) {
            // Ensure proper URL path
            $img['image_path'] = UPLOAD_URL . basename($img['image_path']);
            $images[] = $img;
        }

        $shoe['images'] = $images;

        echo json_encode(['success' => true, 'data' => $shoe]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Shoe not found']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'No ID provided']);
}

$conn->close();
