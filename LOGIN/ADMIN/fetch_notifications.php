<?php
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";  // change to your DB name

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}

$q = isset($_GET['q']) ? trim($_GET['q']) : '';

$sql = "SELECT * FROM admin_notifications";
if ($q !== '') {
    $q = $conn->real_escape_string($q);
    $sql .= " WHERE title LIKE '%$q%' OR message LIKE '%$q%' OR type LIKE '%$q%'";
}
$sql .= " ORDER BY created_at DESC";

$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
?>
        <div class="notification-card">
            <div class="notification-content">
                <div class="notification-title"><?= htmlspecialchars($row['title']); ?></div>
                <div class="notification-message"><?= htmlspecialchars($row['message']); ?></div>
                <div class="notification-meta">
                    Type: <?= ucfirst($row['type']); ?> • Created at: <?= $row['created_at']; ?>
                </div>
            </div>
            <span class="notification-status <?= $row['status']; ?>">
                <?= ucfirst($row['status']); ?>
            </span>
        </div>
<?php
    }
} else {
    echo "<p>No notifications found.</p>";
}

$conn->close();
