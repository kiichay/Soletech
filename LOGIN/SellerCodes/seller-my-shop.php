<?php
// seller-my-shop.php - Seller's Own Shop View
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once '../../API/log_activity.php';

// Check if seller is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'seller') {
    header("Location: /LOGIN/login.php");
    exit;
}

$seller_id = $_SESSION['user_id'];

logActivity(
    $seller_id,
    'seller',
    $_SESSION['username'] ?? 'Unknown',
    'View My Shop',
    'Accessed my shop page',
    'My Shop',
    'info'
);

// Database connection
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Get seller information
    $stmt = $pdo->prepare("
        SELECT SELLER_ID, SELLER_USERNAME, SELLER_FIRSTNAME, SELLER_LASTNAME, 
               SELLER_CONTACTNUMBER, SELLER_ADDRESS, SELLER_PROFILEIMAGE
        FROM seller 
        WHERE SELLER_ID = ?
    ");
    $stmt->execute([$seller_id]);
    $seller_info = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$seller_info) {
        die("Seller not found");
    }

    // Get filters
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $category = isset($_GET['category']) ? trim($_GET['category']) : '';
    $sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $per_page = 12;
    $offset = ($page - 1) * $per_page;

    // Build query for products
    $query = "
        SELECT i.*, 
               COALESCE(AVG(f.rating), 0) as average_rating,
               COALESCE(SUM(CASE WHEN c.status = 'Completed-Order' THEN ci.quantity ELSE 0 END), 0) as total_sales_quantity
        FROM items i
        LEFT JOIN feedbacks f ON i.shoe_id = f.shoe_id
        LEFT JOIN checkout_items ci ON i.shoe_id = ci.product_id
        LEFT JOIN checkout c ON ci.checkout_id = c.checkout_id
        WHERE i.seller_id = :seller_id
    ";

    $params = ['seller_id' => $seller_id];

    if ($search) {
        $query .= " AND (i.shoe_name LIKE :search OR i.shoe_description LIKE :search)";
        $params['search'] = "%$search%";
    }

    if ($category) {
        $query .= " AND i.shoe_category = :category";
        $params['category'] = $category;
    }

    $query .= " GROUP BY i.shoe_id";

    // Sorting
    switch ($sort) {
        case 'price_low':
            $query .= " ORDER BY i.shoe_price ASC";
            break;
        case 'price_high':
            $query .= " ORDER BY i.shoe_price DESC";
            break;
        case 'name_az':
            $query .= " ORDER BY i.shoe_name ASC";
            break;
        case 'name_za':
            $query .= " ORDER BY i.shoe_name DESC";
            break;
        case 'stock_high':
            $query .= " ORDER BY i.shoe_stock DESC";
            break;
        default:
            $query .= " ORDER BY i.shoe_id DESC";
    }

    // Get total count
    $count_stmt = $pdo->prepare($query);
    $count_stmt->execute($params);
    $total_products = $count_stmt->rowCount();
    $total_pages = ceil($total_products / $per_page);

    // Add pagination
    $query .= " LIMIT :offset, :per_page";
    $params['offset'] = $offset;
    $params['per_page'] = $per_page;

    $stmt = $pdo->prepare($query);
    foreach ($params as $key => $value) {
        if ($key === 'offset' || $key === 'per_page') {
            $stmt->bindValue(":$key", $value, PDO::PARAM_INT);
        } else {
            $stmt->bindValue(":$key", $value);
        }
    }
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get categories
    $cat_stmt = $pdo->prepare("SELECT DISTINCT shoe_category FROM items WHERE seller_id = ? ORDER BY shoe_category");
    $cat_stmt->execute([$seller_id]);
    $categories = $cat_stmt->fetchAll(PDO::FETCH_COLUMN);

    // Get total product count
    $total_stmt = $pdo->prepare("SELECT COUNT(*) FROM items WHERE seller_id = ?");
    $total_stmt->execute([$seller_id]);
    $total_seller_products = $total_stmt->fetchColumn();

} catch (PDOException $e) {
    die("DB Connection failed: " . $e->getMessage());
}

// Helper functions
function getFirstImage($imageJson) {
    if (!$imageJson) return './images/placeholder.jpg';
    $images = json_decode($imageJson, true);
    if (is_array($images) && !empty($images)) {
        // Process the image path
        $imagePath = $images[0];
        if (strpos($imagePath, 'uploads/items/') !== false) {
            return $imagePath;
        }
        return './uploads/items/' . basename($imagePath);
    }
    return './images/placeholder.jpg';
}

function formatPrice($price) {
    return number_format($price, 0);
}

