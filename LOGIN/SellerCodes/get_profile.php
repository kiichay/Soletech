<?php
session_start();
header('Content-Type: application/json');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors in output (would break JSON)

try {
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'error' => 'Not logged in']);
        exit;
    }

    // Database connection
    $servername = "localhost";
    $username = "root";
    $password = "1234";
    $dbname = "capstone";

    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Fetch seller data
    $stmt = $pdo->prepare("SELECT 
        seller_id,
        seller_username,
        seller_firstname,
        seller_lastname,
        seller_middleInitial,
        seller_email,
        seller_contactnumber,
        seller_address,
        seller_profileImage
    FROM seller 
    WHERE seller_id = ?");
    
    $stmt->execute([$_SESSION['user_id']]);
    $seller = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($seller) {
        // Fix profile image path
        $profileImage = $seller['seller_profileImage'];
        
        // If path starts with 'uploads/', it's from registration - adjust path
        if (!empty($profileImage) && strpos($profileImage, 'uploads/') === 0) {
            $profileImage = '../' . $profileImage;
        } elseif (empty($profileImage)) {
            $profileImage = 'images/profile.jpg'; // default
        }
        
        // Return success with data
        echo json_encode([
            'success' => true,
            'data' => [
                'seller_id' => $seller['seller_id'],
                'seller_username' => $seller['seller_username'],
                'seller_firstname' => $seller['seller_firstname'],
                'seller_lastname' => $seller['seller_lastname'],
                'seller_middleInitial' => $seller['seller_middleInitial'],
                'seller_email' => $seller['seller_email'],
                'seller_contactnumber' => $seller['seller_contactnumber'],
                'seller_address' => $seller['seller_address'],
                'seller_profileImage' => $profileImage
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Seller not found']);
    }

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Error: ' . $e->getMessage()]);
}
?>