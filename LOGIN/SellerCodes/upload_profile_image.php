<?php
// Start output buffering
ob_start();

session_start();

// Clear any output
ob_end_clean();

// Set JSON header
header('Content-Type: application/json');

// Error handling
error_reporting(0);
ini_set('display_errors', 0);

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$seller_Id = $_SESSION['user_id'];

// Database connection
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit;
}

// Check if file was uploaded
if (!isset($_FILES['profile_image']) || $_FILES['profile_image']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'error' => 'No file uploaded or upload error']);
    exit;
}

$file = $_FILES['profile_image'];

// Validate file type
$allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
if (!in_array($file['type'], $allowedTypes)) {
    echo json_encode(['success' => false, 'error' => 'Invalid file type. Only images are allowed']);
    exit;
}

// Validate file size (5MB max)
if ($file['size'] > 5 * 1024 * 1024) {
    echo json_encode(['success' => false, 'error' => 'File size must be less than 5MB']);
    exit;
}

try {
    // Create upload directory if it doesn't exist
    $uploadDir = 'uploads/profile/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    // Get old profile image to delete it later
    $stmt = $pdo->prepare("SELECT seller_profileImage FROM seller WHERE seller_id = ?");
    $stmt->execute([$seller_Id]);
    $oldImage = $stmt->fetchColumn();

    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'profile_' . $seller_Id . '_' . time() . '.' . $extension;
    $targetPath = $uploadDir . $filename;

    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        // Update database
        $stmt = $pdo->prepare("UPDATE seller SET seller_profileImage = ? WHERE seller_id = ?");
        $result = $stmt->execute([$targetPath, $seller_Id]);

        if ($result) {
            // Delete old image if it exists and is not the default
            if ($oldImage && $oldImage !== 'images/profile.jpg' && file_exists($oldImage)) {
                unlink($oldImage);
            }

            // Update session
            $_SESSION['profile_image'] = $targetPath;

            echo json_encode([
                'success' => true,
                'message' => 'Profile image updated successfully',
                'image_path' => $targetPath
            ]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to update database']);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to move uploaded file']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'An error occurred: ' . $e->getMessage()]);
}
?>