function calculateFinalPrice($price, $sale) {
    if ($sale > 0) {
        return $price * (1 - $sale / 100);
    }
    return $price;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Shop - <?= htmlspecialchars($seller_info['SELLER_USERNAME']) ?></title>

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <style>
        :root {
            --brown-50: #FDFCFB;
            --brown-600: #8B5A3C;
            --brown-700: #6D4428;
            --brown-800: #522F1A;
        }

        body {
            background-color: var(--brown-50);
        }

        .seller-header {
            background: linear-gradient(135deg, #8B5A3C, #6D4428);
            color: #F5E6D3;
        }

        .product-card {
            cursor: default;
            transition: all 0.3s ease;
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            border: 1px solid #f0f0f0;
        }

        .product-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 16px rgba(139, 90, 60, 0.15);
        }

        .btn-primary {
            background: linear-gradient(135deg, #8B5A3C, #6D4428);
            color: #F5E6D3;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(139, 90, 60, 0.4);
        }
    </style>
</head>

<body class="bg-brown-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <span class="text-brown-700 cursor-pointer hover:text-brown-800 transition-colors" onclick="window.history.back()">
                    <i class="fas fa-arrow-left mr-2"></i>Back
                </span>

                <h1 class="text-xl font-bold text-brown-800">
                    My Shop
                </h1>

                <div class="flex items-center space-x-4">
                    <span class="text-sm text-brown-600">
                        <?= number_format($total_seller_products) ?> Products
                    </span>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Seller Header -->
        <div class="seller-header rounded-lg shadow-md p-6 mb-8">
            <div class="flex items-start space-x-6">
                <div class="flex-shrink-0">
                    <?php if (!empty($seller_info['SELLER_PROFILEIMAGE'])): ?>
                        <?php
                        $profileImagePath = $seller_info['SELLER_PROFILEIMAGE'];
                        if (strpos($profileImagePath, 'uploads/') === 0) {
                            $profileImagePath = '../' . $profileImagePath;
                        }
                        ?>
                        <img src="<?= htmlspecialchars($profileImagePath) ?>"
                            alt="My Profile"
                            class="w-24 h-24 rounded-full object-cover border-4 border-white/20"
                            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                        <div class="w-24 h-24 rounded-full bg-white/20 flex items-center justify-center text-4xl font-bold" style="display: none;">
                            <?= strtoupper(substr($seller_info['SELLER_FIRSTNAME'], 0, 1) . substr($seller_info['SELLER_LASTNAME'], 0, 1)) ?>
                        </div>
                    <?php else: ?>
                        <div class="w-24 h-24 rounded-full bg-white/20 flex items-center justify-center text-4xl font-bold">
                            <?= strtoupper(substr($seller_info['SELLER_FIRSTNAME'], 0, 1) . substr($seller_info['SELLER_LASTNAME'], 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="flex-1 min-w-0">
                    <h1 class="text-3xl font-bold mb-2">
                        <?= htmlspecialchars($seller_info['SELLER_FIRSTNAME'] . ' ' . $seller_info['SELLER_LASTNAME']) ?>
                    </h1>

                    <div class="flex items-center space-x-6 text-white/90">
                        <div class="flex items-center">
                            <i class="fas fa-box mr-2"></i>
                            <?= number_format($total_seller_products) ?> Products
                        </div>

                        <?php if (!empty($seller_info['SELLER_CONTACTNUMBER'])): ?>
                            <div class="flex items-center">
                                <i class="fas fa-phone mr-2"></i>
                                <?= htmlspecialchars($seller_info['SELLER_CONTACTNUMBER']) ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($seller_info['SELLER_ADDRESS'])): ?>
                            <div class="flex items-center">
                                <i class="fas fa-map-marker-alt mr-2"></i>
                                <?= htmlspecialchars($seller_info['SELLER_ADDRESS']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters and Search -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-8">
            <form method="GET" class="flex flex-wrap items-center gap-4">
                <!-- Search -->
                <div class="flex-1 min-w-64">
                    <div class="relative">
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                            placeholder="Search my products..."
                            class="w-full pl-5 pr-4 py-2 border rounded-lg focus:ring-2 focus:border-transparent placeholder-brown-500">
                    </div>
                </div>

                <!-- Category Filter -->
                <select name="category" class="px-4 py-2 border rounded-lg focus:ring-2 appearance-none bg-white">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= htmlspecialchars($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>>
                            <?= htmlspecialchars(ucfirst($cat)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <!-- Sort -->
                <select name="sort" class="px-4 py-2 border rounded-lg focus:ring-2">
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest First</option>
                    <option value="price_low" <?= $sort === 'price_low' ? 'selected' : '' ?>>Price: Low to High</option>
                    <option value="price_high" <?= $sort === 'price_high' ? 'selected' : '' ?>>Price: High to Low</option>
                    <option value="name_az" <?= $sort === 'name_az' ? 'selected' : '' ?>>Name: A-Z</option>
                    <option value="name_za" <?= $sort === 'name_za' ? 'selected' : '' ?>>Name: Z-A</option>
                    <option value="stock_high" <?= $sort === 'stock_high' ? 'selected' : '' ?>>Highest Stock</option>
                </select>

                <button type="submit" class="btn-primary px-6 py-2 rounded-lg font-semibold">
                    <i class="fas fa-filter mr-2"></i>Filter
                </button>

                <?php if ($search || $category): ?>
                    <a href="seller-my-shop.php" class="px-4 py-2 bg-brown-100 text-brown-700 rounded-lg hover:bg-brown-200">
                        <i class="fas fa-times mr-1"></i>Clear
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Products Section -->
        <div class="mb-6">
            <div class="flex justify-between items-center">
                <h2 class="text-2xl font-bold text-brown-800">
                    My Products
                    <?php if ($search): ?>
                        <span class="text-lg font-normal text-brown-600">for "<?= htmlspecialchars($search) ?>"</span>
                    <?php endif; ?>
                </h2>
                <span class="text-brown-600"><?= number_format($total_products) ?> items found</span>
            </div>
        </div>

        <?php if (empty($products)): ?>
            <div class="bg-white rounded-lg shadow-md p-12 text-center">
                <i class="fas fa-box-open text-6xl text-brown-300 mb-4"></i>
                <h3 class="text-xl font-semibold text-brown-600 mb-2">No Products Found</h3>
                <p class="text-brown-500">
                    <?php if ($search || $category): ?>
                        No products match your search criteria. Try different keywords or clear filters.
                    <?php else: ?>
                        You don't have any products yet. Start adding products to your shop!
                    <?php endif; ?>
                </p>
                <?php if ($search || $category): ?>
                    <a href="seller-my-shop.php" class="inline-block mt-4 btn-primary px-6 py-2 rounded-lg">
                        View All Products
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 mb-8">
                <?php foreach ($products as $row): ?>
                    <?php
                    $firstImage = getFirstImage($row['shoe_image']);
                    $isOnSale = $row['shoe_sale'] > 0;
                    $finalPrice = calculateFinalPrice($row['shoe_price'], $row['shoe_sale']);
                    $isSoldOut = $row['shoe_stock'] <= 0;
                    ?>

                    <div class="product-card <?= $isSoldOut ? 'opacity-75' : '' ?>">
                        <div class="relative">
                            <?php if ($isSoldOut): ?>
                                <div class="absolute top-2 left-2 bg-gray-700 text-white px-2 py-1 text-xs font-bold rounded z-10">
                                    SOLD OUT
                                </div>
                            <?php elseif ($isOnSale): ?>
                                <div class="absolute top-2 left-2 bg-red-500 text-white px-2 py-1 text-xs font-bold rounded z-10">
                                    <?= number_format($row['shoe_sale'], 0) ?>% OFF
                                </div>
                            <?php endif; ?>

                            <?php if (!$isSoldOut && $row['shoe_stock'] <= 5): ?>
                                <div class="absolute top-2 right-2 bg-orange-500 text-white px-2 py-1 text-xs font-bold rounded z-10">
                                    Low Stock
                                </div>
                            <?php endif; ?>

                            <img src="<?= htmlspecialchars($firstImage) ?>"
                                alt="<?= htmlspecialchars($row['shoe_name']) ?>"
                                class="w-full h-48 object-cover <?= $isSoldOut ? 'grayscale' : '' ?>"
                                loading="lazy">
                        </div>

                        <div class="p-4">
                            <h3 class="font-semibold text-brown-800 mb-2 line-clamp-2 min-h-12">
                                <?= htmlspecialchars($row['shoe_name']) ?>
                            </h3>

                            <div class="flex items-center justify-between mb-2">
                                <div>
                                    <?php if ($isOnSale && !$isSoldOut): ?>
                                        <div class="text-lg font-bold text-brown-600">
                                            ₱<?= formatPrice($finalPrice) ?>
                                        </div>
                                        <div class="text-sm text-brown-400 line-through">
                                            ₱<?= formatPrice($row['shoe_price']) ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-lg font-bold text-brown-800">
                                            ₱<?= formatPrice($row['shoe_price']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="text-right">
                                    <div class="text-sm text-brown-500">Stock:</div>
                                    <div class="text-sm font-semibold <?= $isSoldOut ? 'text-gray-600' : ($row['shoe_stock'] <= 5 ? 'text-red-600' : 'text-green-600') ?>">
                                        <?= $isSoldOut ? 'Out of Stock' : $row['shoe_stock'] . ' pcs' ?>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-3 flex items-center justify-between text-sm text-brown-600">
                                <span>
                                    <i class="fas fa-star text-yellow-500"></i>
                                    <?= number_format($row['average_rating'], 1) ?>
                                </span>
                                <span>
                                    <?= number_format($row['total_sales_quantity']) ?> Sold
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="flex justify-center items-center space-x-2 bg-white rounded-lg p-4">
                    <?php if ($page > 1): ?>
                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>"
                            class="px-3 py-2 bg-brown-100 text-brown-600 rounded hover:bg-brown-200 transition-colors">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>

                    <?php
                    $start = max(1, $page - 2);
                    $end = min($total_pages, $page + 2);

                    for ($i = $start; $i <= $end; $i++):
                    ?>
                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"
                            class="px-3 py-2 <?= $i === $page ? 'bg-brown-600 text-white' : 'bg-brown-100 text-brown-600 hover:bg-brown-200' ?> rounded transition-colors">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $total_pages): ?>
                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>"
                            class="px-3 py-2 bg-brown-100 text-brown-600 rounded hover:bg-brown-200 transition-colors">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>

                    <span class="ml-4 text-sm text-brown-600">
                        Page <?= $page ?> of <?= $total_pages ?>
                    </span>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>