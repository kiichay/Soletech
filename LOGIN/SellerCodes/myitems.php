<?php
session_start();

 if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php"); // redirect if not logged in
    exit;
}

$seller_Id = $_SESSION["user_id"];

// Database connection
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_item') {
    try {
        // Handle image uploads
        $uploadedImages = [];
        if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
            $uploadDir = 'uploads/items/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            for ($i = 0; $i < count($_FILES['images']['name']) && $i < 9; $i++) {
                if ($_FILES['images']['error'][$i] === UPLOAD_ERR_OK) {
                    // Validate file type
                    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                    $fileType = $_FILES['images']['type'][$i];
                    
                    if (in_array($fileType, $allowedTypes)) {
                        $fileName = time() . '_' . $i . '_' . basename($_FILES['images']['name'][$i]);
                        $targetPath = $uploadDir . $fileName;
                        
                        if (move_uploaded_file($_FILES['images']['tmp_name'][$i], $targetPath)) {
                            $uploadedImages[] = $targetPath;
                        }
                    }
                }
            }
        }
        
        // Prepare colors and sizes as JSON
        $colors = isset($_POST['colors']) ? json_encode($_POST['colors']) : json_encode([]);
        $sizes = isset($_POST['sizes']) ? json_encode($_POST['sizes']) : json_encode([]);
        $images = json_encode($uploadedImages);
        
        // Insert into database
        $stmt = $pdo->prepare("INSERT INTO items (item_name, item_description, item_category, item_price, item_stock, item_color, item_size, item_sale, item_image, shipping_fee, wholesale_price, seller_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->execute([
            $_POST['name'],
            $_POST['description'],
            $_POST['category'],
            $_POST['price'],
            $_POST['stock'],
            $colors,
            $sizes,
            $_POST['sale'] ?? 0,
            $images,
            $_POST['shipping_fee'] ?? 0,
            $_POST['wholesale_price'] ?? 0,
            $seller_Id
        ]);
        
        $success = "Item added successfully!";
    } catch (Exception $e) {
        $error = "Error adding item: " . $e->getMessage();
    }
}

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_item') {
    try {
        // Get item images before deleting to remove files
        $stmt = $pdo->prepare("SELECT item_image FROM items WHERE id = ?");
        $stmt->execute([$_POST['item_id']]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($item) {
            $images = json_decode($item['item_image'], true) ?: [];
            // Delete image files
            foreach ($images as $image) {
                if (file_exists($image)) {
                    unlink($image);
                }
            }
        }
        
        $stmt = $pdo->prepare("DELETE FROM items WHERE id = ?");
        $stmt->execute([$_POST['item_id']]);
        $success = "Item deleted successfully!";
    } catch (Exception $e) {
        $error = "Error deleting item: " . $e->getMessage();
    }
}

