<?php
require_once '../config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/API/log_activity.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id']);

    // Get all images to delete files
    $img_sql = "SELECT image_path FROM shoes_images WHERE shoe_id = $id";
    $img_result = $conn->query($img_sql);

    while ($img = $img_result->fetch_assoc()) {
        $file_path = '../' . $img['image_path'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
    }

    // Delete shoe (images will be deleted automatically due to CASCADE)
    $sql = "DELETE FROM shoes WHERE id = $id";

    if ($conn->query($sql)) {

        logActivity(
            $_SESSION['user_id'],
            'admin',
            $_SESSION['username'] ?? 'Unknown',
            'Delete Design Shoe',
            'Deleted shoe ID: ' . $id,
            'Shoe Design Management',
            'success'
        );
        
        echo json_encode(['success' => true, 'message' => 'Shoe deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $conn->error]);
    }


} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$conn->close();
