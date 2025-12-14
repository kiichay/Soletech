<?php
session_start();
include_once '../../API/log_activity.php';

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
    logActivity(
        $sender_id,
        'seller',
        $_SESSION['username'] ?? 'Unknown',
        'Send Message Failed',
        'Missing required fields - chat_id or message invalid',
        'Inbox Page',
        'error'
    );
    echo json_encode(["status" => "error", "message" => "Missing required fields"]);
    exit;
}

// Insert safely with prepared statement
$sql = "INSERT INTO messages (chat_id, sender_type, sender_id, message) VALUES (?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("isis", $chat_id, $sender_type, $sender_id, $message);

if ($stmt->execute()) {
    // Log successful message send
    $messagePreview = substr($message, 0, 50) . (strlen($message) > 50 ? '...' : '');
    logActivity(
        $sender_id,
        'seller',
        $_SESSION['username'] ?? 'Unknown',
        'Send Message',
        'Message sent to chat #' . $chat_id . ': "' . $messagePreview . '"',
        'Seller Inbox Page',
        'success'
    );
    
    echo json_encode([
        "status" => "success",
        "message" => $message,
        "sender_type" => $sender_type,
        "sent_at" => date("H:i") // return timestamp like messenger
    ]);
} else {
    // Log failed message send
    logActivity(
        $sender_id,
        'seller',
        $_SESSION['username'] ?? 'Unknown',
        'Send Message Failed',
        'Database error: ' . $stmt->error,
        'send_messages.php',
        'error'
    );
    
    echo json_encode(["status" => "error", "message" => $stmt->error]);
}

$stmt->close();
$conn->close();
?>
