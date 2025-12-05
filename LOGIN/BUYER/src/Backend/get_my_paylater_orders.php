<?php
session_start();

header("Content-Type: application/json");

// --- AUTH CHECK ---
if (!isset($_SESSION['user_id'])) {
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

$buyer_id = intval($_SESSION['user_id']);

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

// --- BUYER'S VIEW: All their pay later orders from different sellers ---
$sql = "
SELECT 
    ca.assignment_id,
    CONCAT(s.seller_firstname, ' ', s.seller_lastname) AS seller_name,
    CONCAT(s.seller_firstname, '`s Shop') AS shop_name,
    s.seller_email,
    s.seller_contactnumber,

    ct.checkout_id,
    ct.created_at AS order_date,
    ct.total,

    cu.usage_id,
    cu.due_date,
    cu.status AS original_status,

    c.coupon_id,
    c.discount_value

FROM coupon_assignments ca
JOIN coupons c 
    ON ca.coupon_id = c.coupon_id
JOIN seller s 
    ON ca.seller_id = s.seller_id

LEFT JOIN coupon_usage cu 
    ON cu.coupon_id = c.coupon_id
    AND cu.buyer_id = ca.buyer_id

LEFT JOIN checkout ct 
    ON ct.checkout_id = cu.order_id

WHERE ca.buyer_id = ?
  AND c.coupon_type = 'pay_later'
  AND cu.usage_id IS NOT NULL

ORDER BY 
    cu.due_date ASC,
    ct.created_at DESC;
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $buyer_id);
$stmt->execute();
$result = $stmt->get_result();

$orders = [];
$today = new DateTime();

while ($row = $result->fetch_assoc()) {
    // Calculate total due amount
    $totalAmount = isset($row['total']) ? floatval($row['total']) : 0;
    $row['total_due'] = $totalAmount;
    
    // Determine display status based on due date and DB status
    $dbStatus = $row['original_status'];
    
    if ($row['due_date']) {
        $dueDate = new DateTime($row['due_date']);
        $interval = $today->diff($dueDate);
        
        // If paid in DB, keep it as paid
        if ($dbStatus === 'paid') {
            $row['status'] = 'paid';
            $row['is_overdue'] = false;
        }
        // If unpaid in DB and past due date, show as overdue
        elseif ($dbStatus === 'unpaid' && $today > $dueDate) {
            $row['status'] = 'overdue';
            $row['days_overdue'] = $interval->days;
            $row['is_overdue'] = true;
        }
        // If unpaid in DB and before due date, show as pending
        elseif ($dbStatus === 'unpaid') {
            $row['status'] = 'pending';
            $row['days_until_due'] = $interval->days;
            $row['is_overdue'] = false;
        }
        // Any other status from DB
        else {
            $row['status'] = $dbStatus ?: 'pending';
            $row['is_overdue'] = false;
        }
    } else {
        // No due date set, use DB status directly
        $row['status'] = $dbStatus === 'unpaid' ? 'pending' : ($dbStatus ?: 'pending');
        $row['is_overdue'] = false;
    }
    
    // Add status badge color helper
    $row['status_color'] = match($row['status']) {
        'pending' => 'warning',
        'overdue' => 'danger',
        'paid' => 'success',
        default => 'secondary'
    };
    
    $orders[] = $row;
}

// Count orders by status
$pending_count = count(array_filter($orders, fn($o) => $o['status'] === 'pending'));
$overdue_count = count(array_filter($orders, fn($o) => $o['status'] === 'overdue'));
$paid_count = count(array_filter($orders, fn($o) => $o['status'] === 'paid'));

echo json_encode([
    "success" => true,
    "orders" => $orders,
    "total_orders" => count($orders),
    "pending_count" => $pending_count,
    "overdue_count" => $overdue_count,
    "paid_count" => $paid_count
]);

$stmt->close();
$conn->close();
?>