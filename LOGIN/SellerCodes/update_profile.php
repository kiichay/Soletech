<?php
// Start output buffering to catch any errors
ob_start();

session_start();
include '../../API/log_activity.php';

// Clear any output that might have been generated
ob_end_clean();

// Set JSON header
header('Content-Type: application/json');

// Error handling
error_reporting(0);
ini_set('display_errors', 0);

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$seller_Id = $_SESSION['user_id'];

// Database connection
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    logActivity(
        $seller_Id,
        'seller',
        $_SESSION['username'] ?? 'Unknown',
        'Update Profile Failed',
        'Database connection error: ' . $e->getMessage(),
        'update_profile.php',
        'error'
    );
    echo json_encode(['success' => false, 'error' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}

// Get JSON data
$rawData = file_get_contents('php://input');
$data = json_decode($rawData, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    logActivity(
        $seller_Id,
        'seller',
        $_SESSION['username'] ?? 'Unknown',
        'Update Profile Failed',
        'Invalid JSON data provided',
        'update_profile.php',
        'error'
    );
    echo json_encode(['success' => false, 'error' => 'Invalid JSON data']);
    exit;
}

// Validate required fields
if (empty($data['username']) || empty($data['firstname']) || empty($data['lastname']) || 
    empty($data['email']) || empty($data['contactNumber']) || empty($data['address'])) {
    logActivity(
        $seller_Id,
        'seller',
        $_SESSION['username'] ?? 'Unknown',
        'Update Profile Failed',
        'Missing required fields in profile update',
        'update_profile.php',
        'error'
    );
    echo json_encode(['success' => false, 'error' => 'All fields are required']);
    exit;
}

try {
    // Check if username is already taken by another user
    $stmt = $pdo->prepare("SELECT seller_id FROM seller WHERE seller_username = ? AND seller_id != ?");
    $stmt->execute([$data['username'], $seller_Id]);
    if ($stmt->fetch()) {
        logActivity(
            $seller_Id,
            'seller',
            $_SESSION['username'] ?? 'Unknown',
            'Update Profile Failed',
            'Username already taken: ' . $data['username'],
            'update_profile.php',
            'error'
        );
        echo json_encode(['success' => false, 'error' => 'Username is already taken']);
        exit;
    }

    // Check if email is already taken by another user
    $stmt = $pdo->prepare("SELECT seller_id FROM seller WHERE seller_email = ? AND seller_id != ?");
    $stmt->execute([$data['email'], $seller_Id]);
    if ($stmt->fetch()) {
        logActivity(
            $seller_Id,
            'seller',
            $_SESSION['username'] ?? 'Unknown',
            'Update Profile Failed',
            'Email already in use: ' . $data['email'],
            'update_profile.php',
            'error'
        );
        echo json_encode(['success' => false, 'error' => 'Email is already in use']);
        exit;
    }

    // Handle password change - FIXED: Check if passwords are not empty AND not null
    $updatePassword = false;
    if (isset($data['currentPassword']) && isset($data['newPassword']) && 
        !empty(trim($data['currentPassword'])) && !empty(trim($data['newPassword']))) {
        
        // Verify current password
        $stmt = $pdo->prepare("SELECT seller_password FROM seller WHERE seller_id = ?");
        $stmt->execute([$seller_Id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            logActivity(
                $seller_Id,
                'seller',
                $_SESSION['username'] ?? 'Unknown',
                'Update Profile Failed',
                'User not found during password verification',
                'update_profile.php',
                'error'
            );
            echo json_encode(['success' => false, 'error' => 'User not found']);
            exit;
        }
        
        // Check if password is hashed or plain text
        $isHashed = (strlen($user['seller_password']) === 60 && strpos($user['seller_password'], '$2y$') === 0);
        
        $passwordCorrect = false;
        
        if ($isHashed) {
            // Use password_verify for hashed passwords
            $passwordCorrect = password_verify($data['currentPassword'], $user['seller_password']);
        } else {
            // Direct comparison for plain text passwords (INSECURE - for migration only)
            $passwordCorrect = ($data['currentPassword'] === $user['seller_password']);
        }
        
        if (!$passwordCorrect) {
            logActivity(
                $seller_Id,
                'seller',
                $_SESSION['username'] ?? 'Unknown',
                'Update Profile Failed',
                'Current password is incorrect',
                'update_profile.php',
                'error'
            );
            echo json_encode(['success' => false, 'error' => 'Current password is incorrect']);
            exit;
        }
        
        $updatePassword = true;
    }

    // Update profile
    if ($updatePassword) {
        // WARNING: Storing plain text password (NOT SECURE!)
        $stmt = $pdo->prepare("UPDATE seller SET 
            seller_username = ?,
            seller_firstname = ?, 
            seller_lastname = ?, 
            seller_middleInitial = ?, 
            seller_email = ?, 
            seller_contactnumber = ?, 
            seller_address = ?,
            seller_password = ?
            WHERE seller_id = ?
        ");
        $result = $stmt->execute([
            $data['username'],
            $data['firstname'],
            $data['lastname'],
            $data['middleInitial'] ?? '',
            $data['email'],
            $data['contactNumber'],
            $data['address'],
            $data['newPassword'], // Plain text - NOT SECURE!
            $seller_Id
        ]);
    } else {
        $stmt = $pdo->prepare("UPDATE seller SET 
            seller_username = ?,
            seller_firstname = ?, 
            seller_lastname = ?, 
            seller_middleInitial = ?, 
            seller_email = ?, 
            seller_contactnumber = ?, 
            seller_address = ?
            WHERE seller_id = ?
        ");
        $result = $stmt->execute([
            $data['username'],
            $data['firstname'],
            $data['lastname'],
            $data['middleInitial'] ?? '',
            $data['email'],
            $data['contactNumber'],
            $data['address'],
            $seller_Id
        ]);
    }

    if ($result) {
        // Update session username if changed
        $_SESSION['username'] = $data['username'];
        
        // Log successful profile update
        $updateDescription = 'Profile updated - Username: ' . $data['username'] . ', Email: ' . $data['email'];
        if ($updatePassword) {
            $updateDescription .= ', Password changed';
        }
        
        logActivity(
            $seller_Id,
            'seller',
            $data['username'],
            'Update Profile',
            $updateDescription,
            'Account',
            'success'
        );
        
        $message = $updatePassword ? 'Profile and password updated successfully' : 'Profile updated successfully';
        echo json_encode(['success' => true, 'message' => $message]);
    } else {
        logActivity(
            $seller_Id,
            'seller',
            $_SESSION['username'] ?? 'Unknown',
            'Update Profile Failed',
            'Database update failed for seller ID: ' . $seller_Id,
            'update_profile.php',
            'error'
        );
        echo json_encode(['success' => false, 'error' => 'Failed to update profile']);
    }
} catch (Exception $e) {
    logActivity(
        $seller_Id,
        'seller',
        $_SESSION['username'] ?? 'Unknown',
        'Update Profile Failed',
        'Exception: ' . $e->getMessage(),
        'update_profile.php',
        'error'
    );
    echo json_encode(['success' => false, 'error' => 'An error occurred: ' . $e->getMessage()]);
}
?>