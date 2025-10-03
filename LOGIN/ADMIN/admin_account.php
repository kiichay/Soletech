<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}

// make sure session has user_id
$admin_id = $_SESSION['user_id'] ?? 0;

$adminRow = null;

if ($admin_id > 0) {
    $sql = "SELECT admin_username FROM admin WHERE admin_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $admin_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $adminRow = $result->fetch_assoc();
}

$conn->close();

// Fallback username
$admin_username = $adminRow['admin_username'] ?? 'Admin';

// Format (uppercase first letter)
$admin_username = ucwords(strtolower($admin_username));
