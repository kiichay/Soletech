<?php
require_once 'configs.php';

// Fetch all shoes with their primary image
$sql = "SELECT s.*, 
        (SELECT image_path FROM shoes_images WHERE shoe_id = s.id AND is_primary = 1 LIMIT 1) as primary_image
        FROM shoes s 
        ORDER BY s.created_at DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Designs</title>
    <link rel="stylesheet" href="css/sidebar.css">
    <link rel="stylesheet" href="css/designs.css">
    <link href='https://fonts.googleapis.com/css?family=Poppins' rel='stylesheet'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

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
                <li><a href="orders.php">Orders</a></li>
                <li><a href="seller_inbox.php">Inbox</a></li>
                <li><a href="notification.php">Notification</a></li>
                <li><a href="delivery.php">Delivery</a></li>
                <li><a href="designs.php" class="active">Designs</a></li>
                <li class="logout-item"><a href="/LOGIN/logout.php">Logout</a></li>
            </ul>
        </nav>
    </aside>

    <div class="shoes-container">
        <header class="page-header">
            <h1>Designs</h1>
            <div class="header-actions">
                <div class="profile-circle">
                    <img src="images/profile.jpg" alt="Profile" class="profile-img">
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
</script>

</html>