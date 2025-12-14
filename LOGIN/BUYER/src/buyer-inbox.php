<?php
session_start();
include '../../../API/log_activity.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'buyer') {
    header("Location: /LOGIN/login.php"); // redirect if not logged in
    exit;
}

$buyer_Id = $_SESSION["user_id"];
logActivity(
    $buyer_Id,
    'buyer',
    $_SESSION['username'] ?? 'Unknown',
    'Page Access',
    'Accessed Buyer Inbox Page',
    'Buyer Inbox Page',
    'success'
);

?>

<!DOCTYPE html>
<html>

<head>
    <link rel="stylesheet" href="styles/buyer_inbox.css">
    <link href='https://fonts.googleapis.com/css?family=Poppins' rel='stylesheet'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>

<body>
    <?php include './sidebar.php'; ?>
    <div class="inbox_messages">
        <div class="search-box">
            <input type="text" placeholder="Search">
            <i class="fa fa-search"></i>
        </div>
        <div class="content">
            <div class="received_messages">
                <div class="chat-list" id="chatList">
                    <?php

                    $servername = "localhost";
                    $username = "root";
                    $password = "1234";
                    $dbname = "capstone";

                    $conn = new mysqli($servername, $username, $password, $dbname);
                    if ($conn->connect_error) {
                        die("Connection failed: " . $conn->connect_error);
                    }

                    $updateDelivered = "
                        UPDATE messages 
                        SET status = 'delivered', seen_at = NOW()
                        WHERE chat_id IN (
                        SELECT chat_id FROM chats WHERE buyer_id = ?
                        )
                        AND sender_type = 'seller'
                        AND status = 'pending'
                    ";

                    $stmt = $conn->prepare($updateDelivered);
                    $stmt->bind_param("i", $buyer_Id);
                    $stmt->execute();
                    $stmt->close();

                    $unreadQuery = "
                        SELECT c.chat_id, COUNT(m.message_id) AS unread_count
                        FROM chats c
                        LEFT JOIN messages m ON c.chat_id = m.chat_id
                        WHERE c.buyer_id = ?
                        AND m.sender_type = 'seller'
                        AND m.status != 'seen'
                        GROUP BY c.chat_id
                    ";
                    $unreadStmt = $conn->prepare($unreadQuery);
                    $unreadStmt->bind_param("i", $buyer_Id);
                    $unreadStmt->execute();
                    $unreadResult = $unreadStmt->get_result();

                    $unreadCounts = [];
                    while ($row = $unreadResult->fetch_assoc()) {
                        $unreadCounts[$row['chat_id']] = $row['unread_count'];
                    }
                    $unreadStmt->close();


                    $sql = "
                        SELECT 
                            c.chat_id,
                            MAX(m.sent_at) AS last_sent,
                            -- last message text
                            SUBSTRING_INDEX(
                                GROUP_CONCAT(m.message ORDER BY m.sent_at DESC SEPARATOR '||'),
                                '||',
                                1
                            ) AS last_message,
                            -- last sender type
                            SUBSTRING_INDEX(
                                GROUP_CONCAT(m.sender_type ORDER BY m.sent_at DESC SEPARATOR '||'),
                                '||',
                                1
                            ) AS last_sender,
                            s.seller_firstname AS firstname,
                            s.seller_middleinitial AS middleinitial,
                            s.seller_lastname AS lastname,
                            s.seller_profileimage AS profileimage
                        FROM chats c
                        LEFT JOIN messages m ON c.chat_id = m.chat_id
                        LEFT JOIN seller s ON (c.seller_id = s.seller_id)
                        WHERE c.buyer_id = $buyer_Id
                        GROUP BY c.chat_id
                        ORDER BY last_sent DESC;
                        ";

                    $result = $conn->query($sql);

                    if ($result->num_rows > 0) {
                        while ($row = $result->fetch_assoc()) {

                            $chatData = htmlspecialchars(json_encode([
                                'chat_id'   => $row['chat_id'],
                                'firstname' => $row['firstname'],
                                'middle'    => $row['middleinitial'],
                                'lastname'  => $row['lastname'],
                                'image'     => $row['profileimage']
                            ]));
                            $lastMessage = $row['last_message'] ?? '';
                            if (!$lastMessage || trim($lastMessage) === '') {
                                $lastMessage = "No messages yet.";
                            } elseif ($row['last_sender'] === 'buyer') {
                                $lastMessage = "You: " . $lastMessage;
                            }

                            $unreadCount = isset($unreadCounts[$row['chat_id']]) ? $unreadCounts[$row['chat_id']] : 0;
                            $unreadClass = $unreadCount > 0 ? 'unread' : '';

                            echo "<div class='chats $unreadClass' data-chat-id='{$row['chat_id']}' data-chat='$chatData' onclick='openChat(this)'>";
                            echo "<img class='chat-image' src='../../" . htmlspecialchars($row['profileimage']) . "' alt='Image'>";
                            echo "<div class='chat-info'>";
                            echo "<h1 class='names'>" . htmlspecialchars($row['firstname']) . " " . htmlspecialchars($row['lastname']) . "</h1>";
                            echo "<p class='preview-msg'>" . htmlspecialchars($lastMessage) . "</p>";
                            echo "</div>";

                            if ($unreadCount > 0) {
                                echo "<span class='unread-badge'>$unreadCount</span>";
                            }

                            echo "</div>";
                        }
                    } else {
                        echo "<p style='color: white; margin-left: 20px; font-size: 20px;'>No available chats.</p>";
                    }

                    $conn->close();
                    ?>
                </div>
            </div>
            <div class="send_feedback">
                <div id="userDetailPanel" class="user-detail-panel">
                    <div class="user-container">
                        <img id="detail-image" src="img/profile.png" alt="Profile">
                        <h2 id="detail-firstname"></h2>
                        <h2 id="detail-middleinit"></h2>
                        <h2 id="detail-lastname"></h2>
                    </div>
                    <div class="chat-thread" id="chatThread"></div>
                    <div class="submit-message">
                        <form id="chatForm">
                            <textarea id="chat-message" name="chat_message" placeholder="Type a message"></textarea>
                            <input type="hidden" id="chat_id" name="chat_id">
                            <input type="hidden" id="sender_type" name="sender_type" value="buyer">
                            <input type="hidden" id="user_id" name="user_id" value="<?php echo $buyer_Id; ?>">
                            <button type="submit" class="fa fa-send"></button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>

