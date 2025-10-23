<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Content-Type: application/json");

$host = "localhost";
$user = "root";
$pass = "1234";
$db   = "capstone";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die(json_encode(["success" => false, "message" => "Database connection failed."]));
}

$data = json_decode(file_get_contents("php://input"), true);
$username = $data['username'] ?? '';
$password = $data['password'] ?? '';

if (empty($username) || empty($password)) {
    echo json_encode(["success" => false, "message" => "Username and password required."]);
    exit;
}

$user = null;

// 1️⃣ Check Admin
$stmt = $conn->prepare("SELECT admin_id AS id, admin_username AS username, 'admin' AS role, admin_password AS password FROM admin WHERE admin_username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// 2️⃣ Check Seller
if (!$user) {
    $stmt = $conn->prepare("SELECT seller_id AS id, seller_username AS username, 'seller' AS role, seller_password AS password FROM seller WHERE seller_username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
}

// 3️⃣ Check Buyer
if (!$user) {
    $stmt = $conn->prepare("SELECT buyer_id AS id, buyer_username AS username, 'buyer' AS role, buyer_password AS password FROM buyer WHERE buyer_username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
}

if ($user && $user['password'] === $password) {
    echo json_encode([
        "success" => true,
        "message" => "Login successful",
        "user" => [
            "id" => $user['id'],
            "username" => $user['username'],
            "role" => $user['role']
        ]
    ]);
} else {
    echo json_encode(["success" => false, "message" => "Invalid username or password"]);
}

$conn->close();
