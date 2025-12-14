<?php
session_start();
include '../../API/log_activity.php';
if (!isset($_SESSION['user_id'])) {
  header("Location: /LOGIN/login.php"); // redirect if not logged in
  exit;
}

logActivity(
    $_SESSION['user_id'],
    'seller',
    $_SESSION['username'] ?? 'Unknown',
    'Page Access',
    'Seller accessed inbox page',
    'Seller Inbox Page',
    'success'
);

$seller_Id = $_SESSION["user_id"];

// Database connection for profile
$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

try {
  $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
  $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
  die("Connection failed: " . $e->getMessage());
}

// Fetch seller profile data for header
$profileStmt = $conn->prepare("SELECT seller_username, seller_profileImage FROM seller WHERE seller_id = ?");
$profileStmt->execute([$seller_Id]);
$sellerProfile = $profileStmt->fetch(PDO::FETCH_ASSOC);

// GET UNREAD NOTIFICATION COUNT
$unreadStmt = $conn->prepare("SELECT COUNT(*) as unread_count FROM notifications WHERE seller_id = ? AND notif_status = 'unread'");
$unreadStmt->execute([$seller_Id]);
$unreadCount = $unreadStmt->fetch(PDO::FETCH_ASSOC)['unread_count'];

$unreadStmt = $conn->prepare("SELECT COUNT(m.message_id) AS unread_messages
			FROM chats c
			LEFT JOIN messages m ON c.chat_id = m.chat_id
			WHERE c.seller_id = ?
			  AND m.sender_type = 'buyer'
			  AND m.status = 'Pending'");
$unreadStmt->execute([$seller_Id]);
$unreadMessages = $unreadStmt->fetch(PDO::FETCH_ASSOC)['unread_messages'];

// Fix profile image path
$profileImage = 'images/profile.jpg'; // default
if ($sellerProfile && !empty($sellerProfile['seller_profileImage'])) {
  $profileImage = $sellerProfile['seller_profileImage'];
  if (strpos($profileImage, 'uploads/') === 0) {
    $profileImage = '../' . $profileImage;
  }
}

function canAccess($feature)
{
  $plan = $_SESSION['plan'] ?? 'Free'; // Default to Free

  $features = [
    'Free' => ['inventory', 'orders', 'message', 'create_item'],
    'Premium' => ['inventory', 'orders', 'message', 'create_item', 'statistics', 'designs'],
    'Enterprise' => ['inventory', 'orders', 'message', 'create_item', 'statistics', 'designs', 'unlimited_items']
  ];

  return in_array($feature, $features[$plan]);
}
// 
//disabled tools
$plan = $_SESSION['plan'] ?? 'Free';
$is_free = ($plan === 'Free');
?>

<!DOCTYPE html>
<html>

<head>
  <link rel="stylesheet" href="css/sidebar.css">
  <link rel="stylesheet" href="css/profile.css">
  <link rel="stylesheet" href="/LOGIN/SellerCodes/css/seller_inbox.css">
  <link href='https://fonts.googleapis.com/css?family=Poppins' rel='stylesheet'>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>

<body>
  <div class="notification-container" id="notificationContainer"></div>
  <div class="bar-home">
    <h1>Messages</h1>
    <div class="header-actions">
      <div class="profile-circle" onclick="openProfileModal()">
        <img src="<?php echo htmlspecialchars($profileImage); ?>" alt="Profile" class="profile-img">
      </div>
    </div>
  </div>

  <aside class="sidebar">
    <div class="logo">
      <img src="images/logo.png" alt="SoleTech Logo">
    </div>
    <nav class="menu">
      <ul>
        <li><a href="home.php">Home</a></li>
        <li><a href="myitems.php">My Items</a></li>
        <li><a href="inventory.php">Inventory</a></li>
        <li><a href="seller_inbox.php" class="active">Inbox
            <?php if ($unreadMessages > 0): ?>
              <span class="notification-badge"><?php echo $unreadMessages; ?></span>
            <?php endif; ?>
          </a></li>
        <li><a href="notification.php">Notification
            <?php if ($unreadCount > 0): ?>
              <span class="notification-badge"><?php echo $unreadCount; ?></span>
            <?php endif; ?>
          </a></li>
        <li><a href="orders.php">Orders</a></li>
        <li><a href="delivery.php">Delivery</a></li>
        <?php if (canAccess('designs')): ?>
          <li><a href="designs.php">Designs</a></li>
        <?php else: ?>
          <li class="disabled-feature"><a href="#" onclick="showNotification('Upgrade to access Designs'); return false;">Designs 🔒</a></li>
        <?php endif; ?>
        <li class="logout-item"><a href="/LOGIN/logout.php">Logout</a></li>
      </ul>
    </nav>
  </aside>

  <div class="inbox_messages">
    <div class="search-box">
      <input type="text" placeholder="Search">
      <i class="fa fa-search"></i>
    </div>
    <div style="display: flex; gap: 20px; flex-wrap: wrap; width: 100%;">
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
                                  SELECT chat_id FROM chats WHERE seller_id = ?
                                  )
                                  AND sender_type = 'buyer'
                                  AND status = 'pending'
                              ";

          $stmt = $conn->prepare($updateDelivered);
          $stmt->bind_param("i", $seller_Id);
          $stmt->execute();
          $stmt->close();

          $unreadQuery = "
                        SELECT c.chat_id, COUNT(m.message_id) AS unread_count
                        FROM chats c
                        LEFT JOIN messages m ON c.chat_id = m.chat_id
                        WHERE c.seller_id = ?
                        AND m.sender_type = 'buyer'
                        AND m.status != 'seen'
                        GROUP BY c.chat_id
                    ";
          $unreadStmt = $conn->prepare($unreadQuery);
          $unreadStmt->bind_param("i", $seller_Id);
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
              COALESCE(b.buyer_firstname, s.seller_firstname) AS firstname,
              COALESCE(b.buyer_middleinitial, s.seller_middleinitial) AS middleinitial,
              COALESCE(b.buyer_lastname, s.seller_lastname) AS lastname,
              COALESCE(b.buyer_profileimage, s.seller_profileimage) AS profileimage,
              b.account_status AS buyer_status
          FROM chats c
          LEFT JOIN messages m ON c.chat_id = m.chat_id
          LEFT JOIN buyer b ON (c.buyer_id = b.buyer_id)
          LEFT JOIN seller s ON (c.seller_id = s.seller_id)
          WHERE c.seller_id = $seller_Id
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
                'image'     => $row['profileimage'],
                'buyer_status' => $row['buyer_status'] ?? 'Active'
              ]));
              $lastMessage = $row['last_message'] ?? '';
              if (!$lastMessage || trim($lastMessage) === '') {
                $lastMessage = "No messages yet.";
              } elseif ($row['last_sender'] === 'seller') {
                $lastMessage = "You: " . $lastMessage;
              }

              $unreadCount = isset($unreadCounts[$row['chat_id']]) ? $unreadCounts[$row['chat_id']] : 0;
              $unreadClass = $unreadCount > 0 ? 'unread' : '';

              echo "<div class='chats $unreadClass' data-chat-id='{$row['chat_id']}' data-chat='$chatData' onclick='openChat(this)'>";
              echo "<img class='chat-image' src='../" . htmlspecialchars($row['profileimage']) . "' alt='Image'>";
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
            <img id="detail-image" src="./images/profile.jpg" alt="Profile">
            <h2 id="detail-firstname"></h2>
            <h2 id="detail-middleinit"></h2>
            <h2 id="detail-lastname"></h2>
          </div>
          <div class="chat-thread" id="chatThread"></div>
          <div class="submit-message">
            <form id="chatForm">
              <textarea id="chat-message" name="chat_message" placeholder="Type a message"></textarea>
              <input type="hidden" id="chat_id" name="chat_id">
              <input type="hidden" id="sender_type" name="sender_type" value="seller">
              <input type="hidden" id="user_id" name="user_id" value="<?php echo $seller_Id; ?>">
              <button type="submit" class="fa fa-send"></button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Include Profile Modal -->
  <?php include 'profile_modal.php'; ?>

  <script src="js/profile.js"></script>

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

  // Handle message sending
  document.getElementById("chatForm").addEventListener("submit", function(e) {
    e.preventDefault();

    const textarea = document.getElementById('chat-message');
    
    // ✅ PREVENT SUBMISSION IF TEXTAREA IS DISABLED
    if (textarea.disabled) {
        showNotification('Cannot send message. This user is unavailable.', 'error', 4000);
        return;
    }

    const formData = new FormData(this);
    const chatId = formData.get("chat_id");

    fetch("send_messages.php", {
        method: "POST",
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === "success") {
            // Append immediately without refresh
            const chatThread = document.getElementById("chatThread");
            const div = document.createElement("div");
            div.classList.add("seller-msg");
            div.innerHTML = `
                <div class="chat-bubble">${data.message}</div>
            `;
            chatThread.appendChild(div);
            chatThread.scrollTop = chatThread.scrollHeight;

            // Update preview + move to top
            const card = currentChatEl || document.querySelector(`.chats[data-chat-id="${chatId}"]`);
            if (card) {
                const preview = card.querySelector(".preview-msg");
                if (preview) preview.textContent = "You: " + data.message;
                document.getElementById("chatList").prepend(card);
            }

            // Clear message input
            textarea.value = "";
        } else if (data.status === "error") {
            showNotification(data.message || 'Failed to send message', 'error', 4000);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Network error. Please try again.', 'error', 4000);
    });
  });

  function openChat(element) {
    currentChatEl = element;

    const chatData = JSON.parse(element.dataset.chat);
    const chatId = chatData.chat_id;
    const buyerStatus = chatData.buyer_status || 'Active';
    const basePath = "../";
    const defaultImage = "./images/profile.jpg";
    const imagePath = chatData.image ? basePath + chatData.image.trim() : defaultImage;
    const badge = element.querySelector('.unread-badge');

    // Display profile image with hover name
    const imgEl = document.getElementById('detail-image');
    imgEl.src = imagePath;
    imgEl.alt = chatData.firstname + " " + chatData.lastname;
    imgEl.title = `${chatData.firstname} ${chatData.lastname}`; // tooltip
    document.getElementById('detail-firstname').innerText = chatData.firstname || "";
    document.getElementById('detail-middleinit').innerText = chatData.middle || "";
    document.getElementById('detail-lastname').innerText = chatData.lastname || "";
    document.getElementById('detail-image').src = imagePath || defaultImage;

    document.getElementById('chat_id').value = chatId;

    // ✅ CHECK IF BUYER IS INACTIVE
    const textarea = document.getElementById('chat-message');
    const submitButton = document.querySelector('#chatForm button[type="submit"]');
    
    if (buyerStatus === 'Inactive') {
        // Disable messaging
        textarea.disabled = true;
        textarea.placeholder = "⚠️ This user is unavailable. You cannot send messages.";
        textarea.style.backgroundColor = "#f5f5f5";
        textarea.style.color = "#999";
        textarea.style.cursor = "not-allowed";
        
        submitButton.disabled = true;
        submitButton.style.opacity = "0.5";
        submitButton.style.cursor = "not-allowed";
        
        // Show notification
        showNotification(
            `${chatData.firstname} ${chatData.lastname} has deactivated their account. You cannot send messages to this user.`,
            'warning',
            6000
        );
    } else {
        // Enable messaging
        textarea.disabled = false;
        textarea.placeholder = "Type a message";
        textarea.style.backgroundColor = "#fafafa";
        textarea.style.color = "#333";
        textarea.style.cursor = "text";
        
        submitButton.disabled = false;
        submitButton.style.opacity = "1";
        submitButton.style.cursor = "pointer";
    }

    // Show the detail panel
    document.getElementById('userDetailPanel').classList.add('active');

    // Start realtime refresh of messages
    if (refreshInterval) clearInterval(refreshInterval);
    loadMessages(chatId);
    refreshInterval = setInterval(() => loadMessages(chatId), 3000); // auto-refresh every 3s

    element.classList.remove('unread');
    if (badge) badge.remove();
  }

  function loadMessages(chatId) {
    fetch('get_messages.php?chat_id=' + chatId)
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
            div.classList.add(msg.sender_type === "seller" ? "seller-msg" : "buyer-msg");

            let seenDate = "";
            if (msg.status === "seen" && msg.seen_at) {
              const seenTime = new Date(msg.seen_at);
              seenDate = `${seenTime.toLocaleDateString()} ${seenTime.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}`;
            }

            let statusIcon = "";
            if (msg.sender_type === "seller") {
              if (msg.status === "pending") statusIcon = "🕓 Pending";
              else if (msg.status === "delivered") statusIcon = "✓✓ Delivered";
              else if (msg.status === "seen") statusIcon = `👁️ Seen on ${seenDate}`;
            }

            div.innerHTML = `
                    <img src="${msg.profileimage || './img/profile.png'}" class="chat-avatar" title="${msg.firstname || 'User'}">
                    <div class="chat-bubble">${msg.message}</div>
                    ${msg.sender_type === 'seller' && statusIcon ? `<div class="msg-status">${statusIcon}</div>` : ''}
                `;

            chatThread.appendChild(div);
          });
        }

        panel.classList.add('active');
        chatThread.scrollTop = chatThread.scrollHeight;
      });
  }

  const textarea = document.getElementById('chat-message');

  textarea.addEventListener("keydown", function(e) {
    if (e.key === "Enter" && !e.shiftKey) {
      e.preventDefault();
      chatForm.dispatchEvent(new Event("submit"));
    }
  });

  textarea.addEventListener('input', () => {
    textarea.style.height = 'auto';
    textarea.style.height = textarea.scrollHeight + 'px';
  });


  document.querySelector(".search-box input").addEventListener("keyup", function() {
    const query = this.value.toLowerCase().trim();
    const chats = document.querySelectorAll(".chats");

    chats.forEach(chat => {
      const name = chat.querySelector(".names")?.textContent.toLowerCase() || "";
      const preview = chat.querySelector(".preview-msg")?.textContent.toLowerCase() || "";

      // Match by name or last message
      if (name.includes(query) || preview.includes(query)) {
        chat.style.display = "flex";
      } else {
        chat.style.display = "none";
      }
    });
  });


  function getNotificationIcon(type) {
    const icons = {
      success: 'check-circle',
      error: 'times-circle',
      warning: 'exclamation-triangle',
      info: 'info-circle'
    };
    return icons[type] || 'bell';
  }

  function getNotificationTitle(type) {
    const titles = {
      success: 'Success',
      error: 'Error',
      warning: 'Warning',
      info: 'Information'
    };
    return titles[type] || 'Notification';
  }

  function showNotification(message, type = 'info', duration = 5000) {
    const container = document.getElementById('notificationContainer');

    // Create notification element
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
                <div class="notification-icon">
                    <i class="fas fa-${getNotificationIcon(type)}"></i>
                </div>
                <div class="notification-body">
                    <div class="notification-title">${getNotificationTitle(type)}</div>
                    <div class="notification-message">${message}</div>
                </div>
                <button class="notification-close" onclick="closeNotification(this.parentElement)">
                    <i class="fas fa-times"></i>
                </button>
                <div class="notification-progress" style="animation-duration: ${duration}ms;"></div>
            `;

    // Add to container
    container.appendChild(notification);

    // Trigger show animation
    setTimeout(() => {
      notification.classList.add('show');
    }, 10);

    // Auto remove
    const timeout = setTimeout(() => {
      closeNotification(notification);
    }, duration);

    // Store timeout for manual close
    notification.dataset.timeout = timeout;

    return notification;
  }

  function closeNotification(notification) {
    if (!notification) return;

    // Clear timeout if exists
    if (notification.dataset.timeout) {
      clearTimeout(parseInt(notification.dataset.timeout));
    }

    // Add hide animation
    notification.classList.add('hide');
    notification.classList.remove('show');

    // Remove from DOM after animation
    setTimeout(() => {
      if (notification.parentElement) {
        notification.remove();
      }
    }, 400);
  }
</script>