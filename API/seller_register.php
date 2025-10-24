<?php
// register_seller.php

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Only POST method allowed"]);
    exit;
}

// === DATABASE CONNECTION ===
$host = "localhost";
$user = "root";
$pass = "1234";
$db   = "capstone";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Database connection failed"]);
    exit;
}
$conn->set_charset("utf8mb4");

// === FORM INPUTS ===
$firstname     = $_POST['firstname'] ?? '';
$lastname      = $_POST['lastname'] ?? '';
$middleinitial = $_POST['middleinitial'] ?? '';
$contactnumber = $_POST['contactnumber'] ?? '';
$address       = $_POST['address'] ?? '';
$username      = $_POST['username'] ?? '';
$password      = $_POST['password'] ?? '';
$email         = $_POST['email'] ?? '';

$errors = [];

// === VALIDATION ===
if (!$firstname || !$lastname || !$contactnumber || !$address || !$username || !$password || !$email) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "All fields are required."]);
    exit;
}

// === UNIQUE USERNAME CHECK ===
$stmt = $conn->prepare("SELECT 1 FROM seller WHERE seller_username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    http_response_code(409);
    echo json_encode(["status" => "error", "message" => "Username already exists."]);
    exit;
}
$stmt->close();

// === FILE UPLOADS ===
$uploadDir = __DIR__ . "/../LOGIN/uploads/";
$legitDir  = $uploadDir . "Sellers Legitimacy Files/";

// Create folders if they don't exist
if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
if (!is_dir($legitDir)) mkdir($legitDir, 0777, true);

$profileImagePath = null;
$documentPath = null;

// Profile image (optional)
if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
    $photoExt = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
    $photoName = "seller_" . uniqid('', true) . "." . $photoExt;
    $photoTarget = $uploadDir . $photoName;
    if (move_uploaded_file($_FILES['photo']['tmp_name'], $photoTarget)) {
        // Store relative path for DB
        $profileImagePath = "uploads/" . $photoName;
    }
}

// Legitimacy document (required)
if (isset($_FILES['document']) && $_FILES['document']['error'] === UPLOAD_ERR_OK) {
    $docExt = pathinfo($_FILES['document']['name'], PATHINFO_EXTENSION);
    $docName = "legit_" . uniqid('', true) . "." . $docExt;
    $docTarget = $legitDir . $docName;
    if (move_uploaded_file($_FILES['document']['tmp_name'], $docTarget)) {
        // Store relative path for DB
        $documentPath = "uploads/Sellers Legitimacy Files/" . $docName;
    } else {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => "Failed to upload legitimacy file"]);
        exit;
    }
} else {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Legitimacy document is required."]);
    exit;
}


// === INSERT INTO DATABASE ===
$sql = "INSERT INTO seller (
            seller_username, seller_password, seller_firstname, seller_lastname, 
            seller_middleInitial, seller_contactnumber, seller_address, 
            seller_profileImage, seller_legitimacy, seller_email
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = $conn->prepare($sql);
$stmt->bind_param(
    "ssssssssss",
    $username,
    $password, // ❗ Replace with password_hash() in production!
    $firstname,
    $lastname,
    $middleinitial,
    $contactnumber,
    $address,
    $profileImagePath,
    $documentPath,
    $email
);

if ($stmt->execute()) {
    $seller_id = $stmt->insert_id;

    // Optional additional tables
    $conn->query("INSERT INTO seller_verification (SELLER_ID, IS_VERIFIED) VALUES ($seller_id, 0)");
    $conn->query("INSERT INTO users (seller_id, plan_id, status) VALUES ($seller_id, 1, 'active')");
    $conn->query("INSERT INTO admin_notifications (title, message, type, link)VALUES ('New Seller Verification Request', 'A new seller has submitted documents for verification.', 'verification', '/admin_verification.php')");

    http_response_code(201);
    echo json_encode([
        "status" => "success",
        "message" => "Seller registered successfully!",
        "seller_id" => $seller_id,
        "profile_image" => $profileImagePath,
        "legitimacy_file" => $documentPath
    ]);
} else {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Database error: " . $stmt->error]);
}

$stmt->close();
$conn->close();
