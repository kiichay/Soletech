<?php
session_start();
include '../../../API/log_activity.php';
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die(json_encode(["status" => "error", "message" => "DB connection failed"]));
}

// Validate inputs
$message     = $_POST['chat_message'] ?? '';
$chat_id     = intval($_POST['chat_id'] ?? 0);
$sender_type = $_POST['sender_type'] ?? '';
$sender_id   = intval($_POST['user_id'] ?? 0);

if (empty($message) || $chat_id <= 0 || empty($sender_type) || $sender_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Missing required fields"]);
    exit;
}

// Insert safely with prepared statement
$sql = "INSERT INTO messages (chat_id, sender_type, sender_id, message) VALUES (?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("isis", $chat_id, $sender_type, $sender_id, $message);

logActivity(
    $sender_id,
    'buyer',
    $_SESSION['username'] ?? 'Unknown',
    'Send Message',
    'Buyer sent a message in Chat ID: ' . $chat_id,
    'Buyer Inbox Page',
    'success'
);

if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => $message,
        "sender_type" => $sender_type,
        "sent_at" => date("H:i") // return timestamp like messenger
    ]);
} else {
    echo json_encode(["status" => "error", "message" => $stmt->error]);
}

$stmt->close();
$conn->close();
