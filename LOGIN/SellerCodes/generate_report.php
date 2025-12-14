<?php
session_start();
include '../../API/log_activity.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    exit('Not logged in');
}

logActivity(
    $_SESSION['user_id'],
    'seller',
    $_SESSION['username'] ?? 'Unknown',
    'Download Report',
    'Statistics report downloaded',
    'Generate Report',
    'success'
);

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


function formatShortDate($dateStr)
{
    $ts = strtotime($dateStr);
    if (!$ts) return $dateStr;
    return date('M.', $ts) . ' ' . date('j, Y', $ts);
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
       SUM(ci.item_subtotal + ci.customization_fee) AS total_revenue,
       SUM(CASE WHEN ci.customization_fee > 0 THEN 1 ELSE 0 END) AS customization_count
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

// BREAKDOWN OF SALES BY DAY
$daily_sql = "
SELECT DATE(c.created_at) AS sale_date,
       SUM(ci.quantity) AS total_qty,
       SUM(ci.item_subtotal + ci.customization_fee) AS total_sales
FROM checkout c
JOIN checkout_items ci ON ci.checkout_id = c.checkout_id
JOIN items i ON i.shoe_id = ci.product_id
WHERE i.seller_id = ?
  AND LOWER(c.status) = 'completed-order'
  AND c.created_at BETWEEN ? AND ?
GROUP BY DATE(c.created_at)
ORDER BY sale_date ASC
";

$stmt = $mysqli->prepare($daily_sql);
$stmt->bind_param('iss', $seller_id, $start_dt, $end_dt);
$stmt->execute();
$daily_res = $stmt->get_result();

$daily = [];
while ($d = $daily_res->fetch_assoc()) $daily[] = $d;
$stmt->close();


// BREAKDOWN OF SALES BY PRODUCT CATEGORY
$cat_sql = "
SELECT i.shoe_category,
       SUM(ci.quantity) AS qty_sold,
       SUM(ci.item_subtotal + ci.customization_fee) AS revenue
FROM checkout c
JOIN checkout_items ci ON ci.checkout_id = c.checkout_id
JOIN items i ON i.shoe_id = ci.product_id
WHERE i.seller_id = ?
  AND LOWER(c.status) = 'completed-order'
  AND c.created_at BETWEEN ? AND ?
GROUP BY i.shoe_category
ORDER BY revenue DESC
";

$stmt = $mysqli->prepare($cat_sql);
$stmt->bind_param('iss', $seller_id, $start_dt, $end_dt);
$stmt->execute();
$cat_res = $stmt->get_result();

$categories = [];
while ($c = $cat_res->fetch_assoc()) $categories[] = $c;
$stmt->close();

$custom_sql = "
SELECT 
    SUM(CASE WHEN ci.customization_fee > 0 THEN 1 ELSE 0 END) AS total_customizations,
    SUM(ci.customization_fee) AS total_customization_revenue
FROM checkout c
JOIN checkout_items ci ON ci.checkout_id = c.checkout_id
JOIN items i ON i.shoe_id = ci.product_id
WHERE i.seller_id = ?
  AND LOWER(c.status) = 'completed-order'
  AND c.created_at BETWEEN ? AND ?
";

$stmt = $mysqli->prepare($custom_sql);
$stmt->bind_param('iss', $seller_id, $start_dt, $end_dt);
$stmt->execute();
$custom_stats = $stmt->get_result()->fetch_assoc();
$stmt->close();


// ===== RECENT SALES ===== (NOW INCLUDES CUSTOMIZATION FEE)
$recent_sql = "
SELECT c.checkout_id, ci.product_name, ci.quantity, ci.product_price,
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

$total_qty = 0;
$total_custom_fee = 0;
$total_subtotal = 0;

foreach ($recent as $r) {
    $total_qty += (int)$r['quantity'];
    $total_custom_fee += (float)$r['customization_fee'];
    $total_subtotal += (float)$r['item_subtotal'];
}

$filename_base = "seller-report-{$start_date}-to-{$end_date}";
$start_alpha = formatShortDate($start_date);
$end_alpha = formatShortDate($end_date);

// ===== CSV EXPORT =====
if ($format === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename_base . '.csv"');

    $out = fopen('php://output', 'w');

    // Report title & header info
    fputcsv($out, ['Sales Report'], ',', '"', '');
    fputcsv($out, ['Prepared By', $seller_name], ',', '"', '');
    fputcsv($out, ['Date Range', "{$start_alpha} to {$end_alpha}"], ',', '"', '');
    fputcsv($out, [], ',', '"', '');

    // Summary
    fputcsv($out, ['SUMMARY'], ',', '"', '');
    fputcsv($out, ['Metric', 'Value'], ',', '"', '');
    fputcsv($out, ['Total Orders', $stats['total_orders']], ',', '"', '');
    fputcsv($out, ['Total Income', "Php " . number_format($stats['total_income'], 2)], ',', '"', '');
    fputcsv($out, ['Total Quantity Sold', $stats['total_quantity']], ',', '"', '');
    fputcsv($out, ['Average Order Value', "Php " . number_format($avg_order_value, 2)], ',', '"', '');
    fputcsv($out, ['Customization Orders', $custom_stats['total_customizations']], ',', '"', '');
    fputcsv($out, ['Customization Revenue', "Php " . number_format($custom_stats['total_customization_revenue'], 2)], ',', '"', '');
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
        fputcsv($out, ['Product Name', 'Orders', 'Quantity', 'No. of Customization', 'Revenue'], ',', '"', '');
        foreach ($items as $it) {
            fputcsv($out, [
                $it['product_name'],
                $it['orders_count'],
                $it['total_quantity_sold'],
                $it['customization_count'],
                "Php " . number_format($it['total_revenue'], 2)
            ], ',', '"', '');
        }
        fputcsv($out, [], ',', '"', '');
    }


    fputcsv($out, [], ',', '"', '');
    fputcsv($out, ['Daily Breakdown'], ',', '"', '');
    fputcsv($out, ['Date', 'Quantity Sold', 'Total Sales'], ',', '"', '');

    foreach ($daily as $d) {
        fputcsv($out, [
            formatShortDate($d['sale_date']),
            $d['total_qty'],
            "Php " . number_format($d['total_sales'], 2)
        ], ',', '"', '');
    }

    fputcsv($out, [], ',', '"', '');
    fputcsv($out, ['Category Breakdown'], ',', '"', '');
    fputcsv($out, ['Category', 'Quantity Sold', 'Revenue'], ',', '"', '');

    foreach ($categories as $c) {
        fputcsv($out, [
            $c['shoe_category'],
            $c['qty_sold'],
            "Php " . number_format($c['revenue'], 2),
        ], ',', '"', '');
    }
    fputcsv($out, [], ',', '"', '');


    // Recent sales
    if (!empty($recent)) {
        fputcsv($out, ['Recent Sales'], ',', '"', '');
        fputcsv($out, ['Order ID', 'Product Name', 'Quantity', 'Price', 'Customization Fee', 'Subtotal', 'Order Date'], ',', '"', '');
        foreach ($recent as $r) {
            $custom_fee = isset($r['customization_fee']) ? "Php " . number_format($r['customization_fee'], 2) : 'Php 0.00';
            fputcsv($out, [
                $r['checkout_id'],
                $r['product_name'],
                $r['quantity'],
                "Php " . number_format($r['product_price'], 2),
                $custom_fee,
                "Php " . number_format($r['item_subtotal'], 2),
                formatShortDate($r['order_date'])
            ], ',', '"', '');
        }
    }

    // ===== TOTALS ROW =====
    fputcsv($out, [], ',', '"', ''); // blank line
    fputcsv($out, ['GRAND TOTAL'], ',', '"', '');

    fputcsv($out, [
        '',                                   // Order ID
        '',                                   // Product Name
        $total_qty,                           // Quantity aligned
        '',                                   // Price
        "Php " . number_format($total_custom_fee, 2),  // Cust Fee aligned
        "Php " . number_format($total_subtotal, 2),    // Subtotal aligned
        ''                                    // Order Date
    ], ',', '"', '');


    fclose($out);
    exit;
}


