<?php
session_start();
include '../../API/log_activity.php';

if (!isset($_SESSION['user_id'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        header('Content-Type: application/json');
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Session expired. Please log in again.']);
        exit;
    } else {
        header('Location: /LOGIN/login.php');
        exit;
    }
}

logActivity(
    $_SESSION['user_id'],
    'seller',
    $_SESSION['username'] ?? 'Unknown',
    'Page Access',
    'Accessed Designs page',
    'Designs Page',
    'success'
);

$seller_id = $_SESSION["user_id"];

require_once 'configs.php';

// Get profile image
$profile_image = $_SESSION['profile_image'] ?? 'images/profile.jpg';

if (strpos($profile_image, 'uploads/') === 0) {
    $profile_img_src = '../' . $profile_image;
} else {
    $profile_img_src = $profile_image;
}

$profile_img_src = htmlspecialchars($profile_img_src);

// Fetch all shoes with their primary image
$sql = "SELECT s.*, 
        (SELECT image_path FROM shoes_images WHERE shoe_id = s.id AND is_primary = 1 LIMIT 1) as primary_image
        FROM shoes s 
        ORDER BY s.created_at DESC";
$result = $conn->query($sql);

// Notifications
$notifStmt = $conn->prepare("SELECT COUNT(*) AS unread_count FROM notifications WHERE seller_id = ? AND notif_status = 'unread'");
$notifStmt->bind_param('i', $seller_id);
$notifStmt->execute();
$resultNotif = $notifStmt->get_result();
$rowNotif = $resultNotif->fetch_assoc();
$unreadCount = $rowNotif['unread_count'];
$notifStmt->close();

// Messages
$msgStmt = $conn->prepare("
    SELECT COUNT(m.message_id) AS unread_messages
    FROM chats c
    LEFT JOIN messages m ON c.chat_id = m.chat_id
    WHERE c.seller_id = ?
      AND m.sender_type = 'buyer'
      AND m.status = 'Pending'
");
$msgStmt->bind_param('i', $seller_id);
$msgStmt->execute();
$resultMsg = $msgStmt->get_result();
$rowMsg = $resultMsg->fetch_assoc();
$unreadMessages = $rowMsg['unread_messages'];
$msgStmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Designs</title>
    <link rel="stylesheet" href="css/sidebar.css">
    <link rel="stylesheet" href="css/designs.css">
    <link rel="stylesheet" href="css/profile.css">
    <link href='https://fonts.googleapis.com/css?family=Poppins' rel='stylesheet'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Ensure modals are hidden by default */
        .modal-overlay.hidden {
            display: none;
        }

        .modal-overlay {
            display: flex;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }
    </style>
</head>

<body>
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="logo">
            <img src="images/logo.png" alt="SoleTech Logo">
        </div>
        <nav class="menu">
            <ul>
                <li><a href="home.php">Home</a></li>
                <li><a href="myitems.php">My Items</a></li>
                <li><a href="inventory.php">Inventory</a></li>
                <li><a href="seller_inbox.php">Inbox
                        <?php if ($unreadMessages > 0): ?>
                            <span class="notification-badge"><?php echo $unreadMessages; ?></span>
                        <?php endif; ?>
                    </a></li>
                <li><a href="notification.php">Notification
                        <?php if ($unreadCount > 0): ?>
                            <span class="notification-badge"><?php echo $unreadCount; ?></span>
                        <?php endif; ?>
                    </a></li>
                <li><a href="orders.php">Orders</a></li>
                <li><a href="delivery.php">Delivery</a></li>
                <li><a href="designs.php" class="active">Designs</a></li>
                <li class="logout-item"><a href="/LOGIN/logout.php">Logout</a></li>
            </ul>
        </nav>
    </aside>

    <div class="shoes-container">
        <header class="page-header">
            <h1>Designs</h1>
            <div class="search-box">
                <input type="text" placeholder="Search shoe design" id="searchInput">
                <i class="fa fa-search"></i>
            </div>
            <div class="header-actions">
                <div class="profile-circle">
                    <button class="profile-circle" onclick="openProfileModal()">
                        <img src="<?= $profile_img_src ?>" alt="Profile" class="profile-img">
                    </button>
                </div>
            </div>
        </header>

        <div class="shoe-container">
            <div class="shoe-grid">
                <?php if ($result->num_rows > 0): ?>
                    <?php while ($shoe = $result->fetch_assoc()): ?>
                        <div class="shoe-card" onclick="viewShoe(<?php echo $shoe['id']; ?>)">
                            <div class="shoe-image">
                                <?php if ($shoe['primary_image']): ?>
                                    <img src="<?php echo UPLOAD_URL . basename($shoe['primary_image']); ?>"
                                        alt="<?php echo htmlspecialchars($shoe['item_name']); ?>">
                                <?php else: ?>
                                    <div class="no-image">No Image</div>
                                <?php endif; ?>

                            </div>
                            <div class="shoe-info">
                                <h3><?php echo htmlspecialchars($shoe['item_name']); ?></h3>
                                <p class="category"><?php echo htmlspecialchars($shoe['category']); ?> - <?php echo htmlspecialchars($shoe['type']); ?></p>
                                <p class="description"><?php echo htmlspecialchars(substr($shoe['description'], 0, 100)); ?>...</p>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <p>No shoes found. Add your first shoe to get started!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>


        <div id="viewModal" class="modal">
            <div class="modal-content modal-large">
                <span class="close" onclick="closeModal('viewModal')">&times;</span>
                <div id="viewContent"></div>
            </div>
        </div>


</body>
<?php include 'profile_modal.php'; ?>

<script src="js/profile.js"></script>
<script src="js/global_seller_notif.js"></script>
<script>
    // Modal functions
    function openModal(modalId) {
        document.getElementById(modalId).style.display = "block"
    }

    function closeModal(modalId) {
        document.getElementById(modalId).style.display = "none"
    }

    // Close modal when clicking outside
    window.onclick = (event) => {
        if (event.target.classList.contains("modal")) {
            event.target.style.display = "none"
        }
    }


    // View shoe details
    async function viewShoe(id) {
        try {
            const response = await fetch(`design_read.php?id=${id}`);
            const result = await response.json();

            if (result.success) {
                const shoe = result.data;
                let imagesHtml = "";
                let thumbnailsHtml = "";

                if (shoe.images.length > 0) {
                    imagesHtml = `
                    <div class="main-image">
                        <img id="mainImage" src="${shoe.images[0].image_path}" alt="${shoe.item_name}">
                    </div>
                `;

                    if (shoe.images.length > 1) {
                        thumbnailsHtml = '<div class="thumbnail-images">';
                        shoe.images.forEach((img, index) => {
                            // use data-src instead of inline onclick
                            thumbnailsHtml += `
                            <div class="thumbnail ${index === 0 ? "active" : ""}" data-src="${img.image_path}">
                                <img src="${img.image_path}" alt="Thumbnail">
                            </div>
                            `;
                        });
                        thumbnailsHtml += "</div>";
                    }
                } else {
                    imagesHtml = '<div class="main-image"><div class="no-image">No Image Available</div></div>';
                }

                const content = `
                <div class="detail-container">
                    <div class="detail-images">
                        ${imagesHtml}
                        ${thumbnailsHtml}
                    </div>
                    <div class="detail-info">
                        <h2>${shoe.item_name}</h2>
                        
                        <div class="detail-row">
                            <div class="detail-label">Category</div>
                            <div class="detail-value">${shoe.category || "N/A"}</div>
                        </div>
                        
                        <div class="detail-row">
                            <div class="detail-label">Type</div>
                            <div class="detail-value">${shoe.type || "N/A"}</div>
                        </div>
                        
                        <div class="detail-row">
                            <div class="detail-label">Materials</div>
                            <div class="detail-value">${shoe.materials || "N/A"}</div>
                        </div>
                        
                        <div class="detail-row">
                            <div class="detail-label">Description</div>
                            <div class="detail-value">${shoe.description || "No description available"}</div>
                        </div>
                    </div>
                </div>
            `;

                document.getElementById("viewContent").innerHTML = content;
                document.querySelectorAll('.thumbnail').forEach(th => {
                    th.addEventListener('click', function() {
                        const src = this.getAttribute('data-src');
                        const main = document.getElementById('mainImage');
                        if (main) main.src = src;
                        document.querySelectorAll('.thumbnail').forEach(t => t.classList.remove('active'));
                        this.classList.add('active');
                    });
                });
                openModal("viewModal");
            } else {
                alert("Error: " + result.message);
            }
        } catch (error) {
            alert("Error loading shoe details: " + error.message);
        }
    }

    document.getElementById("searchInput").addEventListener("keyup", function() {
        const query = this.value.toLowerCase().trim();
        const cards = document.querySelectorAll(".shoe-card");

        cards.forEach(card => {
            const name = card.querySelector("h3")?.textContent.toLowerCase() || "";
            const category = card.querySelector(".category")?.textContent.toLowerCase() || "";
            const description = card.querySelector(".description")?.textContent.toLowerCase() || "";

            // Check if query matches any of the text
            if (
                name.includes(query) ||
                category.includes(query) ||
                description.includes(query)
            ) {
                card.style.display = "block"; // show card
            } else {
                card.style.display = "none"; // hide card
            }
        });
    });
</script>

</html>