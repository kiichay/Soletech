<?php
session_start();
header('Content-Type: application/json');

try {
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'error' => 'Not logged in']);
        exit;
    }

    // Check if file was uploaded
    if (!isset($_FILES['profile_image']) || $_FILES['profile_image']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'error' => 'No file uploaded']);
        exit;
    }

    $file = $_FILES['profile_image'];

    // Validate file type
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file['type'], $allowedTypes)) {
        echo json_encode(['success' => false, 'error' => 'Invalid file type']);
        exit;
    }

    // Validate file size (5MB max)
    if ($file['size'] > 5 * 1024 * 1024) {
        echo json_encode(['success' => false, 'error' => 'File too large (max 5MB)']);
        exit;
    }

    // Use the LOGIN/uploads/ directory (go up one level from SellerCodes)
    $uploadDir = '../uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'profile_' . $_SESSION['user_id'] . '_' . time() . '.' . $extension;
    $targetPath = $uploadDir . $filename;

    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        echo json_encode(['success' => false, 'error' => 'Failed to save file']);
        exit;
    }

    // Database connection
    $servername = "localhost";
    $username = "root";
    $password = "1234";
    $dbname = "capstone";

    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Delete old profile image if it exists and it's not the default
    $stmt = $pdo->prepare("SELECT seller_profileImage FROM seller WHERE seller_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $oldImage = $stmt->fetchColumn();
    
    if ($oldImage && strpos($oldImage, 'uploads/') === 0) {
        $oldImagePath = '../' . $oldImage;
        if (file_exists($oldImagePath)) {
            unlink($oldImagePath);
        }
    }

    // Store the path relative to LOGIN folder in database (without ../)
    $dbPath = 'uploads/' . $filename;
    
    // Update database with new image path
    $stmt = $pdo->prepare("UPDATE seller SET seller_profileImage = ? WHERE seller_id = ?");
    $stmt->execute([$dbPath, $_SESSION['user_id']]);

    // Update session
    $_SESSION['profile_image'] = $dbPath;

    echo json_encode([
        'success' => true,
        'image_path' => '../' . $dbPath,  // Return path with ../ for display
        'message' => 'Profile image updated successfully'
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Error: ' . $e->getMessage()]);
}
?>