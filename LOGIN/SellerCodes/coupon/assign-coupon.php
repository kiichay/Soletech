<?php
// ASSIGN COUPON
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/API/log_activity.php';
$raw = file_get_contents("php://input");
error_log("RAW INPUT: " . $raw);

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed"]);
    exit;
}

$seller_id = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);

$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    http_response_code(500);
    die(json_encode(["error" => "DB connection failed."]));
}

$coupon_id = (int)($data['coupon_id'] ?? 0);
$buyer_id = (int)($data['buyer_id'] ?? 0);

if (!$coupon_id || !$buyer_id) {
    http_response_code(400);
    echo json_encode(["error" => "Missing coupon_id or buyer_id"]);
    exit;
}

$check_sql = "SELECT coupon_id FROM coupons WHERE coupon_id = ? AND seller_id = ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("ii", $coupon_id, $seller_id);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows === 0) {
    http_response_code(403);
    echo json_encode(["error" => "Coupon not found or unauthorized"]);
    $check_stmt->close();
    $conn->close();
    exit;
}

$sql = "INSERT INTO coupon_assignments (coupon_id, buyer_id, seller_id)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE assigned_at = CURRENT_TIMESTAMP";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iii", $coupon_id, $buyer_id, $seller_id);

if ($stmt->execute()) {
    http_response_code(201);
    echo json_encode([
        "success" => true,
        "message" => "Coupon assigned successfully"
    ]);

    logActivity(
        $seller_id,
        'seller',
        $_SESSION['username'] ?? 'Unknown',
        'Assign Coupon',
        'Assigned coupon ID: ' . $coupon_id . ' to buyer ID: ' . $buyer_id,
        'Coupon Management',
        'success'
    );
} else {
    http_response_code(500);
    echo json_encode(["error" => "Failed to assign coupon"]);
}

$check_stmt->close();
$stmt->close();
$conn->close();
