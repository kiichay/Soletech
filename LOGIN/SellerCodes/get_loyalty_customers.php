<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php");
    exit;
}

$seller_id = $_SESSION['user_id'];

$servername = "localhost";
$username = "root"; 
$password = "1234";
$dbname = "capstone";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die(json_encode(["error" => "DB connection failed."]));
}

// Query top 10 loyal customers for this seller
$sql = "
    SELECT 
        lc.loyalty_id,
        CONCAT(b.buyer_firstname, ' ', b.buyer_lastname) AS buyer_name,
        b.buyer_email,
        b.buyer_id,
        lc.total_orders,
        lc.total_items_bought,
        lc.total_spent,
        lc.loyalty_level,
        lc.first_purchase_date,
        lc.last_purchase_date,
        lc.points
    FROM loyal_customers lc
    JOIN buyer b ON lc.buyer_id = b.buyer_id
    WHERE lc.seller_id = ? AND lc.total_spent >= 10000
    ORDER BY lc.total_spent DESC
    LIMIT 10;
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $seller_id);
$stmt->execute();
$result = $stmt->get_result();

$customers = [];
while ($row = $result->fetch_assoc()) {
    $customers[] = $row;
}

echo json_encode(["customers" => $customers]);

$stmt->close();
$conn->close();
