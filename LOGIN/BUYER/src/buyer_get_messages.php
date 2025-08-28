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

$chat_id   = isset($_GET['chat_id']) ? intval($_GET['chat_id']) : 0;

if ($chat_id <= 0) {
    echo json_encode(["error" => "Invalid chat_id"]);
    exit;
}

$sql = "
    SELECT 
        m.message_id, 
        m.message, 
        m.sent_at, 
        m.sender_type,
        m.sender_id,
        -- sender details
        CASE 
            WHEN m.sender_type = 'buyer' THEN b.buyer_firstname
            ELSE s.seller_firstname 
        END AS firstname,
        CASE 
            WHEN m.sender_type = 'buyer' THEN b.buyer_profileimage
            ELSE s.seller_profileimage 
        END AS profileimage
    FROM messages m
    LEFT JOIN buyer b 
        ON (m.sender_type = 'buyer' AND m.sender_id = b.buyer_id)
    LEFT JOIN seller s 
        ON (m.sender_type = 'seller' AND m.sender_id = s.seller_id)
    WHERE m.chat_id = ?
    ORDER BY m.sent_at ASC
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
?>
