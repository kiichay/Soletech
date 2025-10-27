<?php
// connected to buyercheckout.php - receipt button
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');
session_start();

$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_error) {
        throw new Exception('Database connection failed: ' . $conn->connect_error);
    }
    $conn->set_charset("utf8mb4");
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database connection error: ' . $e->getMessage()]);
    exit;
}

// Verify user is logged in
$buyer_id = $_SESSION['user_id'] ?? $_SESSION['buyer_id'] ?? null;
if (!$buyer_id) {
    echo json_encode(['success' => false, 'message' => 'User not authenticated']);
    exit;
}

// Get checkout ID
$checkout_id = $_POST['checkout_id'] ?? null;
if (!$checkout_id) {
    echo json_encode(['success' => false, 'message' => 'Order ID is required']);
    exit;
}

// Verify order belongs to this buyer
$stmt = $conn->prepare("SELECT checkout_id, buyer_id FROM checkout WHERE checkout_id = ?");
$stmt->bind_param("i", $checkout_id);
$stmt->execute();
$result = $stmt->get_result();
$order = $result->fetch_assoc();
$stmt->close();

if (!$order) {
    echo json_encode(['success' => false, 'message' => 'Order not found']);
    exit;
}

if ($order['buyer_id'] != $buyer_id) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Handle file upload
if (!isset($_FILES['receipt_image']) || $_FILES['receipt_image']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error']);
    exit;
}

$file = $_FILES['receipt_image'];
$fileName = $file['name'];
$fileTmpName = $file['tmp_name'];
$fileSize = $file['size'];
$fileError = $file['error'];

// Get file extension
$fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

// Allowed file types
$allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];

if (!in_array($fileExt, $allowedExtensions)) {
    echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, and GIF are allowed']);
    exit;
}

// Check file size (max 5MB)
$maxFileSize = 5 * 1024 * 1024; // 5MB
if ($fileSize > $maxFileSize) {
    echo json_encode(['success' => false, 'message' => 'File size exceeds 5MB limit']);
    exit;
}

// Create uploads directory if it doesn't exist
$uploadDir = '../uploads/receipts/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Generate unique filename
$newFileName = 'receipt_' . $checkout_id . '_' . time() . '.' . $fileExt;
$uploadPath = $uploadDir . $newFileName;

// Move uploaded file
if (!move_uploaded_file($fileTmpName, $uploadPath)) {
    echo json_encode(['success' => false, 'message' => 'Failed to upload file']);
    exit;
}

// Save receipt path to database
$receiptPath = 'uploads/receipts/' . $newFileName;
$stmt = $conn->prepare("UPDATE checkout SET receipt_image = ?, updated_at = NOW() WHERE checkout_id = ?");
$stmt->bind_param("si", $receiptPath, $checkout_id);

if ($stmt->execute()) {
    $stmt->close();
    $conn->close();
    echo json_encode([
        'success' => true,
        'message' => 'Payment proof uploaded successfully',
        'receipt_path' => $receiptPath
    ]);
} else {
    // Delete uploaded file if database update fails
    if (file_exists($uploadPath)) {
        unlink($uploadPath);
    }
    $stmt->close();
    $conn->close();
    echo json_encode(['success' => false, 'message' => 'Failed to save receipt information']);
}
?>