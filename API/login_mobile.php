<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");
session_start(); // optional if you still want sessions

// DATABASE CONNECTION
$db_server = "localhost";
$db_user = "root";
$db_pass = "1234";
$db_name = "capstone";
$conn = new mysqli($db_server, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit();
}

// ONLY POST ALLOWED
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// GET JSON INPUT
$input = json_decode(file_get_contents('php://input'), true);
$username = $conn->real_escape_string($input['username'] ?? '');
$password = $input['password'] ?? '';

if (!$username || !$password) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Username and password are required']);
    exit();
}

$user_found = false;

// Helper function to handle password check (plain text for now, can replace with password_hash)
function check_password($input, $stored) {
    return $input === $stored; // Replace with password_verify if hashed
}

// --- CHECK SELLER ---
$stmt = $conn->prepare("SELECT seller_id, seller_username, seller_password, account_status FROM seller WHERE seller_username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();

    // CHECK VERIFICATION
    $stmt2 = $conn->prepare("SELECT is_verified FROM seller_verification WHERE seller_id = ?");
    $stmt2->bind_param("i", $user['seller_id']);
    $stmt2->execute();
    $verifiedResult = $stmt2->get_result();
    $verifiedRow = $verifiedResult->fetch_assoc();
    $is_verified = $verifiedRow['is_verified'] ?? 0;
    $stmt2->close();

    if (!check_password($password, $user['seller_password'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid credentials']);
        exit();
    }

    if (!$is_verified) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Seller account not verified']);
        exit();
    }

    // Reactivate inactive account
    if ($user['account_status'] === 'Inactive') {
        $conn->begin_transaction();
        try {
            $reactivate_stmt = $conn->prepare("UPDATE seller SET account_status = 'Active' WHERE seller_id = ?");
            $reactivate_stmt->bind_param("i", $user['seller_id']);
            $reactivate_stmt->execute();
            $reactivate_stmt->close();

            $status_insert_stmt = $conn->prepare("INSERT INTO status_account (status, status_date, seller_id, buyer_id) VALUES ('Active', NOW(), ?, NULL)");
            $status_insert_stmt->bind_param("i", $user['seller_id']);
            $status_insert_stmt->execute();
            $status_insert_stmt->close();

            $conn->commit();
        } catch (Exception $e) {
            $conn->rollback();
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Account reactivation failed']);
            exit();
        }
    }

    // Fetch profile image
    $profile_stmt = $conn->prepare("SELECT seller_profileImage FROM seller WHERE seller_id = ?");
    $profile_stmt->bind_param("i", $user['seller_id']);
    $profile_stmt->execute();
    $profile_result = $profile_stmt->get_result();
    $profile_data = $profile_result->fetch_assoc();
    $profile_stmt->close();

    // Fetch plan (optional)
    $plan_query = "SELECT sp.name AS plan_name, u.status AS status
                   FROM users u
                   LEFT JOIN subscription_plans sp ON u.plan_id = sp.id
                   WHERE u.seller_id = ? LIMIT 1";
    $plan_stmt = $conn->prepare($plan_query);
    $plan_stmt->bind_param("i", $user['seller_id']);
    $plan_stmt->execute();
    $plan_result = $plan_stmt->get_result();
    $plan = $plan_result->fetch_assoc();
    $plan_stmt->close();

    echo json_encode([
        'status' => 'success',
        'role' => 'seller',
        'user' => [
            'user_id' => $user['seller_id'],
            'username' => $user['seller_username'],
            'profile_image' => $profile_data['seller_profileImage'] ?? 'images/profile.jpg',
            'plan' => $plan['plan_name'] ?? 'Free',
            'plan_status' => strtolower($plan['status'] ?? 'active')
        ]
    ]);
    exit();
}
$stmt->close();

// --- CHECK BUYER ---
$stmt = $conn->prepare("SELECT buyer_id, buyer_username, buyer_password, account_status FROM buyer WHERE buyer_username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();

    if (!check_password($password, $user['buyer_password'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid credentials']);
        exit();
    }

    if ($user['account_status'] === 'Inactive') {
        $conn->begin_transaction();
        try {
            $reactivate_stmt = $conn->prepare("UPDATE buyer SET account_status = 'Active' WHERE buyer_id = ?");
            $reactivate_stmt->bind_param("i", $user['buyer_id']);
            $reactivate_stmt->execute();
            $reactivate_stmt->close();

            $status_insert_stmt = $conn->prepare("INSERT INTO status_account (status, status_date, seller_id, buyer_id) VALUES ('Active', NOW(), NULL, ?)");
            $status_insert_stmt->bind_param("i", $user['buyer_id']);
            $status_insert_stmt->execute();
            $status_insert_stmt->close();

            $conn->commit();
        } catch (Exception $e) {
            $conn->rollback();
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Account reactivation failed']);
            exit();
        }
    }

    $profile_stmt = $conn->prepare("SELECT buyer_profileImage FROM buyer WHERE buyer_id = ?");
    $profile_stmt->bind_param("i", $user['buyer_id']);
    $profile_stmt->execute();
    $profile_result = $profile_stmt->get_result();
    $profile_data = $profile_result->fetch_assoc();
    $profile_stmt->close();

    echo json_encode([
        'status' => 'success',
        'role' => 'buyer',
        'user' => [
            'user_id' => $user['buyer_id'],
            'username' => $user['buyer_username'],
            'profile_image' => $profile_data['buyer_profileImage'] ?? 'images/profile.jpg'
        ]
    ]);
    exit();
}
$stmt->close();

// IF NO USER FOUND
http_response_code(401);
echo json_encode(['success' => false, 'message' => 'Invalid credentials']);
exit();
?>
