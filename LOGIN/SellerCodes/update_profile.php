<?php
session_start();
header('Content-Type: application/json');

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

// Get JSON data
$data = json_decode(file_get_contents('php://input'), true);

// Validate required fields
if (empty($data['username']) || empty($data['firstname']) || empty($data['lastname']) || 
    empty($data['email']) || empty($data['contactNumber']) || empty($data['address'])) {
    echo json_encode(['success' => false, 'error' => 'All fields are required']);
    exit;
}

// Check if username is already taken by another user
$stmt = $pdo->prepare("SELECT seller_id FROM sellers WHERE seller_username = ? AND seller_id != ?");
$stmt->execute([$data['username'], $seller_Id]);
if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'error' => 'Username is already taken']);
    exit;
}

// Check if email is already taken by another user
$stmt = $pdo->prepare("SELECT seller_id FROM sellers WHERE seller_email = ? AND seller_id != ?");
$stmt->execute([$data['email'], $seller_Id]);
if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'error' => 'Email is already in use']);
    exit;
}

// Handle password change
$updatePassword = false;
if (!empty($data['currentPassword']) && !empty($data['newPassword'])) {
    // Verify current password
    $stmt = $pdo->prepare("SELECT seller_password FROM sellers WHERE seller_id = ?");
    $stmt->execute([$seller_Id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!password_verify($data['currentPassword'], $user['seller_password'])) {
        echo json_encode(['success' => false, 'error' => 'Current password is incorrect']);
        exit;
    }
    
    $updatePassword = true;
}

// Update profile
if ($updatePassword) {
    $hashedPassword = password_hash($data['newPassword'], PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE sellers SET 
        seller_username = ?,
        seller_firstname = ?, 
        seller_lastname = ?, 
        seller_middleInitial = ?, 
        seller_email = ?, 
        seller_contactnumber = ?, 
        seller_address = ?,
        seller_password = ?
        WHERE seller_id = ?
    ");
    $result = $stmt->execute([
        $data['username'],
        $data['firstname'],
        $data['lastname'],
        $data['middleInitial'],
        $data['email'],
        $data['contactNumber'],
        $data['address'],
        $hashedPassword,
        $seller_Id
    ]);
} else {
    $stmt = $pdo->prepare("UPDATE sellers SET 
        seller_username = ?,
        seller_firstname = ?, 
        seller_lastname = ?, 
        seller_middleInitial = ?, 
        seller_email = ?, 
        seller_contactnumber = ?, 
        seller_address = ?
        WHERE seller_id = ?
    ");
    $result = $stmt->execute([
        $data['username'],
        $data['firstname'],
        $data['lastname'],
        $data['middleInitial'],
        $data['email'],
        $data['contactNumber'],
        $data['address'],
        $seller_Id
    ]);
}

if ($result) {
    // Update session username if changed
    $_SESSION['username'] = $data['username'];
    
    echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);
} else {
    echo json_encode(['success' => false, 'error' => 'Failed to update profile']);
}
?>