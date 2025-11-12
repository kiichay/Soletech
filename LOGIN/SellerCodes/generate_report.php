<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    exit('Not logged in');
}

$seller_id = (int)($_SESSION['user_id'] ?? 0);

// ===== DATABASE CONNECTION =====
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '1234';
$db_name = 'capstone';

$mysqli = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($mysqli->connect_error) {
    die("DB Connection failed: " . $mysqli->connect_error);
}

function normalizeDate($d)
{
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt ? $dt->format('Y-m-d') : null;
}

// ===== DATE RANGE HANDLING =====
$start_date = normalizeDate($_POST['start_date'] ?? '');
$end_date = normalizeDate($_POST['end_date'] ?? '');
$format = strtolower($_POST['format'] ?? 'csv');

if (!$start_date || !$end_date) {
    $today = new DateTime();
    $first = new DateTime($today->format('Y-m-01'));
    $start_date = $first->format('Y-m-d');
    $end_date = $today->format('Y-m-d');
}

$start_dt = $start_date . " 00:00:00";
$end_dt = $end_date . " 23:59:59";

// ===== GET SELLER NAME =====
$stmt = $mysqli->prepare("SELECT CONCAT(seller_firstname, ' ', seller_lastname) AS fullname FROM seller WHERE seller_id = ?");
$stmt->bind_param('i', $seller_id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
$seller_name = $res['fullname'] ?? 'Unknown Seller';
$stmt->close();

// ===== STATISTICS =====
$stats_sql = "
SELECT 
    COUNT(DISTINCT c.checkout_id) AS total_orders,
    IFNULL(SUM(ci.item_subtotal + ci.customization_fee),0) AS total_income,
    IFNULL(SUM(ci.quantity),0) AS total_quantity,
    IFNULL(COUNT(DISTINCT ci.product_id),0) AS total_products
FROM checkout c
JOIN checkout_items ci ON ci.checkout_id = c.checkout_id
JOIN items i ON i.shoe_id = ci.product_id
WHERE i.seller_id = ?
  AND LOWER(c.status) = 'completed-order'
  AND c.created_at BETWEEN ? AND ?
";
$stmt = $mysqli->prepare($stats_sql);
$stmt->bind_param('iss', $seller_id, $start_dt, $end_dt);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc() ?: ['total_orders' => 0, 'total_income' => 0, 'total_quantity' => 0, 'total_products' => 0];
$stmt->close();

$avg_order_value = ((int)$stats['total_orders'] > 0)
    ? ((float)$stats['total_income'] / (int)$stats['total_orders'])
    : 0;

// ===== TOP PRODUCT =====
$top_sql = "
SELECT ci.product_id, ci.product_name, SUM(ci.quantity) AS qty_sold, 
       SUM(ci.item_subtotal + ci.customization_fee) AS revenue
FROM checkout c
JOIN checkout_items ci ON ci.checkout_id = c.checkout_id
JOIN items i ON i.shoe_id = ci.product_id
WHERE i.seller_id = ? 
  AND LOWER(c.status) = 'completed-order'
  AND c.created_at BETWEEN ? AND ?
GROUP BY ci.product_id, ci.product_name
ORDER BY qty_sold DESC
LIMIT 1
";
$stmt = $mysqli->prepare($top_sql);
$stmt->bind_param('iss', $seller_id, $start_dt, $end_dt);
$stmt->execute();
$top_product = $stmt->get_result()->fetch_assoc() ?: null;
$stmt->close();

// ===== ITEM SUMMARY =====
$item_sum_sql = "
SELECT ci.product_name, COUNT(DISTINCT c.checkout_id) AS orders_count, 
       SUM(ci.quantity) AS total_quantity_sold,
       IFNULL(AVG(ci.product_price), AVG((ci.item_subtotal + ci.customization_fee) / NULLIF(ci.quantity,0))) AS avg_price,
       SUM(ci.item_subtotal + ci.customization_fee) AS total_revenue
FROM checkout c
JOIN checkout_items ci ON ci.checkout_id = c.checkout_id
JOIN items i ON i.shoe_id = ci.product_id
WHERE i.seller_id = ?
  AND LOWER(c.status) = 'completed-order'
  AND c.created_at BETWEEN ? AND ?
GROUP BY ci.product_id, ci.product_name
ORDER BY total_revenue DESC
";
$stmt = $mysqli->prepare($item_sum_sql);
$stmt->bind_param('iss', $seller_id, $start_dt, $end_dt);
$stmt->execute();
$item_res = $stmt->get_result();
$items = [];
while ($row = $item_res->fetch_assoc()) $items[] = $row;
$stmt->close();

// ===== RECENT SALES ===== (NOW INCLUDES CUSTOMIZATION FEE)
$recent_sql = "
SELECT c.checkout_id, ci.product_name, ci.quantity, 
       ci.customization_fee, (ci.item_subtotal + ci.customization_fee) AS item_subtotal, 
       c.created_at AS order_date
FROM checkout c
JOIN checkout_items ci ON ci.checkout_id = c.checkout_id
JOIN items i ON i.shoe_id = ci.product_id
WHERE i.seller_id = ?
  AND LOWER(c.status) = 'completed-order'
  AND c.created_at BETWEEN ? AND ?
ORDER BY c.created_at DESC
LIMIT 50
";
$stmt = $mysqli->prepare($recent_sql);
$stmt->bind_param('iss', $seller_id, $start_dt, $end_dt);
$stmt->execute();
$recent_res = $stmt->get_result();
$recent = [];
while ($r = $recent_res->fetch_assoc()) $recent[] = $r;
$stmt->close();

$filename_base = "seller-report-{$start_date}-to-{$end_date}";

// ===== CSV EXPORT =====
if ($format === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename_base . '.csv"');

    $out = fopen('php://output', 'w');

    // Report title & header info
    fputcsv($out, ['Sales Report'], ',', '"', '');
    fputcsv($out, ['Seller', $seller_name], ',', '"', '');
    fputcsv($out, ['Date Range', "{$start_date} to {$end_date}"], ',', '"', '');
    fputcsv($out, [], ',', '"', '');

    // Summary
    fputcsv($out, ['SUMMARY'], ',', '"', '');
    fputcsv($out, ['Metric', 'Value'], ',', '"', '');
    fputcsv($out, ['Total Orders', $stats['total_orders']], ',', '"', '');
    fputcsv($out, ['Total Income', "Php " . number_format($stats['total_income'], 2)], ',', '"', '');
    fputcsv($out, ['Total Quantity Sold', $stats['total_quantity']], ',', '"', '');
    fputcsv($out, ['Average Order Value', "Php " . number_format($avg_order_value, 2)], ',', '"', '');
    fputcsv($out, [], ',', '"', '');

    // Top product
    if ($top_product) {
        fputcsv($out, ['Top Product'], ',', '"', '');
        fputcsv($out, ['Product Name', 'Quantity Sold', 'Revenue'], ',', '"', '');
        fputcsv($out, [
            $top_product['product_name'],
            $top_product['qty_sold'],
            "Php " . number_format($top_product['revenue'], 2)
        ], ',', '"', '');
        fputcsv($out, [], ',', '"', '');
    }

    // Item summary
    if (!empty($items)) {
        fputcsv($out, ['Item Summary'], ',', '"', '');
        fputcsv($out, ['Product Name', 'Orders', 'Quantity', 'Customization Fee', 'Revenue'], ',', '"', '');
        foreach ($items as $it) {
            $custom_fee = isset($it['customization_fee']) ? "Php " . number_format($it['customization_fee'], 2) : 'Php 0.00';
            fputcsv($out, [
                $it['product_name'],
                $it['orders_count'],
                $it['total_quantity_sold'],
                $custom_fee,
                "Php " . number_format($it['total_revenue'], 2)
            ], ',', '"', '');
        }
        fputcsv($out, [], ',', '"', '');
    }

    // Recent sales
    if (!empty($recent)) {
        fputcsv($out, ['Recent Sales'], ',', '"', '');
        fputcsv($out, ['Order ID', 'Product Name', 'Quantity', 'Customization Fee', 'Subtotal', 'Order Date'], ',', '"', '');
        foreach ($recent as $r) {
            $custom_fee = isset($r['customization_fee']) ? "Php " . number_format($r['customization_fee'], 2) : 'Php 0.00';
            fputcsv($out, [
                $r['checkout_id'],
                $r['product_name'],
                $r['quantity'],
                $custom_fee,
                "Php " . number_format($r['item_subtotal'], 2),
                date('M. j, Y', strtotime($r['order_date']))
            ], ',', '"', '');
        }
    }

    fclose($out);
    exit;
}


