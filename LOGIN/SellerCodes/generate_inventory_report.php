<?php 
//connected to inventory.php report
session_start();
include '../../API/log_activity.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: /LOGIN/login.php");
    exit;
}

logActivity(
    $_SESSION['user_id'],
    'seller',
    $_SESSION['username'] ?? 'Unknown',
    'Download Report',
    'Inventory report downloaded',
    'Generate Report',
    'success'
);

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

// Set headers for CSV download (Excel)
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="Inventory_Report_' . date('Y-m-d_His') . '.csv"');
header('Cache-Control: max-age=0');

$output = fopen('php://output', 'w');

// Add BOM for proper Excel UTF-8 handling
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

function writeCsv($output, $row)
{
    fputcsv($output, $row, ',', '"', '\\');
}

if ($reportType === 'inventory') {
    // INVENTORY SUMMARY REPORT -----------------------------------------
    $stmt = $pdo->prepare("
        SELECT 
            i.shoe_id,
            i.shoe_name,
            i.shoe_category,
            i.shoe_price,
            i.shoe_stock,
            i.shoe_status,
            i.shoe_sale,
            i.created_at,
            COALESCE(sold.total_sold, 0) as shoe_sold,
            COALESCE(sales.total_sales, 0) as actual_total_sales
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
        LEFT JOIN (
            SELECT 
                ci.product_id,
                SUM(ci.item_subtotal) as total_sales
            FROM checkout_items ci
            INNER JOIN checkout c ON ci.checkout_id = c.checkout_id
            WHERE c.status IN ('Completed-order')
            AND EXISTS (
                SELECT 1 FROM items 
                WHERE shoe_id = ci.product_id 
                AND seller_id = ?
            )
            GROUP BY ci.product_id
        ) sales ON i.shoe_id = sales.product_id
        LEFT JOIN (
            SELECT 
                shoe_id,
                SUM(restock_quantity) as total_in
            FROM stock_in_out
            WHERE movement_type = 'IN'
            AND seller_id = ?
            GROUP BY shoe_id
        ) stock_in ON i.shoe_id = stock_in.shoe_id
        WHERE i.seller_id = ?
        ORDER BY i.shoe_name
    ");
    $stmt->execute([$seller_Id, $seller_Id, $seller_Id, $seller_Id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Totals
    $totalItems = count($items);
    $activeItems = array_filter($items, fn($i) => strtolower($i['shoe_status']) === 'active');
    $activeCount = count($activeItems);
    $inStock = count(array_filter($items, fn($i) => $i['shoe_stock'] > 0));
    $outOfStock = count(array_filter($items, fn($i) => $i['shoe_stock'] == 0));
    
    // Total Inventory Sales
    $totalInventorySales = array_sum(array_column($items, 'actual_total_sales'));  
        foreach ($items as $item) {
            $customFeeStmt = $pdo->prepare("
            SELECT SUM(ci.customization_fee) as total_custom_fee
            FROM checkout_items ci
            INNER JOIN checkout c ON ci.checkout_id = c.checkout_id
            WHERE ci.product_id = ?
            AND c.status IN ('Completed-order')
     ");
        $customFeeStmt->execute([$item['shoe_id']]);
        $customFeeResult = $customFeeStmt->fetch(PDO::FETCH_ASSOC);
        if ($customFeeResult && $customFeeResult['total_custom_fee'] > 0) {
        $totalInventorySales += $customFeeResult['total_custom_fee'];
        }
    }
    $totalUnitsSold = array_sum(array_column($items, 'shoe_sold'));

    // HEADER
    writeCsv($output, ['INVENTORY REPORT']);
    writeCsv($output, ['Seller:', $sellerName. "'s shop"]);
    date_default_timezone_set('Asia/Manila');
    writeCsv($output, ['Generated:', date('n/j/Y h:i A')]);
    writeCsv($output, []);

    // SUMMARY
    writeCsv($output, ['INVENTORY SUMMARY']);
    writeCsv($output, ['Total Items:', $totalItems]);
    writeCsv($output, ['Active Items:', $activeCount]);
    writeCsv($output, ['In Stock:', $inStock]);
    writeCsv($output, ['Out of Stock:', $outOfStock]);
    writeCsv($output, ['Total Inventory Sales:', '₱' . number_format($totalInventorySales, 2)]);
    writeCsv($output, ['Total Units Sold:', $totalUnitsSold]);
    writeCsv($output, []);

    // ITEMS DETAILS
    writeCsv($output, ['ITEMS DETAILS']);
    writeCsv($output, ['Item ID', 'Item Name', 'Category', 'Unit Price', 'Stock Release', 'Total Value', 'Units Sold', 'Current Stock', 'Sale%', 'Wholesale%', 'CustomFee', 'Total Sales', 'Status', 'Created Date']);

    $totalCustomFee = 0;
    $totalValue = 0;
    $totalSale = 0;
    
    foreach ($items as $item) {
        // Get customization_fee
        $customFeeStmt = $pdo->prepare("
            SELECT SUM(ci.customization_fee) as total_custom_fee
            FROM checkout_items ci
            INNER JOIN checkout c ON ci.checkout_id = c.checkout_id
            WHERE ci.product_id = ?
            AND c.status IN ('Completed-order')
        ");
        $customFeeStmt->execute([$item['shoe_id']]);
        $customFeeResult = $customFeeStmt->fetch(PDO::FETCH_ASSOC);

        // Get wholesale tiers
        $wholesaleStmt = $pdo->prepare("
            SELECT min_quantity, max_quantity, wholesale_discount
            FROM wholesale_tiers
            WHERE shoe_id = ?
            ORDER BY min_quantity ASC
        ");
        $wholesaleStmt->execute([$item['shoe_id']]);
        $wholesaleTiers = $wholesaleStmt->fetchAll(PDO::FETCH_ASSOC);
        
        $salePercentage = '';
        $wholesaleInfo = '';
        $customFee = ''; $customFeeAmount = 0;
        
        // Sale percentage
        if ($item['shoe_sale'] > 0) {
            $salePercentage = round($item['shoe_sale']) . '%';
        }

        // Wholesale tiers - percent only
        if (!empty($wholesaleTiers)) {
            $wholesaleInfo = round($wholesaleTiers[0]['wholesale_discount']) . '%';
        }
        // with tiers ex: 2-5 1%
        // if (!empty($wholesaleTiers)) {
        //     $tierStrings = [];
        //     foreach ($wholesaleTiers as $tier) {
        //         $tierStrings[] = $tier['min_quantity'] . '-' . $tier['max_quantity'] . ': ' . round($tier['wholesale_discount']) . '%';
        //     }
        //     $wholesaleInfo = implode('; ', $tierStrings);
        // }

        // Custom fee from customization_fee
        if ($customFeeResult && $customFeeResult['total_custom_fee'] > 0) {
            $customFeeAmount = $customFeeResult['total_custom_fee'];
            $customFee = '₱' . number_format($customFeeAmount, 2);
            $totalCustomFee += $customFeeAmount;
        }
        
        // Overall Stocks - Stock Release
        $overallStock = $item['shoe_stock'] + $item['shoe_sold'];
        
        // Total Value
        $itemTotalValue = $item['shoe_price'] * $overallStock;
        $totalValue += $itemTotalValue;

        // Total Sales = actual_total_sales
        $itemTotalSale = $item['actual_total_sales'] + $customFeeAmount;
        $totalSale += $itemTotalSale;
        
        writeCsv($output, [
            '#' . str_pad($item['shoe_id'], 4, '0', STR_PAD_LEFT),
            $item['shoe_name'],
            ucfirst($item['shoe_category']),
            '₱' . number_format($item['shoe_price'], 2),
            $overallStock,
            '₱' . number_format($itemTotalValue, 2),
            $item['shoe_sold'],
            $item['shoe_stock'],
            $salePercentage,
            $wholesaleInfo,
            $customFee,
            '₱' . number_format($itemTotalSale, 2),
            ucfirst($item['shoe_status']),
            date('j-M-y', strtotime($item['created_at']))
        ]);
    }
    
    // Add totals row
    writeCsv($output, []);
    writeCsv($output, ['TOTALS:','', '', '', '', '₱' . number_format($totalValue, 2), '', '', '','', '₱' . number_format($totalCustomFee, 2), '₱' . number_format($totalSale, 2), '', '']);

    // ADD STOCK MOVEMENT SECTION
    writeCsv($output, []);
    writeCsv($output, []);
    writeCsv($output, []);
    writeCsv($output, ['----------------------------------------------------------------------------------------------------------------------------------']);
    writeCsv($output, ['STOCK MOVEMENT']);
    writeCsv($output, []);

    // Stock IN query - grouped by date
    $stmtIn = $pdo->prepare("
        SELECT 
            i.shoe_name, 
            i.shoe_category, 
            i.shoe_price,
            SUM(sm.restock_quantity) as total_quantity,
            DATE(sm.created_at) as movement_date
        FROM stock_in_out sm
        JOIN items i ON sm.shoe_id = i.shoe_id
        WHERE sm.seller_id = ? 
          AND sm.movement_type = 'IN'
        GROUP BY i.shoe_id, i.shoe_name, i.shoe_category, i.shoe_price, DATE(sm.created_at)
        ORDER BY DATE(sm.created_at) DESC, i.shoe_name ASC
    ");
    $stmtIn->execute([$seller_Id]);
    $stockIn = $stmtIn->fetchAll(PDO::FETCH_ASSOC);

    // Stock OUT query
    $stmtOut = $pdo->prepare("
        SELECT 
            i.shoe_name, i.shoe_category, i.shoe_price,
            sm.shoe_id,
            sm.sale_price,
            SUM(sm.restock_quantity) as total_quantity,
            DATE(sm.created_at) as movement_date
        FROM stock_in_out sm
        JOIN items i ON sm.shoe_id = i.shoe_id
        WHERE sm.seller_id = ? 
          AND sm.movement_type = 'OUT'
        GROUP BY i.shoe_id, i.shoe_name, i.shoe_category, i.shoe_price, sm.sale_price, DATE(sm.created_at)
        ORDER BY DATE(sm.created_at) DESC, i.shoe_name ASC
    ");
    $stmtOut->execute([$seller_Id]);
    $stockOut = $stmtOut->fetchAll(PDO::FETCH_ASSOC);

    $totalStockIn = array_sum(array_column($stockIn, 'total_quantity'));
    $totalStockOut = array_sum(array_column($stockOut, 'total_quantity'));
    
    // Total sales value
    $totalSalesValue = 0;
    foreach ($stockOut as &$item) {
        $customFeeStmt = $pdo->prepare("
            SELECT SUM(ci.customization_fee) as total_custom_fee
            FROM checkout_items ci
            INNER JOIN checkout c ON ci.checkout_id = c.checkout_id
            WHERE ci.product_id = ? 
            AND DATE(c.created_at) = ? 
            AND c.status = 'Completed-order'
        ");
        $customFeeStmt->execute([$item['shoe_id'], $item['movement_date']]);
        $customFeeResult = $customFeeStmt->fetch(PDO::FETCH_ASSOC);

        $customFeeAmount = $customFeeResult['total_custom_fee'] ??  0;
    
        // Use actual checkout total, or fallback to price × quantity
        $item['sales_value'] = ($item['sale_price'] * $item['total_quantity']) + $customFeeAmount;
        $item['custom_fee'] = $customFeeAmount;
        $totalSalesValue += $item['sales_value'];
    }

    $stockInTransactions = count($stockIn);
    $stockOutTransactions = count($stockOut);

    // STOCK MOVEMENT SUMMARY
    writeCsv($output, ['Total Stock In:', $totalStockIn . ' units']);
    writeCsv($output, ['Total Stock Out:', $totalStockOut . ' units']);
    writeCsv($output, ['Total Sales Value:', '₱' . number_format($totalSalesValue, 2)]);
    writeCsv($output, ['Stock In Transactions:', $stockInTransactions]);
    writeCsv($output, ['Stock Out Transactions:', $stockOutTransactions]);
    writeCsv($output, []);

    // STOCK IN
    writeCsv($output, ['STOCK IN (Restocking)']);
    writeCsv($output, ['Item Name', 'Category', 'Unit Price', 'Quantity', 'Date']);
    
    if (!empty($stockIn)) {
        foreach ($stockIn as $log) {
            writeCsv($output, [
                $log['shoe_name'],
                ucfirst($log['shoe_category']),
                '₱' . number_format($log['shoe_price'], 2),
                $log['total_quantity'],
                date('j-M-y', strtotime($log['movement_date']))
            ]);
        }
        writeCsv($output, []);
        writeCsv($output, ['TOTAL STOCK IN:', '', '', $totalStockIn . ' units', '']);
    } else {
        writeCsv($output, ['No stock-in records found']);
    }

    writeCsv($output, []);
    writeCsv($output, []);

    // STOCK OUT
    writeCsv($output, ['----------------------------------------------------------------------------------------------------------------------------------']);
    writeCsv($output, ['STOCK OUT (Sales)']);
    writeCsv($output, ['Item Name', 'Category', 'Unit Price', 'Quantity', 'Sales Value', 'Date']);
    
    if (!empty($stockOut)) {
        foreach ($stockOut as $log) {
            writeCsv($output, [
                $log['shoe_name'],
                ucfirst($log['shoe_category']),
                '₱' . number_format($log['shoe_price'], 2),
                $log['total_quantity'],
                '₱' . number_format($log['sales_value'], 2),
                date('j-M-y', strtotime($log['movement_date']))
            ]);
        }
        writeCsv($output, []);
        writeCsv($output, ['TOTAL STOCK OUT:', '', '', $totalStockOut . ' units', '₱' . number_format($totalSalesValue, 2), '']);
    } else {
        writeCsv($output, ['No stock-out records found']);
    }

} else {
    writeCsv($output, ['Invalid report type specified.']);
}

fclose($output);
exit;