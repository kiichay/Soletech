<?php
// Enable error reporting (for debugging; disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set response headers
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

// Database connection
$servername = "localhost";
$db_username = "root";
$db_password = "1234";
$dbname = "capstone";

// Connect to MySQL
$conn = new mysqli($servername, $db_username, $db_password, $dbname);

// Check connection
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Database connection failed"]);
    exit();
}

// Check request method
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Only POST requests are allowed"]);
    exit();
}

// Sanitize and collect inputs
$username = $conn->real_escape_string(trim($_POST['username'] ?? ""));
$password = $_POST['password'] ?? "";
$firstname = $conn->real_escape_string(trim($_POST['firstname'] ?? ""));
$lastname = $conn->real_escape_string(trim($_POST['lastname'] ?? ""));
$middleinitial = $conn->real_escape_string(trim($_POST['middleinitial'] ?? ""));
$contactnumber = $conn->real_escape_string(trim($_POST['contactnumber'] ?? ""));
$address = $conn->real_escape_string(trim($_POST['address'] ?? ""));
$email = $conn->real_escape_string(trim($_POST['email'] ?? ""));

// Basic validation
if (!$username || !$password || !$firstname || !$lastname || !$email) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Missing required fields"]);
    exit();
}

// Hash password (⚠️ uncomment this in production)
//$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Handle profile image upload
$photo_path = null;
$target_dir = __DIR__ . "/../LOGIN/uploads/"; // go up one folder, then into LOGIN/uploads/

if (!is_dir($target_dir)) {
    mkdir($target_dir, 0755, true);
}

if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === 0) {
    $photo_filename = time() . "_" . basename($_FILES["profile_image"]["name"]);
    $target_file = $target_dir . $photo_filename;

    if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $target_file)) {
        // Save relative path for database
        $photo_path = "uploads/" . $photo_filename;
    } else {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => "Failed to upload image"]);
        exit();
    }
}


// Insert into database
$sql = "INSERT INTO BUYER (
    buyer_username, buyer_password, buyer_firstname, buyer_lastname,
    buyer_middleInitial, buyer_contactnumber, buyer_address,
    buyer_profileimage, buyer_email
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "SQL preparation failed"]);
    exit();
}

$stmt->bind_param(
    "sssssssss",
    $username,
    $password,
    $firstname,
    $lastname,
    $middleinitial,
    $contactnumber,
    $address,
    $photo_path,
    $email
);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Registration successful"]);
} else {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Registration failed: " . $stmt->error]);
}

$stmt->close();
$conn->close();
