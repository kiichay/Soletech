<?php
session_start();
require_once 'db-connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php");
    exit;
}

if (!isset($_GET['seller_id'])) {
    die("Missing seller_id");
}

$buyer_id = $_SESSION['user_id'];
$seller_id = intval($_GET['seller_id']);

// --- 1️⃣ Check if chat already exists ---
$sql = "SELECT chat_id FROM chats WHERE buyer_id = ? AND seller_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $buyer_id, $seller_id);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    // Chat exists
    $chat_id = $row['chat_id'];
} else {
    // --- 2️⃣ Create a new chat ---
    $insert = $conn->prepare("INSERT INTO chats (buyer_id, seller_id) VALUES (?, ?)");
    $insert->bind_param("ii", $buyer_id, $seller_id);
    $insert->execute();
    $chat_id = $insert->insert_id;
}

// --- 3️⃣ Redirect to seller inbox with chat selected ---
header("Location: buyer-inbox.php?chat_id=" . $chat_id);
exit;
