<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$servername = "localhost";
$username   = "root";
$password   = "1234";
$dbname     = "capstone";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$chat_id = isset($_GET['chat_id']) ? intval($_GET['chat_id']) : 0;

if ($chat_id <= 0) {
    echo json_encode(["error" => "Invalid chat_id"]);
    exit;
}

// ✅ Step 1: Mark pending seller messages as delivered
$conn->query("
    UPDATE messages 
    SET status = 'delivered' 
    WHERE chat_id = $chat_id 
      AND sender_type = 'seller' 
      AND status = 'pending'
");

// ✅ Step 2: Mark delivered seller messages as seen (add timestamp)
$conn->query("
    UPDATE messages 
    SET status = 'seen', seen_at = NOW() 
    WHERE chat_id = $chat_id 
      AND sender_type = 'seller' 
      AND status = 'delivered'
");

// ✅ Step 3: Fetch all messages for this chat
$sql = "
SELECT 
    m.message_id,
    m.message,
    m.sent_at,
    m.sender_type,
    m.status,
    m.seen_at,
    CASE 
        WHEN m.sender_type = 'buyer' THEN b.buyer_firstname
        ELSE s.seller_firstname
    END AS firstname,
    CASE 
        WHEN m.sender_type = 'buyer' THEN CONCAT('../../', b.buyer_profileimage)
        ELSE CONCAT('../../', s.seller_profileimage)
    END AS profileimage
FROM messages m
JOIN chats c 
    ON m.chat_id = c.chat_id
LEFT JOIN buyer b 
    ON c.buyer_id = b.buyer_id
LEFT JOIN seller s 
    ON c.seller_id = s.seller_id
WHERE m.chat_id = ?
ORDER BY m.sent_at ASC;
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $chat_id);
$stmt->execute();
$result = $stmt->get_result();

$messages = [];
while ($row = $result->fetch_assoc()) {
    $messages[] = $row;
}

header('Content-Type: application/json');
echo json_encode($messages);

$stmt->close();
$conn->close();
