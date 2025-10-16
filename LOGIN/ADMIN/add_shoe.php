<?php
// add_shoe.php

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: design.php');
    exit;
}

$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Basic validation
$name = trim($_POST['name'] ?? '');
$brand = trim($_POST['brand'] ?? '');
$price = isset($_POST['price']) ? floatval($_POST['price']) : 0;
$sizes = trim($_POST['sizes'] ?? '');
$description = trim($_POST['description'] ?? '');
$tags = trim($_POST['tags'] ?? '');
$featured = isset($_POST['featured']) ? 1 : 0;

$errors = [];

// Define upload paths
$uploadDir = __DIR__ . '/uploads'; // server folder path (e.g. /var/www/html/uploads)
$uploadUrl = 'uploads'; // relative URL for storing in DB (e.g. ./uploads)

// Ensure upload directory exists
if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0755, true)) {
        $errors[] = "Failed to create upload directory.";
    }
}

if ($name === '') {
    $errors[] = "Name is required.";
}

session_start();
if ($errors) {
    $_SESSION['errors'] = $errors;
    $_SESSION['old'] = $_POST;
    header('Location: design.php');
    exit;
}

try {
    // Insert shoe record
    $stmt = $pdo->prepare("INSERT INTO shoes_design (name, brand, price, sizes, description, tags, featured) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$name, $brand, $price, $sizes, $description, $tags, $featured]);
    $shoe_id = $pdo->lastInsertId();

    // Handle multiple file uploads
    if (!empty($_FILES['images']) && isset($_FILES['images']['name'])) {
        $allowedMime = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $maxFileSize = 5 * 1024 * 1024; // 5 MB each

        $files = reformat_files_array($_FILES['images']);
        $insertImgStmt = $pdo->prepare("INSERT INTO shoe_images (shoe_id, file_path, alt_text) VALUES (?, ?, ?)");

        foreach ($files as $file) {
            if ($file['error'] !== UPLOAD_ERR_OK) continue;
            if ($file['size'] > $maxFileSize) continue;

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            if (!in_array($mime, $allowedMime)) continue;

            // Sanitize and create a unique filename
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $safeBase = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($file['name'], PATHINFO_FILENAME));
            $newName = $safeBase . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;

            $destination = $uploadDir . '/' . $newName;

            if (move_uploaded_file($file['tmp_name'], $destination)) {
                // Save relative URL path in DB
                $fileUrl = $uploadUrl . '/' . $newName;
                $alt = substr($name, 0, 250);
                $insertImgStmt->execute([$shoe_id, $fileUrl, $alt]);
            }
        }
    }

    $_SESSION['success'] = "Shoe added successfully.";
    header('Location: design.php');
    exit;
} catch (Exception $e) {
    $_SESSION['errors'] = ["Error: " . $e->getMessage()];
    $_SESSION['old'] = $_POST;
    header('Location: design.php');
    exit;
}

/**
 * Helper to reformat $_FILES['images'] for easier looping
 */
function reformat_files_array(array $files)
{
    $result = [];
    $count = count($files['name']);
    for ($i = 0; $i < $count; $i++) {
        $result[] = [
            'name' => $files['name'][$i],
            'type' => $files['type'][$i],
            'tmp_name' => $files['tmp_name'][$i],
            'error' => $files['error'][$i],
            'size' => $files['size'][$i],
        ];
    }
    return $result;
}
