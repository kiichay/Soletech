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
    'seller' => [
        'seller',
        'items',
        'stock_in_out',
        'checkout',
        'checkout_items',
        'notifications',
        'feedbacks',
        'deliveries',
        'subscription_plans',
        'subscription_features',
        'wholesale_tiers'
    ],
    'buyer' => [
        'buyer',
        'checkout',
        'checkout_items',
        'cart',
        'cart_items',
        'buyer_notifications',
        'feedbacks'
    ],
    'admin' => [
        'seller',
        'buyer',
        'checkout',
        'checkout_items',
        'payments',
        'subscription_plans',
        'users',
        'items'
    ]
];

// ---------------- POST HANDLER ----------------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $user_message = trim($_POST["message"] ?? "");
    if ($user_message === "") {
        echo json_encode(["reply" => "Please type a message."]);
        exit;
    }

    // Save user message
    $stmt = $conn->prepare("INSERT INTO ai_chat_history (sender, user_id, message) VALUES ('user', ?, ?)");
    $stmt->bind_param("is", $user_id, $user_message);
    $stmt->execute();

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
            // Check if seller has any items at all
            $check_items = $conn->query("SELECT COUNT(*) AS total_items FROM items WHERE seller_id = '$user_id'");
            $total_items = $check_items->fetch_assoc()['total_items'] ?? 0;

            if ($total_items == 0) {
                $role_reply = "You don’t have any items yet.";
            } else {
                // Check for low-stock items (≤ 5)
                $q = $conn->query("SELECT shoe_name, shoe_stock FROM items WHERE seller_id = '$user_id' AND shoe_stock <= 5");
                $low_items = [];
                while ($r = $q->fetch_assoc()) {
                    $low_items[] = "{$r['shoe_name']} ({$r['shoe_stock']} left)";
                }

                if (!empty($low_items)) {
                    $role_reply = "Low stock items:\n" . implode("\n", $low_items);
                } else {
                    $role_reply = "✅ All your products have sufficient stock.";
                }
            }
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
        SELECT 
            SUM(c.total) AS exact_revenue
        FROM checkout c
        WHERE c.status = 'Completed-order'
        AND MONTH(c.created_at) = '$month'
        AND YEAR(c.created_at) = '$year'
        AND c.checkout_id IN (
            SELECT DISTINCT ci.checkout_id
            FROM checkout_items ci
            JOIN items i ON ci.product_id = i.shoe_id
            WHERE i.seller_id = '$user_id'
        )
    ");

            $r = $q->fetch_assoc();
            $role_reply = 'Your revenue for this month: ₱' . number_format($r['exact_revenue'] ?? 0, 2);
        }

        // Other general commands
        elseif (preg_match('/home|dashboard|statistics|sales|income/i', $msg_lc)) {
            $role_reply = "🏠 Your Home page shows an overview of your store — including sales, income, inventory summary, and subscription status.";
        } elseif (preg_match('/subscription|plan/i', $msg_lc)) {
            $role_reply = "💳 To manage your subscription, go to Home → Manage Subscription → View Plans. You can see your current plan or choose an available one.";
        } elseif (preg_match('/inventory|stock/i', $msg_lc)) {
            $role_reply = "📦 The Inventory section shows active, low-stock, and out-of-stock items. You can also track Stock In and Stock Out history monthly.";
        } else {
            $role_reply = "🤖 I'm here to help! You can ask about orders, inventory, adding items, or your subscription.";
        }

        echo json_encode(['reply' => $role_reply]);
        exit;
    }

    // ================= BUYER QUERIES =================
    elseif ($user_role === 'buyer') {
        if (preg_match('/my orders|order history/i', $msg_lc)) {
            $q = $conn->query("SELECT checkout_id, status, total FROM checkout WHERE buyer_id = '$user_id' ORDER BY created_at DESC LIMIT 5");
            $orders = [];
            while ($r = $q->fetch_assoc()) {
                $orders[] = "Order #{$r['checkout_id']} — {$r['status']} — ₱{$r['total']}";
            }
            $role_reply = $orders ? "Your recent orders:\n" . implode("\n", $orders)
                : "You have no orders yet.";
        } else {
            $role_reply = "🛒 You can ask me about your orders, payments, or available products!";
        }

        echo json_encode(['reply' => $role_reply]);
        exit;
    }

    // ================= ADMIN QUERIES =================
    elseif ($user_role === 'admin') {
        if (preg_match('/total users|how many users/i', $msg_lc)) {
            $total_sellers = $conn->query("SELECT COUNT(*) AS total FROM seller")->fetch_assoc()['total'] ?? 0;
            $total_buyers = $conn->query("SELECT COUNT(*) AS total FROM buyer")->fetch_assoc()['total'] ?? 0;
            $total_users = $total_sellers + $total_buyers;
            $role_reply = "There are {$total_users} users ({$total_sellers} sellers, {$total_buyers} buyers).";
        } else {
            $role_reply = "⚙️ As an admin, you can ask about total users, top sellers, or system statistics.";
        }

        echo json_encode(['reply' => $role_reply]);
        exit;
    }

    // ---------------- FALLBACK: SEND TO AI MODEL ----------------
    $system_prompt = "
        You are SoleTech's assistant. Only access tables allowed for user role: 
        " . implode(',', $role_tables[$user_role] ?? []) . ".
        Do not expose passwords, tokens, or sensitive data.
        Respond like a helpful business assistant for a shoe platform.
        Be concise (1–3 sentences).
        User question: \"$user_message\"
    ";

    $messages = [
        ["role" => "system", "content" => $system_prompt],
        ["role" => "user", "content" => $user_message]
    ];

    $ch = curl_init("https://openrouter.ai/api/v1/chat/completions");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            "Content-Type: application/json",
            "Authorization: Bearer $api_key"
        ],
        CURLOPT_POSTFIELDS => json_encode([
            "model" => $model,
            "messages" => $messages,
            "temperature" => 0.2,
            "max_tokens" => 200
        ])
    ]);

    $response = curl_exec($ch);
    curl_close($ch);

    $result = json_decode($response, true);
    $reply = $result["choices"][0]["message"]["content"] ?? "⚠️ No AI response.";

    $stmt = $conn->prepare("INSERT INTO ai_chat_history (sender, user_id, message) VALUES ('bot', ?, ?)");
    $stmt->bind_param("is", $user_id, $reply);
    $stmt->execute();

    echo json_encode(["reply" => $reply]);
    exit;
}
