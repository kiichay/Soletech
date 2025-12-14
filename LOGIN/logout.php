<?php
session_start();
include '../API/log_activity.php';

// Log logout before destroying session
if (isset($_SESSION['user_id'])) {
    logActivity(
        $_SESSION['user_id'],
        $_SESSION['role'] ?? 'guest',
        $_SESSION['username'] ?? 'Unknown',
        'Logout',
        'User logged out successfully',
        'logout.php',
        'success'
    );
}

// Unset all session variables
$_SESSION = [];

// Destroy the session
session_destroy();

// Redirect to login page
header("Location: login.php");
exit();
?>
