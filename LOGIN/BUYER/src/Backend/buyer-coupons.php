<?php
// get-buyer-coupons.php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

$buyer_id = $_SESSION['user_id'];

$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    http_response_code(500);
    die(json_encode(["error" => "DB connection failed."]));
}

// Get assigned coupons for this buyer
$sql = "
    SELECT c.coupon_id, c.coupon_code, c.coupon_type,
    CASE
        WHEN c.coupon_type = 'shipping_discount' THEN 'Shipping Discount'
        WHEN c.coupon_type = 'pay_later' THEN 'Pay Later'
        WHEN c.coupon_type = 'item_discount' THEN 'Item Discount'
    END AS coupon_name, 
    c.discount_value, c.discount_unit, c.max_uses, c.used_count, c.expiry_date, c.status, ca.is_used
    FROM coupon_assignments ca
    JOIN coupons c ON ca.coupon_id = c.coupon_id
    WHERE ca.buyer_id = ?
    AND c.status = 'active'
    ORDER BY c.expiry_date ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $buyer_id);
$stmt->execute();
$result = $stmt->get_result();

$coupons = [];
while ($row = $result->fetch_assoc()) {
    // Check expiry
    $row['expired'] = ($row['expiry_date'] && $row['expiry_date'] < date('Y-m-d')) ? true : false;
    $row['usable'] = (!$row['is_used'] && !$row['expired'] && $row['used_count'] < $row['max_uses']);
    $coupons[] = $row;
}

$stmt->close();
$conn->close();

echo json_encode(["coupons" => $coupons]);
