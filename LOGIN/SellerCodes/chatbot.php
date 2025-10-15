<?php
// === CONFIGURATION ===
$api_key = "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"; // OpenRouter key
$model = "meta-llama/llama-3-8b-instruct"; // free-tier model

$conn = new mysqli("localhost", "root", "1234", "capstone");
if ($conn->connect_error) die("DB error: " . $conn->connect_error);

// === HANDLE AJAX CHAT REQUEST ===
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $user_message = trim($_POST["message"] ?? "");

    if ($user_message === "") {
        echo json_encode(["reply" => "Please type a message."]);
        exit;
    }

    // Save user message
    $conn->query("INSERT INTO ai_chat_history (sender, message) VALUES ('user', '" . $conn->real_escape_string($user_message) . "')");

    // Build context (from database)
    $context = "";
    if (stripos($user_message, "trend") !== false || stripos($user_message, "design") !== false) {
        $res = $conn->query("SELECT title, description, colors FROM ai_trend LIMIT 5");
        while ($row = $res->fetch_assoc()) {
            $context .= "{$row['title']} - {$row['description']} (Colors: {$row['colors']})\n";
        }
    } elseif (stripos($user_message, "order") !== false) {
        $res = $conn->query("SELECT order_id, order_status, total_price FROM shoes_order ORDER BY order_id DESC LIMIT 3");
        while ($row = $res->fetch_assoc()) {
            $context .= "Order #{$row['order_id']} - Status: {$row['order_status']} - ₱{$row['total_price']}\n";
        }
    } elseif (stripos($user_message, "products") !== false) {
        $res = $conn->query("SELECT shoe_name, shoe_stock, shoe_price FROM items LIMIT 5");
        while ($row = $res->fetch_assoc()) {
            $context .= "{$row['shoe_name']} - ₱{$row['shoe_price']} (Stock: {$row['shoe_stock']})\n";
        }
    }

    // Prompt
    $prompt = "You are SoleTech's assistant chatbot.
You help sellers and buyers with their inquiries about the system.
User question: \"$user_message\"
System data (if relevant): 
$context
Respond in a friendly and clear way.";

    // Call OpenRouter
    $ch = curl_init("https://openrouter.ai/api/v1/chat/completions");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json",
        "Authorization: Bearer $api_key",
        "HTTP-Referer: http://localhost:3000/LOGIN/SellerCodes/chatbot.php",
        "X-Title: SoleTech Assistant"
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        "model" => $model,
        "messages" => [
            ["role" => "system", "content" => "You are a helpful assistant for SoleTech, a shoe marketplace."],
            ["role" => "user", "content" => $prompt]
        ]
    ]));

    $response = curl_exec($ch);
    curl_close($ch);

    $result = json_decode($response, true);
    $reply = $result["choices"][0]["message"]["content"] ?? "⚠️ No AI response.";

    // Clean up unwanted tokens
    $reply = preg_replace('/<\|?\/?s\|?>/i', '', $reply);
    $reply = preg_replace('/<\|?im_[a-z_]+?\|?>/i', '', $reply);
    $reply = trim($reply);

    // Save bot reply
    $conn->query("INSERT INTO ai_chat_history (sender, message) VALUES ('bot', '" . $conn->real_escape_string($reply) . "')");

    echo json_encode(["reply" => $reply]);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>SoleTech AI Chatbot</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Floating robot button */
        .chatbot-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 50%;
            width: 60px;
            height: 60px;
            font-size: 28px;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            z-index: 1000;
        }

        .chatbot-btn:hover {
            background: #1d4ed8;
        }

        /* Chat modal */
        .chat-modal {
            position: fixed;
            bottom: 100px;
            right: 30px;
            width: 400px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
            display: none;
            flex-direction: column;
            overflow: hidden;
            z-index: 1001;
        }

        .chat-header {
            background: #2563eb;
            color: white;
            padding: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .chat-box {
            height: 350px;
            overflow-y: auto;
            padding: 15px;
            background: #fafafa;
        }

        .msg {
            margin-bottom: 8px;
        }

        .msg.user {
            text-align: right;
            color: #2563eb;
        }

        .msg.bot {
            text-align: left;
            color: #111827;
        }

        form {
            display: flex;
            border-top: 1px solid #ddd;
            padding: 10px;
        }

        input[type="text"] {
            flex: 1;
            padding: 8px;
            border-radius: 8px;
            border: 1px solid #ccc;
            margin-right: 8px;
        }

        button.send-btn {
            background: #2563eb;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 8px;
            cursor: pointer;
        }

        button.send-btn:hover {
            background: #1d4ed8;
        }
    </style>
</head>

<body>

    <!-- Floating Button -->
    <button class="chatbot-btn" id="openChat"><i class="fas fa-robot"></i></button>

    <!-- Chat Modal -->
    <div class="chat-modal" id="chatModal">
        <div class="chat-header">
            <h2>💬 SoleTech Assistant</h2>
            <button id="closeChat"><i class="fas fa-times"></i></button>
        </div>
        <div class="chat-box" id="chatBox">
            <p style="color:gray;">Ask about trends, orders, or products...</p>
        </div>

        <form id="chatForm">
            <input type="text" name="message" id="messageInput" placeholder="Type your question..." required>
            <button class="send-btn" type="submit">Send</button>
        </form>
    </div>

    <script>
        const modal = document.getElementById('chatModal');
        const openBtn = document.getElementById('openChat');
        const closeBtn = document.getElementById('closeChat');
        const form = document.getElementById('chatForm');
        const chatBox = document.getElementById('chatBox');
        const input = document.getElementById('messageInput');

        openBtn.onclick = () => {
            modal.style.display = 'flex';
        };
        closeBtn.onclick = () => {
            modal.style.display = 'none';
        };

        form.onsubmit = async (e) => {
            e.preventDefault();
            const msg = input.value.trim();
            if (!msg) return;

            // Show user message
            chatBox.innerHTML += `<div class="msg user"><strong>You:</strong> ${msg}</div>`;
            chatBox.scrollTop = chatBox.scrollHeight;

            input.value = "";

            // Send to backend via fetch (✅ fixed URL)
            const response = await fetch("/LOGIN/SellerCodes/chatbot.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded"
                },
                body: new URLSearchParams({
                    message: msg
                })
            });

            const data = await response.json();

            // Show bot reply
            chatBox.innerHTML += `<div class="msg bot"><strong>SoleTech:</strong> ${data.reply}</div>`;
            chatBox.scrollTop = chatBox.scrollHeight;
        };
    </script>

</body>

</html>