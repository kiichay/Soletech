<?php
// Backend/products.php 

$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
} catch(Exception $e) {
    die("DB Connection failed: " . $e->getMessage());
}

// Filter parameters
$activeCategory = isset($_GET['category']) ? trim($_GET['category']) : 'All';
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';

// CORRECTED SQL QUERY - Matching dashboard.php structure
$sql = "
    SELECT 
        i.shoe_id,
        i.shoe_name,
        i.shoe_price,
        i.shoe_description,
        i.shoe_material,
        i.shoe_category,
        i.shoe_type,
        i.shoe_sale,
        i.shoe_image,
        i.shoe_stock,
        i.shoe_size, 
        i.shoe_color,
        i.shoe_status,
        i.seller_id,
        i.created_at,

        --  Calculate days since product was created
        DATEDIFF(NOW(), i.created_at) as days_since_created,

        -- WHOLESALE TIERS
        (SELECT GROUP_CONCAT(
            CONCAT(wt.min_quantity, '-', wt.max_quantity, ':', wt.wholesale_discount)
            ORDER BY wt.min_quantity ASC
            SEPARATOR '|'
        ) FROM wholesale_tiers wt WHERE wt.shoe_id = i.shoe_id) AS wholesale_tiers,
        -- SELLER INFORMATION
        s.seller_username,
        s.seller_firstname,
        s.seller_lastname,
        s.seller_middleinitial,
        s.seller_profileimage,
        s.seller_contactnumber,
        s.seller_address,
        s.account_status as seller_status,
        -- Count both Delivered AND Completed as sold
        COALESCE(SUM(
            CASE 
                WHEN c.status = 'Completed-Order'
                THEN ci.quantity 
                ELSE 0 
            END
        ), 0) AS total_sales_quantity,

         COALESCE(AVG(f.rating), 0) AS average_rating,
        COUNT(DISTINCT f.feedback_id) AS total_reviews
        
    FROM 
        items i
    LEFT JOIN 
        seller s ON i.seller_id = s.seller_id
    LEFT JOIN 
        checkout_items ci ON i.shoe_id = ci.product_id
    LEFT JOIN 
        checkout c ON ci.checkout_id = c.checkout_id AND c.status = 'Completed-Order'
    LEFT JOIN 
        feedbacks f ON i.shoe_id = f.shoe_id
    WHERE 
        i.shoe_stock > 0
    AND 
        i.shoe_status = 'Active'
";

$params = [];
$paramTypes = '';

if ($activeCategory !== 'All') {
    $validCategories = ['Women', 'Men', 'Kids', 'Unisex'];
    if (in_array($activeCategory, $validCategories, true)) {
        $sql .= " AND i.shoe_category = ?";
        $params[] = $activeCategory;
        $paramTypes .= 's';
    }
}

if ($searchQuery !== '') {
    $sql .= " AND (i.shoe_name LIKE ? OR i.shoe_description LIKE ?)";
    $searchParam = "%{$searchQuery}%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $paramTypes .= 'ss';
}

$sql .= " GROUP BY i.shoe_id, s.seller_id ORDER BY i.created_at DESC LIMIT 100";

