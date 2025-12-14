<?php
session_start();
include '../API/log_activity.php';
// DATABASE CONNECTION
$db_server = "localhost";
$db_user = "root";
$db_pass = "1234";
$db_name = "capstone";
$conn = new mysqli($db_server, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// FUNCTION TO REDIRECT WITH ERROR
function login_error($username = '', $reason = 'Invalid credentials') {
    logActivity(0, 'guest', $username, 'Login Failed', $reason, 'login.php', 'error');
    header("Location: /LOGIN/login.php?error=1");
    exit();
}

// CHECK FORM SUBMISSION
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $conn->real_escape_string($_POST['username']);
    $password = $_POST['password'];

    $user_found = false;

    // CHECK ADMIN TABLE
    $stmt = $conn->prepare("SELECT admin_id, admin_username, admin_password FROM ADMIN WHERE admin_username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if ($password === $user['admin_password']) {
            $_SESSION['user_id'] = $user['admin_id'];
            $_SESSION['username'] = $user['admin_username'];
            $_SESSION['role'] = 'admin';
            
            logActivity($user['admin_id'], 'admin', $user['admin_username'], 'Login', 'Admin logged in successfully', 'Login Page', 'success');
            
            header("Location: /LOGIN/ADMIN/admin_users.php"); 
            $user_found = true;
        } else {
            logActivity($user['admin_id'], 'admin', $username, 'Login Failed', 'Wrong password', 'login.php', 'error');
        }
    }
    $stmt->close();

    // IF NOT ADMIN, CHECK SELLER TABLE  
    if (!$user_found) {
        $stmt = $conn->prepare("SELECT seller_id, seller_username, seller_password, account_status FROM seller WHERE seller_username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            // Check if seller is verified
            $stmt = $conn->prepare("SELECT is_verified FROM seller_verification WHERE seller_id = ?");
            $stmt->bind_param('i', $user['seller_id']);
            $stmt->execute();
            $verifiedResult = $stmt->get_result();
            $verifiedRow = $verifiedResult->fetch_assoc();
            $is_verified = $verifiedRow['is_verified'] ?? 0;

            $stmt->close();

            if ($password === $user['seller_password']) {
                
                // Check if seller is verified
                if ($is_verified) {

                    // CHECK AND REACTIVATE ACCOUNT IF INACTIVE
                    if ($user['account_status'] === 'Inactive') {
                        $conn->begin_transaction();

                        try {
                            // Update seller account_status to Active
                            $reactivate_stmt = $conn->prepare("UPDATE seller SET account_status = 'Active' WHERE seller_id = ?");
                            $reactivate_stmt->bind_param("i", $user['seller_id']);
                            $reactivate_stmt->execute();
                            $reactivate_stmt->close();
                            
                            // Insert record into status_account table for tracking
                            $status_insert_stmt = $conn->prepare("INSERT INTO status_account (status, status_date, seller_id, buyer_id) VALUES ('Active', NOW(), ?, NULL)");
                            $status_insert_stmt->bind_param("i", $user['seller_id']);
                            $status_insert_stmt->execute();
                            $status_insert_stmt->close();
                            
                            $conn->commit();
                            $_SESSION['account_reactivated'] = true;
                            logActivity($user['seller_id'], 'seller', $user['seller_username'], 'Account Reactivated', 'Seller account reactivated during login', 'Login Page', 'success');
                            
                        } catch (Exception $e) {
                            $conn->rollback();
                            error_log("Reactivation failed: " . $e->getMessage());
                            logActivity($user['seller_id'], 'seller', $user['seller_username'], 'Account Reactivation Failed', 'Error: ' . $e->getMessage(), 'Login Page', 'error');
                        }
                    }

                    // Set session variables
                    $_SESSION['user_id'] = $user['seller_id'];
                    $_SESSION['username'] = $user['seller_username'];
                    $_SESSION['role'] = 'seller';

                    // Fetch seller's profile image
                    $profile_stmt = $conn->prepare("SELECT seller_profileImage FROM seller WHERE seller_id = ?");
                    $profile_stmt->bind_param("i", $user['seller_id']);
                    $profile_stmt->execute();
                    $profile_result = $profile_stmt->get_result();
                    $profile_data = $profile_result->fetch_assoc();

                    $_SESSION['profile_image'] = $profile_data['seller_profileImage'] ?? 'images/profile.jpg';
                    $profile_stmt->close();

                    // Fetch seller plan
                    $plan_query = "
                    SELECT sp.name AS plan_name, u.status AS status
                    FROM users u
                    LEFT JOIN subscription_plans sp ON u.plan_id = sp.id
                    WHERE u.seller_id = ?
                    LIMIT 1
                ";
                    $plan_stmt = $conn->prepare($plan_query);
                    $plan_stmt->bind_param("i", $user['seller_id']);
                    $plan_stmt->execute();
                    $plan_result = $plan_stmt->get_result();
                    $plan = $plan_result->fetch_assoc();
                    if ($plan) {
                        $_SESSION['plan'] = $plan['plan_name'] ?? 'Free';
                        $_SESSION['status'] = strtolower($plan['status']); // status is guaranteed to exist here
                    } else {
                        $_SESSION['plan'] = 'Free';
                        $_SESSION['status'] = 'active';
                    }
                    $plan_stmt->close();
                    
                    logActivity($user['seller_id'], 'seller', $user['seller_username'], 'Login', 'Seller logged in - Plan: ' . $_SESSION['plan'], 'Login Page', 'success');
                    
                    $conn->close();
                    header("Location: /LOGIN/SellerCodes/home.php");
                    $user_found = true;
                } else {
                    // Seller not verified
                    logActivity($user['seller_id'], 'seller', $username, 'Login Failed', 'Seller account not verified', 'Login Page', 'error');
                    $conn->close();
                    header("Location: /LOGIN/login.php?error=2");
                    exit();
                }
            } else {
                // Wrong password
                logActivity($user['seller_id'], 'seller', $username, 'Login Failed', 'Wrong password', 'Login Page', 'error');
                $conn->close();
                login_error($username, 'Wrong password');
            }
        } else {
            $stmt->close();
        }
    }

    // IF NOT SELLER, CHECK BUYER TABLE
    if (!$user_found) {
        // ✅ FIRST: Fetch buyer data
        $stmt = $conn->prepare("SELECT buyer_id, buyer_username, buyer_password, account_status FROM buyer WHERE buyer_username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // ✅ Check password FIRST before doing anything else
            if ($password === $user['buyer_password']) {
                
                // ✅ NOW check if account needs reactivation
                if ($user['account_status'] === 'Inactive') {
                    $conn->begin_transaction();
                    
                    try {
                        // Update buyer account_status to Active
                        $reactivate_stmt = $conn->prepare("UPDATE buyer SET account_status = 'Active' WHERE buyer_id = ?");
                        $reactivate_stmt->bind_param("i", $user['buyer_id']);
                        $reactivate_stmt->execute();
                        $reactivate_stmt->close();
                        
                        // Insert record into status_account table for tracking
                        $status_insert_stmt = $conn->prepare("INSERT INTO status_account (status, status_date, seller_id, buyer_id) VALUES ('Active', NOW(), NULL, ?)");
                        $status_insert_stmt->bind_param("i", $user['buyer_id']);
                        $status_insert_stmt->execute();
                        $status_insert_stmt->close();
                        
                        $conn->commit();
                        $_SESSION['account_reactivated'] = true;
                        
                    } catch (Exception $e) {
                        $conn->rollback();
                        error_log("Buyer reactivation failed: " . $e->getMessage());
                        logActivity($user['buyer_id'], 'buyer', $user['buyer_username'], 'Account Reactivation Failed', 'Error: ' . $e->getMessage(), 'Login Page', 'error');
                    }
                }
                
                // ✅ Set session variables
                $_SESSION['user_id'] = $user['buyer_id'];
                $_SESSION['username'] = $user['buyer_username'];
                $_SESSION['role'] = 'buyer';
                
                logActivity($user['buyer_id'], 'buyer', $user['buyer_username'], 'Login', 'Buyer logged in successfully', 'Login Page', 'success');
                
                $conn->close();
                header("Location: /LOGIN/BUYER/src/buyer-dashboard.php");
                $user_found = true;
            } else {
                // Wrong password
                logActivity($user['buyer_id'], 'buyer', $username, 'Login Failed', 'Wrong password', 'Login Page', 'error');
                $stmt->close();
                $conn->close();
                login_error($username, 'Wrong password');
            }
        }
        $stmt->close();
    }
    
    // IF USER WAS NEVER FOUND, OR PASSWORD WAS WRONG
    if (!$user_found) {
        $conn->close();
        login_error();
    }

    $conn->close();
    exit();

} else {
    // Not a POST request
    $conn->close();
    header("Location: /LOGIN/login.php");
    exit();
}
?>