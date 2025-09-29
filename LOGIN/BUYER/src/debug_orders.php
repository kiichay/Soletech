<?php
// debug-orders.php - Simple script to debug order fetching issues
session_start();

// Database connection
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_error) {
        throw new Exception('Database connection failed: ' . $conn->connect_error);
    }
} catch (Exception $e) {
    die("Database error: " . $e->getMessage());
}

echo "<h2>Order Debug Information</h2>";

// Check session
echo "<h3>Session Information:</h3>";
echo "Session user_id: " . ($_SESSION['user_id'] ?? 'NOT SET') . "<br>";
echo "Session buyer_id: " . ($_SESSION['buyer_id'] ?? 'NOT SET') . "<br>";

$buyer_id = $_SESSION['user_id'] ?? null;

if (!$buyer_id) {
    echo "<p style='color: red;'>ERROR: No buyer ID in session!</p>";
    exit;
}

// Check all orders for this buyer
echo "<h3>All Orders for Buyer ID: $buyer_id</h3>";
$stmt = $conn->prepare("SELECT checkout_id, status, total, created_at FROM checkout WHERE buyer_id = ? ORDER BY created_at DESC");
$stmt->bind_param("s", $buyer_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo "<p style='color: red;'>No orders found for this buyer!</p>";
} else {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Checkout ID</th><th>Status</th><th>Total</th><th>Created At</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['checkout_id'] . "</td>";
        echo "<td>" . $row['status'] . "</td>";
        echo "<td>₱" . number_format($row['total'], 2) . "</td>";
        echo "<td>" . $row['created_at'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Check specifically for "To Receive" orders
echo "<h3>To Receive Orders:</h3>";
$stmt2 = $conn->prepare("SELECT checkout_id, status, total, created_at FROM checkout WHERE buyer_id = ? AND status = 'To Receive'");
$stmt2->bind_param("s", $buyer_id);
$stmt2->execute();
$result2 = $stmt2->get_result();

if ($result2->num_rows == 0) {
    echo "<p>No 'To Receive' orders found.</p>";
} else {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Checkout ID</th><th>Status</th><th>Total</th><th>Created At</th></tr>";
    while ($row = $result2->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['checkout_id'] . "</td>";
        echo "<td>" . $row['status'] . "</td>";
        echo "<td>₱" . number_format($row['total'], 2) . "</td>";
        echo "<td>" . $row['created_at'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Check unique statuses
echo "<h3>All Order Statuses in Database:</h3>";
$stmt3 = $conn->prepare("SELECT DISTINCT status FROM checkout ORDER BY status");
$stmt3->execute();
$result3 = $stmt3->get_result();

echo "<ul>";
while ($row = $result3->fetch_assoc()) {
    echo "<li>" . $row['status'] . "</li>";
}
echo "</ul>";

$conn->close();
?>

<style>
table {
    border-collapse: collapse;
    width: 100%;
}
th, td {
    text-align: left;
    padding: 8px;
}
th {
    background-color: #f2f2f2;
}
</style>