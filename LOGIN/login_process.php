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
            if ($password === $user['seller_password']) {
                $_SESSION['user_id'] = $user['seller_id'];
                $_SESSION['username'] = $user['seller_username'];
                $_SESSION['role'] = 'seller';

                // === FETCH SELLER PLAN ===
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

                // Default to "Free" if no active plan found
                $_SESSION['plan'] = $plan['plan_name'] ?? 'Free';

                $plan_stmt->close();

                // Redirect after setting all session data
                header("Location: /LOGIN/SellerCodes/home.php");
                $user_found = true;
            }
        }
        $stmt->close();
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
        login_error();
    }

    $conn->close();
    exit();

} else {
    // Not a POST request
    header("Location: /LOGIN/login.php");
    exit();
}
?>

