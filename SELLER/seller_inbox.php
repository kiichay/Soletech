<!--<p?hp
session_start();

// Check if seller is logged in
if (!isset($_SESSION['seller_id'])) {
    header("Location: login.php"); // redirect if not logged in
    exit;
}

$seller_id = $_SESSION['seller_id'];
?> -->

<!DOCTYPE html>
<html>
<head>
<link rel="stylesheet" href="/SELLER/CSS/seller_inbox.css">
<link href='https://fonts.googleapis.com/css?family=Poppins' rel='stylesheet'>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>
   <!-- <div class="bar-home">
        <h1>Messages</h1>
        <i class="fa fa-user-circle-o" style="font-size:70px"></i>
    </div> -->

    <div class="nav-bar">
        <img src="/CAPSTONE PROJECT/images/logo.png" alt="Logo" style="width: 15vw; height: fit-content;">
        <a href="seller_inbox.php" class="active">Inbox</a>
        <a href="admin_logout.php" style="position: absolute; bottom: 5%; padding-right: 40%;">Logout</a>
    </div>

    <div class="inbox_messages">            
      <div class="search-box">
        <input type="text" placeholder="Search">
        <i class="fa fa-search"></i>
      </div>
        <div class="received_messages">
            <div class="chat-list" id="chatList">
  <?php
//session_start();
$userId = 1;

$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Determine logged-in user
/*if (isset($_SESSION['seller_id'])) {
    $userType = 'seller';
    $userId   = intval($_SESSION['seller_id']);
    $whereClause = "c.seller_id = $userId";
} else {
    // No user logged in
    echo "<p style='color: white; margin-left: 20px; font-size: 20px;'>No available chats.</p>";
    exit;
} */
$whereClause = "c.seller_id = $userId";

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

    COALESCE(b.buyer_firstname, s.seller_firstname) AS firstname,
    COALESCE(b.buyer_middleinitial, s.seller_middleinitial) AS middleinitial,
    COALESCE(b.buyer_lastname, s.seller_lastname) AS lastname,
    COALESCE(b.buyer_profileimage, s.seller_profileimage) AS profileimage

FROM chats c
JOIN messages m ON c.chat_id = m.chat_id
LEFT JOIN buyer b ON (c.buyer_id = b.buyer_id)
LEFT JOIN seller s ON (c.seller_id = s.seller_id)
WHERE $whereClause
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
        if ($row['last_sender'] === 'seller') {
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
                    <input type="hidden" id="sender_type" name="sender_type" value="seller">
                    <input type="hidden" id="user_id" name="user_id" value="1">
                    <button type="submit" class="fa fa-send"></button>
                </form>
            </div>
        </div>
    </div>

    </div>
</body>
</html>

<script>
let currentChatEl = null; // keep the clicked chat card element

document.getElementById("chatForm").addEventListener("submit", function(e) {
  e.preventDefault();

  const formData = new FormData(this);

  fetch("send_messages.php", { method: "POST", body: formData })
    .then(res => res.json())
    .then(data => {
      if (data.status === "success") {
        // append to thread
        const chatThread = document.getElementById("chatThread");
        const div = document.createElement("div");
        div.classList.add(data.sender_type === "buyer" ? "buyer-msg" : "seller-msg");
        div.innerHTML = `
          <div class="chat-bubble">
            ${data.message}
          </div>
        `;
        chatThread.appendChild(div);

        // update preview in left list
        const chatId = document.getElementById("chat_id").value;
        // Prefer the element we already clicked (more reliable)
        const card = currentChatEl || document.querySelector(`.chats[data-chat-id="${chatId}"]`);
        if (card) {
          const preview = card.querySelector(".preview-msg");
          if (preview) preview.textContent = data.message;
          // move this chat to top like Messenger
          const chatList = document.getElementById("chatList");
          chatList.prepend(card);
        }

        // clear input + scroll
        document.getElementById("chat-message").value = "";
        chatThread.scrollTop = chatThread.scrollHeight;
      }
    });
});

function openChat(element) {
  currentChatEl = element; // remember which card is open

  const chatData = JSON.parse(element.dataset.chat);
  const chatId = chatData.chat_id;

  document.getElementById('detail-firstname').innerText = chatData.firstname;
  document.getElementById('detail-middleinit').innerText = chatData.middle;
  document.getElementById('detail-lastname').innerText = chatData.lastname;
  document.getElementById('detail-image').src = chatData.image;

  // Set hidden chat_id in the form
  document.getElementById('chat_id').value = chatId;

  fetch('get_messages.php?chat_id=' + chatId)
    .then(res => res.json())
    .then(messages => {
      const panel = document.getElementById('userDetailPanel');
      const chatThread = document.getElementById('chatThread');
      chatThread.innerHTML = "";

      messages.forEach(msg => {
        const div = document.createElement('div');
        div.classList.add(msg.sender_type === "buyer" ? "buyer-msg" : "seller-msg");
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

