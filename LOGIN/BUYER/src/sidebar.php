<!-- Include Sidebar -->

<?php

$current_buyer_id = $_SESSION['user_id'];

$unreadMessages = 0;

if (isset($pdo) && $pdo instanceof PDO) {
    // ✅ If the file uses PDO
    $unreadStmt = $pdo->prepare("
        SELECT COUNT(m.message_id) AS unread_messages
        FROM chats c
        LEFT JOIN messages m ON c.chat_id = m.chat_id
        WHERE c.buyer_id = ?
          AND m.sender_type = 'seller'
          AND m.status = 'Pending'
    ");
    $unreadStmt->execute([$current_buyer_id]);
    $unreadMessages = $unreadStmt->fetch(PDO::FETCH_ASSOC)['unread_messages'] ?? 0;
    $unreadStmt = null;

} elseif (isset($conn) && $conn instanceof mysqli) {
    // ✅ If the file uses MySQLi
    $unreadStmt = $conn->prepare("
        SELECT COUNT(m.message_id) AS unread_messages
        FROM chats c
        LEFT JOIN messages m ON c.chat_id = m.chat_id
        WHERE c.buyer_id = ?
          AND m.sender_type = 'seller'
          AND m.status = 'Pending'
    ");
    $unreadStmt->bind_param("i", $current_buyer_id);
    $unreadStmt->execute();
    $result = $unreadStmt->get_result();
    $row = $result->fetch_assoc();
    $unreadMessages = $row['unread_messages'] ?? 0;
    $unreadStmt->close();

} else {
    // ⚠️ No recognized connection found
    $unreadMessages = 0;
}
?>
<link href="./styles/sidebar.css" rel="stylesheet">

<!-- Hamburger Menu Button -->
<button class="menu-toggle" id="menuToggle" aria-label="Toggle menu">
  <span></span>
  <span></span>
  <span></span>
</button>

<!-- Overlay for mobile -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
  <div>
    <!-- Logo -->
    <div class="logo mb-10">
      <img src="./img/logo.png" alt="SoleTech Carcar" class="w-36 mx-auto" />
    </div>
    <!-- Nav -->
    <nav class="space-y-6">
      <a href="./buyer-dashboard.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'buyer-dashboard.php') ? 'active' : ''; ?>">
        <img src="./img/home.png" alt="Home" class="icon" /> Home
      </a>
      <a href="./buyer-products.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'buyer-products.php') ? 'active' : ''; ?>">
        <img src="./img/product.png" alt="Products" class="icon" /> Products
      </a>
      <a href="./buyer-checkout.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'buyer-checkout.php') ? 'active' : ''; ?>">
        <img src="./img/cart2.png" alt="Checkout" class="icon" /> Checkout
      </a>
      <a href="./buyer-inbox.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'buyer-inbox.php') ? 'active' : ''; ?>">
        <img src="./img/inbox.png" alt="Inbox" class="icon" /> Inbox <?php if ($unreadMessages > 0): ?>
          <span class="notification-badge"><?php echo $unreadMessages; ?></span>
        <?php endif; ?>
      </a>
      <a href="./buyer-delivery.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'buyer-delivery.php') ? 'active' : ''; ?>">
        <img src="./img/delivery.png" alt="Inbox" class="icon" /> Delivery
      </a>
    </nav>
  </div>
  <!-- Logout at bottom -->
  <a href="/LOGIN/logout.php" class="nav-link logout-link">
    <img src="./img/logout2.png" alt="Logout" class="icon" /> Logout
  </a>
</aside>

<script>
  // Mobile menu toggle functionality
  const menuToggle = document.getElementById('menuToggle');
  const sidebar = document.getElementById('sidebar');
  const sidebarOverlay = document.getElementById('sidebarOverlay');

  function toggleMenu() {
    menuToggle.classList.toggle('active');
    sidebar.classList.toggle('active');
    sidebarOverlay.classList.toggle('active');
  }

  menuToggle.addEventListener('click', toggleMenu);
  sidebarOverlay.addEventListener('click', toggleMenu);

  // Close sidebar when clicking on a nav link (mobile only)
  const navLinks = document.querySelectorAll('.nav-link');
  navLinks.forEach(link => {
    link.addEventListener('click', () => {
      if (window.innerWidth <= 768) {
        toggleMenu();
      }
    });
  });
</script>