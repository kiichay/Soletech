<?php
// C:\Users\User\Desktop\CapstoneSoletech\LOGIN\BUYER\src\Backend\upload_profile_image.php
ob_start();
session_start();
ob_end_clean();
require_once $_SERVER['DOCUMENT_ROOT'] . '/API/log_activity.php';
header('Content-Type: application/json');
error_reporting(0);
ini_set('display_errors', 0);

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$buyer_id = $_SESSION['user_id'];

// Database connection
require __DIR__ . '/../db-connect.php';

// Validate file upload
if (!isset($_FILES['profile_image']) || $_FILES['profile_image']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'error' => 'No file uploaded or upload error']);
    exit;
}

$file = $_FILES['profile_image'];
$allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];

if (!in_array($file['type'], $allowedTypes)) {
    echo json_encode(['success' => false, 'error' => 'Invalid file type. Only images are allowed']);
    exit;
}

if ($file['size'] > 5 * 1024 * 1024) {
    echo json_encode(['success' => false, 'error' => 'File size must be less than 5MB']);
    exit;
}

try {
    // Upload directory: LOGIN/uploads/
    $uploadDir = __DIR__ . '/../../../uploads/';
    
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    // Get old image path
    $stmt = $conn->prepare("SELECT buyer_profileimage FROM BUYER WHERE buyer_id = ?");
    $stmt->bind_param("s", $buyer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $oldImage = $result->fetch_assoc()['buyer_profileimage'] ?? '';
    $stmt->close();
    
    // Generate new filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'buyer_' . $buyer_id . '_' . time() . '.' . $extension;
    
    // Physical and DB paths
    $targetPath = $uploadDir . $filename;         // Full path for saving
    $dbPath = 'uploads/' . $filename;             // Relative path for DB
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        // Update buyer table with new image path
        $stmt = $conn->prepare("UPDATE BUYER SET buyer_profileimage = ? WHERE buyer_id = ?");
        $stmt->bind_param("ss", $dbPath, $buyer_id);
        $result = $stmt->execute();
        $stmt->close();
        
        if ($result) {
            // Delete old image if not default and exists
            if ($oldImage && $oldImage !== './img/profile.png' && strpos($oldImage, 'uploads/') !== false) {
                $oldPath = __DIR__ . '/../../../' . $oldImage;
                if (file_exists($oldPath)) {
                    @unlink($oldPath);
                }
            }
            
            $_SESSION['profile_image'] = $dbPath;
            logActivity(
                $buyer_id,
                'buyer',
                $_SESSION['username'] ?? 'Unknown',
                'Profile Image Update',
                'Updated profile image for buyer ID: ' . $buyer_id,
                'Profile Image Update',
                'success'
                );
                
            echo json_encode([
                'success' => true,
                'message' => 'Profile image updated successfully',
                'image_path' => '/LOGIN/' . $dbPath
            ]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to update database']);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to move uploaded file']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Error: ' . $e->getMessage()]);
}