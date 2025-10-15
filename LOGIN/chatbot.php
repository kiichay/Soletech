<?php
session_start();

// ---------------- CONFIG ----------------
$api_key = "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";
$model = "meta-llama/llama-3-8b-instruct";

$conn = new mysqli("localhost", "root", "1234", "capstone");
if ($conn->connect_error) die("DB error: " . $conn->connect_error);

// ---------------- USER INFO ----------------
$user_id = $_SESSION['user_id'] ?? null;
$user_role = $_SESSION['role'] ?? 'guest'; // seller, admin, buyer

if (!$user_id) {
    echo json_encode(['reply' => '⚠️ You must be logged in to chat.']);
    exit;
}

// ---------------- ROLE-BASED TABLE ACCESS ----------------
$role_tables = [
    'seller' => ['seller','items', 'stock_in_out', 'checkout', 'checkout_items', 'notifications', 'feedbacks', 'deliveries', 'subscription_plans'. 'subscription_features', 'wholesate_tiers'],
    'buyer'  => ['buyer','checkout', 'checkout_items', 'cart', 'cart_items', 'buyer_notifications', 'feedbacks'],
    'admin'  => ['seller', 'buyer', 'checkout', 'checkout_items', 'payments', 'subscription_plans', 'users', 'items']
];

