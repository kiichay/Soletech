<?php
// Start a session to store user data after login
session_start();

// 1. DATABASE CONNECTION
$db_server = "localhost";
$db_user = "root";
$db_pass = "1234";
$db_name = "capstone";
$conn = new mysqli($db_server, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// 2. CHECK FORM SUBMISSION
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 3. GET USERNAME AND PASSWORD FROM FORM
    $username = $conn->real_escape_string($_POST['username']);
    $password = $_POST['password'];

    // 4. PREPARE SQL TO FIND THE USER
    // We select the user from the 'seller' table
    $sql = "SELECT seller_id, seller_username, seller_password FROM seller WHERE seller_username = ?";
    
    $stmt = $conn->prepare($sql);
    
    if ($stmt) {
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        // 5. VERIFY USER AND PASSWORD
        if ($result->num_rows == 1) {
            // User found, now verify the password
            $user = $result->fetch_assoc();
            
            // Use password_verify() to check against the hashed password
            if (password_verify($password, $user['seller_password'])) {
                // Password is correct! Login successful.
                
                // Store user data in the session
                $_SESSION['user_id'] = $user['seller_id'];
                $_SESSION['username'] = $user['seller_username'];
                $_SESSION['role'] = 'seller'; // Set the role

                // Redirect to the seller's dashboard or homepage
                header("Location: SellerCodes/inventory.php"); // Create this page next
                exit();
            } else {
                // Incorrect password
                die("Invalid username or password.");
            }
        } else {
            // User not found
            die("Invalid username or password.");
        }

        $stmt->close();
    } else {
        die("Error: Could not prepare the statement. " . $conn->error);
    }

    $conn->close();

} else {
    // Not a POST request, redirect to login page
    header("Location: login.php");
    exit();
}
?>