<script>
    window.addEventListener('DOMContentLoaded', () => {
        const urlParams = new URLSearchParams(window.location.search);
        const chatIdFromURL = urlParams.get('chat_id');

        if (chatIdFromURL) {
            const chatElement = document.querySelector(`.chats[data-chat-id="${chatIdFromURL}"]`);
            if (chatElement) openChat(chatElement);
        }
    });

    let currentChatEl = null;
    let refreshInterval = null;

    const chatForm = document.getElementById("chatForm");
    const textarea = document.getElementById("chat-message");

    // ✅ Send message on submit
    chatForm.addEventListener("submit", function(e) {
        e.preventDefault();

        const formData = new FormData(this);
        const chatId = formData.get("chat_id");

        fetch("buyer_send_messages.php", {
                method: "POST",
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === "success") {
                    const chatThread = document.getElementById("chatThread");
                    const div = document.createElement("div");
                    div.classList.add("buyer-msg");
                    div.innerHTML = `<div class="chat-bubble">${data.message}</div>`;
                    chatThread.appendChild(div);
                    chatThread.scrollTop = chatThread.scrollHeight;

                    // Update preview
                    const card = currentChatEl || document.querySelector(`.chats[data-chat-id="${chatId}"]`);
                    if (card) {
                        const preview = card.querySelector(".preview-msg");
                        if (preview) preview.textContent = "You: " + data.message;
                        document.getElementById("chatList").prepend(card);
                    }

                    textarea.value = "";
                    textarea.style.height = "auto";
                }
            });
    });

    // ✅ Press Enter to send, Shift + Enter to add newline
    textarea.addEventListener("keydown", function(e) {
        if (e.key === "Enter" && !e.shiftKey) {
            e.preventDefault();
            chatForm.dispatchEvent(new Event("submit"));
        }
    });

    // Auto resize textarea
    textarea.addEventListener("input", () => {
        textarea.style.height = 'auto';
        textarea.style.height = textarea.scrollHeight + 'px';
    });

    function openChat(element) {
        currentChatEl = element;

        const chatData = JSON.parse(element.dataset.chat);
        const chatId = chatData.chat_id;
        const basePath = "../../";
        const defaultImage = "./img/profile.png";
        const imagePath = chatData.image ? basePath + chatData.image.trim() : defaultImage;
        const badge = element.querySelector('.unread-badge');

        document.getElementById('detail-image').src = imagePath;
        document.getElementById('detail-firstname').innerText = chatData.firstname || "";
        document.getElementById('detail-middleinit').innerText = chatData.middle || "";
        document.getElementById('detail-lastname').innerText = chatData.lastname || "";
        document.getElementById('chat_id').value = chatId;

        document.getElementById('userDetailPanel').classList.add('active');

        if (refreshInterval) clearInterval(refreshInterval);
        loadMessages(chatId);
        refreshInterval = setInterval(() => loadMessages(chatId), 3000);

        element.classList.remove('unread');
        if (badge) badge.remove();
    }

    function loadMessages(chatId) {
        fetch('buyer_get_messages.php?chat_id=' + chatId)
            .then(res => res.json())
            .then(messages => {
                const panel = document.getElementById('userDetailPanel');
                const chatThread = document.getElementById('chatThread');
                chatThread.innerHTML = "";

                if (messages.length === 0) {
                    chatThread.innerHTML = `<p class='no-messages'>No messages yet.</p>`;
                } else {
                    messages.forEach(msg => {
                        const div = document.createElement('div');
                        div.classList.add(msg.sender_type === "buyer" ? "buyer-msg" : "seller-msg");

                        let seenDate = "";
                        if (msg.status === "seen" && msg.seen_at) {
                            const seenTime = new Date(msg.seen_at);
                            seenDate = `${seenTime.toLocaleDateString()} ${seenTime.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}`;
                        }

                        let statusIcon = "";
                        if (msg.sender_type === "buyer") {
                            if (msg.status === "pending") statusIcon = "🕓 Pending";
                            else if (msg.status === "delivered") statusIcon = "✓✓ Delivered";
                            else if (msg.status === "seen") statusIcon = `👁️ Seen on ${seenDate}`;
                        }

                        div.innerHTML = `
                        <img src="${msg.profileimage || './img/profile.png'}" class="chat-avatar" title="${msg.firstname || 'User'}">
                        <div class="chat-bubble">${msg.message}</div>
                        ${msg.sender_type === 'buyer' && statusIcon ? `<div class="msg-status">${statusIcon}</div>` : ''}
                    `;
                        chatThread.appendChild(div);
                    });
                }

                panel.classList.add('active');
                chatThread.scrollTop = chatThread.scrollHeight;
            });
    }
</script>