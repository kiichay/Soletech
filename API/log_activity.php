<?php
/**
 * Logging Utility
 * Helper functions to log user activities
 */

function logActivity($user_id, $user_type, $username, $action, $description = '', $page_accessed = '', $status = 'success') {
    $servername = "localhost";
    $db_user = "root";
    $db_password = "1234";
    $dbname = "capstone";

    $conn = new mysqli($servername, $db_user, $db_password, $dbname);
    if ($conn->connect_error) {
        error_log("Database connection error: " . $conn->connect_error);
        return false;
    }

    // Get IP address
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip_address = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip_address = $_SERVER['HTTP_X_FORWARDED_FOR'];
    }

    // Get user agent
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

    // Get page accessed
    if (empty($page_accessed)) {
        $page_accessed = $_SERVER['REQUEST_URI'] ?? 'Unknown';
    }

    // Prepare statement
    $stmt = $conn->prepare("
        INSERT INTO activity_logs (user_id, user_type, username, action, description, ip_address, user_agent, page_accessed, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    if (!$stmt) {
        error_log("Prepare failed: " . $conn->error);
        $conn->close();
        return false;
    }

    $stmt->bind_param(
        'issssssss',
        $user_id,
        $user_type,
        $username,
        $action,
        $description,
        $ip_address,
        $user_agent,
        $page_accessed,
        $status
    );

    $result = $stmt->execute();
    if (!$result) {
        error_log("Execute failed: " . $stmt->error);
    }

    $stmt->close();
    $conn->close();

    return $result;
}

// Helper function to get action icon
function getActionIcon($action) {
    $icons = [
        'Login' => 'fa-sign-in-alt',
        'Logout' => 'fa-sign-out-alt',
        'Create' => 'fa-plus-circle',
        'Edit' => 'fa-edit',
        'Delete' => 'fa-trash-alt',
        'Verify' => 'fa-check-circle',
        'Approve' => 'fa-thumbs-up',
        'Decline' => 'fa-times-circle',
        'View' => 'fa-eye',
        'Upload' => 'fa-upload',
        'Download' => 'fa-download',
        'Payment' => 'fa-credit-card',
        'Order' => 'fa-shopping-cart',
    ];

    foreach ($icons as $key => $icon) {
        if (stripos($action, $key) !== false) {
            return $icon;
        }
    }

    return 'fa-circle-notch';
}
?>