// ===== PDF EXPORT WITH TEXT OVERFLOW FIX =====
if ($format === 'pdf') {

    // Start clean output buffer to avoid whitespace issues
    if (!ob_get_level()) ob_start();

    $fpdf_path = __DIR__ . '/fpdf/fpdf.php';
    if (!file_exists($fpdf_path)) $fpdf_path = __DIR__ . '/../fpdf/fpdf.php';
    if (!file_exists($fpdf_path)) {
        header('Content-Type: text/plain');
        echo "FPDF library not found.";
        exit;
    }

    require_once $fpdf_path;

    class PDF_Auto extends FPDF
    {
        // Draw filled circle (using Bezier curves)
        function DrawCircle($x, $y, $r, $style = 'F')
        {
            $k = $this->k;
            $hp = $this->h;

            $MyArc = 4 / 3 * (sqrt(2) - 1);

            if ($style == 'F') {
                $op = 'f';
            } elseif ($style == 'FD' || $style == 'DF') {
                $op = 'B';
            } else {
                $op = 'S';
            }

            $xc = $x;
            $yc = $y;
            $r = $r;

            $this->_out(sprintf('%.2F %.2F m', ($xc + $r) * $k, ($hp - $yc) * $k));

            $this->_out(sprintf(
                '%.2F %.2F %.2F %.2F %.2F %.2F c',
                ($xc + $r) * $k,
                ($hp - ($yc - $r * $MyArc)) * $k,
                ($xc + $r * $MyArc) * $k,
                ($hp - ($yc - $r)) * $k,
                $xc * $k,
                ($hp - ($yc - $r)) * $k
            ));

            $this->_out(sprintf(
                '%.2F %.2F %.2F %.2F %.2F %.2F c',
                ($xc - $r * $MyArc) * $k,
                ($hp - ($yc - $r)) * $k,
                ($xc - $r) * $k,
                ($hp - ($yc - $r * $MyArc)) * $k,
                ($xc - $r) * $k,
                ($hp - $yc) * $k
            ));

            $this->_out(sprintf(
                '%.2F %.2F %.2F %.2F %.2F %.2F c',
                ($xc - $r) * $k,
                ($hp - ($yc + $r * $MyArc)) * $k,
                ($xc - $r * $MyArc) * $k,
                ($hp - ($yc + $r)) * $k,
                $xc * $k,
                ($hp - ($yc + $r)) * $k
            ));

            $this->_out(sprintf(
                '%.2F %.2F %.2F %.2F %.2F %.2F c %s',
                ($xc + $r * $MyArc) * $k,
                ($hp - ($yc + $r)) * $k,
                ($xc + $r) * $k,
                ($hp - ($yc + $r * $MyArc)) * $k,
                ($xc + $r) * $k,
                ($hp - $yc) * $k,
                $op
            ));
        }

        function Header()
        {
            $logo = __DIR__ . '/images/logo.png';

            // === CIRCLE BACKGROUND SETTINGS ===
            $circleX = 25;
            $circleY = 20;
            $radius  = 13;

            // #5A3D2B → RGB(90, 61, 43)
            $this->SetFillColor(90, 61, 43);
            $this->DrawCircle($circleX, $circleY, $radius, 'F');

            // === LOGO SIZE ===
            $logoWidth  = 20;
            $logoHeight = 20;

            if (file_exists($logo)) {
                $this->Image(
                    $logo,
                    $circleX - ($logoWidth / 2),
                    $circleY - ($logoHeight / 2),
                    $logoWidth,
                    $logoHeight
                );
            }

            // MAIN TITLE
            $this->SetFont('DejaVuSans', 'B', 15);
            $this->Cell(0, 5, "SoleTech Carcar", 0, 1, 'C');

            // SMALL TEXT LIKE <span>
            $this->SetFont('DejaVuSans', '', 12);
            $this->Cell(0, 10, "carcar ato kini", 0, 1, 'C');

            $this->SetFont('DejaVuSans', '', 7);
            $this->Cell(0, 5, "Website: https://www.soletechcarcar.com", 0, 1, 'C');

            $this->Ln(7);

            // Divider line
            $this->Line(10, 37, 200, 37);
            $this->Ln(6);
        }

        function Footer()
        {
            global $seller_name;

            // Position 15mm from bottom
            $this->SetY(-15);

            // Divider line
            $this->SetLineWidth(0.2);
            $this->Line(10, $this->GetY(), 200, $this->GetY());

            // FOOTER TEXT
            $this->SetFont('DejaVuSans', '', 9);
            // LEFT SIDE (Prepared by + Date)
            $this->Cell(100, 6, "Prepared by: " . $seller_name, 0, 0, 'L');
            // RIGHT SIDE (Page number)
            $this->Cell(0, 6, "Page " . $this->PageNo() . " of {nb}", 0, 1, 'R');

            // SECOND ROW
            $this->Cell(100, 6, "Date Generated: " . date("M j, Y"), 0, 0, 'L');
        }

        // ✅ NEW: Truncate text to fit in cell width
        function TruncateText($text, $maxWidth)
        {
            $text = (string)$text;
            if ($this->GetStringWidth($text) <= $maxWidth) {
                return $text;
            }

            // Truncate and add ellipsis
            while ($this->GetStringWidth($text . '...') > $maxWidth && strlen($text) > 0) {
                $text = substr($text, 0, -1);
            }
            return $text . '...';
        }

        // ✅ NEW: MultiCell wrapper for table cells
        function CellFit($w, $h, $txt, $border = 0, $ln = 0, $align = '', $fill = false)
        {
            $txt = (string)$txt;

            // Check if text fits
            if ($this->GetStringWidth($txt) <= $w - 2) { // -2 for padding
                $this->Cell($w, $h, $txt, $border, $ln, $align, $fill);
            } else {
                // Truncate with ellipsis
                $truncated = $this->TruncateText($txt, $w - 2);
                $this->Cell($w, $h, $truncated, $border, $ln, $align, $fill);
            }
        }

        function TableHeader_Items()
        {
            $this->SetFont('DejaVuSans', 'B', 9);
            $this->SetFillColor(230, 230, 230);
            $this->Cell(55, 8, "Product Name", 1, 0, 'C', true);
            $this->Cell(23, 8, "Orders", 1, 0, 'C', true);
            $this->Cell(23, 8, "Quantity", 1, 0, 'C', true);
            $this->Cell(40, 8, "Customization", 1, 0, 'C', true);
            $this->Cell(0, 8, "Revenue", 1, 1, 'C', true);
        }

        function TableHeader_Daily()
        {
            $this->SetFont('DejaVuSans', 'B', 9);
            $this->SetFillColor(230, 230, 230);
            $this->Cell(40, 8, "Date", 1, 0, 'C', true);
            $this->Cell(40, 8, "Quantity Sold", 1, 0, 'C', true);
            $this->Cell(0, 8, "Total Sales", 1, 1, 'C', true);
        }

        function TableHeader_Categories()
        {
            $this->SetFont('DejaVuSans', 'B', 9);
            $this->SetFillColor(230, 230, 230);
            $this->Cell(60, 8, "Category", 1, 0, 'C', true);
            $this->Cell(40, 8, "Qty Sold", 1, 0, 'C', true);
            $this->Cell(0, 8, "Revenue", 1, 1, 'C', true);
        }

        function TableHeader_Recent()
        {
            $this->SetFont('DejaVuSans', 'B', 8);
            $this->SetFillColor(230, 230, 230);

            $this->Cell(18, 8, "Order ID", 1, 0, 'C', true);
            $this->Cell(48, 8, "Product", 1, 0, 'C', true);
            $this->Cell(15, 8, "Qty", 1, 0, 'C', true);
            $this->Cell(28, 8, "Price", 1, 0, 'C', true);
            $this->Cell(25, 8, "Cust. Fee", 1, 0, 'C', true);
            $this->Cell(28, 8, "Subtotal", 1, 0, 'C', true);
            $this->Cell(28, 8, "Date", 1, 1, 'C', true);
        }
    }

    $pdf = new PDF_Auto();
    $pdf->AliasNbPages();
    // Fonts
    $pdf->AddFont('DejaVuSans', '', 'DejaVuSans.php');
    $pdf->AddFont('DejaVuSans', 'B', 'DejaVuSans-Bold.php');
    $pdf->SetFont('DejaVuSans', '', 14);

    $pdf->AddPage();

    // TITLE
    $pdf->Cell(0, 10, "Sales Report", 0, 1, 'C');
    $pdf->Ln(5);

    // Prepared By + Range
    $pdf->SetFont('DejaVuSans', '', 10);
    $pdf->Cell(0, 6, "Prepared By: " . $seller_name, 0, 1);
    $pdf->Cell(0, 6, "Date Range: " . formatShortDate($start_date) . " to " . formatShortDate($end_date), 0, 1);
    $pdf->Ln(6);

    // SUMMARY
    $pdf->SetFont('DejaVuSans', 'B', 12);
    $pdf->Cell(0, 8, "SUMMARY", 0, 1);

    $pdf->SetFont('DejaVuSans', '', 10);

    $summaryRows = [
        ["Total Orders", number_format($stats['total_orders'])],
        ["Total Income", "Php " . number_format($stats['total_income'], 2)],
        ["Total Quantity Sold", number_format($stats['total_quantity'])],
        ["Average Order Value", "Php " . number_format($avg_order_value, 2)],
    ];

    foreach ($summaryRows as $row) {
        $pdf->Cell(80, 8, $row[0], 1);
        $pdf->Cell(0, 8, $row[1], 1, 1, 'R');
    }

    $pdf->Ln(8);

    // TOP PRODUCT
    if ($top_product) {
        $pdf->SetFont('DejaVuSans', 'B', 11);
        $pdf->Cell(0, 8, "Top Product", 0, 1);

        $pdf->SetFont('DejaVuSans', '', 10);
        $pdf->CellFit(90, 8, $top_product['product_name'], 1);
        $pdf->Cell(40, 8, "Qty: " . number_format($top_product['qty_sold']), 1, 0, 'C');
        $pdf->Cell(0, 8, "Php " . number_format($top_product['revenue'], 2), 1, 1, 'R');

        $pdf->Ln(8);
    }

    // ITEM SUMMARY
    if (!empty($items)) {
        $pdf->SetFont('DejaVuSans', 'B', 11);
        $pdf->Cell(0, 8, "Item Summary", 0, 1);

        $pdf->TableHeader_Items();

        // Rows
        $pdf->SetFont('DejaVuSans', '', 8);

        foreach ($items as $it) {
            if ($pdf->GetY() > 260) {
                $pdf->AddPage();
                $pdf->TableHeader_Items();
                $pdf->SetFont('DejaVuSans', '', 8);
            }

            $pdf->CellFit(55, 8, $it['product_name'], 1);
            $pdf->Cell(23, 8, $it['orders_count'], 1, 0, 'C');
            $pdf->Cell(23, 8, $it['total_quantity_sold'], 1, 0, 'C');
            $pdf->Cell(40, 8, $it['customization_count'], 1, 0, 'C');
            $pdf->Cell(0, 8, "Php " . number_format($it['total_revenue'], 2), 1, 1, 'R');
        }
        $pdf->Ln(8);
    }

    // DAILY BREAKDOWN
    if (!empty($daily)) {
        $pdf->SetFont('DejaVuSans', 'B', 11);
        $pdf->Cell(0, 8, "Daily Breakdown", 0, 1);

        $pdf->TableHeader_Daily();

        // Rows
        $pdf->SetFont('DejaVuSans', '', 9);

        foreach ($daily as $d) {
            if ($pdf->GetY() > 260) {
                $pdf->AddPage();
                $pdf->TableHeader_Daily();
                $pdf->SetFont('DejaVuSans', '', 9);
            }
            $pdf->Cell(40, 8, formatShortDate($d['sale_date']), 1);
            $pdf->Cell(40, 8, $d['total_qty'], 1, 0, 'C');
            $pdf->Cell(0, 8, "Php " . number_format($d['total_sales'], 2), 1, 1, 'R');
        }
        $pdf->Ln(8);
    }

    // CATEGORY BREAKDOWN
    if (!empty($categories)) {
        $pdf->SetFont('DejaVuSans', 'B', 11);
        $pdf->Cell(0, 8, "Category Breakdown", 0, 1);

        $pdf->TableHeader_Categories();

        // Rows
        $pdf->SetFont('DejaVuSans', '', 9);
        foreach ($categories as $c) {
            if ($pdf->GetY() > 260) {
                $pdf->AddPage();
                $pdf->TableHeader_Categories();
                $pdf->SetFont('DejaVuSans', '', 9);
            }

            $pdf->CellFit(60, 8, $c['shoe_category'], 1);
            $pdf->Cell(40, 8, $c['qty_sold'], 1, 0, 'C');
            $pdf->Cell(0, 8, "Php " . number_format($c['revenue'], 2), 1, 1, 'R');
        }

        $pdf->Ln(8);
    }

    // RECENT SALES
    if (!empty($recent)) {
        $pdf->SetFont('DejaVuSans', 'B', 11);
        $pdf->Cell(0, 8, "Recent Sales", 0, 1);

        $pdf->TableHeader_Recent();

        foreach ($recent as $r) {
            if ($pdf->GetY() > 260) {
                $pdf->AddPage();
                $pdf->TableHeader_Recent();
            }

            $pdf->SetFont('DejaVuSans', '', 8);

            $pdf->Cell(18, 8, $r['checkout_id'], 1, 0, 'C');
            $pdf->CellFit(48, 8, $r['product_name'], 1);
            $pdf->Cell(15, 8, $r['quantity'], 1, 0, 'C');
            $pdf->Cell(28, 8, "Php " . number_format($r['product_price'], 2), 1, 0, 'R');
            $pdf->Cell(25, 8, "Php " . number_format($r['customization_fee'], 2), 1, 0, 'R');
            $pdf->Cell(28, 8, "Php " . number_format($r['item_subtotal'], 2), 1, 0, 'R');
            $pdf->Cell(28, 8, formatShortDate($r['order_date']), 1, 1, 'C');
        }
    }

    // TOTALS FOOTER
    $pdf->Ln(4);
    $pdf->SetFont('DejaVuSans', 'B', 10);
    $pdf->Cell(0, 8, "GRAND TOTAL", 0, 1);

    $pdf->SetFont('DejaVuSans', 'B', 9);
    $pdf->SetFillColor(230, 230, 230);

    // Header
    $pdf->Cell(18, 8, "", 1, 0, 'C', true);
    $pdf->Cell(48, 8, "", 1, 0, 'C', true);
    $pdf->Cell(15, 8, "Qty", 1, 0, 'C', true);
    $pdf->Cell(28, 8, "", 1, 0, 'C', true);
    $pdf->Cell(25, 8, "Cust. Fee", 1, 0, 'C', true);
    $pdf->Cell(28, 8, "Subtotal", 1, 0, 'C', true);
    $pdf->Cell(28, 8, "", 1, 1, 'C', true);

    $pdf->SetFont('DejaVuSans', '', 8);
    $pdf->Cell(18, 8, "", 1, 0);
    $pdf->Cell(48, 8, "", 1, 0);
    $pdf->Cell(15, 8, $total_qty, 1, 0, 'C');
    $pdf->Cell(28, 8, "", 1, 0);
    $pdf->Cell(25, 8, "Php " . number_format($total_custom_fee, 2), 1, 0, 'R');
    $pdf->Cell(28, 8, "Php " . number_format($total_subtotal, 2), 1, 0, 'R');
    $pdf->Cell(28, 8, "", 1, 1);

    // Flush output buffer safely
    if (ob_get_length()) ob_end_clean();

    // Send download
    $pdf->Output('D', $filename_base . '.pdf');
    exit;
}
