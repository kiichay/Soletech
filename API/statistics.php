<?php
header('Content-Type: application/json; charset=utf-8');
error_reporting(0);

$input = json_decode(file_get_contents('php://input'), true);
$seller_id = isset($input['user_id']) ? intval($input['user_id']) : null;
$selectedMonth = $input['month'] ?? date('Y-m'); // default to current month

if (!$seller_id) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing user_id']);
    exit;
}

list($year, $monthNum) = explode('-', $selectedMonth);
$monthNum = intval($monthNum);
$startDate = "$selectedMonth-01 00:00:00";
$endDate = date("Y-m-t", strtotime($selectedMonth . "-01")) . " 23:59:59";

$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1️⃣ Top sold items (include zero sales)
    $stmt = $pdo->prepare("
        SELECT 
            i.shoe_id,
            i.shoe_name AS ORDER_NAME,
            i.shoe_category AS ORDER_CATEGORY,
            i.shoe_price AS PRICE_ITEM,
            COALESCE(SUM(s.restock_quantity),0) AS SOLD_ITEMS
        FROM items i
        LEFT JOIN stock_in_out s 
            ON i.shoe_id = s.shoe_id 
            AND s.movement_type = 'OUT'
            AND s.seller_id = ?
            AND s.created_at BETWEEN ? AND ?
        WHERE i.seller_id = ?
        GROUP BY i.shoe_id, i.shoe_name, i.shoe_category, i.shoe_price
        ORDER BY SOLD_ITEMS DESC
        LIMIT 5
    ");
    $stmt->execute([$seller_id, $startDate, $endDate, $seller_id]);
    $top_sold_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $chartLabels = array_column($top_sold_items, 'ORDER_NAME') ?: [];
    $chartValues = array_map('floatval', array_column($top_sold_items, 'SOLD_ITEMS')) ?: [];

    // 2️⃣ Income / Sales for last 6 months
    $monthsList = [];
    $incomeList = [];
    $currentMonthIncome = 0;
    $selectedMonthOrders = 0;

    for ($i = 5; $i >= 0; $i--) {
        $monthKey = date('Y-m', strtotime("$selectedMonth -$i months"));
        $monthName = date('F', strtotime("$selectedMonth -$i months"));
        $monthsList[$monthKey] = $monthName;
        $incomeList[$monthKey] = 0; // default 0
    }

    $stmt = $pdo->prepare("
        SELECT DATE_FORMAT(s.created_at, '%Y-%m') AS month,
               SUM(i.shoe_price * s.restock_quantity) AS total_income,
               SUM(s.restock_quantity) AS total_sold_items
        FROM stock_in_out s
        LEFT JOIN items i ON i.shoe_id = s.shoe_id
        WHERE s.movement_type = 'OUT'
          AND s.seller_id = ?
          AND s.created_at BETWEEN ? AND ?
        GROUP BY DATE_FORMAT(s.created_at, '%Y-%m')
    ");
    $sixMonthsStart = date('Y-m-01', strtotime("$selectedMonth -5 months"));
    $sixMonthsEnd = date('Y-m-t', strtotime($selectedMonth));
    $stmt->execute([$seller_id, $sixMonthsStart, $sixMonthsEnd]);
    $salesRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($salesRows as $row) {
        $month = $row['month'];
        $income = floatval($row['total_income']);
        $sold = intval($row['total_sold_items']);
        $incomeList[$month] = $income;

        if ($month === $selectedMonth) {
            $currentMonthIncome = $income;
            $selectedMonthOrders = $sold;
        }
    }

    $months = array_values($monthsList);
    $income = array_values($incomeList);

    // Last month income
    $prevMonth = date('Y-m', strtotime("$selectedMonth -1 month"));
    $prevStart = "$prevMonth-01";
    $prevEnd = date('Y-m-t', strtotime($prevStart));
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(i.shoe_price * s.restock_quantity),0) AS prev_income
        FROM stock_in_out s
        LEFT JOIN items i ON i.shoe_id = s.shoe_id
        WHERE s.movement_type = 'OUT'
          AND s.seller_id = ?
          AND s.created_at BETWEEN ? AND ?
    ");
    $stmt->execute([$seller_id, $prevStart, $prevEnd]);
    $lastMonthIncome = (float)$stmt->fetchColumn();

    // 3️⃣ Inventory stats
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) AS total_items,
            SUM(CASE WHEN shoe_stock > 10 THEN 1 ELSE 0 END) AS in_stock,
            SUM(CASE WHEN shoe_stock > 0 AND shoe_stock <= 10 THEN 1 ELSE 0 END) AS low_stock,
            SUM(CASE WHEN shoe_stock = 0 THEN 1 ELSE 0 END) AS out_of_stock,
            SUM(shoe_price * shoe_stock) AS total_value,
            SUM(CASE WHEN shoe_stock > 0 AND shoe_stock <= 10 THEN shoe_price * shoe_stock ELSE 0 END) AS low_stock_value
        FROM items
        WHERE seller_id = ? 
          AND shoe_status = 'Active'
    ");
    $stmt->execute([$seller_id]);
    $inventory_stats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Stock in for selected month
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(restock_quantity),0) AS item_quantity
        FROM stock_in_out
        WHERE seller_id = ? AND movement_type = 'IN'
          AND created_at BETWEEN ? AND ?
    ");
    $stmt->execute([$seller_id, $startDate, $endDate]);
    $stock_in = $stmt->fetch(PDO::FETCH_ASSOC);

    // Stock out delivery
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(ci.quantity),0) AS out_delivery
        FROM checkout c 
        LEFT JOIN checkout_items ci ON c.checkout_id = ci.checkout_id
        LEFT JOIN items i ON i.shoe_id = ci.product_id
        WHERE i.seller_id = ?
          AND c.status = 'Completed-order'
          AND c.payment_method LIKE '%delivery'
          AND c.created_at BETWEEN ? AND ?
    ");
    $stmt->execute([$seller_id, $startDate, $endDate]);
    $out_delivery = $stmt->fetch(PDO::FETCH_ASSOC);

    // Stock out pickup
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(ci.quantity),0) AS out_pickup
        FROM checkout c 
        LEFT JOIN checkout_items ci ON c.checkout_id = ci.checkout_id
        LEFT JOIN items i ON i.shoe_id = ci.product_id
        WHERE i.seller_id = ?
          AND c.status = 'Completed-order'
          AND c.payment_method LIKE '%pickup'
          AND c.created_at BETWEEN ? AND ?
    ");
    $stmt->execute([$seller_id, $startDate, $endDate]);
    $out_pickup = $stmt->fetch(PDO::FETCH_ASSOC);

    // 4️⃣ Inventory per item for chart
    $stmt = $pdo->prepare("
    SELECT shoe_name, shoe_stock
    FROM items
    WHERE seller_id = ? AND shoe_status = 'Active'
    ORDER BY shoe_name ASC
    ");
    $stmt->execute([$seller_id]);
    $inventory_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $inventoryLabels = array_column($inventory_items, 'shoe_name');
    $inventoryValues = array_map('intval', array_column($inventory_items, 'shoe_stock'));


    echo json_encode([
        'top_sold_items' => $top_sold_items,
        'chartLabels' => $chartLabels,
        'chartValues' => $chartValues,
        'months' => $months,
        'income' => $income,
        'sold_item' => $selectedMonthOrders,
        'current_income' => $currentMonthIncome,
        'last_income' => $lastMonthIncome,
        'inventory_stats' => $inventory_stats,
        'stock_in' => $stock_in,
        'out_delivery' => $out_delivery,
        'out_pickup' => $out_pickup,
        'inventoryLabels' => $inventoryLabels,
        'inventoryValues' => $inventoryValues
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