// Fetch items
$stmt = $pdo->prepare("SELECT * FROM items WHERE seller_id = $seller_Id ORDER BY created_at DESC");
$stmt->execute();
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Items</title>
    <link rel="stylesheet" href="css/sidebar.css">
    <link rel="stylesheet" href="css/myitems.css">
    <link rel="stylesheet" href="css/inventory.css">
    <link href='https://fonts.googleapis.com/css?family=Poppins' rel='stylesheet'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="logo">
                <img src="images/logo.png" alt="SoleTech Logo">
            </div>
            <nav class="menu">
                <ul>
                    <li><a href="home.php">Home</a></li>
                    <li><a href="myitems.php" class="active">My Items</a></li>
                    <li><a href="inventory.php">Inventory</a></li>
                    <li><a href="orders.php">Orders</a></li>
                    <li><a href="seller_inbox.php">Inbox</a></li>
                    <li><a href="notification.php">Notification</a></li>
                    <li><a href="delivery.php">Delivery</a></li>
                    <li><a href="designs.php">Designs</a></li>
                    <li class="logout-item"><a href="/LOGIN/logout.php">Logout</a></li>
                </ul>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <div class="content-container">
                <!-- Header -->
                <header class="page-header">
                    <h1> </h1>
                    <div class="header-actions">
                        <button class="add-item-btn" onclick="openAddItemModal()">
                            <i class="fas fa-plus"></i>
                            ADD ITEM
                        </button>
                        <div class="profile-circle">
                            <img src="images/profile.jpg" alt="Profile" class="profile-img">
                        </div>
                    </div>
                </header>

                

                <!-- Alert Messages -->
                <?php if (isset($success)): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <?php echo $success; ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <!-- Items List -->
                <section class="items-section">

                    <!-- Search Section -->
                <section class="search-section">
                    <span class="items-count">My Items (<?php echo count($items); ?>)</span>
                    <div class="search-container">
                        <input type="text" class="search-input" placeholder="Search items..." id="searchInput">
                        <i class="fas fa-search search-icon"></i>
                    </div>
                </section>

                    <div id="itemsList" class="items-list">
                        <?php foreach ($items as $item): ?>
                            <?php 
                            $images = json_decode($item['item_image'], true) ?: [];
                            $colors = json_decode($item['item_color'], true) ?: [];
                            $sizes = json_decode($item['item_size'], true) ?: [];
                            $firstImage = !empty($images) ? $images[0] : 'images/placeholder.jpg';
                            ?>
                            <article class="item-card" data-name="<?php echo strtolower($item['item_name']); ?>" data-id="<?php echo $item['id']; ?>">
                                <div class="item-image-container">
                                    <img src="<?php echo $firstImage; ?>" alt="<?php echo htmlspecialchars($item['item_name']); ?>" class="item-image">
                                </div>
                                <div class="item-details">
                                    <div class="item-info">
                                        <h3><?php echo htmlspecialchars($item['item_name']); ?></h3>
                                        <p class="item-description"><?php echo htmlspecialchars($item['item_description']); ?></p>
                                        <div class="item-meta">
                                            <div class="meta-row">
                                                <div class="meta-item">
                                                    <span class="label">Category</span>
                                                    <span class="value"><?php echo ucfirst($item['item_category']); ?></span>
                                                </div>
                                                <div class="meta-item">
                                                    <span class="label">Description</span>
                                                    <span class="value">Leather</span>
                                                </div>
                                            </div>
                                            <div class="meta-row">
                                                <div class="meta-item">
                                                    <span class="label">Colors</span>
                                                    <div class="color-dots">
                                                        <?php foreach (array_slice($colors, 0, 3) as $color): ?>
                                                            <div class="color-dot" style="background-color: <?php echo $color; ?>"></div>
                                                        <?php endforeach; ?>
                                                        <?php if (count($colors) > 3): ?>
                                                            <span class="color-more">+<?php echo count($colors) - 3; ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <div class="meta-item">
                                                    <span class="label">Sizes</span>
                                                    <span class="value"><?php echo implode(', ', array_slice($sizes, 0, 3)); ?><?php echo count($sizes) > 3 ? '...' : ''; ?></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="item-actions">
                                        <div class="item-stats">
                                            <div class="sold-count"><?php echo $item['item_stock']; ?> Stock</div>
                                            <?php if ($item['item_sale'] > 0): ?>
                                                <div class="sale-badge">SALE <?php echo number_format($item['item_sale'], 0); ?>%</div>
                                            <?php endif; ?>
                                            <div class="item-price">₱<?php echo number_format($item['item_price'], 0); ?></div>
                                        </div>
                                        <div class="action-buttons">
                                            <button class="btn btn-edit" onclick="editItem(<?php echo $item['id']; ?>)" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-delete" onclick="deleteItem(<?php echo $item['id']; ?>)" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <?php if (empty($items)): ?>
                        <div class="empty-state">
                            <i class="fas fa-box-open"></i>
                            <h3>No items yet</h3>
                            <p>Start by adding your first item to showcase your products</p>
                            <button class="add-item-btn" onclick="openAddItemModal()">
                                <i class="fas fa-plus"></i>
                                Add First Item
                            </button>
                        </div>
                    <?php endif; ?>
                </section>
            </div>
        </main>
    </div>

    <!-- Add Item Modal -->
    <div id="addItemModal" class="modal-overlay hidden">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Add New Item</h2>
                <button class="modal-close" onclick="closeAddItemModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form method="POST" enctype="multipart/form-data" id="addItemForm" class="item-form">
                <input type="hidden" name="action" value="add_item">

                <div class="form-group">
                    <label class="form-label">Item Name</label>
                    <input type="text" name="name" required class="form-input" placeholder="Enter item name">
                </div>

                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" rows="3" class="form-input" placeholder="Description of the item..."></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Category</label>
                        <select name="category" required class="form-select">
                            <option value="">Select category...</option>
                            <option value="men">Men</option>
                            <option value="women">Women</option>
                            <option value="kids">Kids</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Price (₱)</label>
                        <input type="number" name="price" required min="0" step="0.01" class="form-input" placeholder="0.00">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Stock</label>
                        <input type="number" name="stock" required min="0" class="form-input" placeholder="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Sale (%)</label>
                        <input type="number" name="sale" min="0" max="100" step="0.01" class="form-input" placeholder="0">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Colors</label>
                    <div class="color-grid" id="colorOptions">
                        <div class="color-option" style="background-color: #3B82F6" data-color="#3B82F6" title="Blue"></div>
                        <div class="color-option" style="background-color: #EF4444" data-color="#EF4444" title="Red"></div>
                        <div class="color-option" style="background-color: #FFFFFF; border: 2px solid #ccc" data-color="#FFFFFF" title="White"></div>
                        <div class="color-option" style="background-color: #10B981" data-color="#10B981" title="Green"></div>
                        <div class="color-option" style="background-color: #F59E0B" data-color="#F59E0B" title="Yellow"></div>
                        <div class="color-option" style="background-color: #8B5CF6" data-color="#8B5CF6" title="Purple"></div>
                        <div class="color-option" style="background-color: #000000" data-color="#000000" title="Black"></div>
                        <div class="color-option" style="background-color: #EC4899" data-color="#EC4899" title="Pink"></div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Sizes</label>
                    <div class="size-grid" id="sizeOptions">
                        <?php for ($size = 37; $size <= 42; $size++): ?>
                            <div class="size-option" data-size="<?php echo $size; ?>"><?php echo $size; ?></div>
                        <?php endfor; ?>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Shipping Fee (₱)</label>
                        <input type="number" name="shipping_fee" min="0" step="0.01" class="form-input" placeholder="0.00">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Wholesale Price (₱)</label>
                        <input type="number" name="wholesale_price" min="0" step="0.01" class="form-input" placeholder="0.00">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Upload Images</label>
                    <div class="upload-area" onclick="document.getElementById('imageInput').click()">
                        <input type="file" name="images[]" multiple accept="image/*" id="imageInput" style="display: none;">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p>Click to upload images</p>
                        <small>Up to 9 images allowed</small>
                    </div>
                    <div id="imagePreview" class="image-preview"></div>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeAddItemModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Item</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal-overlay hidden">
        <div class="modal-content modal-small">
            <div class="modal-header">
                <h3>Confirm Delete</h3>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this item? This action cannot be undone.</p>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()">Cancel</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="delete_item">
                    <input type="hidden" name="item_id" id="deleteItemId">
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>

    <script src="js/myitems.js"></script>
</body>
</html>