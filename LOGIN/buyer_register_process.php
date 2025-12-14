<?php
// Enable error reporting for debugging
require_once $_SERVER['DOCUMENT_ROOT'] . '/API/log_activity.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

// DATABASE CONNECTION 
$servername = "localhost";
$db_username = "root"; // Your database username
$db_password = "1234";     // Your database password
$dbname = "capstone"; // Your database name

// Create connection
$conn = new mysqli($servername, $db_username, $db_password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// --- FORM DATA PROCESSING ---

// Check if the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 1. Retrieve and sanitize form data
    $username = $conn->real_escape_string(trim($_POST['username']));
    $password = $_POST['password'];
    $firstname = $conn->real_escape_string(trim($_POST['firstname']));
    $lastname = $conn->real_escape_string(trim($_POST['lastname']));
    $middleinitial = $conn->real_escape_string(trim($_POST['middleinitial']));
    $contactnumber = $conn->real_escape_string(trim($_POST['contactnumber']));
    $address = $conn->real_escape_string(trim($_POST['address']));
    $email = $conn->real_escape_string(trim($_POST['email']));     



    // 2. Hash the password for security
    //$hashed_password = password_hash($password, PASSWORD_DEFAULT);
    // 2. Assign the plain password (NOT SECURE)
    $hashed_password = $password;

    // 3. Handle the profile picture upload
    $photo_path = null;
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
        $target_dir = "uploads/";
        // Create directory if it doesn't exist
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        }
        $photo_filename = basename($_FILES["photo"]["name"]);
        $target_file = $target_dir . time() . '_' . $photo_filename; // Add timestamp to prevent overwrites
        
        // Move the uploaded file to your target directory
        if (move_uploaded_file($_FILES["photo"]["tmp_name"], $target_file)) {
            $photo_path = $target_file;
        } else {
            echo "Sorry, there was an error uploading your profile picture.";
        }
    }

    // --- DATABASE INSERTION ---
    $sql = "INSERT INTO BUYER (buyer_username, buyer_password, buyer_firstname, buyer_lastname, buyer_middleInitial, buyer_contactnumber, buyer_address, buyer_profileimage, buyer_email) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

    // Use a prepared statement to prevent SQL injection
    if ($stmt = $conn->prepare($sql)) {
        // Bind parameters: s = string
        $stmt->bind_param("sssssssss", 
            $username, 
            $hashed_password, 
            $firstname, 
            $lastname, 
            $middleinitial, 
            $contactnumber, 
            $address,
            $photo_path,
            $email
        );

        logActivity(
            0,
            'guest',
            $username,
            'Buyer Registration',
            'New buyer registered with username: ' . $username,
            'Buyer Registration Page',
            'success'
        );

        // Execute the statement
        if ($stmt->execute()) {
            // Redirect to the login page with a success message
            header("Location: login.php?status=success");
            exit();
        } else {
            echo "Error: " . $stmt->error;
        }

        // Close the statement
        $stmt->close();
    } else {
        echo "Error preparing statement: " . $conn->error;
    }

    // Close the database connection
    $conn->close();

} else {
    // If the form was not submitted, redirect to the registration page
    header("Location: buyer_register.php");
    exit();
}
?>