try {
    $stmt = $conn->prepare($sql);
    
    if (!empty($params)) {
        $stmt->bind_param($paramTypes, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
} catch (Exception $e) {
    error_log("Products query error: " . $e->getMessage());
    $result = null;
}

// Helper functions
function getFirstImage($imageJson) {
    if (empty($imageJson)) {
        return './images/placeholder.jpg';
    }
    
    $images = json_decode($imageJson, true);
    if (is_array($images) && !empty($images)) {
        $firstImage = $images[0];
        
        if (strpos($firstImage, 'uploads/') === 0) {
            return '../../SellerCodes/' . $firstImage;
        } elseif (strpos($firstImage, './uploads/') === 0) {
            return '../../SellerCodes/' . substr($firstImage, 2);
        } else {
            return '../../SellerCodes/uploads/items/' . basename($firstImage);
        }
    }
    
    return './images/placeholder.jpg';
}

function getAllImages($imageJson) {
    if (empty($imageJson)) {
        return ['./images/placeholder.jpg'];
    }
    
    $images = json_decode($imageJson, true);
    if (is_array($images) && !empty($images)) {
        $processedImages = [];
        
        foreach ($images as $image) {
            if (strpos($image, 'uploads/') === 0) {
                $processedImages[] = '../../SellerCodes/' . $image;
            } elseif (strpos($image, './uploads/') === 0) {
                $processedImages[] = '../../SellerCodes/' . substr($image, 2);
            } else {
                $processedImages[] = '../../SellerCodes/uploads/items/' . basename($image);
            }
        }
        
        return !empty($processedImages) ? $processedImages : ['./images/placeholder.jpg'];
    }
    
    return ['./images/placeholder.jpg'];
}

function prepareProductData($row) {
    return [
        'shoe_id' => $row['shoe_id'] ?? 0,
        'shoe_name' => $row['shoe_name'] ?? 'Unknown Product',
        'shoe_description' => $row['shoe_description'] ?? 'No description available',
        'shoe_material' => $row['shoe_material'] ??  'Not specified',
        'shoe_category' => $row['shoe_category'] ?? 'General',
        'shoe_type' => $row['shoe_type'] ?? 'Shoes',
        'shoe_price' => floatval($row['shoe_price'] ?? 0),
        'shoe_stock' => intval($row['shoe_stock'] ?? 0),
        'shoe_color' => $row['shoe_color'] ?? '[]',
        'shoe_size' => $row['shoe_size'] ?? '[]',
        'shoe_sale' => floatval($row['shoe_sale'] ?? 0),
        'shoe_image' => $row['shoe_image'] ?? '[]',
        'shoe_status' => $row['shoe_status'] ??  'Active',
        'created_at' => $row['created_at'] ?? date('Y-m-d H:i:s'),
        'seller_id' => intval($row['seller_id'] ?? 0),
        'wholesale_tiers' => $row['wholesale_tiers'] ?? '',
        
        'seller_username' => $row['seller_username'] ?? 'Unknown Seller',
        'seller_firstname' => $row['seller_firstname'] ?? '',
        'seller_lastname' => $row['seller_lastname'] ??  '',
        'seller_middleinitial' => $row['seller_middleinitial'] ?? '',
        'seller_profileimage' => $row['seller_profileimage'] ?? '',
        'seller_contactnumber' => $row['seller_contactnumber'] ?? '',
        'seller_address' => $row['seller_address'] ?? '',
        'seller_status' => $row['seller_status'] ?? 'Active',
        
        'average_rating' => floatval($row['average_rating'] ?? 0),
        'total_sales_quantity' => intval($row['total_sales_quantity'] ??  0),

        'total_reviews' => intval($row['total_reviews'] ?? 0),

        'review_count' => intval($row['review_count'] ?? 0),
        
        // day since created for NEW badge logic
        'days_since_created' => intval($row['days_since_created'] ?? 999)
    ];
}
function calculateFinalPrice($originalPrice, $salePercentage) {
    $price = floatval($originalPrice);
    $sale = floatval($salePercentage);
    
    if ($sale > 0 && $sale <= 100) {
        $discountAmount = $price * ($sale / 100);
        return round($price - $discountAmount, 2);
    }
    
    return $price;
}

function getSellerDisplayName($productData) {
    if (!empty($productData['seller_username']) && $productData['seller_username'] !== 'Unknown Seller') {
        return $productData['seller_username'];
    }
    
    $firstName = trim($productData['seller_firstname'] ?? '');
    $lastName = trim($productData['seller_lastname'] ?? '');
    $fullName = trim($firstName . ' ' . $lastName);
    
    return !empty($fullName) ? $fullName : 'Unknown Seller';
}

function getSellerFullName($productData) {
    $firstName = trim($productData['seller_firstname'] ?? '');
    $lastName = trim($productData['seller_lastname'] ?? '');
    $middleInitial = trim($productData['seller_middleinitial'] ?? '');
    
    $fullName = $firstName;
    if (!empty($middleInitial)) {
        $fullName .= ' ' . $middleInitial . '.';
    }
    if (!empty($lastName)) {
        $fullName .= ' ' . $lastName;
    }
    
    return trim($fullName);
}

// Check if product is new (within last 7 days)
function isNewProduct($createdAt, $days = 7) {
    if (empty($createdAt)) {
        return false;
    }
    
    $createdTimestamp = strtotime($createdAt);
    $cutoffTimestamp = strtotime("-{$days} days");
    
    return $createdTimestamp > $cutoffTimestamp;
}

?>