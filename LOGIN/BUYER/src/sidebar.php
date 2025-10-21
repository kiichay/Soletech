<!-- Include Sidebar -->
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
        <img src="./img/inbox.png" alt="Inbox" class="icon" /> Inbox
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