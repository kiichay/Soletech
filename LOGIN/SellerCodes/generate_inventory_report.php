<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php");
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
    die("Connection failed: " . $e->getMessage());
}

// Get report type from URL
$reportType = $_GET['type'] ?? 'inventory';

// Fetch seller info
$sellerStmt = $pdo->prepare("SELECT seller_username FROM seller WHERE seller_id = ?");
$sellerStmt->execute([$seller_Id]);
$seller = $sellerStmt->fetch(PDO::FETCH_ASSOC);
$sellerName = $seller['seller_username'] ?? 'Seller';

// Set headers for CSV download (Excel compatible)
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="Report_' . date('Y-m-d_His') . '.csv"');
header('Cache-Control: max-age=0');

// Create output stream
$output = fopen('php://output', 'w');

// Add BOM for proper Excel UTF-8 handling
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

if ($reportType === 'inventory') {
    // INVENTORY SUMMARY REPORT
    
    // Fetch inventory data
    $stmt = $pdo->prepare("
        SELECT 
            i.shoe_id,
            i.shoe_name,
            i.shoe_category,
            i.shoe_price,
            i.shoe_stock,
            i.shoe_status,
            i.created_at,
            COALESCE(sold.total_sold, 0) as shoe_sold
        FROM items i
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
        ORDER BY i.shoe_name
    ");
    $stmt->execute([$seller_Id, $seller_Id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate totals
    $totalItems = count($items);
    $activeItems = count(array_filter($items, fn($i) => strtolower($i['shoe_status']) === 'active'));
    $inStock = count(array_filter($items, fn($i) => $i['shoe_stock'] > 0 && strtolower($i['shoe_status']) === 'active'));
    $outOfStock = count(array_filter($items, fn($i) => $i['shoe_stock'] == 0 && strtolower($i['shoe_status']) === 'active'));
    $totalValue = array_sum(array_map(fn($i) => $i['shoe_price'] * $i['shoe_stock'], $items));
    $totalSold = array_sum(array_column($items, 'shoe_sold'));
    
    // HEADER SECTION
    fputcsv($output, ['INVENTORY REPORT']);
    fputcsv($output, ['Seller:', $sellerName]);
    fputcsv($output, ['Generated:', date('F j, Y g:i A')]);
    fputcsv($output, []); // Empty row
    
    // SUMMARY SECTION
    fputcsv($output, ['INVENTORY SUMMARY']);
    fputcsv($output, ['Total Items:', $totalItems]);
    fputcsv($output, ['Active Items:', $activeItems]);
    fputcsv($output, ['In Stock:', $inStock]);
    fputcsv($output, ['Out of Stock:', $outOfStock]);
    fputcsv($output, ['Total Inventory Value:', '₱' . number_format($totalValue, 2)]);
    fputcsv($output, ['Total Units Sold:', $totalSold]);
    fputcsv($output, []); // Empty row
    
    // ITEMS TABLE
    fputcsv($output, ['ITEMS DETAILS']);
    fputcsv($output, ['Item ID', 'Item Name', 'Category', 'Price', 'Current Stock', 'Units Sold', 'Total Value', 'Status', 'Created Date']);
    
    foreach ($items as $item) {
        fputcsv($output, [
            '#' . str_pad($item['shoe_id'], 4, '0', STR_PAD_LEFT),
            $item['shoe_name'],
            ucfirst($item['shoe_category']),
            '₱' . number_format($item['shoe_price'], 2),
            $item['shoe_stock'],
            $item['shoe_sold'],
            '₱' . number_format($item['shoe_price'] * $item['shoe_stock'], 2),
            ucfirst($item['shoe_status']),
            date('M j, Y', strtotime($item['created_at']))
        ]);
    }
    
} elseif ($reportType === 'stock_movement') {
    // STOCK MOVEMENT REPORT - ALL TIME
    
    // Get date range for the report
    $rangeStmt = $pdo->prepare("
        SELECT 
            MIN(created_at) as first_movement,
            MAX(created_at) as last_movement
        FROM stock_in_out
        WHERE seller_id = ?
    ");
    $rangeStmt->execute([$seller_Id]);
    $dateRange = $rangeStmt->fetch(PDO::FETCH_ASSOC);
    
    // Stock In - ALL TIME (Grouped by item and date)
    $stmtIn = $pdo->prepare("
        SELECT 
            i.shoe_name, 
            i.shoe_category, 
            SUM(sm.restock_quantity) as total_quantity,
            DATE(sm.created_at) as movement_date
        FROM stock_in_out sm
        JOIN items i ON sm.shoe_id = i.shoe_id
        WHERE sm.seller_id = ? 
          AND sm.movement_type = 'IN'
        GROUP BY i.shoe_id, i.shoe_name, i.shoe_category, DATE(sm.created_at)
        ORDER BY DATE(sm.created_at) DESC, i.shoe_name ASC
    ");
    $stmtIn->execute([$seller_Id]);
    $stockIn = $stmtIn->fetchAll(PDO::FETCH_ASSOC);
    
    // Stock Out - ALL TIME (Grouped by item and date)
    $stmtOut = $pdo->prepare("
        SELECT 
            i.shoe_name, 
            i.shoe_category, 
            SUM(sm.restock_quantity) as total_quantity,
            DATE(sm.created_at) as movement_date
        FROM stock_in_out sm
        JOIN items i ON sm.shoe_id = i.shoe_id
        WHERE sm.seller_id = ? 
          AND sm.movement_type = 'OUT'
        GROUP BY i.shoe_id, i.shoe_name, i.shoe_category, DATE(sm.created_at)
        ORDER BY DATE(sm.created_at) DESC, i.shoe_name ASC
    ");
    $stmtOut->execute([$seller_Id]);
    $stockOut = $stmtOut->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate totals
    $totalStockIn = array_sum(array_column($stockIn, 'total_quantity'));
    $totalStockOut = array_sum(array_column($stockOut, 'total_quantity'));
    
    // HEADER
    fputcsv($output, ['COMPLETE STOCK MOVEMENT REPORT']);
    fputcsv($output, ['Seller:', $sellerName]);
    
    if ($dateRange['first_movement'] && $dateRange['last_movement']) {
        fputcsv($output, ['Period:', date('M j, Y', strtotime($dateRange['first_movement'])) . ' - ' . date('M j, Y', strtotime($dateRange['last_movement']))]);
    } else {
        fputcsv($output, ['Period:', 'All Time']);
    }
    
    fputcsv($output, ['Generated:', date('F j, Y g:i A')]);
    fputcsv($output, []); // Empty row
    
    // SUMMARY SECTION
    fputcsv($output, ['MOVEMENT SUMMARY']);
    fputcsv($output, ['Total Stock In:', $totalStockIn . ' units']);
    fputcsv($output, ['Total Stock Out:', $totalStockOut . ' units']);
    fputcsv($output, ['Stock In Transactions:', count($stockIn)]);
    fputcsv($output, ['Stock Out Transactions:', count($stockOut)]);
    fputcsv($output, []); // Empty row
    
    // STOCK IN
    fputcsv($output, ['STOCK IN (Restocking) - ALL TIME']);
    fputcsv($output, ['Item Name', 'Category', 'Quantity', 'Date']);
    
    if (!empty($stockIn)) {
        foreach ($stockIn as $log) {
            fputcsv($output, [
                $log['shoe_name'],
                ucfirst($log['shoe_category']),
                $log['total_quantity'],
                date('M j, Y', strtotime($log['movement_date']))
            ]);
        }
        
        // Add subtotal
        fputcsv($output, []);
        fputcsv($output, ['TOTAL STOCK IN:', '', $totalStockIn . ' units', '']);
    } else {
        fputcsv($output, ['No stock-in records found']);
    }
    
    fputcsv($output, []); // Empty row
    fputcsv($output, []); // Extra spacing
    
    // STOCK OUT
    fputcsv($output, ['STOCK OUT (Sales) - ALL TIME']);
    fputcsv($output, ['Item Name', 'Category', 'Quantity', 'Date']);
    
    if (!empty($stockOut)) {
        foreach ($stockOut as $log) {
            fputcsv($output, [
                $log['shoe_name'],
                ucfirst($log['shoe_category']),
                $log['total_quantity'],
                date('M j, Y', strtotime($log['movement_date']))
            ]);
        }
        
        // Add subtotal
        fputcsv($output, []);
        fputcsv($output, ['TOTAL STOCK OUT:', '', $totalStockOut . ' units', '']);
    } else {
        fputcsv($output, ['No stock-out records found']);
    }
}

fclose($output);
exit;
?>