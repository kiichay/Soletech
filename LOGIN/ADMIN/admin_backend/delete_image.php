<?php
require_once '../config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/API/log_activity.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $image_id = intval($_POST['image_id']);

    // Get image path
    $sql = "SELECT image_path, shoe_id FROM shoes_images WHERE id = $image_id";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $image = $result->fetch_assoc();
        $file_path = '../' . $image['image_path'];

        // Delete file
        if (file_exists($file_path)) {
            unlink($file_path);
        }

        // Delete from database
        $delete_sql = "DELETE FROM shoes_images WHERE id = $image_id";

        if ($conn->query($delete_sql)) {
            // If this was the primary image, set another image as primary
            $check_sql = "SELECT id FROM shoes_images WHERE shoe_id = {$image['shoe_id']} LIMIT 1";
            $check_result = $conn->query($check_sql);

            if ($check_result->num_rows > 0) {
                $new_primary = $check_result->fetch_assoc();
                $update_sql = "UPDATE shoes_images SET is_primary = 1 WHERE id = {$new_primary['id']}";
                $conn->query($update_sql);
            }

            logActivity(
                $_SESSION['user_id'],
                'admin',
                $_SESSION['username'] ?? 'Unknown',
                'Delete Design Image',
                'Deleted image ID: ' . $image_id . ' for shoe ID: ' . $image['shoe_id'],
                'Shoe Design Management',
                'success'
            );

            echo json_encode(['success' => true, 'message' => 'Image deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error deleting image']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Image not found']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$conn->close();
