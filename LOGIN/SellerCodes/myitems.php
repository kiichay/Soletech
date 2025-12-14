<?php
session_start();
include '../../API/log_activity.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php"); // redirect if not logged in
    exit;
}

logActivity(
    $_SESSION['user_id'],
    'seller',
    $_SESSION['username'] ?? 'Unknown',
    'Page Access',
    'Seller accessed my items',
    'My Items Page',
    'success'
);


$profile_image = $_SESSION['profile_image'] ?? 'images/profile.jpg';

if (strpos($profile_image, 'uploads/') === 0) {
    $profile_img_src = '../' . $profile_image;
} else {
    $profile_img_src = $profile_image;
}

$profile_img_src = htmlspecialchars($profile_img_src);

// Set the image source path
$seller_Id = $_SESSION["user_id"];

// Database connection
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("DB Connection failed: " . $e->getMessage());
}

// GET UNREAD NOTIFICATION COUNT
$unreadStmt = $pdo->prepare("SELECT COUNT(*) as unread_count FROM notifications WHERE seller_id = ? AND notif_status = 'unread'");
$unreadStmt->execute([$seller_Id]);
$unreadCount = $unreadStmt->fetch(PDO::FETCH_ASSOC)['unread_count'];

$unreadStmt = $pdo->prepare("SELECT COUNT(m.message_id) AS unread_messages
			FROM chats c
			LEFT JOIN messages m ON c.chat_id = m.chat_id
			WHERE c.seller_id = ?
			  AND m.sender_type = 'buyer'
			  AND m.status = 'Pending'");
$unreadStmt->execute([$seller_Id]);
$unreadMessages = $unreadStmt->fetch(PDO::FETCH_ASSOC)['unread_messages'];

// Color mapping function - maps hex values to color names
function getColorMapping()
{
    return [
        '#000000' => 'Black',
        '#DCDCDC' => 'Grey',
        '#FFFFFF' => 'White',
        '#10B981' => 'Green',
        '#F1E421' => 'Yellow',
        '#EE9B1E' => 'Orange',
        '#c4b388' => 'Khaki',
        '#EBCB90' => 'Beige',
        '#654320' => 'Brown',
        '#592309' => 'Mahogany',
        '#8B5CF6' => 'Purple',
        '#EC4899' => 'Pink',
        '#3B82F6' => 'Blue',
        '#123458' => 'Navy Blue',
        '#E62727' => 'Red',
        '#660B05' => 'Maroon'
    ];
}

// Function to convert hex colors to color names
function hexToColorNames($hexColors)
{
    $colorMapping = getColorMapping();
    $colorNames = [];

    if (is_array($hexColors)) {
        foreach ($hexColors as $hex) {
            if (isset($colorMapping[$hex])) {
                $colorNames[] = $colorMapping[$hex];
            }
        }
    }

    return $colorNames;
}

// Function to convert color names back to hex (for display purposes)
function colorNamesToHex($colorNames)
{
    $colorMapping = array_flip(getColorMapping()); // Flip to get name => hex mapping
    $hexColors = [];

    if (is_array($colorNames)) {
        foreach ($colorNames as $name) {
            if (isset($colorMapping[$name])) {
                $hexColors[] = $colorMapping[$name];
            }
        }
    }

    return $hexColors;
}

// Handle form submission (Add)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_item') {
    try {
        // Handle image uploads
        $uploadedImages = [];
        $colorImageMappings = [];
        if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
            $uploadDir = 'uploads/items/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            for ($i = 0; $i < count($_FILES['images']['name']) && $i < 15; $i++) {
                if ($_FILES['images']['error'][$i] === UPLOAD_ERR_OK) {
                    // Validate file type
                    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                    $fileType = $_FILES['images']['type'][$i];

                    if (in_array($fileType, $allowedTypes)) {
                        $fileName = time() . '_' . $i . '_' . basename($_FILES['images']['name'][$i]);
                        $targetPath = $uploadDir . $fileName;

                        if (move_uploaded_file($_FILES['images']['tmp_name'][$i], $targetPath)) {
                            $uploadedImages[] = $targetPath;

                            // IMPORTANT: (Color-base-Image) Only store mapping if color is selected
                            if (isset($_POST['image_color_' . $i]) && $_POST['image_color_' . $i] !== '') {
                                $colorIndex = (int)$_POST['image_color_' . $i];

                                if (isset($_POST['colors'][$colorIndex]) && isset($_POST['color_names'][$colorIndex])) {
                                    $colorImageMappings[] = [
                                        'color_hex' => $_POST['colors'][$colorIndex],
                                        'color_name' => $_POST['color_names'][$colorIndex],
                                        'image_path' => $targetPath,
                                        'display_order' => $i,
                                        'is_primary' => ($i === 0) ? 1 : 0 // First image as primary
                                    ];
                                }
                            }
                        }
                    }
                }
            }
        }

        // Convert hex colors to color names
        $colorNames = [];
        if (isset($_POST['colors']) && isset($_POST['color_names'])) {
            $hexColors = $_POST['colors'];
            $colorNamesInput = $_POST['color_names'];

            for ($i = 0; $i < count($hexColors); $i++) {
                if (isset($colorNamesInput[$i])) {
                    // Store custom colors with their hex value embedded
                    $colorMapping = getColorMapping();
                    if (!isset($colorMapping[$hexColors[$i]])) {
                        // This is a custom color, store it as "ColorName|#hexvalue"
                        $colorNames[] = $colorNamesInput[$i] . '|' . $hexColors[$i];
                    } else {
                        // Standard color, just store the name
                        $colorNames[] = $colorNamesInput[$i];
                    }
                }
            }
        }

        // Prepare colors and sizes as JSON
        $colors = json_encode($colorNames);
        $sizes = isset($_POST['sizes']) ? json_encode($_POST['sizes']) : json_encode([]);
        $images = json_encode($uploadedImages);

        // 1 : Insert into database
        $stmt = $pdo->prepare("INSERT INTO items (shoe_name, shoe_description, shoe_material, shoe_category, shoe_type, shoe_price, shoe_stock, shoe_color, shoe_size, shoe_sale, shoe_image, shoe_status, seller_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        $stmt->execute([
            $_POST['name'],
            $_POST['description'],
            $_POST['material'],
            $_POST['category'],
            $_POST['type'],
            $_POST['price'],
            $_POST['stock'],
            $colors,
            $sizes,
            !empty($_POST['sale']) ? $_POST['sale'] : null,
            $images,
            'Active',
            $seller_Id
        ]);
        // 2 : Get the newly created item ID
        $itemId = $pdo->lastInsertId();

        // 3 : (Color-base-Image) Now insert color-image mappings
        if (!empty($colorImageMappings) && $itemId > 0) {
            $colorImageStmt = $pdo->prepare("
                INSERT INTO product_color_images 
                (shoe_id, color_hex, color_name, image_path, display_order, is_primary) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            foreach ($colorImageMappings as $mapping) {
                $colorImageStmt->execute([
                    $itemId,  // Now we have a valid shoe_id
                    $mapping['color_hex'],
                    $mapping['color_name'],
                    $mapping['image_path'],
                    $mapping['display_order'],
                    $mapping['is_primary']
                ]);
            }
        }

        // 4 : Save wholesale tiers
        if (isset($_POST['min_quantity']) && is_array($_POST['min_quantity'])) {
            $minQuantities = $_POST['min_quantity'];
            $maxQuantities = $_POST['max_quantity'];
            $discountPercentages = $_POST['wholesale_discount'];

            for ($i = 0; $i < count($minQuantities); $i++) {
                if (!empty($minQuantities[$i]) && !empty($maxQuantities[$i]) && !empty($discountPercentages[$i])) {
                    $tierStmt = $pdo->prepare("INSERT INTO wholesale_tiers (shoe_id, min_quantity, max_quantity, wholesale_discount) VALUES (?, ?, ?, ?)");
                    $tierStmt->execute([
                        $itemId,
                        $minQuantities[$i],
                        $maxQuantities[$i],
                        $discountPercentages[$i]
                    ]);
                }
            }
        }
        logActivity(
            $_SESSION['user_id'],
            'seller',
            $_SESSION['username'] ?? 'Unknown',
            'Add Item',
            'Seller added new item: ' . $_POST['name'],
            'My Items Page',
            'success'
        );
        $success = "Item added successfully!";
    } catch (Exception $e) {
        $error = "Error adding item: " . $e->getMessage();
    }
}

