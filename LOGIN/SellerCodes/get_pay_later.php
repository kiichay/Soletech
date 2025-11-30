<?php
session_start();

header("Content-Type: application/json");

// --- AUTH CHECK ---
if (!isset($_SESSION['user_id'])) {
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

$seller_id = intval($_SESSION['user_id']);

// --- DB CONNECT ---
$servername = "localhost";
$username   = "root";
$password   = "1234";
$dbname     = "capstone";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    echo json_encode(["error" => "DB connection failed"]);
    exit;
}

// --- SQL FIXES APPLIED ---
$sql = "
        SELECT 
        ca.assignment_id,
        CONCAT(b.buyer_firstname, ' ', b.buyer_lastname) AS buyer_name,
        b.buyer_email,
        b.buyer_contactnumber,

        ct.checkout_id,
        ct.created_at,
        ct.total,

        cu.due_date,
        cu.status
    FROM coupon_assignments ca
    JOIN coupons c ON ca.coupon_id = c.coupon_id
    JOIN buyer b ON ca.buyer_id = b.buyer_id
LEFT JOIN coupon_usage cu 
    ON cu.coupon_id = c.coupon_id
    AND cu.usage_id = (
        SELECT MAX(cu2.usage_id)
        FROM coupon_usage cu2
        WHERE cu2.coupon_id = c.coupon_id
    )
LEFT JOIN checkout ct 
    ON ct.checkout_id = cu.order_id
    WHERE ca.seller_id = ?
      AND c.coupon_type = 'pay_later'
    ORDER BY cu.status IS NULL, cu.status, cu.due_date ASC;
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $seller_id);
$stmt->execute();
$result = $stmt->get_result();

$customers = [];

while ($row = $result->fetch_assoc()) {
    // Convert total into float & rename safely
    $totalAmount = isset($row['total']) ? floatval($row['total']) : 0;
    $row['total_due'] = $totalAmount;

    $customers[] = $row;
}

echo json_encode(["customers" => $customers]);

$stmt->close();
$conn->close();
?>
