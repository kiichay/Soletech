<?php
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}

if (isset($_POST['id'])) {
    $id = intval($_POST['id']);
    $sql = "UPDATE admin_notifications SET status='read', read_at=NOW() WHERE notification_id=$id";
    echo $conn->query($sql) ? "success" : "error";
}

if (isset($_POST['mark_all'])) {
    $sql = "UPDATE admin_notifications SET status='read', read_at=NOW() WHERE status='unread'";
    echo $conn->query($sql) ? "success" : "error";
}

$conn->close();