// ===== PDF EXPORT =====
if ($format === 'pdf') {
    $fpdf_path = __DIR__ . '/fpdf/fpdf.php';
    if (!file_exists($fpdf_path)) $fpdf_path = __DIR__ . '/../fpdf/fpdf.php';
    if (!file_exists($fpdf_path)) {
        header('Content-Type: text/plain');
        echo "FPDF library not found.";
        exit;
    }

    if (!defined('FPDF_FONTPATH')) {
        define('FPDF_FONTPATH', __DIR__ . '/../fpdf/font/');
    }

    require_once $fpdf_path;
    $pdf = new FPDF();
    $pdf->AddPage();

    $pdf->AddFont('DejaVuSans', '', 'DejaVuSans.php');
    $pdf->AddFont('DejaVuSans', 'B', 'DejaVuSans-Bold.php');
    $pdf->SetFont('DejaVuSans', '', 14);

    $pdf->Cell(0, 10, "Sales Report", 0, 1, 'C');
    $pdf->Ln(5);
    $pdf->SetFont('DejaVuSans', '', 10);
    $pdf->Cell(0, 6, "Seller: {$seller_name}", 0, 1);
    $pdf->Cell(0, 6, "Date Range: {$start_date} to {$end_date}", 0, 1);
    $pdf->Ln(6);

    // ===== SUMMARY =====
    $pdf->SetFont('DejaVuSans', 'B', 12);
    $pdf->Cell(0, 8, "SUMMARY", 0, 1);
    $pdf->SetFont('DejaVuSans', '', 10);
    $pdf->Cell(70, 8, "Total Orders", 1);
    $pdf->Cell(0, 8, number_format($stats['total_orders']), 1, 1);
    $pdf->Cell(70, 8, "Total Income", 1);
    $pdf->Cell(0, 8, "Php " . number_format($stats['total_income'], 2), 1, 1);
    $pdf->Cell(70, 8, "Total Quantity Sold", 1);
    $pdf->Cell(0, 8, number_format($stats['total_quantity']), 1, 1);
    $pdf->Cell(70, 8, "Average Order Value", 1);
    $pdf->Cell(0, 8, "Php " . number_format($avg_order_value, 2), 1, 1);
    $pdf->Ln(8);

    // ===== TOP PRODUCT =====
    if ($top_product) {
        $pdf->SetFont('DejaVuSans', 'B', 11);
        $pdf->Cell(0, 8, "Top Product", 0, 1);
        $pdf->SetFont('DejaVuSans', '', 10);
        $pdf->Cell(90, 8, $top_product['product_name'], 1);
        $pdf->Cell(40, 8, "Qty: " . number_format($top_product['qty_sold']), 1);
        $pdf->Cell(0, 8, "Php " . number_format($top_product['revenue'], 2), 1, 1);
        $pdf->Ln(8);
    }

    // ===== ITEM SUMMARY =====
    if (!empty($items)) {
        $pdf->SetFont('DejaVuSans', 'B', 11);
        $pdf->Cell(0, 8, "Item Summary", 0, 1);
        $pdf->SetFont('DejaVuSans', 'B', 10);
        $pdf->SetFillColor(230, 230, 230);
        $pdf->Cell(70, 8, "Product Name", 1, 0, 'C', true);
        $pdf->Cell(30, 8, "Orders", 1, 0, 'C', true);
        $pdf->Cell(30, 8, "Quantity", 1, 0, 'C', true);
        $pdf->Cell(0, 8, "Revenue", 1, 1, 'C', true);

        $pdf->SetFont('DejaVuSans', '', 10);
        foreach ($items as $it) {
            $pdf->Cell(70, 8, $it['product_name'], 1);
            $pdf->Cell(30, 8, $it['orders_count'], 1, 0, 'C');
            $pdf->Cell(30, 8, $it['total_quantity_sold'], 1, 0, 'C');
            $pdf->Cell(0, 8, "Php " . number_format($it['total_revenue'], 2), 1, 1, 'R');
        }
        $pdf->Ln(8);
    }

    // ===== RECENT SALES ===== (WITH CUSTOMIZATION FEE)
    if (!empty($recent)) {
        $pdf->SetFont('DejaVuSans', 'B', 11);
        $pdf->Cell(0, 8, "Recent Sales", 0, 1);
        $pdf->SetFont('DejaVuSans', 'B', 10);
        $pdf->SetFillColor(230, 230, 230);
        $pdf->Cell(20, 8, "Order ID", 1, 0, 'C', true);
        $pdf->Cell(55, 8, "Product Name", 1, 0, 'C', true);
        $pdf->Cell(15, 8, "Qty", 1, 0, 'C', true);
        $pdf->Cell(25, 8, "Cust. Fee", 1, 0, 'C', true);
        $pdf->Cell(25, 8, "Subtotal", 1, 0, 'C', true);
        $pdf->Cell(0, 8, "Order Date", 1, 1, 'C', true);

        $pdf->SetFont('DejaVuSans', '', 10);
        foreach ($recent as $r) {
            $pdf->Cell(20, 8, $r['checkout_id'], 1, 0, 'C');
            $pdf->Cell(55, 8, $r['product_name'], 1);
            $pdf->Cell(15, 8, $r['quantity'], 1, 0, 'C');
            $pdf->Cell(25, 8, "Php " . number_format($r['customization_fee'], 2), 1, 0, 'R');
            $pdf->Cell(25, 8, "PHP " . number_format($r['item_subtotal'], 2), 1, 0, 'R');
            $pdf->Cell(0, 8, $r['order_date'], 1, 1, 'C');
        }
    }

    ob_clean();
    $pdf->Output('D', $filename_base . '.pdf');
    exit;
}
