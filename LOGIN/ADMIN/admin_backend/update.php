<?php
require_once '../config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/API/log_activity.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id']);
    $item_name = $conn->real_escape_string($_POST['item_name']);
    $description = $conn->real_escape_string($_POST['description']);
    $materials = $conn->real_escape_string($_POST['materials']);
    $category = $conn->real_escape_string($_POST['category']);
    $type = $conn->real_escape_string($_POST['type']);

    // Update shoe
    $sql = "UPDATE shoes 
            SET item_name = '$item_name', 
                description = '$description', 
                materials = '$materials', 
                category = '$category', 
                type = '$type' 
            WHERE id = $id";

    if ($conn->query($sql)) {
        // Handle new image uploads
        if (isset($_FILES['images']) && $_FILES['images']['name'][0] != '') {
            $uploaded_files = $_FILES['images'];

            // Check if there are existing images
            $check_sql = "SELECT COUNT(*) as count FROM shoe_images WHERE shoe_id = $id";
            $check_result = $conn->query($check_sql);
            $check_row = $check_result->fetch_assoc();
            $is_first = ($check_row['count'] == 0);

            for ($i = 0; $i < count($uploaded_files['name']); $i++) {
                if ($uploaded_files['error'][$i] === UPLOAD_ERR_OK) {
                    $tmp_name = $uploaded_files['tmp_name'][$i];
                    $name = basename($uploaded_files['name'][$i]);
                    $extension = pathinfo($name, PATHINFO_EXTENSION);
                    $new_name = uniqid() . '_' . time() . '.' . $extension;
                    $upload_path = '../' . UPLOAD_DIR . $new_name;

                    if (move_uploaded_file($tmp_name, $upload_path)) {
                        $image_path = UPLOAD_DIR . $new_name;
                        $is_primary = $is_first ? 1 : 0;

                        $img_sql = "INSERT INTO shoe_images (shoe_id, image_path, is_primary) 
                                   VALUES ($id, '$image_path', $is_primary)";
                        $conn->query($img_sql);

                        $is_first = false;
                    }
                }
            }
        }

        logActivity(
            $_SESSION['user_id'],
            'admin',
            $_SESSION['username'] ?? 'Unknown',
            'Update Design Shoe',
            'Updated shoe: ' . $item_name . ' (ID: ' . $id . ')',
            'Shoe Design Management',
            'success'
        );

        echo json_encode(['success' => true, 'message' => 'Shoe updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $conn->error]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$conn->close();
