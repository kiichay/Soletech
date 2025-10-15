<?php
$api_key = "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";
$model = "meta-llama/llama-3-8b-instruct";

$conn = new mysqli("localhost", "root", "1234", "capstone");
if ($conn->connect_error) die("DB error: " . $conn->connect_error);

// === SECURE AJAX HANDLER (replace your existing POST handler) ===
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $user_message = trim($_POST["message"] ?? "");
    if ($user_message === "") {
        echo json_encode(["reply" => "Please type a message."]);
        exit;
    }

    // Save user message (optional)
    $conn->query("INSERT INTO ai_chat_history (sender, message) VALUES ('user', '" . $conn->real_escape_string($user_message) . "')");

    // normalize message
    $msg_lc = strtolower($user_message);

    // Quick contact intent detection
    $contact_keywords = ['contact', 'phone', 'mobile', 'tel', 'telephone', 'email', 'contact number', 'call'];
    $is_contact_intent = false;
    foreach ($contact_keywords as $k) {
        if (strpos($msg_lc, $k) !== false) {
            $is_contact_intent = true;
            break;
        }
    }

    // sensitive column name pattern (catch many variants)
    $sensitive_pattern = '/pass(word)?|pwd|token|secret|ssn|pin|username|api_key|credential/i';

    if ($is_contact_intent) {
        // Extract a name to search for (simple heuristic: last word or quoted name)
        // Better: you can use a small regex or NLP to get the name. We'll try a few heuristics:
        $name = null;
        if (preg_match('/contact of ([\w\-\s\.]+)/i', $user_message, $m)) {
            $name = trim($m[1]);
        } elseif (preg_match('/for ([\w\-\s\.]+)$/i', $user_message, $m)) {
            $name = trim($m[1]);
        } else {
            // fallback: single word at end
            $parts = preg_split('/\s+/', $user_message);
            $last = end($parts);
            if (strlen($last) > 1) $name = $last;
        }

        $name = $name ? $conn->real_escape_string($name) : '';

        // Where to search: prioritize seller -> buyer -> users/admin
        $contact_results = [];

        $searchTables = [
            'seller' => ['name_col' => 'seller_name', 'email_col' => 'seller_email', 'phone_col' => 'seller_phone'],
            'buyer'  => ['name_col' => 'buyer_name', 'email_col' => 'buyer_email', 'phone_col' => 'buyer_phone'],
            'admin'  => ['name_col' => 'admin_name', 'email_col' => 'admin_email', 'phone_col' => 'admin_phone'],
            // if you have a unified users table, add it here
            'users'  => ['name_col' => 'name', 'email_col' => 'email', 'phone_col' => 'phone']
        ];

        foreach ($searchTables as $table => $cols) {
            // skip if table doesn't exist
            $check = $conn->query("SHOW TABLES LIKE '" . $conn->real_escape_string($table) . "'");
            if (!$check || $check->num_rows === 0) continue;

            // build safe column names (fall back heuristics)
            $nameCol = $cols['name_col'];
            $emailCol = $cols['email_col'];
            $phoneCol = $cols['phone_col'];

            // build query selecting only safe contact columns (if they exist)
            // confirm columns exist:
            $available = [];
            $resCols = $conn->query("SHOW COLUMNS FROM `$table`");
            $colNames = [];
            while ($c = $resCols->fetch_assoc()) {
                $colNames[] = $c['Field'];
            }

            $selectCols = [];
            foreach ([$nameCol, $emailCol, $phoneCol] as $c) {
                if (in_array($c, $colNames)) $selectCols[] = "`$c`";
            }
            if (empty($selectCols)) continue;

            // safe WHERE: match name or username (if present) using LIKE
            $whereParts = [];
            if ($name) {
                foreach ($colNames as $cName) {
                    if (preg_match('/name|full_name|fname|lname|username|user/i', $cName)) {
                        $whereParts[] = "`$cName` LIKE '%" . $conn->real_escape_string($name) . "%'";
                    }
                }
            }
            if (empty($whereParts)) {
                // fallback: return first row or nothing
                $where = "1=0";
            } else {
                $where = implode(' OR ', $whereParts);
            }

            $query = "SELECT " . implode(", ", $selectCols) . " FROM `$table` WHERE $where";
            $r = $conn->query($query);
            if ($r && $r->num_rows > 0) {
                while ($row = $r->fetch_assoc()) {
                    // build result object with only allowed fields
                    $contact = [];
                    foreach ($selectCols as $colExp) {
                        $col = trim($colExp, "`");
                        if (!empty($row[$col])) $contact[$col] = $row[$col];
                    }
                    if (!empty($contact)) $contact_results[] = ['table' => $table, 'contact' => $contact];
                }
            }
        }

        if (!empty($contact_results)) {
            // Build a short reply listing found contacts (concise)
            $lines = [];
            foreach ($contact_results as $resItem) {
                $t = $resItem['table'];
                $c = $resItem['contact'];
                $display = [];
                if (isset($c[$nameCol])) $display[] = $c[$nameCol]; // note: nameCol may not map; below we use the keys we have
                // iterate fields
                foreach ($c as $k => $v) {
                    if (stripos($k, 'email') !== false) $display[] = "Email: $v";
                    elseif (stripos($k, 'phone') !== false || stripos($k, 'mobile') !== false || stripos($k, 'contact') !== false) $display[] = "Phone: $v";
                    elseif (stripos($k, 'name') !== false) $display[] = "Name: $v";
                }
                if (!empty($display)) $lines[] = implode(" • ", $display);
            }
            $safe_reply = implode("\n", array_unique($lines));
            // save bot reply
            $conn->query("INSERT INTO ai_chat_history (sender, message) VALUES ('bot', '" . $conn->real_escape_string($safe_reply) . "')");
            echo json_encode(["reply" => $safe_reply]);
            exit;
        } else {
            // Not found: respond concisely
            $notFound = "I couldn't find public contact details for \"$name\" in the system.";
            $conn->query("INSERT INTO ai_chat_history (sender, message) VALUES ('bot', '" . $conn->real_escape_string($notFound) . "')");
            echo json_encode(["reply" => $notFound]);
            exit;
        }
    }

    // ---------- NON-CONTACT (general) PATH ----------
    // Build concise context but exclude sensitive columns by pattern
    $contextParts = [];
    $tables = $conn->query("SHOW TABLES");
    while ($tbl = $tables->fetch_array()) {
        $tableName = $tbl[0];

        // fetch columns for table
        $colsRes = $conn->query("SHOW COLUMNS FROM `$tableName`");
        $colNames = [];
        while ($c = $colsRes->fetch_assoc()) $colNames[] = $c['Field'];

        $pkCols = [];
        $resKeys = $conn->query("SHOW KEYS FROM `$tableName` WHERE Key_name = 'PRIMARY'");
        while ($k = $resKeys->fetch_assoc()) $pkCols[] = $k['Column_name'];

        // choose safe columns only (exclude any matching sensitive_pattern)
        $safeCols = array_filter($colNames, fn($c) => !preg_match($sensitive_pattern, $c) && !in_array($c, $pkCols));

        if (empty($safeCols)) continue;

        // limit to 3 columns for brevity
        $safeCols = array_slice($safeCols, 0, 3);

        $select = implode(", ", array_map(fn($c) => "`$c`", $safeCols));
        $rows = $conn->query("SELECT $select FROM `$tableName`");
        if ($rows && $rows->num_rows > 0) {
            $contextParts[] = "📘 Table: $tableName";
            while ($r = $rows->fetch_assoc()) {
                // format row as "col: val, col: val"
                $rowPairs = [];
                foreach ($r as $k => $v) {
                    $val = is_null($v) ? 'NULL' : (strlen($v) > 80 ? substr($v, 0, 77) . '...' : $v);
                    $rowPairs[] = "$k: $val";
                }
                $contextParts[] = "- " . implode(", ", $rowPairs);
            }
        }
    }

    $context = implode("\n", $contextParts);

    // Prompt: ask for concise answer
    $prompt = "You are SoleTech's assistant. Answer the user's question concisely (1-3 short sentences). Only use the provided data if necessary.
    User question: \"$user_message\"
    Relevant system data (very short): 
    $context
    Keep answer short and directly relevant. If you don't know, say you don't know.";

    // Call OpenRouter (same as before)
    $ch = curl_init("https://openrouter.ai/api/v1/chat/completions");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json",
        "Authorization: Bearer $api_key",
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        "model" => $model,
        "messages" => [
            ["role" => "system", "content" => "You are a helpful assistant for SoleTech, a shoe marketplace."],
            ["role" => "user", "content" => $prompt]
        ],
        "temperature" => 0.2,
        "max_tokens" => 200
    ]));

    $response = curl_exec($ch);
    curl_close($ch);

    $result = json_decode($response, true);
    $reply = $result["choices"][0]["message"]["content"] ?? "⚠️ No AI response.";
    $reply = preg_replace($sensitive_pattern, '[REDACTED]', $reply); // double-check
    $reply = trim($reply);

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

        openBtn.onclick = () => modal.style.display = 'flex';
        closeBtn.onclick = () => modal.style.display = 'none';

        form.onsubmit = async (e) => {
            e.preventDefault();
            const msg = input.value.trim();
            if (!msg) return;

            chatBox.innerHTML += `<div class="msg user"><strong>You:</strong> ${msg}</div>`;
            chatBox.scrollTop = chatBox.scrollHeight;
            input.value = "";

            const response = await fetch("chatbot.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded"
                },
                body: new URLSearchParams({
                    message: msg
                })
            });

            const data = await response.json();
            chatBox.innerHTML += `<div class="msg bot"><strong>SoleTech:</strong> ${data.reply}</div>`;
            chatBox.scrollTop = chatBox.scrollHeight;
        };
    </script>

</body>

</html>