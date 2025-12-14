<?php
ob_start();
session_start();
include_once '../../API/log_activity.php';
ob_end_clean();

header('Content-Type: application/json');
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
    logActivity(
        $seller_Id,
        'seller',
        $_SESSION['username'] ?? 'Unknown',
        'Profile Image Update',
        'Database connection error: ' . $e->getMessage(),
        'Account',
        'error'
    );
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit;
}

// Validate file upload
if (!isset($_FILES['profile_image']) || $_FILES['profile_image']['error'] !== UPLOAD_ERR_OK) {
    logActivity(
        $seller_Id,
        'seller',
        $_SESSION['username'] ?? 'Unknown',
        'Profile Image Update',
        'No file uploaded or upload error code: ' . ($_FILES['profile_image']['error'] ?? 'unknown'),
        'Account',
        'error'
    );
    echo json_encode(['success' => false, 'error' => 'No file uploaded or upload error']);
    exit;
}

$file = $_FILES['profile_image'];
$allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];

if (!in_array($file['type'], $allowedTypes)) {
    logActivity(
        $seller_Id,
        'seller',
        $_SESSION['username'] ?? 'Unknown',
        'Profile Image Update',
        'Invalid file type: ' . $file['type'],
        'Account',
        'error'
    );
    echo json_encode(['success' => false, 'error' => 'Invalid file type. Only images are allowed']);
    exit;
}

if ($file['size'] > 5 * 1024 * 1024) {
    logActivity(
        $seller_Id,
        'seller',
        $_SESSION['username'] ?? 'Unknown',
        'Profile Image Update',
        'File size exceeds 5MB limit: ' . ($file['size'] / 1024 / 1024) . 'MB',
        'Account',
        'error'
    );
    echo json_encode(['success' => false, 'error' => 'File size must be less than 5MB']);
    exit;
}

try {
    // Folder setup (from SellerCodes → ../uploads/)
    $uploadDir = __DIR__ . '/../uploads/';

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    // Get old image path
    $stmt = $pdo->prepare("SELECT seller_profileImage FROM seller WHERE seller_id = ?");
    $stmt->execute([$seller_Id]);
    $oldImage = $stmt->fetchColumn();

    // Generate new filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'profile_' . $seller_Id . '_' . time() . '.' . $extension;

    // Physical and DB paths
    $targetPath = $uploadDir . $filename;         // Full path for saving
    $dbPath = 'uploads/' . $filename;             // Relative path for DB

    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        // Update seller table with new image path
        $stmt = $pdo->prepare("UPDATE seller SET seller_profileImage = ? WHERE seller_id = ?");
        $result = $stmt->execute([$dbPath, $seller_Id]);

        if ($result) {
            // Delete old image if not default and exists
            if ($oldImage && $oldImage !== 'images/profile.jpg') {
                $oldPath = __DIR__ . '/../' . $oldImage;
                if (file_exists($oldPath)) {
                    unlink($oldPath);
                }
            }

            $_SESSION['profile_image'] = $dbPath;

            // Log successful upload
            logActivity(
                $seller_Id,
                'seller',
                $_SESSION['username'] ?? 'Unknown',
                'Profile Image Update',
                'Profile image uploaded successfully: ' . $filename,
                'Account',
                'success'
            );

            echo json_encode([
                'success' => true,
                'message' => 'Profile image updated successfully',
                'image_path' => $dbPath
            ]);
        } else {
            logActivity(
                $seller_Id,
                'seller',
                $_SESSION['username'] ?? 'Unknown',
                'Profile Image Update',
                'Database update failed for file: ' . $filename,
                'Account',
                'error'
            );
            echo json_encode(['success' => false, 'error' => 'Failed to update database']);
        }
    } else {
        logActivity(
            $seller_Id,
            'seller',
            $_SESSION['username'] ?? 'Unknown',
            '',
            'Failed to move uploaded file: ' . $filename,
            'Account',
            'error'
        );
        echo json_encode(['success' => false, 'error' => 'Failed to move uploaded file']);
    }
} catch (Exception $e) {
    logActivity(
        $seller_Id,
        'seller',
        $_SESSION['username'] ?? 'Unknown',
        'Profile Image Update',
        'Exception: ' . $e->getMessage(),
        'Account',
        'error'
    );
}