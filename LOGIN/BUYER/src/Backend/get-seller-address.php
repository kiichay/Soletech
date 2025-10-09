<?php
// get-seller-address.php - Fetch seller address for pickup orders
header('Content-Type: application/json');
session_start();

// Database connection
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        throw new Exception('Database connection failed');
    }
    
    $conn->set_charset("utf8mb4");
    
    // Get product_id from request
    $product_id = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;
    
    if ($product_id <= 0) {
        throw new Exception('Invalid product ID');
    }
    
    // Query to get seller information based on product
    $query = "SELECT 
                s.seller_id,
                s.seller_username,
                s.seller_firstname,
                s.seller_lastname,
                s.seller_contactnumber,
                s.seller_address,
                s.seller_profileimage
              FROM items i
              INNER JOIN seller s ON i.seller_id = s.seller_id
              WHERE i.shoe_id = ?
              LIMIT 1";
    
    $stmt = $conn->prepare($query);
    
    if (!$stmt) {
        throw new Exception('Failed to prepare statement');
    }
    
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception('Seller not found for this product');
    }
    
    $seller = $result->fetch_assoc();
    
    // Format seller username
    $seller_username = !empty($seller['seller_username']) ? $seller['seller_username'] : 'Seller';
    
    // Get seller's full name
    $seller_firstname = trim($seller['seller_firstname'] ?? '');
    $seller_lastname = trim($seller['seller_lastname'] ?? '');
    $seller_fullname = trim("$seller_firstname $seller_lastname");
    
    // Format contact number
    $contact = $seller['seller_contactnumber'] ?? '';
    if (!empty($contact) && strlen($contact) === 11) {
        // Format as 0XXX-XXX-XXXX
        $contact = substr($contact, 0, 4) . '-' . substr($contact, 4, 3) . '-' . substr($contact, 7);
    }
    
    // Prepare response
    $response = [
        'success' => true,
        'seller_id' => $seller['seller_id'],
        'seller_username' => $seller_username,
        'seller_firstname' => $seller_firstname,
        'seller_lastname' => $seller_lastname,
        'seller_fullname' => $seller_fullname ?: '',
        'seller_address' => $seller['seller_address'] ?? 'Address not available',
        'seller_contact' => $contact,
        'seller_profileimage' => $seller['seller_profileimage'] ?? ''
    ];
    
    $stmt->close();
    $conn->close();
    
    echo json_encode($response);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>