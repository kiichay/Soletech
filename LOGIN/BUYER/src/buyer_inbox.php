<!--<p?hp
//session_start();

// Check if buyer is logged in
/*if (!isset($_SESSION['buyer_id'])) {
    header("Location: login.php"); // redirect if not logged in
    exit;
}

$buyer_id = $_SESSION['buyer_id'];
?> -->
<!DOCTYPE html>
<html>
<head>
<link rel="stylesheet" href="/SELLER/CSS/buyer_inbox.css">
<link href='https://fonts.googleapis.com/css?family=Poppins' rel='stylesheet'>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>
    <div class="nav-bar">
        <img src="/CAPSTONE PROJECT/images/logo.png" alt="Logo" style="width: 15vw; height: fit-content;">
        <a href="buyer_inbox.php" class="active">Inbox</a>
        <a href="buyer_logout.php" style="position: absolute; bottom: 5%; padding-right: 40%;">Logout</a>
    </div>

    <div class="inbox_messages">
            <div class="search-box">
                <input type="text" placeholder="Search">
                <i class="fa fa-search"></i>
            </div>
        <div class="received_messages">
            <div class="chat-list" id="chatList">
<?php

$userId = 7;
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}


$whereClause = "c.buyer_id = $userId";

$sql = "
   SELECT 
    c.chat_id,
    MAX(m.sent_at) AS last_sent,

    -- Get last message text
    SUBSTRING_INDEX(
        GROUP_CONCAT(m.message ORDER BY m.sent_at DESC SEPARATOR '||'),
        '||', 1
    ) AS last_message,

    -- Get last sender type (buyer or seller)
    SUBSTRING_INDEX(
        GROUP_CONCAT(m.sender_type ORDER BY m.sent_at DESC SEPARATOR '||'),
        '||', 1
    ) AS last_sender,

    s.seller_firstname  AS firstname,
    s.seller_middleinitial AS middleinitial,
    s.seller_lastname   AS lastname,
    s.seller_profileimage AS profileimage
FROM chats c
JOIN messages m ON c.chat_id = m.chat_id
LEFT JOIN seller s ON c.seller_id = s.seller_id
WHERE c.buyer_id = $userId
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
            'image'     => './uploads/' . $row['profileimage']
        ]));

        $lastMessage = $row['last_message'];
        if ($row['last_sender'] === 'buyer') {
            $lastMessage = "You: " . $lastMessage;
}


        echo "<div class='chats' data-chat-id='{$row['chat_id']}' data-chat='$chatData' onclick='openChat(this)'>";
        echo "<img class='chat-image' src='./uploads/" . htmlspecialchars($row['profileimage']) . "' alt='Image'>";
        echo "<h1 class='names'>" . htmlspecialchars($row['firstname']) . " " . htmlspecialchars($row['lastname']) . "</h1>";
        echo "<p class='preview-msg'>" . htmlspecialchars($lastMessage) . "</p>";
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
            <div id="userDetailPanel" class="user-detail-panel" style="display:none;">
                <div class="user-container">
                    <img id="detail-image" src="" alt="Profile">
                    <h2 id="detail-firstname"></h2>
                    <h2 id="detail-middleinit"></h2>
                    <h2 id="detail-lastname"></h2>
                </div>
                <div class="chat-thread" id="chatThread"></div>
                <div class="submit-message">
                    <form id="chatForm">
                        <input type="text" id="chat-message" name="chat_message" placeholder="Type a message">
                        <input type="hidden" id="chat_id" name="chat_id">
                        <input type="hidden" id="sender_type" name="sender_type" value="buyer">
                        <input type="hidden" id="user_id" name="user_id" value="2">
                        <button type="submit" class="fa fa-send"></button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

<script>
let currentChatEl = null;

document.getElementById("chatForm").addEventListener("submit", function(e) {
  e.preventDefault();

  const formData = new FormData(this);

  fetch("buyer_send_messages.php", { method: "POST", body: formData })
    .then(res => res.json())
    .then(data => {
      if (data.status === "success") {
        const chatThread = document.getElementById("chatThread");
        const div = document.createElement("div");
        div.classList.add(data.sender_type === "seller" ? "seller-msg" : "buyer-msg");
        div.innerHTML = `
          <div class="chat-bubble">${data.message}</div>
        `;
        chatThread.appendChild(div);

        const chatId = document.getElementById("chat_id").value;
        const card = currentChatEl || document.querySelector(`.chats[data-chat-id="${chatId}"]`);
        if (card) {
          const preview = card.querySelector(".preview-msg");
          if (preview) preview.textContent = data.message;
          const chatList = document.getElementById("chatList");
          chatList.prepend(card);
        }

        document.getElementById("chat-message").value = "";
        chatThread.scrollTop = chatThread.scrollHeight;
      }
    });
});

function openChat(element) {
  currentChatEl = element;

  const chatData = JSON.parse(element.dataset.chat);
  const chatId = chatData.chat_id;

  document.getElementById('detail-firstname').innerText = chatData.firstname;
  document.getElementById('detail-middleinit').innerText = chatData.middle;
  document.getElementById('detail-lastname').innerText = chatData.lastname;
  document.getElementById('detail-image').src = chatData.image;

  document.getElementById('chat_id').value = chatId;

  fetch('buyer_get_messages.php?chat_id=' + chatId)
    .then(res => res.json())
    .then(messages => {
      const panel = document.getElementById('userDetailPanel');
      const chatThread = document.getElementById('chatThread');
      chatThread.innerHTML = "";

      messages.forEach(msg => {
        const div = document.createElement('div');
        div.classList.add(msg.sender_type === "seller" ? "seller-msg" : "buyer-msg");
        div.innerHTML = `
          <img src="./uploads/${msg.profileimage}" class="chat-avatar">
          <div class="chat-bubble">
            <strong>${msg.firstname}</strong><br>
            ${msg.message}
          </div>
        `;
        chatThread.appendChild(div);
      });

      panel.style.display = 'grid';
      chatThread.scrollTop = chatThread.scrollHeight;
    });
}
</script>
