<?php
session_start();
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die(json_encode(['success' => false, 'message' => 'DB connection failed']));
}

header('Content-Type: application/json');

$seller_Id = $_SESSION['user_id'] ?? null;
$checkout_id = $_POST['checkout_id'] ?? null;
$shipping_fee = $_POST['shipping_fee'] ?? null;

if (!$seller_Id || !$checkout_id || $shipping_fee === null) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

try {
    // Check if delivery already exists
    $checkStmt = $conn->prepare("SELECT delivery_id FROM deliveries WHERE checkout_id = ?");
    $checkStmt->bind_param("s", $checkout_id);
    $checkStmt->execute();
    $result = $checkStmt->get_result();

    if ($result->num_rows > 0) {
        // Update existing record
        $updateStmt = $conn->prepare("UPDATE deliveries SET shipping_fee = ? WHERE checkout_id = ?");
        $updateStmt->bind_param("ds", $shipping_fee, $checkout_id);
        $updateStmt->execute();
    } else {
        // Insert new record
        $insertStmt = $conn->prepare("
            INSERT INTO deliveries (checkout_id, seller_id, shipping_fee, delivery_status, driver_name)
            VALUES (?, ?, ?, NULL, NULL)
        ");
        $insertStmt->bind_param("sds", $checkout_id, $seller_Id, $shipping_fee);
        $insertStmt->execute();
    }

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
