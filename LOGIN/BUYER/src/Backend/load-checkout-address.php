<?php
// load-checkout-address.php

session_start();
header('Content-Type: application/json');

// Check if buyer is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'User not logged in'
    ]);
    exit;
}

$buyer_id = $_SESSION['user_id'];
$address_key = 'checkout_address_' . $buyer_id;

// Check if address exists in session
if (isset($_SESSION[$address_key])) {
    echo json_encode([
        'success' => true,
        'address' => $_SESSION[$address_key]
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'No saved address found'
    ]);
}
?>