<?php
session_start();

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
function login_error() {
    // Adds ?error=1 to the URL to signal a failed login
    header("Location: /LOGIN/login.php?error=1");
    exit();
}

// 3. CHECK FORM SUBMISSION
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $conn->real_escape_string($_POST['username']);
    $password = $_POST['password'];

    $user_found = false;

    // 4. CHECK ADMIN TABLE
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
            header("Location: /LOGIN/ADMIN/admin_users.php"); 
            $user_found = true;
        }
    }
    $stmt->close();

    // 5. IF NOT ADMIN, CHECK SELLER TABLE  
    if (!$user_found) {
        $stmt = $conn->prepare("SELECT seller_id, seller_username, seller_password FROM seller WHERE seller_username = ?");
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

            if ($password === $user['seller_password']){
                
                    //check if seller is verified
                if ($is_verified){
                    $_SESSION['user_id'] = $user['seller_id'];
                    $_SESSION['username'] = $user['seller_username'];
                    $_SESSION['role'] = 'seller';

                    // ✅ Fetch seller's profile image
                    $profile_stmt = $conn->prepare("SELECT seller_profileImage FROM seller WHERE seller_id = ?");
                    $profile_stmt->bind_param("i", $user['seller_id']);
                    $profile_stmt->execute();
                    $profile_result = $profile_stmt->get_result();
                    $profile_data = $profile_result->fetch_assoc();

                    $_SESSION['profile_image'] = $profile_data['seller_profileImage'] ?? 'images/profile.jpg';
                    $profile_stmt->close();

                    // Fetch seller plan
                    $plan_query = "
                    SELECT sp.name AS plan_name 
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

                    $_SESSION['plan'] = $plan['plan_name'] ?? 'Free';
                    $plan_stmt->close();

                    // ✅✅✅ CHECK AND REACTIVATE ACCOUNT IF INACTIVE ✅✅✅
                    $check_status_stmt = $conn->prepare("
                        SELECT status 
                        FROM status_account 
                        WHERE seller_id = ? 
                        ORDER BY status_date DESC 
                        LIMIT 1
                    ");
                    $check_status_stmt->bind_param("i", $user['seller_id']);
                    $check_status_stmt->execute();
                    $status_result = $check_status_stmt->get_result();
                    $status_data = $status_result->fetch_assoc();
                    $check_status_stmt->close();

                    if ($status_data && $status_data['status'] === 'Inactive') {
                        // Insert new Active status record
                        $status_insert_stmt = $conn->prepare("
                            INSERT INTO status_account (status, status_date, seller_id, buyer_id) 
                            VALUES ('Active', NOW(), ?, NULL)
                        ");
                        $status_insert_stmt->bind_param("i", $user['seller_id']);
                        
                        if ($status_insert_stmt->execute()) {
                            $_SESSION['account_reactivated'] = true;
                        } else {
                            error_log("Reactivation failed: " . $status_insert_stmt->error);
                        }
                        
                        $status_insert_stmt->close();
                    }
                    
                     $conn->close();
                    header("Location: /LOGIN/SellerCodes/home.php");
                    $user_found = true;
                } else {
                    // Seller not verified
                    $conn->close();
                    header("Location: /LOGIN/login.php?error=2");
                    exit();
                }
            } else {
                // Wrong password
                $conn->close();
                login_error();
            }
        } else {
            $stmt->close();
        }
    }



    // 6. IF NOT SELLER, CHECK BUYER TABLE
    if (!$user_found) {
        $stmt = $conn->prepare("SELECT buyer_id, buyer_username, buyer_password FROM buyer WHERE buyer_username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if ($password === $user['buyer_password']) {
                $_SESSION['user_id'] = $user['buyer_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = 'buyer';
                header("Location: /LOGIN/BUYER/src/buyer-dashboard.php");
                $user_found = true;
            }
        }
        $stmt->close();
    }
    
    // 7. IF USER WAS NEVER FOUND, OR PASSWORD WAS WRONG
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

// Check if account is inactive and reactivate
$check_status_stmt = $conn->prepare("SELECT account_status FROM seller WHERE seller_id = ?");
$check_status_stmt->bind_param("i", $user_id);
$check_status_stmt->execute();
$status_result = $check_status_stmt->get_result();
$status_data = $status_result->fetch_assoc();
$check_status_stmt->close();

if ($status_data && $status_data['account_status'] === 'Inactive') {
    // Start transaction for reactivation
    $conn->begin_transaction();
    
    try {
        // Update seller account status to Active
        $reactivate_stmt = $conn->prepare("UPDATE seller SET account_status = 'Active' WHERE seller_id = ?");
        $reactivate_stmt->bind_param("i", $user_id);
        $reactivate_stmt->execute();
        $reactivate_stmt->close();
        
        // Insert record into status_account table
        $status_insert_stmt = $conn->prepare("INSERT INTO status_account (status, status_date, seller_id, buyer_id) VALUES ('Active', NOW(), ?, 0)");
        $status_insert_stmt->bind_param("i", $user_id);
        $status_insert_stmt->execute();
        $status_insert_stmt->close();
        
        // Commit transaction
        $conn->commit();
        
        // Set session flag for welcome back message
        $_SESSION['account_reactivated'] = true;
        
    } catch (Exception $e) {
        // Rollback on error
        $conn->rollback();
        error_log("Reactivation failed: " . $e->getMessage());
    }
}
?>

