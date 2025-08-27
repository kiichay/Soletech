<?php
// Start a session to handle potential messages
session_start();

// ===============================================
// 1. DATABASE CONNECTION
// ===============================================
$db_server = "localhost";
$db_user = "root";
$db_pass = "1234";
$db_name = "capstone";

// Create a new connection
$conn = new mysqli($db_server, $db_user, $db_pass, $db_name);

// Check for connection errors
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}


// ===============================================
// 2. PROCESS FORM ONLY IF SUBMITTED VIA POST
// ===============================================
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // ===============================================
    // 3. RETRIEVE AND SANITIZE FORM DATA
    // ===============================================
    $username = $conn->real_escape_string($_POST['username']);
    $password = $_POST['password']; // This will be hashed, not escaped
    $firstname = $conn->real_escape_string($_POST['firstname']);
    $lastname = $conn->real_escape_string($_POST['lastname']);
    $middleinitial = $conn->real_escape_string($_POST['middleinitial']);
    $contactnumber = $conn->real_escape_string($_POST['contactnumber']);
    $address = $conn->real_escape_string($_POST['address']);

    // Securely hash the password for database storage
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);


    // ===============================================
    // 4. HANDLE FILE UPLOADS (BEST PRACTICE METHOD)
    // ===============================================
    $upload_dir = "uploads/";
    
    // --- Function to process a single file upload ---
    function handle_upload($file_key, $upload_dir, $is_required = true) {
        // Check if file exists and was uploaded without errors
        if (isset($_FILES[$file_key]) && $_FILES[$file_key]['error'] === UPLOAD_ERR_OK) {
            $file_tmp_name = $_FILES[$file_key]['tmp_name'];
            $file_name = $_FILES[$file_key]['name'];
            
            // Create a unique filename to prevent overwriting existing files
            $unique_file_name = uniqid('', true) . '-' . basename($file_name);
            $destination = $upload_dir . $unique_file_name;

            // Move the uploaded file to the destination folder
            if (move_uploaded_file($file_tmp_name, $destination)) {
                return $destination; // Return the path for database storage
            }
        }
        
        // If the file is required but failed, stop the script
        if ($is_required) {
            die("Error: Failed to upload the required file: " . $file_key);
        }

        // Return a default path or empty string if not required and failed
        return "uploads/default-avatar.png"; 
    }

    // Process both uploaded files using the function
    $photo_path = handle_upload('photo', $upload_dir, false); // Photo is not required, will use default
    $document_path = handle_upload('document', $upload_dir, true); // Document is required


    // ===============================================
    // 5. INSERT DATA INTO DATABASE
    // ===============================================
    // SQL query matching your table columns
    $sql = "INSERT INTO seller (seller_username, seller_password, seller_firstname, seller_lastname, seller_middleinitial, seller_contactnumber, seller_address, seller_profileimage, seller_legitimacy) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    // Prepare the SQL statement to prevent SQL injection
    $stmt = $conn->prepare($sql);

    if ($stmt) {
        // Bind the variables to the placeholders in the SQL query
        // "sssssssss" indicates that all nine parameters are strings
        $stmt->bind_param("sssssssss", 
            $username,
            $hashed_password,
            $firstname,
            $lastname,
            $middleinitial,
            $contactnumber,
            $address,
            $photo_path,
            $document_path
        );

        // Execute the statement and check for success
        if ($stmt->execute()) {
            // ===============================================
            // 6. REDIRECT ON SUCCESS
            // ===============================================
            header("Location: login.php?status=success");
            exit(); // Stop the script after redirecting
        } else {
            // Provide a more user-friendly error for duplicate usernames
            if ($conn->errno == 1062) { // 1062 is the MySQL error code for a duplicate entry
                die("Error: This username is already taken. Please go back and choose another one.");
            } else {
                // For other errors, show the generic error
                die("Error: Could not save data. " . $stmt->error);
            }
        }

        // Close the statement
        $stmt->close();
    } else {
        die("Error: Could not prepare the SQL statement. " . $conn->error);
    }

    // Close the database connection
    $conn->close();

} else {
    // If someone tries to access this page directly, send them back to the registration form
    header("Location: seller_register.php");
    exit();
}
?>