// Handle update (Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_item') {
    try {
        // Convert hex colors to color names
        $colorNames = [];
        if (isset($_POST['colors']) && isset($_POST['color_names'])) {
            $hexColors = $_POST['colors'];
            $colorNamesInput = $_POST['color_names'];

            for ($i = 0; $i < count($hexColors); $i++) {
                if (isset($colorNamesInput[$i])) {
                    // Store custom colors with their hex value embedded
                    $colorMapping = getColorMapping();
                    if (!isset($colorMapping[$hexColors[$i]])) {
                        // This is a custom color, store it as "ColorName|#hexvalue"
                        $colorNames[] = $colorNamesInput[$i] . '|' . $hexColors[$i];
                    } else {
                        $colorNames[] = $colorNamesInput[$i];
                    }
                }
            }
        }

        $colors = json_encode($colorNames);
        $sizes = isset($_POST['sizes']) ? json_encode($_POST['sizes']) : json_encode([]);

        // Get existing images
        $stmt = $pdo->prepare("SELECT shoe_image FROM items WHERE shoe_id = ?");
        $stmt->execute([$_POST['shoe_id']]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);
        $existingImages = json_decode($item['shoe_image'], true) ?: [];

        // Handle image operations
        $finalImages = [];

        // Check if we should keep existing images (from form data)
        $keepExistingImages = isset($_POST['keep_existing_images']) ? json_decode($_POST['keep_existing_images'], true) : [];

        // Add kept existing images
        if (!empty($keepExistingImages)) {
            foreach ($keepExistingImages as $imagePath) {
                if (in_array($imagePath, $existingImages)) {
                    $finalImages[] = $imagePath;
                }
            }
        }

        // Remove old images that are not being kept
        $imagesToDelete = array_diff($existingImages, $keepExistingImages);
        foreach ($imagesToDelete as $imageToDelete) {
            if (file_exists($imageToDelete)) {
                unlink($imageToDelete);
            }
            // ALSO DELETE FROM product_color_images table
            $deleteColorImageStmt = $pdo->prepare("DELETE FROM product_color_images WHERE shoe_id = ? AND image_path = ?");
            $deleteColorImageStmt->execute([$_POST['shoe_id'], $imageToDelete]);
        }

        // Handle new image uploads/color mappings
        $colorImageMappings = [];
        $uploadedImages = [];

        if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
            $uploadDir = 'uploads/items/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            //new added
            $fileCount = count($_FILES['images']['name']);

            for ($i = 0; $i < count($_FILES['images']['name']) && $i < 15; $i++) {
                if ($_FILES['images']['error'][$i] === UPLOAD_ERR_OK) {
                    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                    $fileType = $_FILES['images']['type'][$i];

                    if (in_array($fileType, $allowedTypes)) {
                        $fileName = time() . '_' . $i . '_' . basename($_FILES['images']['name'][$i]);
                        $targetPath = $uploadDir . $fileName;

                        if (move_uploaded_file($_FILES['images']['tmp_name'][$i], $targetPath)) {
                            $uploadedImages[] = $targetPath;

                            // Store color-image mapping for new images
                            if (isset($_POST['image_color_' . $i]) && $_POST['image_color_' . $i] !== '') {
                                $colorIndex = (int)$_POST['image_color_' . $i];

                                if (isset($_POST['colors'][$colorIndex]) && isset($_POST['color_names'][$colorIndex])) {
                                    $colorImageMappings[] = [
                                        'color_hex' => $_POST['colors'][$colorIndex],
                                        'color_name' => $_POST['color_names'][$colorIndex],
                                        'image_path' => $targetPath,
                                        'display_order' => count($finalImages) + $i,
                                        'is_primary' => (count($finalImages) + $i === 0) ? 1 : 0
                                    ];
                                }
                            }
                        }
                    }
                }
            }
        }

        // Combine kept existing images with new ones
        $finalImages = array_merge($finalImages, $uploadedImages);

        // Limit 15 images total
        $finalImages = array_slice($finalImages, 0, 15);

        // Update item
        $stmt = $pdo->prepare("UPDATE items SET 
            shoe_name = ?, 
            shoe_description = ?, 
            shoe_material = ?, 
            shoe_category = ?, 
            shoe_type = ?, 
            shoe_price = ?, 
            shoe_stock = ?, 
            shoe_color = ?, 
            shoe_size = ?, 
            shoe_sale = ?, 
            shoe_image = ?
            WHERE shoe_id = ? AND seller_id = ?
        ");

        $stmt->execute([
            $_POST['name'],
            $_POST['description'],
            $_POST['material'],
            $_POST['category'],
            $_POST['type'],
            $_POST['price'],
            $_POST['stock'],
            $colors,
            $sizes,
            !empty($_POST['sale']) ? $_POST['sale'] : null,
            json_encode($finalImages),
            $_POST['shoe_id'],
            $seller_Id
        ]);

        // Insert color-image mappings to product_color_images table
        if (!empty($colorImageMappings)) {
            foreach ($colorImageMappings as $mapping) {
                // CHECK if this color-image already exists
                $checkStmt = $pdo->prepare("
                    SELECT product_colorImage_id
                    FROM product_color_images 
                    WHERE shoe_id = ? AND color_hex = ? AND image_path = ?
                ");
                $checkStmt->execute([
                    $_POST['shoe_id'],
                    $mapping['color_hex'],
                    $mapping['image_path']
                ]);

                $existingMapping = $checkStmt->fetch(PDO::FETCH_ASSOC);

                if ($existingMapping) {
                    // UPDATE existing mapping
                    $updateStmt = $pdo->prepare("
                        UPDATE product_color_images 
                        SET color_name = ?, display_order = ?, is_primary = ?
                        WHERE product_colorImage_id = ?
                    ");
                    $updateStmt->execute([
                        $mapping['color_name'],
                        $mapping['display_order'],
                        $mapping['is_primary'],
                        $existingMapping['product_colorImage_id']
                    ]);
                } else {
                    // INSERT new mapping only if it doesn't exist
                    $insertStmt = $pdo->prepare("
                        INSERT INTO product_color_images 
                        (shoe_id, color_hex, color_name, image_path, display_order, is_primary) 
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $insertStmt->execute([
                        $_POST['shoe_id'],
                        $mapping['color_hex'],
                        $mapping['color_name'],
                        $mapping['image_path'],
                        $mapping['display_order'],
                        $mapping['is_primary']
                    ]);
                }
            }
        }

        // ADDITIONAL CLEANUP: remove images that no longer exist
        $cleanupStmt = $pdo->prepare("
            DELETE FROM product_color_images 
            WHERE shoe_id = ? 
            AND image_path NOT IN ('" . implode("','", array_map(function ($img) use ($pdo) {
            return $pdo->quote($img);
        }, $finalImages)) . "')
        ");
        if (!empty($finalImages)) {
            $placeholders = implode(',', array_fill(0, count($finalImages), '?'));
            $cleanupStmt = $pdo->prepare("
                DELETE FROM product_color_images 
                WHERE shoe_id = ? 
                AND image_path NOT IN ($placeholders)
            ");
            $params = array_merge([$_POST['shoe_id']], $finalImages);
            $cleanupStmt->execute($params);
        }

        // Update wholesale tiers,first delete existing tiers
        $deleteStmt = $pdo->prepare("DELETE FROM wholesale_tiers WHERE shoe_id = ?");
        $deleteStmt->execute([$_POST['shoe_id']]);

        // Insert new tiers
        if (isset($_POST['min_quantity']) && is_array($_POST['min_quantity'])) {
            $minQuantities = $_POST['min_quantity'];
            $maxQuantities = $_POST['max_quantity'];
            $discountPercentages = $_POST['wholesale_discount'];

            for ($i = 0; $i < count($minQuantities); $i++) {
                if (!empty($minQuantities[$i]) && !empty($maxQuantities[$i]) && !empty($discountPercentages[$i])) {
                    $tierStmt = $pdo->prepare("INSERT INTO wholesale_tiers (shoe_id, min_quantity, max_quantity, wholesale_discount) VALUES (?, ?, ?, ?)");
                    $tierStmt->execute([
                        $_POST['shoe_id'],
                        $minQuantities[$i],
                        $maxQuantities[$i],
                        $discountPercentages[$i]
                    ]);
                }
            }
        }

        logActivity(
            $_SESSION['user_id'],
            'seller',
            $_SESSION['username'] ?? 'Unknown',
            'Edit Item',
            'Seller edited item ID: #' . $_POST['shoe_id'],
            'My Items Page',
            'success'
        );

        $success = "Item updated successfully!";
    } catch (Exception $e) {
        $error = "Error updating item: " . $e->getMessage();
    }
}

// Handle toggle status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
    try {
        // Get current status
        $stmt = $pdo->prepare("SELECT shoe_status FROM items WHERE shoe_id = ? AND seller_id = ?");
        $stmt->execute([$_POST['shoe_id'], $seller_Id]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($item) {
            // Toggle status: Active <-> Inactive
            $newStatus = ($item['shoe_status'] === 'Active') ? 'Inactive' : 'Active';

            $stmt = $pdo->prepare("UPDATE items SET shoe_status = ? WHERE shoe_id = ? AND seller_id = ?");
            $stmt->execute([$newStatus, $_POST['shoe_id'], $seller_Id]);

            logActivity(
                $_SESSION['user_id'],
                'seller',
                $_SESSION['username'] ?? 'Unknown',
                'Change Item Status',
                'Seller changed status of item ID: #' . $_POST['shoe_id'] . ' to ' . $newStatus,
                'My Items Page',
                'success'
            );

            $success = "Item status changed to " . $newStatus;
        } else {
            $error = "Item not found";
        }
    } catch (Exception $e) {
        $error = "Error updating item status: " . $e->getMessage();
    }
}

// Fetch items with wholesale tiers AND sold quantities
$stmt = $pdo->prepare("
    SELECT i.*, 
           COALESCE(sold.total_sold, 0) as shoe_sold,
           GROUP_CONCAT(
               CONCAT(wt.min_quantity, ':', wt.max_quantity, ':', wt.wholesale_discount) 
               SEPARATOR '|'
           ) as wholesale_tiers
    FROM items i 
    LEFT JOIN wholesale_tiers wt ON i.shoe_id = wt.shoe_id 
    LEFT JOIN (
        SELECT 
            shoe_id, 
            SUM(restock_quantity) as total_sold
        FROM stock_in_out 
        WHERE movement_type = 'OUT' 
        AND seller_id = ?
        GROUP BY shoe_id
    ) sold ON i.shoe_id = sold.shoe_id
    WHERE i.seller_id = ? 
    GROUP BY i.shoe_id 
    ORDER BY i.created_at DESC
");
$stmt->execute([$seller_Id, $seller_Id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Function to truncate text
function truncateText($text, $limit = 50)
{
    if (strlen($text) > $limit) {
        return substr($text, 0, $limit) . '...';
    }
    return $text;
}

// Function to get wholesale tiers for an item
function getWholesaleTiers($pdo, $shoe_id)
{
    $stmt = $pdo->prepare("SELECT * FROM wholesale_tiers WHERE shoe_id = ? ORDER BY min_quantity ASC");
    $stmt->execute([$shoe_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Access PLAN
function canAccess($feature)
{
    $plan = $_SESSION['plan'] ?? 'Free'; // Default to Free

    $features = [
        'Free' => ['inventory', 'orders', 'message', 'create_item'],
        'Premium' => ['inventory', 'orders', 'message', 'create_item', 'statistics', 'designs'],
        'Enterprise' => ['inventory', 'orders', 'message', 'create_item', 'statistics', 'designs', 'unlimited_items']
    ];

    return in_array($feature, $features[$plan]);
}
// 
//disabled tools
$plan = $_SESSION['plan'] ?? 'Free';
$is_free = ($plan === 'Free');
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
    <link rel="stylesheet" href="css/profile.css">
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
                    <?php if (canAccess('designs')): ?>
                        <li><a href="designs.php">Designs</a></li>
                    <?php else: ?>
                        <li class="disabled-feature"><a href="#" onclick="showNotification('Upgrade to access Designs'); return false;">Designs 🔒</a></li>
                    <?php endif; ?>
                    <li class="logout-item"><a href="/LOGIN/logout.php">Logout</a></li>
                </ul>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="content-container">
                <!-- Header -->
                <header class="page-header">
                    <h1>Items</h1>
                    <div class="header-actions">
                        <button class="add-item-btn" onclick="openAddItemModal()">
                            <i class="fas fa-plus"></i>
                            ADD ITEM
                        </button>
                        <button class="profile-circle" onclick="openProfileModal()">
                            <img src="<?= $profile_img_src ?>" alt="Profile" class="profile-img">
                        </button>
                    </div>
                </header>

                <!-- Alert Messages -->
                <?php if (isset($success)): ?>
                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            showNotification('<?php echo addslashes($success); ?>', 'success', 5000);
                        });
                    </script>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            showNotification('<?php echo addslashes($error); ?>', 'error', 5000);
                        });
                    </script>
                <?php endif; ?>

                <!-- Items List -->
                <section class="items-section">
                    <!-- Search Section -->
                    <section class="search-section">
                        <span class="items-count">My Items (<?php echo count($items); ?>)</span>
                        <!-- Search -->
                        <div class="search-container">
                            <input type="text" class="search-input" placeholder="Search items..." id="searchInput">
                            <i class="fas fa-search search-icon"></i>
                        </div>
                    </section>

                    <?php if (empty($items)): ?>
                        <div class="empty-state" id="emptyState">
                            <i class="fas fa-box-open"></i>
                            <h3>No items yet</h3>
                            <p>Start by adding your first item to showcase your products</p>
                        </div>
                    <?php endif; ?>

                    <div id="itemsList" class="items-list">
                        <?php foreach ($items as $item): ?>
                            <?php
                            $images = json_decode($item['shoe_image'], true) ?: [];
                            $colorNames = json_decode($item['shoe_color'], true) ?: [];
                            $colors = colorNamesToHex($colorNames); // Convert back to hex for display
                            $sizes = json_decode($item['shoe_size'], true) ?: [];
                            $firstImage = !empty($images) ? $images[0] : 'images/placeholder.jpg';

                            // Parse wholesale tiers
                            $wholesaleTiersData = [];
                            if (!empty($item['wholesale_tiers'])) {
                                $tierParts = explode('|', $item['wholesale_tiers']);
                                foreach ($tierParts as $tierPart) {
                                    $parts = explode(':', $tierPart);
                                    if (count($parts) === 3) {
                                        $wholesaleTiersData[] = [
                                            'min_quantity' => $parts[0],
                                            'max_quantity' => $parts[1],
                                            'wholesale_discount' => $parts[2]
                                        ];
                                    }
                                }
                            }
                            ?>
                            <article class="item-card" data-name="<?php echo strtolower($item['shoe_name']); ?>" data-id="<?php echo $item['shoe_id']; ?>" onclick="openItemDetailsModal(<?php echo $item['shoe_id']; ?>)">
                                <div class="item-image-container">
                                    <img src="<?php echo $firstImage; ?>" alt="<?php echo htmlspecialchars($item['shoe_name']); ?>" class="item-image">
                                </div>
                                <div class="item-details">
                                    <div class="item-info">
                                        <h3><?php echo htmlspecialchars($item['shoe_name']); ?></h3>
                                        <p class="item-description"><?php echo htmlspecialchars(truncateText($item['shoe_description'], 100)); ?></p>
                                        <div class="item-meta">
                                            <div class="meta-row">
                                                <div class="meta-item">
                                                    <span class="label">Category</span>
                                                    <span class="value"><?php echo ucfirst($item['shoe_category']); ?></span>
                                                </div>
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
                                            <div class="sold-count"><?php echo $item['shoe_sold']; ?> Sold</div>
                                            <?php if (!empty($item['shoe_sale']) && $item['shoe_sale'] > 0): ?>
                                                <div class="sale-badge">SALE <?php echo number_format($item['shoe_sale'], 0); ?>%</div>
                                            <?php endif; ?>

                                            <?php
                                            $originalPrice = floatval($item['shoe_price']);
                                            $salePercentage = floatval($item['shoe_sale'] ?? 0);

                                            if ($salePercentage > 0) {
                                                $discountAmount = $originalPrice * ($salePercentage / 100);
                                                $finalPrice = $originalPrice - $discountAmount;
                                            ?>
                                                <div class="item-price-container">
                                                    <div class="item-price sale-price">₱<?php echo number_format($finalPrice, 0); ?></div>
                                                    <div class="original-price">₱<?php echo number_format($originalPrice, 0); ?></div>
                                                </div>
                                            <?php } else { ?>
                                                <div class="item-price">₱<?php echo number_format($originalPrice, 0); ?></div>
                                            <?php } ?>

                                        </div>
                                        <div class="action-buttons">
                                            <button class="btn btn-edit" onclick="event.stopPropagation(); editItem(<?php echo $item['shoe_id']; ?>)" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-status" onclick="event.stopPropagation(); toggleItemStatus(<?php echo $item['shoe_id']; ?>, '<?php echo $item['shoe_status']; ?>')" title="Toggle Status">
                                                <i class="fas fa-toggle-<?php echo strtolower($item['shoe_status']) === 'active' ? 'on' : 'off'; ?>"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                        <!-- Pagination Controls -->
                        <div id="paginationControls" class="pagination-container">
                            <div class="pagination">
                                <button class="pagination-btn prev-btn" id="prevPageBtn" onclick="changePage(currentPage - 1)">
                                    <i class="fas fa-chevron-left"></i>
                                </button>
                                <div class="pagination-numbers" id="paginationNumbers">
                                </div>
                                <button class="pagination-btn next-btn" id="nextPageBtn" onclick="changePage(currentPage + 1)">
                                    <i class="fas fa-chevron-right"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <!-- Item Details Modal -->
    <div id="itemDetailsModal" class="modal-overlay hidden">
        <div class="modal-content modal-large">
            <div class="modal-header">
                <h2 id="modalItemTitle">Item Details</h2>
                <button class="modal-close" onclick="closeItemDetailsModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="modal-body">
                <div class="item-details-container">
                    <!-- Left side - Images -->
                    <div class="item-images-section">
                        <div class="main-image-container">
                            <img id="modalMainImage" src="" alt="Item Image" class="main-image">
                            <div class="image-navigation">
                                <button class="nav-btn prev-btn" onclick="previousImage()">
                                    <i class="fas fa-chevron-left"></i>
                                </button>
                                <button class="nav-btn next-btn" onclick="nextImage()">
                                    <i class="fas fa-chevron-right"></i>
                                </button>
                            </div>
                        </div>
                        <div class="image-thumbnails" id="modalImageThumbnails">
                            <!-- Thumbnails will be populated by JavaScript -->
                        </div>
                    </div>

                    <!-- Right side - Details -->
                    <div class="item-info-section">
                        <div class="item-header">
                            <h3 id="modalItemName"></h3>
                            <div class="item-status-badge" id="modalItemStatus"></div>
                        </div>

                        <div class="price-section">
                            <div class="current-price" id="modalItemPrice"></div>
                            <div class="sale-info" id="modalSaleInfo" style="display: none;">
                                <span class="original-price" id="modalOriginalPrice"></span>
                                <span class="sale-percentage" id="modalSalePercentage"></span>
                            </div>
                        </div>

                        <div class="details-grid">
                            <div class="detail-item">
                                <span class="detail-label">Category:</span>
                                <span class="detail-value" id="modalCategory"></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Type:</span>
                                <span class="detail-value" id="modalType"></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Stock:</span>
                                <span class="detail-value" id="modalStock"></span>
                            </div>
                        </div>

                        <div class="section">
                            <h4>Description</h4>
                            <p id="modalDescription"></p>
                        </div>

                        <div class="section">
                            <h4>Materials</h4>
                            <p id="modalMaterials"></p>
                        </div>

                        <div class="section">
                            <h4>Wholesale Tier(s)</h4>
                            <div class="wholesale-tiers-display" id="modalWholesaleTiers">
                                <!-- Wholesale tiers will be populated by JavaScript -->
                            </div>
                        </div>

                        <div class="section">
                            <h4>Colors</h4>
                            <div class="colors-display" id="modalColors">
                                <!-- Colors will be populated by JavaScript -->
                            </div>
                        </div>

                        <div class="section">
                            <h4>Sizes</h4>
                            <div class="sizes-display" id="modalSizes">
                                <!-- Sizes will be populated by JavaScript -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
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

                <div class="form-group">
                    <label class="form-label">Materials</label>
                    <textarea name="material" rows="3" class="form-input" placeholder="Materials used in the item..."></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Category</label>
                        <select name="category" required class="form-select">
                            <option value="">Select category...</option>
                            <option value="men">Men</option>
                            <option value="women">Women</option>
                            <option value="kids">Kids</option>
                            <option value="unisex">Unisex</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Type</label>
                        <select name="type" required class="form-select">
                            <option value="">Select type...</option>
                            <option value="Ankle boots">Ankle boots</option>
                            <option value="Army boots">Army boots</option>
                            <option value="Athletic shoes">Athletic shoes</option>
                            <option value="Ballet flats">Ballet flats</option>
                            <option value="Boat shoes">Boat shoes</option>
                            <option value="Brogues">Brogues</option>
                            <option value="Boots">Boots</option>
                            <option value="Chelsea boots">Chelsea boots</option>
                            <option value="Chunky Sneakers">Chunky Sneakers</option>
                            <option value="Chukka boots">Chukka boots</option>
                            <option value="Clogs">Clogs</option>
                            <option value="Combat boots">Combat boots</option>
                            <option value="Cowboy boots">Cowboy boots</option>
                            <option value="Crocs">Crocs</option>
                            <option value="Dad Shoes">Dad Shoes</option>
                            <option value="Derby shoes">Derby shoes</option>
                            <option value="Dress shoes">Dress shoes</option>
                            <option value="Espadrilles">Espadrilles</option>
                            <option value="Figure skates">Figure skates</option>
                            <option value="Flats">Flats</option>
                            <option value="Flip flops">Flip flops</option>
                            <option value="Foam Runners">Foam Runners</option>
                            <option value="Formal shoes">Formal shoes</option>
                            <option value="Golf shoes">Golf shoes</option>
                            <option value="Heeled shoes">Heeled shoes</option>
                            <option value="High tops">High tops</option>
                            <option value="Hiking shoes">Hiking shoes</option>
                            <option value="Hybrid Sandals">Hybrid Sandals</option>
                            <option value="Jelly shoes">Jelly shoes</option>
                            <option value="Knit Sneakers">Knit Sneakers</option>
                            <option value="LED Light-Up Shoes">LED Light-Up Shoes</option>
                            <option value="Loafers">Loafers</option>
                            <option value="Mary Janes">Mary Janes</option>
                            <option value="Mesh Sneakers">Mesh Sneakers</option>
                            <option value="Minimalist Barefoot Shoes">Minimalist Barefoot Shoes</option>
                            <option value="Moccasins">Moccasins</option>
                            <option value="Monk strap shoes">Monk strap shoes</option>
                            <option value="Mules">Mules</option>
                            <option value="Oxford shoes">Oxford shoes</option>
                            <option value="Peep toes">Peep toes</option>
                            <option value="Platform Sandals">Platform Sandals</option>
                            <option value="Platform shoes">Platform shoes</option>
                            <option value="Platform Sneakers">Platform Sneakers</option>
                            <option value="Pumps">Pumps</option>
                            <option value="Rain boots">Rain boots</option>
                            <option value="Running Slides">Running Slides</option>
                            <option value="Running shoes">Running shoes</option>
                            <option value="Sandals">Sandals</option>
                            <option value="School shoes">School shoes</option>
                            <option value="Skate shoes">Skate shoes</option>
                            <option value="Slip-ons">Slip-ons</option>
                            <option value="Slides">Slides</option>
                            <option value="Slippers">Slippers</option>
                            <option value="Sneakers">Sneakers</option>
                            <option value="Soccer shoes">Soccer shoes</option>
                            <option value="Sock Shoes">Sock Shoes</option>
                            <option value="Sport Slides">Sport Slides</option>
                            <option value="Stilettos">Stilettos</option>
                            <option value="Streetwear Sneakers">Streetwear Sneakers</option>
                            <option value="Tap shoes">Tap shoes</option>
                            <option value="Techwear Shoes">Techwear Shoes</option>
                            <option value="Training shoes">Training shoes</option>
                            <option value="Trail Runners">Trail Runners</option>
                            <option value="Trekking shoes">Trekking shoes</option>
                            <option value="Wedges">Wedges</option>
                            <option value="Work boots">Work boots</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Stock</label>
                        <input type="number" name="stock" required min="0" class="form-input" placeholder="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Sale (%) optional</label>
                        <input type="number" name="sale" min="0" max="100" step="0.01" class="form-input" placeholder="0">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Retail Price (₱)</label>
                    <input type="number" name="price" required min="0" step="0.01" class="form-input" placeholder="0.00">
                </div>

                <!-- Wholesale Tiers Section -->
                <div class="form-group">
                    <label class="form-label">Wholesale Pricing (Optional)</label>
                    <div class="wholesale-tiers-container" id="wholesaleTiersContainer">
                        <div class="tier-headers">
                            <span>Min Order</span>
                            <span>Max Order</span>
                            <span>Discount(%)</span>
                            <button type="button" class="add-tier-btn" onclick="addTier()">
                                <i class="fas fa-plus"></i> Add Tier
                            </button>
                        </div>
                        <div class="wholesale-tier">
                            <input type="number" name="min_quantity[]" placeholder="0" min="1" class="tier-input">
                            <input type="number" name="max_quantity[]" placeholder="0" min="1" class="tier-input">
                            <input type="number" name="wholesale_discount[]" placeholder="0" min="0" max="100" step="0.01" class="tier-input">
                            <button type="button" class="remove-tier-btn" onclick="removeTier(this)" style="display: none;">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Colors</label>
                    <div class="color-grid" id="colorOptions">
                        <div class="color-option" style="background-color: #000000" data-color="#000000" data-name="Black" title="Black"></div>
                        <div class="color-option" style="background-color: #DCDCDC" data-color="#DCDCDC" data-name="Grey" title="Grey"></div>
                        <div class="color-option" style="background-color: #FFFFFF; border: 2px solid #ccc" data-color="#FFFFFF" data-name="White" title="White"></div>
                        <div class="color-option" style="background-color: #10B981" data-color="#10B981" data-name="Green" title="Green"></div>
                        <div class="color-option" style="background-color: #F1E421" data-color="#F1E421" data-name="Yellow" title="Yellow"></div>
                        <div class="color-option" style="background-color: #EE9B1E" data-color="#EE9B1E" data-name="Orange" title="Orange"></div>
                        <div class="color-option" style="background-color: #c4b388" data-color="#c4b388" data-name="Khaki" title="Khaki"></div>
                        <div class="color-option" style="background-color: #EBCB90" data-color="#EBCB90" data-name="Beige" title="Beige"></div>
                        <div class="color-option" style="background-color: #654320" data-color="#654320" data-name="Brown" title="Brown"></div>
                        <div class="color-option" style="background-color: #592309" data-color="#592309" data-name="Mahogany" title="Mahogany"></div>
                        <div class="color-option" style="background-color: #8B5CF6" data-color="#8B5CF6" data-name="Purple" title="Purple"></div>
                        <div class="color-option" style="background-color: #EC4899" data-color="#EC4899" data-name="Pink" title="Pink"></div>
                        <div class="color-option" style="background-color: #3B82F6" data-color="#3B82F6" data-name="Blue" title="Blue"></div>
                        <div class="color-option" style="background-color: #123458" data-color="#123458" data-name="Navy Blue" title="Navy Blue"></div>
                        <div class="color-option" style="background-color: #E62727" data-color="#E62727" data-name="Red" title="Red"></div>
                        <div class="color-option" style="background-color: #660B05" data-color="#660B05" data-name="Maroon" title="Maroon"></div>
                    </div>
                    <div class="custom-color-container">
                        <div class="custom-color-input-group">
                            <input type="color" id="customColorPicker" value="#ffffff" class="custom-color-input">
                            <input type="text" id="customColorName" placeholder="Color name" class="custom-color-name">
                            <button type="button" onclick="addCustomColor()" class="add-custom-color-btn">
                                <i class="fas fa-plus"></i> Add
                            </button>
                        </div>
                        <div class="custom-colors-grid" id="customColorsGrid"></div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Sizes</label>
                    <div class="size-tabs">
                        <button type="button" class="size-tab active" data-system="EU">EU</button>
                        <button type="button" class="size-tab" data-system="US">US</button>
                        <button type="button" class="size-tab" data-system="UK">UK</button>
                        <button type="button" class="size-tab" data-system="JP">JP</button>
                    </div>
                    <div class="size-grid" id="sizeOptions">
                        <?php for ($size = 16; $size <= 50; $size++): ?>
                            <div class="size-option" data-size="<?php echo $size; ?>"><?php echo $size; ?></div>
                        <?php endfor; ?>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Upload Images (select color before image)</label>
                    <div class="upload-area" onclick="document.getElementById('imageInput').click()">
                        <input type="file" name="images[]" multiple accept="image/*" id="imageInput" style="display: none;">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p>Click to upload images</p>
                        <small style="background-color: #ddd9b4ff; color:black; padding: 6px 10px; border-radius: 6px;">Drop-down image and select color</small>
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

    <!-- Edit Item Modal -->
    <div id="editItemModal" class="modal-overlay hidden">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Edit Item</h2>
                <button class="modal-close" onclick="closeEditItemModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form method="POST" enctype="multipart/form-data" id="editItemForm" class="item-form">
                <input type="hidden" name="action" value="update_item">
                <input type="hidden" name="shoe_id" id="editShoeId">
                <input type="hidden" name="keep_existing_images" id="keepExistingImages">

                <div class="form-group">
                    <label class="form-label">Item Name</label>
                    <input type="text" name="name" id="editName" required class="form-input">
                </div>

                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" id="editDescription" rows="3" class="form-input"></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Materials</label>
                    <textarea name="material" id="editMaterial" rows="3" class="form-input"></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Category</label>
                        <select name="category" required class="form-select">
                            <option value="">Select category...</option>
                            <option value="men">Men</option>
                            <option value="women">Women</option>
                            <option value="kids">Kids</option>
                            <option value="unisex">Unisex</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Type</label>
                        <select name="type" required class="form-select">
                            <option value="">Select type...</option>
                            <option value="Ankle boots">Ankle boots</option>
                            <option value="Army boots">Army boots</option>
                            <option value="Athletic shoes">Athletic shoes</option>
                            <option value="Ballet flats">Ballet flats</option>
                            <option value="Boat shoes">Boat shoes</option>
                            <option value="Brogues">Brogues</option>
                            <option value="Boots">Boots</option>
                            <option value="Chelsea boots">Chelsea boots</option>
                            <option value="Chunky Sneakers">Chunky Sneakers</option>
                            <option value="Chukka boots">Chukka boots</option>
                            <option value="Clogs">Clogs</option>
                            <option value="Combat boots">Combat boots</option>
                            <option value="Cowboy boots">Cowboy boots</option>
                            <option value="Crocs">Crocs</option>
                            <option value="Dad Shoes">Dad Shoes</option>
                            <option value="Derby shoes">Derby shoes</option>
                            <option value="Dress shoes">Dress shoes</option>
                            <option value="Espadrilles">Espadrilles</option>
                            <option value="Figure skates">Figure skates</option>
                            <option value="Flats">Flats</option>
                            <option value="Flip flops">Flip flops</option>
                            <option value="Foam Runners">Foam Runners</option>
                            <option value="Formal shoes">Formal shoes</option>
                            <option value="Golf shoes">Golf shoes</option>
                            <option value="Heeled shoes">Heeled shoes</option>
                            <option value="High tops">High tops</option>
                            <option value="Hiking shoes">Hiking shoes</option>
                            <option value="Hybrid Sandals">Hybrid Sandals</option>
                            <option value="Jelly shoes">Jelly shoes</option>
                            <option value="Knit Sneakers">Knit Sneakers</option>
                            <option value="LED Light-Up Shoes">LED Light-Up Shoes</option>
                            <option value="Loafers">Loafers</option>
                            <option value="Mary Janes">Mary Janes</option>
                            <option value="Mesh Sneakers">Mesh Sneakers</option>
                            <option value="Minimalist Barefoot Shoes">Minimalist Barefoot Shoes</option>
                            <option value="Moccasins">Moccasins</option>
                            <option value="Monk strap shoes">Monk strap shoes</option>
                            <option value="Mules">Mules</option>
                            <option value="Oxford shoes">Oxford shoes</option>
                            <option value="Peep toes">Peep toes</option>
                            <option value="Platform Sandals">Platform Sandals</option>
                            <option value="Platform shoes">Platform shoes</option>
                            <option value="Platform Sneakers">Platform Sneakers</option>
                            <option value="Pumps">Pumps</option>
                            <option value="Rain boots">Rain boots</option>
                            <option value="Running Slides">Running Slides</option>
                            <option value="Running shoes">Running shoes</option>
                            <option value="Sandals">Sandals</option>
                            <option value="School shoes">School shoes</option>
                            <option value="Skate shoes">Skate shoes</option>
                            <option value="Slip-ons">Slip-ons</option>
                            <option value="Slides">Slides</option>
                            <option value="Slippers">Slippers</option>
                            <option value="Sneakers">Sneakers</option>
                            <option value="Soccer shoes">Soccer shoes</option>
                            <option value="Sock Shoes">Sock Shoes</option>
                            <option value="Sport Slides">Sport Slides</option>
                            <option value="Stilettos">Stilettos</option>
                            <option value="Streetwear Sneakers">Streetwear Sneakers</option>
                            <option value="Tap shoes">Tap shoes</option>
                            <option value="Techwear Shoes">Techwear Shoes</option>
                            <option value="Training shoes">Training shoes</option>
                            <option value="Trail Runners">Trail Runners</option>
                            <option value="Trekking shoes">Trekking shoes</option>
                            <option value="Wedges">Wedges</option>
                            <option value="Work boots">Work boots</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Stock</label>
                        <input type="number" name="stock" required min="0" class="form-input" placeholder="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Sale (%) optional</label>
                        <input type="number" name="sale" min="0" max="100" step="0.01" class="form-input" placeholder="0">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Retail Price (₱)</label>
                    <input type="number" name="price" required min="0" step="0.01" class="form-input" placeholder="0.00">
                </div>

                <!-- Edit Wholesale Tiers Section -->
                <div class="form-group">
                    <label class="form-label">Wholesale Pricing (Optional)</label>
                    <div class="wholesale-tiers-container" id="editWholesaleTiersContainer">
                        <div class="tier-headers">
                            <span>Min Order</span>
                            <span>Max Order</span>
                            <span>Discount (%)</span>

                            <button type="button" class="add-tier-btn" onclick="addEditTier()">
                                <i class="fas fa-plus"></i> Add Tier
                            </button>
                        </div>
                        <!-- Tiers will be populated by JavaScript -->
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Colors</label>
                    <div class="color-grid" id="colorOptions">
                        <div class="color-option" style="background-color: #000000" data-color="#000000" data-name="Black" title="Black"></div>
                        <div class="color-option" style="background-color: #DCDCDC" data-color="#DCDCDC" data-name="Grey" title="Grey"></div>
                        <div class="color-option" style="background-color: #FFFFFF; border: 2px solid #ccc" data-color="#FFFFFF" data-name="White" title="White"></div>
                        <div class="color-option" style="background-color: #10B981" data-color="#10B981" data-name="Green" title="Green"></div>
                        <div class="color-option" style="background-color: #F1E421" data-color="#F1E421" data-name="Yellow" title="Yellow"></div>
                        <div class="color-option" style="background-color: #EE9B1E" data-color="#EE9B1E" data-name="Orange" title="Orange"></div>
                        <div class="color-option" style="background-color: #c4b388" data-color="#c4b388" data-name="Khaki" title="Khaki"></div>
                        <div class="color-option" style="background-color: #EBCB90" data-color="#EBCB90" data-name="Beige" title="Beige"></div>
                        <div class="color-option" style="background-color: #654320" data-color="#654320" data-name="Brown" title="Brown"></div>
                        <div class="color-option" style="background-color: #592309" data-color="#592309" data-name="Mahogany" title="Mahogany"></div>
                        <div class="color-option" style="background-color: #8B5CF6" data-color="#8B5CF6" data-name="Purple" title="Purple"></div>
                        <div class="color-option" style="background-color: #EC4899" data-color="#EC4899" data-name="Pink" title="Pink"></div>
                        <div class="color-option" style="background-color: #3B82F6" data-color="#3B82F6" data-name="Blue" title="Blue"></div>
                        <div class="color-option" style="background-color: #123458" data-color="#123458" data-name="Navy Blue" title="Navy Blue"></div>
                        <div class="color-option" style="background-color: #E62727" data-color="#E62727" data-name="Red" title="Red"></div>
                        <div class="color-option" style="background-color: #660B05" data-color="#660B05" data-name="Maroon" title="Maroon"></div>
                    </div>
                    <div class="custom-color-container">
                        <div class="custom-color-input-group">
                            <input type="color" id="editCustomColorPicker" value="#ffffff" class="custom-color-input">
                            <input type="text" id="editCustomColorName" placeholder="Color name" class="custom-color-name">
                            <button type="button" onclick="addCustomColorEdit()" class="add-custom-color-btn">
                                <i class="fas fa-plus"></i> Add
                            </button>
                        </div>
                        <div class="custom-colors-grid" id="editCustomColorsGrid"></div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Sizes</label>
                    <div class="size-tabs">
                        <button type="button" class="size-tab active" data-system="EU">EU</button>
                        <button type="button" class="size-tab" data-system="US">US</button>
                        <button type="button" class="size-tab" data-system="UK">UK</button>
                        <button type="button" class="size-tab" data-system="JP">JP</button>
                    </div>
                    <div class="size-grid" id="sizeOptions">
                        <?php for ($size = 16; $size <= 50; $size++): ?>
                            <div class="size-option" data-size="<?php echo $size; ?>"><?php echo $size; ?></div>
                        <?php endfor; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">
                        <span class="image-count" id="editImageCount">0/15</span>
                    </label>

                    <div id="editExistingImages" class="existing-images-container">
                        <!-- Existing images will be populated here -->
                    </div>

                    <!-- Upload New Images Section -->
                    <div class="upload-area" onclick="document.getElementById('editImageInput').click()">
                        <input type="file" name="images[]" multiple accept="image/*" id="editImageInput" style="display: none;">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p>Click to upload new images</p>
                        <small style="background-color: #ddd9b4ff; color:black; padding: 6px 10px; border-radius: 6px;">Drop-down image and select color</small>
                    </div>
                    <div id="editImagePreview" class="image-preview">
                        <!-- New image previews will be shown here -->
                    </div>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeEditItemModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Item</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Status Toggle Modal -->
    <div id="statusModal" class="modal-overlay hidden">
        <div class="modal-content modal-small">
            <div class="modal-header">
                <h3>Change Item Status</h3>
            </div>
            <div class="modal-body">
                <p id="statusModalMessage"></p>
                <div class="status-toggle-container">
                    <span class="status-label"></span>
                    <span id="currentStatusBadge" class="status-badge"></span>
                </div>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="closeStatusModal()">Cancel</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="toggle_status">
                    <input type="hidden" name="shoe_id" id="statusItemId">
                    <button type="submit" class="btn btn-primary" id="confirmStatusButton">Confirm</button>
                </form>
            </div>
        </div>
    </div>

    <?php include 'profile_modal.php'; ?>

    <script src="js/profile.js"></script>
    <script src="js/myitems.js"></script>
    <script src="js/global_seller_notif.js"></script>

    <script>
        // Ensure functions are available
        if (typeof openProfileModal === 'undefined') {
            console.error('profile.js not loaded! Loading functions inline...');

            function openProfileModal() {
                console.log('openProfileModal called (inline)');
                const modal = document.getElementById('profileModal');
                if (!modal) {
                    console.error('Profile modal not found!');
                    showNotification('Profile modal element not found.');
                    return;
                }
                modal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
                loadProfileData();
            }

            function closeProfileModal() {
                const modal = document.getElementById('profileModal');
                if (!modal) return;
                modal.classList.add('hidden');
                document.body.style.overflow = '';
            }
        }
    </script>


</body>

</html>