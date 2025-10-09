<?php
header('Content-Type: application/json');
session_start();

// Database connection
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Get POST data
    $admin_name = trim($_POST['name'] ?? '');
    $admin_password = trim($_POST['password'] ?? '');

    // Validation
    if (empty($admin_name) || empty($admin_password)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required.']);
        exit;
    }

    // Check if admin already exists
    $check = $pdo->prepare("SELECT * FROM admin WHERE admin_username = ?");
    $check->execute([$admin_name]);
    if ($check->rowCount() > 0) {
        echo json_encode(['success' => false, 'message' => 'Username already exists.']);
        exit;
    }

    // Insert new admin
    $stmt = $pdo->prepare("INSERT INTO admin (admin_username, admin_password) VALUES (?, ?)");
    $stmt->execute([$admin_name, $admin_password]);

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
