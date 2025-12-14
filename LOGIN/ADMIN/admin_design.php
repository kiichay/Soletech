<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/API/log_activity.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: /LOGIN/login.php"); // redirect if not logged in
    exit;
}
require_once 'config.php';

logActivity(
    $_SESSION['user_id'],
    'admin',
    $_SESSION['username'] ?? 'Unknown',
    'Page Access',
    'Accessed admin design management page',
    'Design Management',
    'success'
);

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
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Design</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>
    <?php include './sidebar.php'; ?>

    <div class="bar-home">
        <h1>Designs</h1>
        <div class="search-box">
            <input type="text" placeholder="Search shoe design" id="searchInput">
            <i class="fa fa-search"></i>
        </div>
        <div class="user-profile">
            <i class="fa fa-user-circle-o" style="font-size:40px"></i>
            <span>Admin</span>
        </div>
    </div>

    <div class="container">
        <header>
            <button class="btn btn-primary" id="btnAddShoe" onclick="openModal('createModal')">Add New Shoe</button>
        </header>

        <div class="shoe-grid">
            <?php if ($result->num_rows > 0): ?>
                <?php while ($shoe = $result->fetch_assoc()): ?>
                    <div class="shoe-card" onclick="viewShoe(<?php echo $shoe['id']; ?>)">
                        <div class="shoe-image">
                            <?php if ($shoe['primary_image']): ?>
                                <img src="<?php echo htmlspecialchars($shoe['primary_image']); ?>" alt="<?php echo htmlspecialchars($shoe['item_name']); ?>">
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


    <div id="createModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('createModal')">&times;</span>
            <h2>Add New Shoe</h2>
            <form id="createForm" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="item_name">Item Name *</label>
                    <input type="text" id="item_name" name="item_name" required>
                </div>

                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="4"></textarea>
                </div>

                <div class="form-group">
                    <label for="materials">Materials</label>
                    <input type="text" id="materials" name="materials" placeholder="e.g., Leather, Canvas, Rubber">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="category">Category</label>
                        <input type="text" id="category" name="category" placeholder="e.g., Athletic, Casual">
                    </div>

                    <div class="form-group">
                        <label for="type">Type</label>
                        <input type="text" id="type" name="type" placeholder="e.g., Sneakers, Boots">
                    </div>
                </div>

                <div class="form-group">
                    <label for="images">Upload Images (Multiple)</label>
                    <input type="file" id="images" name="images[]" multiple accept="image/*" onchange="previewImages(event)">
                    <div id="imagePreview" class="image-preview"></div>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('createModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Shoe</button>
                </div>
            </form>
        </div>
    </div>


    <div id="viewModal" class="modal">
        <div class="modal-content modal-large">
            <span class="close" onclick="closeModal('viewModal')">&times;</span>
            <div id="viewContent"></div>
        </div>
    </div>

    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('editModal')">&times;</span>
            <h2>Edit Shoe</h2>
            <form id="editForm" enctype="multipart/form-data">
                <input type="hidden" id="edit_id" name="id">

                <div class="form-group">
                    <label for="edit_item_name">Item Name *</label>
                    <input type="text" id="edit_item_name" name="item_name" required>
                </div>

                <div class="form-group">
                    <label for="edit_description">Description</label>
                    <textarea id="edit_description" name="description" rows="4"></textarea>
                </div>

                <div class="form-group">
                    <label for="edit_materials">Materials</label>
                    <input type="text" id="edit_materials" name="materials">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_category">Category</label>
                        <input type="text" id="edit_category" name="category">
                    </div>

                    <div class="form-group">
                        <label for="edit_type">Type</label>
                        <input type="text" id="edit_type" name="type">
                    </div>
                </div>

                <div class="form-group">
                    <label>Current Images</label>
                    <div id="currentImages" class="current-images"></div>
                </div>

                <div class="form-group">
                    <label for="edit_images">Add New Images</label>
                    <input type="file" id="edit_images" name="images[]" multiple accept="image/*" onchange="previewEditImages(event)">
                    <div id="editImagePreview" class="image-preview"></div>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Shoe</button>
                </div>
            </form>
        </div>
    </div>

</body>
<script src="./js/script.js"></script>

</html>