// ---------------- POST HANDLER ----------------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $user_message = trim($_POST["message"] ?? "");
    if ($user_message === "") {
        echo json_encode(["reply" => "Please type a message."]);
        exit;
    }

    // Save user message
    $conn->query("INSERT INTO ai_chat_history (sender, user_id, message) VALUES (
        'user', '$user_id', '" . $conn->real_escape_string($user_message) . "'
    )");

    $msg_lc = strtolower($user_message);
    $role_reply = '';

    // ================= SELLER QUERIES =================
    if ($user_role === 'seller') {
        // Sold items
        if (preg_match('/sold items|how many sold/i', $msg_lc)) {
            $q = $conn->query("
            SELECT i.shoe_name AS ITEM_NAME, SUM(s.restock_quantity) AS SOLD_ITEMS
            FROM items i
            JOIN stock_in_out s ON i.shoe_id = s.shoe_id
            WHERE i.seller_id = '$user_id' AND s.movement_type='OUT'
            GROUP BY i.shoe_name
            ORDER BY SOLD_ITEMS DESC
            LIMIT 5
        ");
            $lines = [];
            while ($row = $q->fetch_assoc()) {
                $lines[] = "{$row['ITEM_NAME']} — {$row['SOLD_ITEMS']} sold";
            }
            $role_reply = $lines ? "Your top sold items:\n" . implode("\n", $lines)
                : "You have not sold any items yet.";
        }

        // Low stock items
        elseif (preg_match('/low stock|items running out/i', $msg_lc)) {
            $q = $conn->query("SELECT shoe_name, shoe_stock FROM items WHERE seller_id = '$user_id' AND shoe_stock <= 5");
            $low_items = [];
            while ($r = $q->fetch_assoc()) {
                $low_items[] = "{$r['shoe_name']} ({$r['shoe_stock']} left)";
            }
            $role_reply = $low_items ? "Low stock items:\n" . implode("\n", $low_items)
                : "All your products have sufficient stock.";
        }

        // Recent orders
        elseif (preg_match('/recent orders|my orders/i', $msg_lc)) {
            $q = $conn->query("
            SELECT c.checkout_id, c.status, c.total 
            FROM checkout c
            JOIN checkout_items ci ON c.checkout_id = ci.checkout_id
            JOIN items i ON ci.product_id = i.shoe_id
            WHERE i.seller_id = '$user_id'
            ORDER BY c.created_at DESC
            LIMIT 5
        ");
            $orders = [];
            while ($r = $q->fetch_assoc()) {
                $orders[] = "Order #{$r['checkout_id']} — {$r['status']} — ₱{$r['total']}";
            }
            $role_reply = $orders ? "Recent orders for your items:\n" . implode("\n", $orders)
                : "You have no recent orders.";
        }

        // Revenue this month
        elseif (preg_match('/revenue|sales this month/i', $msg_lc)) {
            $month = date('m');
            $year = date('Y');
            $q = $conn->query("
            SELECT SUM(ci.item_subtotal) AS revenue
            FROM checkout_items ci
            JOIN checkout c ON ci.checkout_id = c.checkout_id
            JOIN items i ON ci.product_id = i.shoe_id
            WHERE i.seller_id = '$user_id' AND c.status='Delivered' 
              AND MONTH(c.created_at) = '$month' AND YEAR(c.created_at) = '$year'
        ");
            $r = $q->fetch_assoc();
            $role_reply = "Your revenue for this month: ₱" . number_format($r['revenue'] ?? 0, 2);
        }
    }

    // ================= BUYER QUERIES =================
    elseif ($user_role === 'buyer') {
        // Recent orders
        if (preg_match('/my orders|order history/i', $msg_lc)) {
            $q = $conn->query("SELECT checkout_id, status, total FROM checkout WHERE buyer_id = '$user_id' ORDER BY created_at DESC LIMIT 5");
            $orders = [];
            while ($r = $q->fetch_assoc()) {
                $orders[] = "Order #{$r['checkout_id']} — {$r['status']} — ₱{$r['total']}";
            }
            $role_reply = $orders ? "Your recent orders:\n" . implode("\n", $orders)
                : "You have no orders yet.";
        }

        // Pending orders
        elseif (preg_match('/pending orders/i', $msg_lc)) {
            $q = $conn->query("SELECT checkout_id, total FROM checkout WHERE buyer_id = '$user_id' AND status='Pending' ORDER BY created_at DESC");
            $pending = [];
            while ($r = $q->fetch_assoc()) {
                $pending[] = "Order #{$r['checkout_id']} — ₱{$r['total']}";
            }
            $role_reply = $pending ? "Your pending orders:\n" . implode("\n", $pending)
                : "You have no pending orders.";
        }
    }

    // ================= ADMIN QUERIES =================
    elseif ($user_role === 'admin') {
        // Total users
        if (preg_match('/total users|how many users/i', $msg_lc)) {
            $total_sellers = $conn->query("SELECT COUNT(*) AS total FROM seller")->fetch_assoc()['total'] ?? 0;
            $total_buyers = $conn->query("SELECT COUNT(*) AS total FROM buyer")->fetch_assoc()['total'] ?? 0;
            $total_users = $total_sellers + $total_buyers;
            $role_reply = "There are {$total_users} users ({$total_sellers} sellers, {$total_buyers} buyers).";
        }

        // Most sold products
        elseif (preg_match('/most sold products|top selling items/i', $msg_lc)) {
            $q = $conn->query("
            SELECT i.shoe_name, SUM(s.restock_quantity) AS sold
            FROM stock_in_out s
            JOIN items i ON s.shoe_id = i.shoe_id
            WHERE s.movement_type='OUT'
            GROUP BY i.shoe_name
            ORDER BY sold DESC
            LIMIT 5
        ");
            $lines = [];
            while ($r = $q->fetch_assoc()) {
                $lines[] = "{$r['shoe_name']} — {$r['sold']} sold";
            }
            $role_reply = $lines ? "Top selling products:\n" . implode("\n", $lines)
                : "No sales data available.";
        }
    }

    // ================= RETURN ROLE REPLY IF FOUND =================
    if ($role_reply) {
        $conn->query("INSERT INTO ai_chat_history (sender, user_id, message) VALUES ('bot', '$user_id', '" . $conn->real_escape_string($role_reply) . "')");
        echo json_encode(['reply' => $role_reply]);
        exit;
    }

    // ---------------- CONTACT INTENT ----------------
    $contact_keywords = ['contact', 'phone', 'mobile', 'email', 'contact number', 'call'];
    $is_contact_intent = false;
    foreach ($contact_keywords as $k) {
        if (strpos($msg_lc, $k) !== false) {
            $is_contact_intent = true;
            break;
        }
    }

    $sensitive_pattern = '/pass(word)?|pwd|token|secret|ssn|username|api_key|credential|transaction_id/i';

    if ($is_contact_intent) {
        // (existing contact search logic)
        // Will search only allowed tables if user_role
        $searchTables = [
            'seller' => ['name_col' => 'SELLER_FIRSTNAME', 'email_col' => 'SELLER_EMAIL', 'phone_col' => 'SELLER_CONTACTNUMBER'],
            'buyer' => ['name_col' => 'BUYER_FIRSTNAME', 'email_col' => 'BUYER_EMAIL', 'phone_col' => 'BUYER_CONTACTNUMBER']
        ];
        $contact_results = [];

        foreach ($role_tables[$user_role] ?? [] as $table) {
            if (!isset($searchTables[$table])) continue;

            $cols = $searchTables[$table];
            $res = $conn->query("SELECT {$cols['name_col']} as name, {$cols['email_col']} as email, {$cols['phone_col']} as phone FROM $table");
            while ($row = $res->fetch_assoc()) {
                $contact_results[] = $row;
            }
        }

        if (!empty($contact_results)) {
            $lines = [];
            foreach ($contact_results as $c) {
                $lines[] = "Name: {$c['name']} • Email: {$c['email']} • Phone: {$c['phone']}";
            }
            $safe_reply = implode("\n", array_unique($lines));
            $conn->query("INSERT INTO ai_chat_history (sender, user_id, message) VALUES ('bot', '$user_id', '" . $conn->real_escape_string($safe_reply) . "')");
            echo json_encode(["reply" => $safe_reply]);
            exit;
        } else {
            $notFound = "I couldn't find public contact details.";
            $conn->query("INSERT INTO ai_chat_history (sender, user_id, message) VALUES ('bot', '$user_id', '" . $conn->real_escape_string($notFound) . "')");
            echo json_encode(["reply" => $notFound]);
            exit;
        }
    }

    // ---------------- GENERAL AI PATH ----------------
    $history = [];
    $res = $conn->query("SELECT sender,message FROM ai_chat_history WHERE user_id='$user_id' ORDER BY id DESC LIMIT 10");
    if ($res) {
        $rows = $res->fetch_all(MYSQLI_ASSOC);
        $rows = array_reverse($rows);
        foreach ($rows as $r) {
            $history[] = ["role" => ($r['sender'] === 'user' ? 'user' : 'assistant'), "content" => $r['message']];
        }
    }

    // ---------------- PROMPT ----------------
    $system_prompt = "You are SoleTech's assistant. Only access tables allowed for user role: " . implode(',', $role_tables[$user_role] ?? []) . ".
Do not expose passwords, tokens, or transaction IDs.
You can talk any dialect.
Don't mention about database and tables, be an Entrepreneur.
Answer concisely (1-3 short sentences) using available data if needed.
User question: \"$user_message\"";

    array_unshift($history, ["role" => "system", "content" => $system_prompt]);

    // ---------------- CALL OPENROUTER ----------------
    $ch = curl_init("https://openrouter.ai/api/v1/chat/completions");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json",
        "Authorization: Bearer $api_key"
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        "model" => $model,
        "messages" => $history,
        "temperature" => 0.2,
        "max_tokens" => 200
    ]));

    $response = curl_exec($ch);
    curl_close($ch);

    $result = json_decode($response, true);
    $reply = $result["choices"][0]["message"]["content"] ?? "⚠️ No AI response.";
    $reply = preg_replace($sensitive_pattern, '[REDACTED]', $reply);
    $reply = trim($reply);

    // Save AI reply
    $conn->query("INSERT INTO ai_chat_history (sender, user_id, message) VALUES ('bot', '$user_id', '" . $conn->real_escape_string($reply) . "')");

    echo json_encode(["reply" => $reply]);
    exit;
}
