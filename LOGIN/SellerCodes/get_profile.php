<?php
session_start();
header('Content-Type: application/json');

// Disable error display but log errors
error_reporting(E_ALL);
ini_set('display_errors', 0);

try {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'error' => 'Not logged in']);
        exit;
    }

    $servername = "localhost";
    $username = "root";
    $password = "1234";
    $dbname = "capstone";

    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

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
        // Get the raw profile image path from database
        $rawProfileImage = $seller['seller_profileImage'];
        
        // Determine the correct path for display
        $profileImage = $rawProfileImage;
        
        // If path starts with 'uploads/', adjust for SellerCodes subdirectory
        if (!empty($profileImage) && strpos($profileImage, 'uploads/') === 0) {
            $profileImage = '../' . $profileImage;
        } elseif (empty($profileImage)) {
            $profileImage = 'images/profile.jpg'; // default
        }
        
        // ✅ UPDATE SESSION with the raw database path (not the adjusted one)
        $_SESSION['profile_image'] = $rawProfileImage ?: 'images/profile.jpg';
        $_SESSION['username'] = $seller['seller_username'];
        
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
                'seller_profileImage' => $profileImage // Return adjusted path for display
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Seller not found']);
    }

} catch (PDOException $e) {
    error_log("Database error in get_profile.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    error_log("Error in get_profile.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Error: ' . $e->getMessage()]);
}
?>