<?php
// Database connection
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: /LOGIN/login.php"); // redirect if not logged in
    exit;
}

$pdo = new PDO("mysql:host=localhost;dbname=capstone;charset=utf8", "root", "1234");

// Fetch notifications
$stmt = $pdo->query("SELECT * FROM admin_notifications ORDER BY created_at DESC");
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Separate into unread & read
$unread = array_filter($notifications, fn($n) => $n['status'] === 'unread');
$read   = array_filter($notifications, fn($n) => $n['status'] === 'read');
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Notifications</title>
    <link rel="stylesheet" href="css/admin_notification.css">
    <link href="https://fonts.googleapis.com/css?family=Poppins" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
</head>

<body>
    <div class="bar-home">
        <h1>Notifications</h1>
        <div class="search-box">
            <input type="text" id="searchInput" placeholder="Search">
            <i class="fa fa-search"></i>
        </div>
        <i class="fa fa-user-circle-o" style="font-size:50px"></i>
    </div>

    <?php include './sidebar.php'; ?>

    <div class="notification-container">
        <!-- Unread Section -->
        <div class="section-unread">
            <div class="section-header">
                <h2>Unread</h2>
                <?php if (count($unread) > 0): ?>
                    <button id="markAllBtn" class="mark-all-btn">Mark All as Read</button>
                <?php endif; ?>
            </div>
            <?php if (count($unread) > 0): ?>
                <?php foreach ($unread as $n): ?>
                    <div class="notification-card unread"
                        data-id="<?= $n['notification_id'] ?>"
                        data-link="<?= !empty($n['link']) ? '/LOGIN/ADMIN/' . $n['link'] : '' ?>">
                        <div class="notif-header">
                            <span class="notif-type"><?= ucfirst($n['type']) ?></span>
                            <span class="notif-date"><?= date("M d, Y h:i A", strtotime($n['created_at'])) ?></span>
                        </div>
                        <h3><?= htmlspecialchars($n['title']) ?></h3>
                        <p><?= htmlspecialchars($n['message']) ?></p>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="no-notif">No unread notifications.</p>
            <?php endif; ?>
        </div>

        <!-- Read Section -->
        <div class="section-read">
            <h2>Read</h2>
            <?php if (count($read) > 0): ?>
                <?php foreach ($read as $n): ?>
                    <div class="notification-card"
                        data-id="<?= $n['notification_id'] ?>"
                        data-link="<?= !empty($n['link']) ? '/LOGIN/ADMIN/' . $n['link'] : '' ?>">
                        <div class="notif-header">
                            <span class="notif-type"><?= ucfirst($n['type']) ?></span>
                            <span class="notif-date"><?= date("M d, Y h:i A", strtotime($n['created_at'])) ?></span>
                        </div>
                        <h3><?= htmlspecialchars($n['title']) ?></h3>
                        <p><?= htmlspecialchars($n['message']) ?></p>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="no-notif">No read notifications.</p>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Clicking a notification card = mark as read + redirect
        document.querySelectorAll(".notification-card").forEach(card => {
            card.addEventListener("click", function() {
                let id = this.getAttribute("data-id");
                let link = this.getAttribute("data-link");

                fetch("update_notification.php", {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/x-www-form-urlencoded"
                        },
                        body: "id=" + id
                    })
                    .then(res => res.text())
                    .then(data => {
                        if (data === "success" && link) {
                            window.location.href = link; // redirect after marking read
                        } else if (link) {
                            window.location.href = link;
                        }
                    });
            });
        });

        // Mark all as read
        document.getElementById("markAllBtn")?.addEventListener("click", function() {
            fetch("update_notification.php", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/x-www-form-urlencoded"
                    },
                    body: "mark_all=1"
                })
                .then(res => res.text())
                .then(data => {
                    if (data === "success") {
                        document.querySelectorAll(".notification-card.unread").forEach(card => {
                            card.classList.remove("unread");
                        });
                    }
                });
        });

        // Simple search filter
        document.getElementById("searchInput").addEventListener("keyup", function() {
            let filter = this.value.toLowerCase();
            document.querySelectorAll(".notification-card").forEach(function(card) {
                let text = card.innerText.toLowerCase();
                card.style.display = text.includes(filter) ? "" : "none";
            });
        });
    </script>
</body>

</html>