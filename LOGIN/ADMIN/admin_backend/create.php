<?php
require_once '../config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/API/log_activity.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_name = $conn->real_escape_string($_POST['item_name']);
    $description = $conn->real_escape_string($_POST['description']);
    $materials = $conn->real_escape_string($_POST['materials']);
    $category = $conn->real_escape_string($_POST['category']);
    $type = $conn->real_escape_string($_POST['type']);

    // Insert shoe
    $sql = "INSERT INTO shoes (item_name, description, materials, category, type) 
            VALUES ('$item_name', '$description', '$materials', '$category', '$type')";

    if ($conn->query($sql)) {
        $shoe_id = $conn->insert_id;

        // Handle image uploads
        if (isset($_FILES['images'])) {
            $uploaded_files = $_FILES['images'];
            $is_first = true;

            for ($i = 0; $i < count($uploaded_files['name']); $i++) {
                if ($uploaded_files['error'][$i] === UPLOAD_ERR_OK) {
                    $tmp_name = $uploaded_files['tmp_name'][$i];
                    $name = basename($uploaded_files['name'][$i]);
                    $extension = pathinfo($name, PATHINFO_EXTENSION);
                    $new_name = uniqid() . '_' . time() . '.' . $extension;
                    $upload_path = UPLOAD_DIR . $new_name;

                    if (move_uploaded_file($tmp_name, $upload_path)) {
                        $image_path = UPLOAD_URL . $new_name;
                        $is_primary = $is_first ? 1 : 0;

                        $img_sql = "INSERT INTO shoes_images (shoe_id, image_path, is_primary) 
                                   VALUES ($shoe_id, '$image_path', $is_primary)";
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
            'Create Design Shoe',
            'Created new shoe: ' . $item_name . ' (ID: ' . $shoe_id . ')',
            'Shoe Design Management',
            'success'
        );

        echo json_encode(['success' => true, 'message' => 'Shoe created successfully', 'id' => $shoe_id]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $conn->error]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$conn->close();
