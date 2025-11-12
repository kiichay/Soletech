<?php
// save-checkout-address.php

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

// Get the posted data
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid data'
    ]);
    exit;
}

// Store address in session with buyer-specific key
$address_key = 'checkout_address_' . $buyer_id;
$_SESSION[$address_key] = [
    'fullName' => $data['fullName'] ?? '',
    'phoneNumber' => $data['phoneNumber'] ?? '',
    'region' => $data['region'] ?? [],
    'province' => $data['province'] ?? [],
    'city' => $data['city'] ?? [],
    'barangay' => $data['barangay'] ?? [],
    'streetAddress' => $data['streetAddress'] ?? '',
    'savedAt' => date('Y-m-d H:i:s')
];

echo json_encode([
    'success' => true,
    'message' => 'Address saved successfully'
]);
?>