<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

// Database connection
$db_server = "localhost";
$db_user = "root";
$db_pass = "1234";
$db_name = "capstone";

$conn = new mysqli($db_server, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Database connection failed."]);
    exit;
}

// Read JSON input
$input = json_decode(file_get_contents("php://input"), true);
$username = $conn->real_escape_string($input['username'] ?? '');
$password = $input['password'] ?? '';

if (empty($username) || empty($password)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Username and password are required."]);
    exit;
}

$userData = null;
$role = null;

/* ============================
   SELLER LOGIN
============================ */
$stmt = $conn->prepare("SELECT seller_id, seller_username, seller_password FROM seller WHERE seller_username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();

    if ($password === $user['seller_password']) {
        // Check if verified
        $verStmt = $conn->prepare("SELECT is_verified FROM seller_verification WHERE seller_id = ?");
        $verStmt->bind_param("i", $user['seller_id']);
        $verStmt->execute();
        $verResult = $verStmt->get_result();
        $is_verified = $verResult->fetch_assoc()['is_verified'] ?? 0;
        $verStmt->close();

        if (!$is_verified) {
            http_response_code(403);
            echo json_encode(["status" => "error", "message" => "Sorry, your account not verified. Please contact the administrator."]);
            $stmt->close();
            $conn->close();
            exit;
        }

        // Fetch plan
        $plan_query = "
            SELECT sp.name AS plan_name 
            FROM users u
            LEFT JOIN subscription_plans sp ON u.plan_id = sp.id
            WHERE u.seller_id = ?
            LIMIT 1
        ";
        $plan_stmt = $conn->prepare($plan_query);
        $plan_stmt->bind_param("i", $user['seller_id']);
        $plan_stmt->execute();
        $plan_result = $plan_stmt->get_result();
        $plan = $plan_result->fetch_assoc();
        $plan_stmt->close();

        $role = "seller";
        $userData = [
            "id" => $user['seller_id'],
            "username" => $user['seller_username'],
            "plan" => $plan['plan_name'] ?? 'Free',
            "is_verified" => $is_verified
        ];
    }
}
$stmt->close();

/* ============================
   BUYER LOGIN
============================ */
if (!$userData) {
    $stmt = $conn->prepare("SELECT buyer_id, buyer_username, buyer_password FROM buyer WHERE buyer_username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if ($password === $user['buyer_password']) {
            $role = "buyer";
            $userData = [
                "id" => $user['buyer_id'],
                "username" => $user['buyer_username'],
            ];
        }
    }
    $stmt->close();
}

/* ============================
   FINAL RESPONSE
============================ */
if ($userData) {
    echo json_encode([
        "status" => "success",
        "message" => ucfirst($role) . " login successful.",
        "role" => $role,
        "user" => $userData
    ]);
} else {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Invalid username or password."]);
}

$conn->close();
