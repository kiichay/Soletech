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
} catch (PDOException $e) {
    die("DB Connection failed: " . $e->getMessage());
}

// Color mapping function - maps hex values to color names
function getColorMapping()
{
    return [
        '#000000' => 'Black',
        '#DCDCDC' => 'Grey',
        '#FFFFFF' => 'White',
        '#10B981' => 'Green',
        '#f1e421ff' => 'Yellow',
        '#ee9b1eff' => 'Orange',
        '#c4b388' => 'Khaki',
        '#EBCB90' => 'Beige',
        '#654320' => 'Brown',
        '#592309' => 'Mahogany',
        '#8B5CF6' => 'Purple',
        '#EC4899' => 'Pink',
        '#3B82F6' => 'Blue',
        '#123458' => 'Navy',
        '#E62727' => 'Red',
        '#660B05' => 'Maroon'
    ];
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Items</title>
    <link rel="stylesheet" href="/LOGIN/SellerCodes/css/sidebar.css">
    <link rel="stylesheet" href="/LOGIN/SellerCodes/css/myitems.css">
    <link rel="stylesheet" href="/LOGIN/SellerCodes/css/inventory.css">
    <link href='https://fonts.googleapis.com/css?family=Poppins' rel='stylesheet'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>
    <div class="app-container">
        <!-- Sidebar -->
        <!-- <aside class="sidebar">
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
        </aside> -->

        <button class="add-item-btn" onclick="openAddItemModal()">
            <i class="fas fa-plus"></i>
            ADD ITEM
        </button>

        <main class="main-content">
            <div class="content-container">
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
                                        <option value="Sandals">Sandals</option>
                                        <option value="Sneakers">Sneakers</option>
                                        <option value="Loafers">Loafers</option>
                                        <option value="Slip-ons">Slip-ons</option>
                                        <option value="Espadrilles">Espadrilles</option>
                                        <option value="Flats">Flats</option>
                                        <option value="Slides">Slides</option>
                                        <option value="Clogs">Clogs</option>
                                        <option value="Heeled shoes">Heeled shoes</option>
                                        <option value="Moccasins">Moccasins</option>
                                        <option value="Boots">Boots</option>
                                        <option value="Peep toes">Peep toes</option>
                                        <option value="Formal shoes">Formal shoes</option>
                                    </select>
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
                                <label class="form-label">Retail Price (₱)</label>
                                <input type="number" name="price" required min="0" step="0.01" class="form-input" placeholder="0.00">
                            </div>

                            <!-- Wholesale Tiers Section -->
                            <div class="form-group">
                                <label class="form-label">Wholesale Pricing</label>
                                <div class="wholesale-tiers-container" id="wholesaleTiersContainer">
                                    <div class="tier-headers">
                                        <span>Min Order</span>
                                        <span>Max Order</span>
                                        <span>Discount (%)</span>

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
                                    <div class="color-option" style="background-color: #f1e421ff" data-color="#f1e421ff" data-name="Yellow" title="Yellow"></div>
                                    <div class="color-option" style="background-color: #ee9b1eff" data-color="#ee9b1eff" data-name="Orange" title="Orange"></div>
                                    <div class="color-option" style="background-color: #c4b388" data-color="#c4b388" data-name="Khaki" title="Khaki"></div>
                                    <div class="color-option" style="background-color: #EBCB90" data-color="#EBCB90" data-name="Beige" title="Beige"></div>
                                    <div class="color-option" style="background-color: #654320" data-color="#654320" data-name="Brown" title="Brown"></div>
                                    <div class="color-option" style="background-color: #592309" data-color="#592309" data-name="Mahogany" title="Mahogany"></div>
                                    <div class="color-option" style="background-color: #8B5CF6" data-color="#8B5CF6" data-name="Purple" title="Purple"></div>
                                    <div class="color-option" style="background-color: #EC4899" data-color="#EC4899" data-name="Pink" title="Pink"></div>
                                    <div class="color-option" style="background-color: #3B82F6" data-color="#3B82F6" data-name="Blue" title="Blue"></div>
                                    <div class="color-option" style="background-color: #123458" data-color="#123458" data-name="Navy" title="Navy"></div>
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
                                <div class="size-grid" id="sizeOptions">
                                    <?php for ($size = 16; $size <= 50; $size++): ?>
                                        <div class="size-option" data-size="<?php echo $size; ?>"><?php echo $size; ?></div>
                                    <?php endfor; ?>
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
            </div>
        </main>


        <script src="/LOGIN/SellerCodes/js/myitems.js"></script>
</body>

</html>