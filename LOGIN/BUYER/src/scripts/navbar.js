/* scripts/navbar.js */
// ============================================================
// CLIENT-SIDE SEARCH for Dashboard & Products (like myitems.php)
// ============================================================
(function () {
  const input = document.getElementById('searchInput');
  const form = document.getElementById('searchForm');
  
  if (!input) return;

  // Prevent form submission - we're doing client-side filtering
  if (form) {
    form.addEventListener('submit', (e) => {
      e.preventDefault();
    });
  }

  let searchTimeout;
  let allProducts = [];
  
  // Initialize products array on page load
  function initProducts() {
    // For dashboard.php - get product cards
    const dashboardProducts = document.querySelectorAll('.product-card');
    
    // For products page - get product items
    const productPageItems = document.querySelectorAll('.product-item, .product-card, [data-product-id]');
    
    // Use whichever exists
    allProducts = Array.from(dashboardProducts.length > 0 ? dashboardProducts : productPageItems);
  }

  function performSearch() {
    const searchTerm = input.value.toLowerCase().trim();
    let visibleCount = 0;

    allProducts.forEach(product => {
      // Get product data from various possible sources
      const productName = (
        product.getAttribute('data-name') ||
        product.querySelector('.product-name, .item-name, h3, h4')?.textContent ||
        ''
      ).toLowerCase();
      
      const productDescription = (
        product.querySelector('.product-description, .description, p')?.textContent ||
        ''
      ).toLowerCase();
      
      const productCategory = (
        product.getAttribute('data-category') ||
        product.querySelector('.category, .product-category')?.textContent ||
        ''
      ).toLowerCase();
      
      const productType = (
        product.getAttribute('data-type') ||
        product.querySelector('.type, .product-type')?.textContent ||
        ''
      ).toLowerCase();
      
      // Check if search term matches
      const matches = productName.includes(searchTerm) || 
                     productDescription.includes(searchTerm) || 
                     productCategory.includes(searchTerm) ||
                     productType.includes(searchTerm);
      
      if (matches) {
        product.style.display = '';
        visibleCount++;
      } else {
        product.style.display = 'none';
      }
    });

    // Update product count if element exists
    const countElement = document.querySelector('.product-count, .items-count, #productCount');
    if (countElement) {
      countElement.textContent = `Products (${visibleCount})`;
    }

    // Show/hide empty state
    const emptyState = document.querySelector('.empty-state, .no-results');
    if (emptyState) {
      if (visibleCount === 0) {
        emptyState.style.display = 'flex';
        if (searchTerm) {
          const heading = emptyState.querySelector('h3, h2');
          const paragraph = emptyState.querySelector('p');
          if (heading) heading.textContent = 'No products found';
          if (paragraph) paragraph.textContent = `No products match "${searchTerm}"`;
        }
      } else {
        emptyState.style.display = 'none';
      }
    }

    // Show custom "no results" message if no empty-state exists
    if (visibleCount === 0 && !emptyState && searchTerm) {
      let noResultsMsg = document.getElementById('noResultsMessage');
      if (!noResultsMsg) {
        noResultsMsg = document.createElement('div');
        noResultsMsg.id = 'noResultsMessage';
        noResultsMsg.className = 'no-results-message';
        noResultsMsg.innerHTML = `
          <h3>No products found</h3>
          <p>No products match "${searchTerm}"</p>
        `;
        noResultsMsg.style.cssText = 'text-align: center; padding: 40px; color: #666;';
        
        // Insert after products container
        const container = document.querySelector('.products-grid, .product-list, .items-grid');
        if (container && container.parentNode) {
          container.parentNode.insertBefore(noResultsMsg, container.nextSibling);
        }
      } else {
        noResultsMsg.style.display = 'block';
        noResultsMsg.querySelector('p').textContent = `No products match "${searchTerm}"`;
      }
    } else {
      const noResultsMsg = document.getElementById('noResultsMessage');
      if (noResultsMsg) {
        noResultsMsg.style.display = 'none';
      }
    }
  }

  // Debounced search on keyup (500ms delay)
  input.addEventListener('keyup', () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(performSearch, 500);
  });

  // Immediate search on Enter key
  input.addEventListener('keypress', (e) => {
    if (e.key === 'Enter') {
      e.preventDefault();
      clearTimeout(searchTimeout);
      performSearch();
    }
  });

  // Clear search function
  window.clearSearch = function() {
    input.value = '';
    performSearch();
  };

  // Initialize on page load
  document.addEventListener('DOMContentLoaded', () => {
    initProducts();
    
    // Update initial count
    const countElement = document.querySelector('.product-count, .items-count, #productCount');
    if (countElement && allProducts.length > 0) {
      countElement.textContent = `Products (${allProducts.length})`;
    }
  });

  // Re-initialize if products are dynamically loaded
  const observer = new MutationObserver(() => {
    const newProductCount = document.querySelectorAll('.product-card, .product-item').length;
    if (newProductCount !== allProducts.length) {
      initProducts();
    }
  });

  // Observe the products container for changes
  const productsContainer = document.querySelector('.products-grid, .product-list, .items-grid, main');
  if (productsContainer) {
    observer.observe(productsContainer, { childList: true, subtree: true });
  }
})();

