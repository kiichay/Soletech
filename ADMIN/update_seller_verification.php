<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $servername = "localhost";
    $username = "root";
    $password = "1234";
    $dbname = "capstone";

    $conn = new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_error) {
        die("Database connection failed: " . $conn->connect_error);
    }

    $seller_id = intval($_POST['seller_id']);
    $action = $_POST['action'];

    if ($action === 'approve') {
        $sql = "UPDATE seller_verification SET IS_VERIFIED = 1, VERIFIED_BY = 1 WHERE seller_id = ?";
    } elseif ($action === 'decline') {
        $sql = "UPDATE seller_verification SET IS_VERIFIED = 0, VERIFIED_BY = 1 WHERE seller_id = ?";
    } else {
        echo "Invalid action";
        exit;
    }

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $seller_id);

    if ($stmt->execute()) {
        echo ucfirst($action) . " successful!";
    } else {
        echo "Error updating: " . $conn->error;
    }

    $stmt->close();
    $conn->close();
}