// ------- Helpers to open/close modals -------
// ------- Helpers to open/close modals with accessibility -------
function openModal(el) {
  if (!el) return;

  el.style.display = 'flex';
  el.removeAttribute('aria-hidden'); // ✅ Modal visible for screen readers
  el.removeAttribute('inert');      // ✅ Interactive again

  // ✅ Focus on the first interactive element in the modal
  const focusable = el.querySelector('[autofocus], button, input, select, textarea, a[href]');
  focusable?.focus();
}

function closeModal(el) {
  if (!el) return;

  el.style.display = 'none';
  el.setAttribute('aria-hidden', 'true'); // ✅ Hide from assistive tech
  el.setAttribute('inert', '');          // ✅ Prevent focus & interaction
}

// ------- Account Settings modal (view) -------
(function () {
  const profileIcon = document.getElementById('profileIcon');
  const profileModal = document.getElementById('profileModal');
  const closeBtn = document.getElementById('closeProfileModal');

  profileIcon?.addEventListener('click', () => openModal(profileModal));
  closeBtn?.addEventListener('click', () => closeModal(profileModal));
  profileModal?.addEventListener('click', (e) => { if (e.target === profileModal) closeModal(profileModal); });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeModal(profileModal); });
})();

// ------- Edit Account modal -------
(function () {
  const editBtn = document.getElementById('editAccountBtn');
  const profileModal = document.getElementById('profileModal');
  const editModal = document.getElementById('editAccountModal');
  const closeEdit = document.getElementById('closeEditModal');
  const backFromEdit = document.getElementById('backFromEditBtn');

  editBtn?.addEventListener('click', () => {
    closeModal(profileModal);
    openModal(editModal);
  });
  closeEdit?.addEventListener('click', () => closeModal(editModal));
  backFromEdit?.addEventListener('click', () => {
    closeModal(editModal);
    openModal(profileModal);
  });
  editModal?.addEventListener('click', (e) => { if (e.target === editModal) closeModal(editModal); });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeModal(editModal); });
})();

// ------- Change Avatar: open picker + live preview -------
(function () {
  const btn = document.getElementById('changeAvatarBtn');
  const input = document.getElementById('avatarInput');

  const previews = [
    document.getElementById('avatarPreview'), // edit modal
    document.getElementById('profileImg'),    // view modal
    document.getElementById('profileIcon')    // navbar thumb
  ].filter(Boolean);

  btn?.addEventListener('click', () => input?.click());
  input?.addEventListener('change', (e) => {
    const file = e.target.files && e.target.files[0];
    if (!file) return;
    const url = URL.createObjectURL(file);
    previews.forEach(img => img.src = url);
  });
})();

// Show alert banner with the given message and hide it after 5 seconds
function showAlert(message) {
    const alertBanner = document.getElementById('alertBanner');
    const alertMessage = document.getElementById('alertMessage');
    
    alertMessage.textContent = message;  // Set the message text
    alertBanner.style.display = 'block'; // Show the banner
    alertBanner.style.opacity = 1; // Ensure full opacity when it's shown

    // Automatically hide the banner after 5 seconds (with fade-out effect)
    setTimeout(() => {
        alertBanner.style.opacity = 0; // Fade out the banner
        // After the fade-out transition is complete, hide the banner
        setTimeout(() => {
            alertBanner.style.display = 'none'; // Hide the banner
        }, 400); // Match the fade-out time (0.5s)
    }, 4000); // Time before it starts fading out (5 seconds)
}

// // Close the alert banner when the user clicks the close button
// function closeAlert() {
//     const alertBanner = document.getElementById('alertBanner');
//     alertBanner.style.opacity = 0;  // Fade out the banner
//     setTimeout(() => {
//         alertBanner.style.display = 'none';  // Hide the banner after fade-out
//     }, 500);  // Match the fade-out time (0.5s)
// }

// ------- Form Validation: contact number and password -------

(function () {
    const form = document.getElementById('editAccountForm');
    const phone = document.getElementById('contactnumber');
    const password = document.getElementById('password');

    // Validate phone number format
    phone.addEventListener('input', () => {
    let digits = phone.value.replace(/\D/g, '');

    // Ensure starts with 09
    if (!digits.startsWith('0')) digits = '0' + digits;

    // Limit to PH full number
    digits = digits.slice(0, 11);

    phone.value = digits;
});

    // Validate on form submission
    form?.addEventListener('submit', (e) => {
        // Check if the phone number is valid
        if (!/^(\+63|0)[9][0-9]{9}$/.test(phone.value)) {
            e.preventDefault();  // Prevent form submission
            showAlert('Please enter a valid Philippine phone number starting with +63 or 09 (11 digits).');
            phone.focus();
            return;
        }

        // Check if the password contains at least one special character
        if (password.value && !/[!@#$%^&*(),.?":{}|<>]/.test(password.value)) {
            e.preventDefault();  // Prevent form submission
            showAlert('Password must contain at least one special character.');
            password.focus();
            return;
        }
    });
})();
