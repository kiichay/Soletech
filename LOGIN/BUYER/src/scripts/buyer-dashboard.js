// =====================================================
// DASHBOARD SYSTEM - COMPLETE FIXED VERSION WITH CHECKOUT
// =====================================================

// Global variables for modal functionality
let currentProductData = null;
let currentImageIndex = 0;
let productImages = [];
let selectedSize = null;
let selectedColor = null;
let isCustomColor = false;

// Cart system variables
window.cartData = window.cartData || {
    items: [],
    totals: { subtotal: 0, total: 0 },
    selectedItems: new Set()
};
const cartData = window.cartData;

// Global checkout variables
let checkoutItems = [];
const ADDRESS_STORAGE_KEY = 'checkout_saved_address';

// Debug logging utility
const log = (message, data = '') => {
    const timestamp = new Date().toISOString().substr(11, 8);
    console.log(`[${timestamp}] ${message}`, data);
};

// Utility function to escape HTML
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text.toString();
    return div.innerHTML;
}

// Toast notification system
function showToast(message, type = 'info') {
    console.log(`Toast (${type}): ${message}`);
    
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.textContent = message;
    
    const colors = {
        success: '#28a745',
        error: '#dc3545',
        info: '#007bff',
        warning: '#ffc107'
    };
    
    toast.style.cssText = `
        position: fixed; top: 20px; right: 20px; background: ${colors[type] || colors.info};
        color: white; padding: 12px 20px; border-radius: 6px; z-index: 99999;
        font-size: 14px; font-weight: 500; box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        animation: slideInRight 0.3s ease-out; max-width: 300px;
    `;
    
    // Add animation styles if not present
    if (!document.querySelector('#toast-styles')) {
        const style = document.createElement('style');
        style.id = 'toast-styles';
        style.textContent = `
            @keyframes slideInRight {
                from { transform: translateX(100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
            @keyframes slideOutRight {
                from { transform: translateX(0); opacity: 1; }
                to { transform: translateX(100%); opacity: 0; }
            }
        `;
        document.head.appendChild(style);
    }
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.animation = 'slideOutRight 0.3s ease-in forwards';
        setTimeout(() => toast.remove(), 300);
    }, 4000);
}

// =====================================================
// PERSISTENT ADDRESS STORAGE SYSTEM
// =====================================================

function setAddressCookie(name, value, days = 30) {
    const expires = new Date();
    expires.setTime(expires.getTime() + (days * 24 * 60 * 60 * 1000));
    document.cookie = `${name}=${encodeURIComponent(JSON.stringify(value))};expires=${expires.toUTCString()};path=/`;
}

function getAddressCookie(name) {
    const nameEQ = name + "=";
    const ca = document.cookie.split(';');
    for (let i = 0; i < ca.length; i++) {
        let c = ca[i];
        while (c.charAt(0) === ' ') c = c.substring(1, c.length);
        if (c.indexOf(nameEQ) === 0) {
            try {
                return JSON.parse(decodeURIComponent(c.substring(nameEQ.length, c.length)));
            } catch (e) {
                return null;
            }
        }
    }
    return null;
}

window.persistentAddressStorage = {
    save: function(addressData) {
        window.savedAddress = addressData;
        setAddressCookie(ADDRESS_STORAGE_KEY, addressData, 30);
        console.log('Address saved:', addressData);
    },
    
    load: function() {
        if (window.savedAddress) {
            return window.savedAddress;
        }
        
        const cookieAddress = getAddressCookie(ADDRESS_STORAGE_KEY);
        if (cookieAddress) {
            window.savedAddress = cookieAddress;
            return cookieAddress;
        }
        
        return null;
    },
    
    clear: function() {
        window.savedAddress = null;
        document.cookie = `${ADDRESS_STORAGE_KEY}=;expires=Thu, 01 Jan 1970 00:00:00 GMT;path=/`;
        console.log('Address cleared');
    }
};

// =====================================================
// INITIALIZATION
// =====================================================

document.addEventListener('DOMContentLoaded', () => {
    console.log('Dashboard initializing...');
    
    // Modal Elements
    const profileModal = document.getElementById("profileModal");
    const updateAccountModal = document.getElementById("updateAccountModal");
    const dashboardproductModal = document.getElementById("dashboardproductModal");

    // Button Elements
    const editButton = document.getElementById("editButton");
    const saveButton = document.getElementById("saveButton");
    const closeModal = document.getElementById("closeModal");
    const closeUpdateModal = document.getElementById("closeUpdateModal");
    const backButton = document.getElementById("backButton");

    // Setup cart system
    setupCartSystem();
    
    // Load cart count on initialization
    setTimeout(loadCartCount, 500);

    // Initialize address system
    initializeAddressSystem();

    // Profile modal event listeners
    if (editButton) {
        editButton.addEventListener('click', () => {
            updateAccountModal.style.display = "block";
        });
    }

    if (closeModal) {
        closeModal.addEventListener('click', () => {
            profileModal.style.display = "none";
        });
    }

    if (closeUpdateModal) {
        closeUpdateModal.addEventListener('click', () => {
            updateAccountModal.style.display = "none";
        });
    }

    if (backButton) {
        backButton.addEventListener('click', () => {
            updateAccountModal.style.display = "none";
            profileModal.style.display = "block";
        });
    }

    if (saveButton) {
        saveButton.addEventListener('click', () => {
            const firstName = document.getElementById("firstName").value;
            const lastName = document.getElementById("lastName").value;
            const address = document.getElementById("address").value;
            const contactNumber = document.getElementById("contactNumber").value;
            const email = document.getElementById("email").value;

            console.log({
                firstName,
                lastName,
                address,
                contactNumber,
                email
            });

            updateAccountModal.style.display = "none";
            profileModal.style.display = "block";
        });
    }

    // Close modals if clicked outside of them
    window.addEventListener('click', (event) => {
        if (profileModal && event.target === profileModal) {
            profileModal.style.display = "none";
        }
        if (updateAccountModal && event.target === updateAccountModal) {
            updateAccountModal.style.display = "none";
        }
        if (dashboardproductModal && event.target === dashboardproductModal) {
            closeDashboardProductModal();
        }
    });

    // Close modal with ESC key
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            if (dashboardproductModal && dashboardproductModal.style.display === 'block') {
                closeDashboardProductModal();
            }
            
            const cartModal = document.getElementById('cartViewModal');
            if (cartModal && cartModal.classList.contains('show')) {
                closeCartViewModal();
            }

            const checkoutModal = document.getElementById('checkoutModal');
            if (checkoutModal && checkoutModal.style.display !== 'none') {
                closeCheckoutModal();
            }
        }
    });
});

// Initialize address system
function initializeAddressSystem() {
    console.log('Initializing address system...');
    
    // Load regions when page loads
    setTimeout(() => {
        fetchRegions();
    }, 100);
    
    // Setup event listeners for address dropdowns
    setTimeout(() => {
        setupLocationEventListeners();
    }, 200);
    
    // Setup address form submission
    setTimeout(() => {
        setupAddressForm();
    }, 300);
    
    console.log('Address system initialized');
}

function setupAddressForm() {
    const addressForm = document.getElementById('addressForm');
    if (addressForm) {
        addressForm.onsubmit = function(e) {
            e.preventDefault();
            
            const fullName = document.getElementById('fullName')?.value?.trim();
            const phoneNumber = document.getElementById('phoneNumber')?.value?.trim();
            const region = document.getElementById('region')?.value;
            const province = document.getElementById('province')?.value;
            const city = document.getElementById('city')?.value;
            const barangay = document.getElementById('barangay')?.value;
            const postalCode = document.querySelector('input[name="postal_code"]')?.value?.trim();
            const streetAddress = document.querySelector('input[name="street_address"]')?.value?.trim();

            const missingFields = [];
            if (!fullName) missingFields.push('Full Name');
            if (!phoneNumber) missingFields.push('Phone Number');
            if (!region) missingFields.push('Region');
            if (!province) missingFields.push('Province');
            if (!city) missingFields.push('City');
            if (!barangay) missingFields.push('Barangay');
            if (!postalCode) missingFields.push('Postal Code');
            if (!streetAddress) missingFields.push('Street Address');

            if (missingFields.length > 0) {
                showToast(`Please fill in: ${missingFields.join(', ')}`, 'warning');
                return false;
            }

            const savedAddress = saveAddress();
            console.log('Address submitted and saved:', savedAddress);
            showToast('Address saved successfully!', 'success');
            
            return false;
        };
    }
}

// ====== PRODUCT MODAL FUNCTIONS ======

function openDashboardProductModal(productData) {
    console.log('Opening dashboard modal with data:', productData);
    
    const dashboardproductModal = document.getElementById('dashboardproductModal');
    if (!dashboardproductModal) {
        console.error('Product modal not found!');
        return;
    }
    
    currentProductData = productData;
    currentImageIndex = 0;
    
    // Parse images from JSON
    try {
        if (productData.shoe_image && productData.shoe_image !== 'undefined' && productData.shoe_image !== 'null') {
            const imageData = typeof productData.shoe_image === 'string' 
                ? JSON.parse(productData.shoe_image) 
                : productData.shoe_image;
            productImages = Array.isArray(imageData) ? imageData : [];
        } else {
            productImages = [];
        }
    } catch (e) {
        console.error('Error parsing product images:', e);
        productImages = [productData.shoe_image || './images/placeholder.jpg'];
    }
    
    // Fix image paths for display
    productImages = productImages.map(img => {
        if (img && img.startsWith('uploads/')) {
            return '../../SellerCodes/' + img;
        } else if (img && img.startsWith('./uploads/')) {
            return '../../SellerCodes/' + img.substring(2);
        }
        return img || './images/placeholder.jpg';
    });
    
    if (productImages.length === 0) {
        productImages = ['./images/placeholder.jpg'];
    }
    
    console.log('Processed images:', productImages);
    
    populateModalData(productData);
    
    dashboardproductModal.style.display = 'block';
    dashboardproductModal.classList.add('show');
    document.body.style.overflow = 'hidden';
    
    console.log('Dashboard modal opened successfully');
}

function closeDashboardProductModal() {
    const dashboardproductModal = document.getElementById('dashboardproductModal');
    if (!dashboardproductModal) return;
    
    dashboardproductModal.classList.remove('show');
    
    setTimeout(() => {
        dashboardproductModal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }, 300);
    
    // Reset state
    currentProductData = null;
    currentImageIndex = 0;
    productImages = [];
    selectedSize = null;
    selectedColor = null;
    isCustomColor = false;
    
    // Reset form elements
    const qtyInput = document.getElementById('quantity');
    if (qtyInput) qtyInput.value = 1;
    
    const customInput = document.querySelector('.customization-input');
    if (customInput) customInput.value = '';
    
    document.querySelectorAll('.color-option, .size-option').forEach(el => {
        el.classList.remove('active');
    });
}

function populateModalData(product) {
    console.log('Populating modal with product:', product);
    
    // Calculate prices
    const originalPrice = parseFloat(product.shoe_price) || 0;
    const salePercentage = parseFloat(product.shoe_sale) || 0;
    let currentPrice = originalPrice;
    
    if (salePercentage > 0) {
        const discountAmount = originalPrice * (salePercentage / 100);
        currentPrice = Math.round(originalPrice - discountAmount);
    }
    
    // Update modal content
    const modalProductName = document.getElementById('modalProductName');
    const modalProductDescription = document.getElementById('modalProductDescription');
    const modalMaterial = document.getElementById('modalMaterial');
    const modalCurrentPrice = document.getElementById('modalCurrentPrice');
    const modalOriginalPrice = document.getElementById('modalOriginalPrice');
    const modalRatingValue = document.getElementById('modalRatingValue');
    const modalRatingText = document.getElementById('modalRatingText');
    const modalStockQuantity = document.getElementById('modalStockQuantity');
    
    if (modalProductName) modalProductName.textContent = product.shoe_name || 'Product Name';
    if (modalProductDescription) modalProductDescription.innerHTML = `<p>${product.shoe_description || 'No description available.'}</p>`;
    
    // Update material
    if (modalMaterial) {
        const material = product.shoe_material;
        if (material && material !== 'null' && material !== 'undefined' && material.trim() !== '') {
            modalMaterial.textContent = material;
        } else {
            modalMaterial.textContent = 'Not specified';
        }
    }
    
    // Update prices
    if (modalCurrentPrice) modalCurrentPrice.textContent = `₱${currentPrice.toLocaleString()}`;
    
    if (modalOriginalPrice) {
        if (salePercentage > 0) {
            modalOriginalPrice.textContent = `₱${originalPrice.toLocaleString()}`;
            modalOriginalPrice.style.display = 'inline';
        } else {
            modalOriginalPrice.style.display = 'none';
        }
    }
    
    // Update rating
    if (modalRatingValue) modalRatingValue.textContent = product.average_rating ? parseFloat(product.average_rating).toFixed(1) : '0.0';
    if (modalRatingText) modalRatingText.textContent = `${product.total_sales_quantity || 0} Sold`;
    
    // Update stock
    if (modalStockQuantity) {
        const stockQuantity = parseInt(product.shoe_stock) || 0;
        modalStockQuantity.textContent = stockQuantity;
        
        const qtyInput = document.getElementById('quantity');
        if (qtyInput) {
            qtyInput.max = Math.min(stockQuantity, 99);
            if (stockQuantity === 0) {
                qtyInput.disabled = true;
                qtyInput.value = 0;
            } else {
                qtyInput.disabled = false;
                qtyInput.value = 1;
            }
        }
    }
    
    updateModalImages();
    updateColorOptions(product.shoe_color);
    updateSizeOptions(product.shoe_size);
    updateSellerInfo(product);
}

function updateModalImages() {
    const mainImage = document.getElementById('mainProductImage');
    const thumbnailContainer = document.getElementById('thumbnailContainer');
    
    if (!mainImage) return;
    
    mainImage.src = productImages[currentImageIndex];
    mainImage.onerror = function() {
        this.src = './images/placeholder.jpg';
    };
    
    if (!thumbnailContainer) return;
    
    thumbnailContainer.innerHTML = '';
    productImages.forEach((image, index) => {
        const thumbnail = document.createElement('div');
        thumbnail.className = `thumbnail ${index === currentImageIndex ? 'active' : ''}`;
        thumbnail.onclick = () => setActiveImage(index);
        
        const img = document.createElement('img');
        img.src = image;
        img.alt = `Product image ${index + 1}`;
        img.onerror = function() {
            this.src = './images/placeholder.jpg';
        };
        
        thumbnail.appendChild(img);
        thumbnailContainer.appendChild(thumbnail);
    });
    
    const prevBtn = document.querySelector('.nav-btn.prev');
    const nextBtn = document.querySelector('.nav-btn.next');
    
    if (prevBtn && nextBtn) {
        if (productImages.length <= 1) {
            prevBtn.style.display = 'none';
            nextBtn.style.display = 'none';
        } else {
            prevBtn.style.display = 'block';
            nextBtn.style.display = 'block';
        }
    }
}

function updateColorOptions(colorJson) {
    const colorContainer = document.getElementById('colorOptions');
    if (!colorContainer) return;
    
    colorContainer.innerHTML = '';
    
    if (!colorJson || colorJson === 'undefined' || colorJson === 'null') {
        // Add custom color option
        addCustomColorOption(colorContainer);
        return;
    }
    
    try {
        let colors = [];
        
        if (typeof colorJson === 'string') {
            colors = JSON.parse(colorJson);
        } else if (Array.isArray(colorJson)) {
            colors = colorJson;
        }
        
        if (!Array.isArray(colors) || colors.length === 0) {
            addCustomColorOption(colorContainer);
            return;
        }
        
        colors.forEach((color, index) => {
            const colorOption = document.createElement('div');
            colorOption.className = 'color-option';
            colorOption.style.backgroundColor = color;
            colorOption.title = color;
            colorOption.onclick = function() {
                selectColor(this, color, false);
            };
            colorContainer.appendChild(colorOption);
        });
        
        // Add custom color option at the end
        addCustomColorOption(colorContainer);
        
        // Select first color by default
        if (colors.length > 0) {
            const firstColor = colorContainer.firstChild;
            if (firstColor) {
                selectColor(firstColor, colors[0], false);
            }
        }
    } catch (e) {
        console.error('Error parsing colors:', e);
        addCustomColorOption(colorContainer);
    }
}

function addCustomColorOption(container) {
    const customDiv = document.createElement('div');
    customDiv.className = 'color-option custom-color-option';
    customDiv.style.cssText = `
        width: 40px; height: 40px; border: 3px dashed #654321; border-radius: 50%;
        margin: 5px; cursor: pointer; display: inline-flex; align-items: center;
        justify-content: center; background: linear-gradient(45deg, #f8f9fa 25%, transparent 25%),
        linear-gradient(-45deg, #f8f9fa 25%, transparent 25%),
        linear-gradient(45deg, transparent 75%, #f8f9fa 75%),
        linear-gradient(-45deg, transparent 75%, #f8f9fa 75%);
        background-size: 8px 8px; color: #654321; font-size: 8px; font-weight: bold;
        transition: all 0.3s ease; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    `;
    
    customDiv.innerHTML = `
        <div style="text-align: center; line-height: 1;">
            <div style="font-size: 12px;">🎨</div>
            <div style="font-size: 6px; margin-top: 2px;">CUSTOM</div>
        </div>
    `;
    
    customDiv.title = 'Request custom color - describe your preferred color in the customization box';
    customDiv.onclick = () => selectColor(customDiv, 'custom', true);
    
    container.appendChild(customDiv);
}

function selectColor(element, color, isCustom = false) {
    document.querySelectorAll('.color-option').forEach(el => {
        el.classList.remove('active');
        el.style.transform = '';
        el.style.boxShadow = '';
        el.style.border = '';
    });
    
    element.classList.add('active');
    selectedColor = color;
    isCustomColor = isCustom;
    
    if (isCustom) {
        element.style.transform = 'scale(1.15)';
        element.style.border = '4px solid #8B4513';
        element.style.boxShadow = '0 0 0 3px rgba(139, 69, 19, 0.3)';
        
        const customBox = document.querySelector('.customization-input');
        if (customBox) {
            customBox.placeholder = 'Describe your preferred custom color (e.g., "navy blue", "forest green", "burgundy red")...';
            customBox.style.borderColor = '#8B4513';
            customBox.focus();
        }
    } else {
        element.style.transform = 'scale(1.1)';
        element.style.border = '4px solid #654321';
        element.style.boxShadow = '0 0 0 2px rgba(101, 67, 33, 0.3)';
        
        const customBox = document.querySelector('.customization-input');
        if (customBox) {
            customBox.placeholder = 'Any special customization requests...';
            customBox.style.borderColor = '#e9ecef';
        }
    }
}

function updateSizeOptions(sizeJson) {
    const sizeContainer = document.getElementById('sizeOptions');
    if (!sizeContainer) return;
    
    sizeContainer.innerHTML = '';
    
    if (!sizeJson || sizeJson === 'undefined' || sizeJson === 'null') {
        sizeContainer.innerHTML = '<span style="color: #666; font-style: italic;">No sizes available</span>';
        return;
    }
    
    try {
        let sizes = [];
        
        if (typeof sizeJson === 'string') {
            sizes = JSON.parse(sizeJson);
        } else if (Array.isArray(sizeJson)) {
            sizes = sizeJson;
        }
        
        if (!Array.isArray(sizes) || sizes.length === 0) {
            sizeContainer.innerHTML = '<span style="color: #666; font-style: italic;">No sizes specified</span>';
            return;
        }
        
        sizes.sort((a, b) => parseFloat(a) - parseFloat(b));
        
        sizes.forEach(size => {
            const sizeOption = document.createElement('div');
            sizeOption.className = 'size-option';
            sizeOption.textContent = size;
            sizeOption.onclick = function() {
                selectSize(this, size);
            };
            sizeContainer.appendChild(sizeOption);
        });
    } catch (e) {
        console.error('Error parsing sizes:', e);
        sizeContainer.innerHTML = '<span style="color: #ff6b6b;">Error loading sizes</span>';
    }
}

function selectSize(element, size) {
    document.querySelectorAll('.size-option').forEach(el => {
        el.classList.remove('active');
    });
    
    element.classList.add('active');
    selectedSize = size;
}

// Image navigation functions
function previousImage() {
    if (currentImageIndex > 0) {
        currentImageIndex--;
        updateModalImages();
    }
}

function nextImage() {
    if (currentImageIndex < productImages.length - 1) {
        currentImageIndex++;
        updateModalImages();
    }
}

function setActiveImage(index) {
    currentImageIndex = index;
    updateModalImages();
}

// Quantity functions
function validateQuantity(input) {
    if (!currentProductData) return;
    
    let value = parseInt(input.value) || 1;
    const availableStock = parseInt(currentProductData.shoe_stock) || 0;
    const maxQuantity = Math.min(99, availableStock);
    
    if (availableStock === 0) {
        value = 0;
        input.disabled = true;
    } else {
        value = Math.max(1, Math.min(maxQuantity, value));
        input.disabled = false;
    }
    
    input.value = value;
    
    if (value >= availableStock && availableStock > 0) {
        showToast(`Only ${availableStock} items available in stock.`, 'warning');
    }
}

function increaseQuantity() {
    const qtyInput = document.getElementById('quantity');
    if (!qtyInput || !currentProductData) return;
    
    const currentValue = parseInt(qtyInput.value) || 1;
    const availableStock = parseInt(currentProductData.shoe_stock) || 0;
    const maxQuantity = Math.min(99, availableStock);
    
    if (availableStock === 0) {
        showToast('This item is out of stock.', 'warning');
        return;
    }
    
    if (currentValue < maxQuantity) {
        qtyInput.value = currentValue + 1;
    } else {
        showToast(`Only ${availableStock} items available in stock.`, 'warning');
    }
}

function decreaseQuantity() {
    const qtyInput = document.getElementById('quantity');
    if (!qtyInput) return;
    
    const currentValue = parseInt(qtyInput.value) || 1;
    const availableStock = parseInt(currentProductData?.shoe_stock) || 0;
    
    if (availableStock === 0) {
        qtyInput.value = 0;
        return;
    }
    
    qtyInput.value = Math.max(currentValue - 1, 1);
}

// Cart and purchase functions
function addToCart() {
    if (!currentProductData) {
        showToast('Product data not available', 'error');
        return;
    }
    
    // Validation
    if (currentProductData.shoe_color && currentProductData.shoe_color !== '[]' && !selectedColor) {
        showToast('Please select a color', 'warning');
        return;
    }
    
    if (currentProductData.shoe_size && currentProductData.shoe_size !== '[]' && !selectedSize) {
        showToast('Please select a size', 'warning');
        return;
    }
    
    const quantity = parseInt(document.getElementById('quantity')?.value) || 1;
    const availableStock = parseInt(currentProductData.shoe_stock) || 0;
    
    if (quantity > availableStock) {
        showToast(`Only ${availableStock} items available in stock`, 'warning');
        return;
    }
    
    if (isCustomColor) {
        const customBox = document.querySelector('.customization-input');
        if (!customBox || !customBox.value.trim()) {
            showToast('Please describe your custom color preference', 'warning');
            return;
        }
    }
    
    const customBox = document.querySelector('.customization-input');
    const customizationText = customBox?.value.trim() || '';
    
    // Calculate final price
    let finalPrice = parseFloat(currentProductData.shoe_price) || 0;
    const salePercentage = parseFloat(currentProductData.shoe_sale) || 0;
    if (salePercentage > 0) {
        finalPrice = finalPrice * (1 - salePercentage / 100);
    }
    
    const cartRequestData = {
        action: 'add_to_cart',
        shoe_id: currentProductData.shoe_id,
        product_name: currentProductData.shoe_name,
        product_price: Math.round(finalPrice),
        selected_color: isCustomColor ? 'Custom Color' : selectedColor,
        is_custom_color: isCustomColor ? 1 : 0,
        custom_color_details: isCustomColor ? customizationText : '',
        general_customization: isCustomColor ? '' : customizationText,
        selected_size: selectedSize,
        quantity: quantity
    };
    
    console.log('Adding to cart:', cartRequestData);
    
    fetch('./Backend/add-to-cart-process.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams(cartRequestData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('🛒 ' + data.message, 'success');
            updateCartCount(data.cart_count);
            setTimeout(() => {
                closeDashboardProductModal();
            }, 1500);
        } else {
            throw new Error(data.message || 'Failed to add item to cart');
        }
    })
    .catch(error => {
        console.error('Cart error:', error);
        showToast('❌ ' + error.message, 'error');
    });
}

function buyNow() {
    if (!currentProductData) {
        showToast('Product data not available', 'error');
        return;
    }
    
    // Same validation as addToCart
    if (currentProductData.shoe_color && currentProductData.shoe_color !== '[]' && !selectedColor) {
        showToast('Please select a color', 'warning');
        return;
    }
    
    if (currentProductData.shoe_size && currentProductData.shoe_size !== '[]' && !selectedSize) {
        showToast('Please select a size', 'warning');
        return;
    }
    
    const quantity = parseInt(document.getElementById('quantity')?.value) || 1;
    const availableStock = parseInt(currentProductData.shoe_stock) || 0;
    
    if (quantity > availableStock) {
        showToast(`Only ${availableStock} items available in stock`, 'warning');
        return;
    }
    
    if (isCustomColor) {
        const customBox = document.querySelector('.customization-input');
        if (!customBox || !customBox.value.trim()) {
            showToast('Please describe your custom color preference', 'warning');
            return;
        }
    }
    
    const customBox = document.querySelector('.customization-input');
    const customizationText = customBox?.value.trim() || '';
    
    // Calculate final price with wholesale discount
    let finalPrice = parseFloat(currentProductData.shoe_price) || 0;
    const salePercentage = parseFloat(currentProductData.shoe_sale) || 0;
    
    if (salePercentage > 0) {
        finalPrice = finalPrice * (1 - salePercentage / 100);
    }
    
    // Apply wholesale discount if applicable
    const wholesaleInfo = calculateWholesaleDiscount(quantity, finalPrice);
    finalPrice = wholesaleInfo.finalPrice;
    
    // Create checkout item
    const buyNowItem = {
        cart_item_id: `buynow_${Date.now()}`,
        product_id: currentProductData.shoe_id,
        shoe_id: currentProductData.shoe_id,
        product_name: currentProductData.shoe_name,
        product_price: Math.round(finalPrice),
        original_price: Math.round(parseFloat(currentProductData.shoe_price)),
        product_image: productImages[0],
        selected_size: selectedSize,
        selected_color: isCustomColor ? 'Custom Color' : selectedColor,
        is_custom_color: isCustomColor ? 1 : 0,
        custom_color_details: isCustomColor ? customizationText : '',
        general_customization: isCustomColor ? '' : customizationText,
        special_request: customizationText,
        quantity: quantity,
        sale_discount: salePercentage,
        wholesale_discount: wholesaleInfo.discount,
        item_subtotal: Math.round(finalPrice) * quantity
    };
    
    window.checkoutItems = [buyNowItem];
    checkoutItems = [buyNowItem];
    
    showToast('Preparing checkout...', 'info');
    setTimeout(() => {
        closeDashboardProductModal();
        setTimeout(() => {
            openCheckoutModal();
        }, 300);
    }, 500);
}

// Wholesale discount calculator
function calculateWholesaleDiscount(quantity, basePrice) {
    let discountPercent = 0;
    
    const discountTiers = [
        { minQty: 50, discount: 25 },
        { minQty: 30, discount: 15 },
        { minQty: 20, discount: 10 },
        { minQty: 10, discount: 5 }
    ];
    
    for (const tier of discountTiers) {
        if (quantity >= tier.minQty) {
            discountPercent = tier.discount;
            break;
        }
    }
    
    const finalPrice = discountPercent > 0 ? basePrice * (1 - discountPercent / 100) : basePrice;
    
    return {
        discount: discountPercent,
        finalPrice: finalPrice,
        originalPrice: basePrice,
        savings: basePrice - finalPrice
    };
}

// =====================================================
// CART SYSTEM
// =====================================================

function setupCartSystem() {
    const cartIcon = document.getElementById('cartIcon');
    const cartWrapper = document.querySelector('.cart-icon-wrapper');
    
    if (cartIcon) {
        cartIcon.addEventListener('click', function(e) {
            e.preventDefault();
            openCartModal();
        });
    }
    
    if (cartWrapper) {
        cartWrapper.addEventListener('click', function(e) {
            e.preventDefault();
            openCartModal();
        });
    }

    // Setup checkout button functionality
    setTimeout(setupCheckoutButton, 1000);
}

function openCartModal() {
    const modal = document.getElementById('cartViewModal');
    if (!modal) {
        console.error('Cart modal not found');
        return;
    }
    
    modal.style.display = 'flex';
    setTimeout(() => modal.classList.add('show'), 10);
    
    document.body.style.overflow = 'hidden';
    loadCartItems();
}

function closeCartViewModal() {
    const modal = document.getElementById('cartViewModal');
    if (modal) {
        modal.classList.remove('show');
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
    if (window.cartData && window.cartData.selectedItems) {
        window.cartData.selectedItems.clear();
    }
}

function showCartState(state, message = '') {
    const elements = {
        loading: document.getElementById('cartLoading'),
        empty: document.getElementById('cartEmpty'),
        items: document.getElementById('cartItems'),
        error: document.getElementById('cartError')
    };
    
    const footer = document.getElementById('cartFooter');
    
    Object.values(elements).forEach(el => {
        if (el) el.style.display = 'none';
    });
    
    if (elements[state]) {
        elements[state].style.display = state === 'items' ? 'block' : 'flex';
    }
    
    if (state === 'error') {
        const errorMsg = document.getElementById('cartErrorMsg');
        if (errorMsg) errorMsg.textContent = message;
    }
    
    if (footer) {
        footer.style.display = state === 'items' ? 'block' : 'none';
    }
}

function loadCartItems() {
    console.log('Loading cart items...');
    
    showCartState('loading');
    
    fetch('./Backend/fetch-cart-items.php', {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json',
        }
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        console.log('Cart data received:', data);
        
        if (data.success) {
            if (!window.cartData) {
                window.cartData = {
                    items: [],
                    totals: { subtotal: 0, total: 0 },
                    selectedItems: new Set()
                };
            }
            
            window.cartData.items = data.items;
            window.cartData.totals = data.totals;
            
            if (data.items.length === 0) {
                showCartState('empty');
            } else {
                showCartState('items');
                displayCartItems(data.items);
                renderCartSummary(data.totals);
            }
        } else {
            throw new Error(data.message || 'Failed to load cart');
        }
    })
    .catch(error => {
        console.error('Load cart error:', error);
        showCartState('error', error.message);
    });
}

function displayCartItems(items) {
    const container = document.getElementById('cartItems');
    if (!container) return;

    let html = `
        <div class="select-all-section" style="padding: 12px; border-bottom: 1px solid #eee; background: #f8f9fa;">
            <label style="display: flex; align-items: center; gap: 8px; font-weight: 500; color: #333; cursor: pointer;">
                <input type="checkbox" id="selectAllCart" class="select-all-checkbox" onchange="toggleSelectAll()" 
                    style="width: 16px; height: 16px;">
                <span>Select All (${items.length} items)</span>
            </label>
        </div>
    `;

    items.forEach(item => {
        const isSelected = window.cartData?.selectedItems?.has(item.cart_item_id) || false;
        let colorText = item.is_custom_color ? 'Custom Color' : item.selected_color;
        
        let specialRequest = '';
        if (item.is_custom_color && item.custom_color_details) {
            specialRequest = `
                <div style="font-size: 11px; color: #f57c00; margin-bottom: 6px; font-style: italic; background: #fff3e0; padding: 4px 8px; border-radius: 4px;">
                    Custom Color: ${escapeHtml(item.custom_color_details)}
                </div>`;
        } else if (!item.is_custom_color && item.general_customization) {
            specialRequest = `
                <div style="font-size: 11px; color: #8B4513; margin-bottom: 6px; font-style: italic; background: #f9f7f4; padding: 4px 8px; border-radius: 4px;">
                    Special Request: ${escapeHtml(item.general_customization)}
                </div>`;
        }

        let discountMessage = '';
        if (item.wholesale_discount > 0) {
            discountMessage = `
                <div style="background: #e6f3ff; color: #3498db; font-size: 12px; font-weight: bold; padding: 4px 8px; border-radius: 4px; margin-bottom: 6px;">
                    Bulk discount: ${item.wholesale_discount}% OFF
                </div>
            `;
        }

        let priceDisplay;
        if (item.wholesale_discount > 0) {
            priceDisplay = `
                <div class="cart-item-price" style="font-weight: 700; font-size: 16px; color: #654321; margin-bottom: 8px;">
                    ₱${Math.round(item.product_price)}
                </div>
            `;
        } else {
            priceDisplay = `
                <div class="cart-item-price" style="font-weight: 700; font-size: 16px; color: #654321; margin-bottom: 8px;">
                    ₱${Math.round(item.product_price)}
                </div>
            `;
        }

        html += `
            <div class="cart-item" data-item-id="${item.cart_item_id}" 
                style="display: flex; padding: 16px; border-bottom: 1px solid #eee; gap: 12px; align-items: flex-start;">
                <input type="checkbox" class="cart-item-checkbox" 
                    ${isSelected ? 'checked' : ''} 
                    onchange="toggleItemSelection(${item.cart_item_id})"
                    style="width: 16px; height: 16px; margin-top: 4px;">
                <img src="${escapeHtml(item.product_image)}" 
                    alt="${escapeHtml(item.product_name)}" 
                    onerror="this.src='./images/placeholder.jpg'"
                    style="width: 80px; height: 80px; object-fit: cover; border-radius: 8px; border: 1px solid #ddd;">
                <div class="cart-item-details" style="flex: 1; min-width: 0;">
                    <div class="cart-item-name" style="font-weight: 600; font-size: 14px; color: #333; margin-bottom: 6px;">
                        ${escapeHtml(item.product_name)}
                    </div>
                    <div class="cart-item-variants" style="display: flex; gap: 6px; margin-bottom: 8px; flex-wrap: wrap;">
                        <span style="background: #e3f2fd; color: #1976d2; padding: 2px 8px; border-radius: 12px; font-size: 11px;">
                            Size: ${escapeHtml(item.selected_size)}
                        </span>
                        <span style="background: #f3e5f5; color: #7b1fa2; padding: 2px 8px; border-radius: 12px; font-size: 11px;">
                            ${colorText}
                        </span>
                    </div>
                    ${specialRequest}
                    ${discountMessage}
                    ${priceDisplay}
                    <div class="cart-item-controls" style="display: flex; justify-content: space-between; align-items: center;">
                        <div class="quantity-control" style="display: flex; align-items: center; gap: 8px; background: #f5f5f5; border-radius: 6px; padding: 2px;">
                            <button onclick="updateItemQuantity(${item.cart_item_id}, ${item.quantity - 1})"
                                ${item.quantity <= 1 ? 'disabled' : ''}
                                style="width: 28px; height: 28px; border: none; background: ${item.quantity <= 1 ? '#ccc' : '#654321'}; color: white; border-radius: 4px;">
                                -
                            </button>
                            <input type="number" value="${item.quantity}" min="1" max="${item.stock_available}"
                                onchange="updateItemQuantity(${item.cart_item_id}, this.value)"
                                style="width: 50px; text-align: center; border: 1px solid #ddd; border-radius: 4px; padding: 4px;">
                            <button onclick="updateItemQuantity(${item.cart_item_id}, ${item.quantity + 1})"
                                ${item.quantity >= item.stock_available ? 'disabled' : ''}
                                style="width: 28px; height: 28px; border: none; background: ${item.quantity >= item.stock_available ? '#ccc' : '#654321'}; color: white; border-radius: 4px;">
                                +
                            </button>
                        </div>
                        <button onclick="removeCartItem(${item.cart_item_id})" 
                            style="background: #dc3545; color: white; border: none; padding: 6px 10px; border-radius: 4px; cursor: pointer; font-size: 12px;">
                           🗑️ Remove
                        </button>
                    </div>
                    <div style="font-size: 10px; color: #666; margin-top: 4px;">
                        ${item.stock_available} pcs available
                    </div>
                </div>
            </div>
        `;
    });

    container.innerHTML = html;
}

function updateItemQuantity(cartItemId, newQuantity) {
    newQuantity = parseInt(newQuantity);
    if (newQuantity <= 0) return;
    
    fetch('./Backend/add-to-cart-process.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            action: 'update_quantity',
            cart_item_id: cartItemId,
            quantity: newQuantity
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            loadCartItems();
            showToast('Quantity updated', 'success');
        } else {
            throw new Error(data.message);
        }
    })
    .catch(error => {
        console.error('Update quantity error:', error);
        showToast(error.message, 'error');
        loadCartItems();
    });
}

function removeCartItem(cartItemId) {
    if (!confirm('Remove this item from your cart?')) return;
    
    fetch('./Backend/add-to-cart-process.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            action: 'remove_item',
            cart_item_id: cartItemId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            if (window.cartData && window.cartData.selectedItems) {
                window.cartData.selectedItems.delete(cartItemId);
            }
            loadCartItems();
            loadCartCount();
            showToast('Item removed', 'success');
        } else {
            throw new Error(data.message);
        }
    })
    .catch(error => {
        console.error('Remove item error:', error);
        showToast(error.message, 'error');
    });
}

function toggleSelectAll() {
    const selectAllCheckbox = document.getElementById('selectAllCart');
    const itemCheckboxes = document.querySelectorAll('.cart-item-checkbox');
    
    if (!window.cartData) {
        window.cartData = { items: [], selectedItems: new Set() };
    }
    
    if (!window.cartData.selectedItems) {
        window.cartData.selectedItems = new Set();
    }
    
    if (selectAllCheckbox && selectAllCheckbox.checked) {
        window.cartData.selectedItems.clear();
        itemCheckboxes.forEach(checkbox => {
            checkbox.checked = true;
            const itemId = parseInt(checkbox.closest('.cart-item').dataset.itemId);
            window.cartData.selectedItems.add(itemId);
        });
    } else {
        window.cartData.selectedItems.clear();
        itemCheckboxes.forEach(checkbox => {
            checkbox.checked = false;
        });
    }
    
    renderCartSummary(window.cartData.totals);
}

function toggleItemSelection(itemId) {
    if (!window.cartData) {
        window.cartData = { items: [], selectedItems: new Set() };
    }
    
    if (!window.cartData.selectedItems) {
        window.cartData.selectedItems = new Set();
    }
    
    if (window.cartData.selectedItems.has(itemId)) {
        window.cartData.selectedItems.delete(itemId);
    } else {
        window.cartData.selectedItems.add(itemId);
    }
    
    const selectAllCheckbox = document.getElementById('selectAllCart');
    const totalItems = window.cartData.items ? window.cartData.items.length : 0;
    const selectedCount = window.cartData.selectedItems.size;
    
    if (selectAllCheckbox) {
        selectAllCheckbox.checked = selectedCount === totalItems;
        selectAllCheckbox.indeterminate = selectedCount > 0 && selectedCount < totalItems;
    }
    
    renderCartSummary(window.cartData.totals);
}

function renderCartSummary(totals) {
    const subtotalEl = document.getElementById('cartSubtotal');
    const totalEl = document.getElementById('cartTotal');
    const footer = document.getElementById('cartFooter');
    const checkoutBtn = document.getElementById('btnCheckout');

    let subtotal = 0;
    let itemsCount = 0;
    
    if (window.cartData && window.cartData.selectedItems && window.cartData.items) {
        const selectedIds = Array.from(window.cartData.selectedItems);
        
        window.cartData.items.forEach(item => {
            if (selectedIds.includes(item.cart_item_id)) {
                subtotal += parseFloat(item.item_subtotal) || 0;
                itemsCount++;
            }
        });
    }

    if (subtotalEl) subtotalEl.textContent = `₱${subtotal.toFixed(2)}`;
    if (totalEl) totalEl.textContent = `₱${subtotal.toFixed(2)}`;
    
    if (footer) footer.style.display = 'block';
    if (checkoutBtn) {
        checkoutBtn.disabled = itemsCount === 0;
        checkoutBtn.innerHTML = itemsCount > 0 ?
            `Checkout (${itemsCount})` :
            'Select items to checkout';
    }
}

function setupCheckoutButton() {
    console.log('Setting up checkout button...');
    
    setTimeout(() => {
        const checkoutBtn = document.getElementById('btnCheckout');
        
        if (checkoutBtn) {
            // Remove any existing event listeners
            const newCheckoutBtn = checkoutBtn.cloneNode(true);
            checkoutBtn.parentNode.replaceChild(newCheckoutBtn, checkoutBtn);
            
            newCheckoutBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                console.log('Checkout button clicked from cart!');
                
                if (!window.cartData || !window.cartData.selectedItems || window.cartData.selectedItems.size === 0) {
                    showToast('Please select items to checkout', 'warning');
                    return;
                }
                
                const selectedCartItems = getSelectedCartItems();
                
                if (selectedCartItems.length === 0) {
                    showToast('No items selected for checkout', 'warning');
                    return;
                }
                
                window.checkoutItems = selectedCartItems.map(item => {
                    console.log('Converting cart item to checkout format:', item);
                    
                    const originalSubtotal = parseFloat(item.item_subtotal) || 0;
                    const wholesaleDiscountPercent = parseFloat(item.wholesale_discount) || 0;
                    
                    let originalPricePerItem = originalSubtotal / parseInt(item.quantity);
                    let finalPricePerItem = originalPricePerItem;
                    
                    if (wholesaleDiscountPercent > 0) {
                        originalPricePerItem = originalSubtotal / (parseInt(item.quantity) * (1 - wholesaleDiscountPercent / 100));
                    }
                    
                    return {
                        cart_item_id: item.cart_item_id,
                        product_id: item.product_id || item.shoe_id,
                        shoe_id: item.shoe_id || item.product_id,
                        product_name: item.product_name,
                        product_price: parseFloat(item.product_price) || finalPricePerItem,
                        original_price: originalPricePerItem,
                        product_image: item.product_image,
                        selected_size: item.selected_size,
                        selected_color: item.selected_color,
                        is_custom_color: item.is_custom_color,
                        custom_color_details: item.custom_color_details || '',
                        general_customization: item.general_customization || '',
                        special_request: item.special_request || '',
                        quantity: parseInt(item.quantity),
                        sale_discount: 0,
                        wholesale_discount: wholesaleDiscountPercent,
                        price_after_sale: originalPricePerItem,
                        item_subtotal: originalSubtotal,
                        original_subtotal: wholesaleDiscountPercent > 0 ? 
                                         originalPricePerItem * parseInt(item.quantity) : originalSubtotal,
                        formatted_subtotal: `₱${originalSubtotal.toFixed(2)}`
                    };
                });
                
                checkoutItems = window.checkoutItems;
                
                console.log('Cart items converted to checkout format:', window.checkoutItems);
                
                closeCartViewModal();
                setTimeout(() => openCheckoutModal(), 300);
            });
        }
    }, 100);
}

function getSelectedCartItems() {
    console.log('Getting selected cart items...');
    console.log('cartData:', window.cartData);
    
    if (!window.cartData || !window.cartData.selectedItems || !window.cartData.items) {
        console.error('cartData or selectedItems not available');
        return [];
    }
    
    const selectedIds = Array.from(window.cartData.selectedItems);
    console.log('Selected IDs:', selectedIds);
    
    if (selectedIds.length === 0) {
        console.log('No items selected');
        return [];
    }
    
    const selectedItems = window.cartData.items.filter(item => 
        selectedIds.includes(item.cart_item_id)
    );
    
    console.log('Found selected items:', selectedItems.length);
    
    const validItems = selectedItems.filter(item => {
        const isValid = item.product_name && 
                       item.cart_item_id && 
                       item.quantity && 
                       item.item_subtotal;
        
        if (!isValid) {
            console.warn('Invalid item found:', item);
        }
        
        return isValid;
    });
    
    console.log('Valid selected items:', validItems.length);
    return validItems;
}

function loadCartCount() {
    fetch('./Backend/add-to-cart-process.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({ action: 'get_cart_count' })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateCartCount(data.cart_count);
        }
    })
    .catch(error => {
        console.warn('Failed to load cart count:', error);
    });
}

function updateCartCount(count) {
    const cartBadge = document.getElementById('cartBadge');
    if (cartBadge) {
        cartBadge.textContent = count;
        cartBadge.style.display = count > 0 ? 'inline-flex' : 'none';
    }
    
    const cartCountElements = document.querySelectorAll('.cart-count');
    cartCountElements.forEach(el => {
        el.textContent = count;
        el.style.display = count > 0 ? 'inline-flex' : 'none';
    });
}

// =====================================================
// CHECKOUT MODAL SYSTEM
// =====================================================

function openCheckoutModal() {
    console.log('Opening checkout modal...');
    console.log('Pre-render checkoutItems:', window.checkoutItems);
    
    const modal = document.getElementById('checkoutModal');
    if (!modal) {
        console.error('Checkout modal not found');
        showToast('Checkout modal not available', 'error');
        return;
    }
    
    if (!window.checkoutItems || window.checkoutItems.length === 0) {
        console.error('No checkout items available');
        showToast('No items available for checkout', 'error');
        return;
    }
    
    modal.style.display = 'flex';
    modal.style.visibility = 'visible';
    modal.style.opacity = '1';
    document.body.style.overflow = 'hidden';
    
    setTimeout(() => {
        console.log('About to render items...');
        renderOrderedItems();
    }, 50);
    
    setTimeout(() => {
        loadSavedAddress();
    }, 100);
    
    console.log('Checkout modal opened successfully');
}

function closeCheckoutModal() {
    console.log('Closing checkout modal with cleanup...');
    
    const modal = document.getElementById('checkoutModal');
    if (modal) {
        modal.style.display = 'none';
        modal.style.visibility = 'hidden';
        modal.style.opacity = '0';
        document.body.style.overflow = 'auto';
    }
    
    window.checkoutItems = [];
    checkoutItems = [];
    
    const orderedItemsContainer = document.getElementById('orderedItems');
    if (orderedItemsContainer) {
        orderedItemsContainer.innerHTML = '';
    }
    
    const subtotalEl = document.getElementById('checkoutSubtotal');
    const totalEl = document.getElementById('checkoutTotal');
    
    if (subtotalEl) subtotalEl.textContent = '₱0.00';
    if (totalEl) totalEl.textContent = '₱0.00';
    
    const paymentRadios = document.querySelectorAll('input[name="payment_method"]');
    paymentRadios.forEach(radio => {
        radio.checked = false;
    });
    
    // Reset to default payment method
    const defaultPayment = document.querySelector('input[name="payment_method"][value="gcash"]');
    if (defaultPayment) defaultPayment.checked = true;
    
    console.log('Checkout modal closed and cleaned up');
}

function renderOrderedItems() {
    console.log('=== RENDERING ORDERED ITEMS ===');
    
    const container = document.getElementById('orderedItems');
    if (!container) {
        console.error('ERROR: orderedItems container not found');
        return;
    }
    
    let itemsToRender = window.checkoutItems || checkoutItems || [];
    
    if (!itemsToRender || itemsToRender.length === 0) {
        container.innerHTML = `
            <div style="text-align: center; color: #666; padding: 20px; border: 1px solid #ddd; border-radius: 8px; background: #f9f9f9;">
                <p>No items selected for checkout</p>
            </div>
        `;
        updateCheckoutTotals(0);
        return;
    }
    
    let html = '';
    let subtotal = 0;
    
    itemsToRender.forEach((item, index) => {
        console.log(`Processing item ${index}:`, item);
        
        const originalPrice = parseFloat(item.original_price || item.product_price) || 0;
        const finalPrice = parseFloat(item.product_price) || 0;
        const quantity = parseInt(item.quantity) || 1;
        const itemTotal = parseFloat(item.item_subtotal) || (finalPrice * quantity);
        
        const saleDiscount = parseFloat(item.sale_discount) || 0;
        const wholesaleDiscount = parseFloat(item.wholesale_discount) || 0;
        
        const productName = item.product_name || 'Unknown Product';
        const selectedSize = item.selected_size || 'N/A';
        const productImage = item.product_image || './images/placeholder.jpg';
        
        let colorText = 'Unknown Color';
        if (item.is_custom_color) {
            colorText = 'Custom Color';
        } else if (item.selected_color) {
            colorText = item.selected_color;
        }
        
        subtotal += itemTotal;
        
        const requestText = item.custom_color_details || item.general_customization || item.special_request || '';
        let specialRequest = '';
        if (requestText) {
            const bgColor = item.is_custom_color ? '#fff3e0' : '#f9f7f4';
            const textColor = item.is_custom_color ? '#f57c00' : '#8B4513';
            const label = item.is_custom_color ? 'Custom Color' : 'Special Request';
            
            specialRequest = `
                <div style="font-size: 11px; color: ${textColor}; margin-top: 4px; font-style: italic; 
                           background: ${bgColor}; padding: 4px 8px; border-radius: 4px;">
                    ${label}: ${escapeHtml(requestText)}
                </div>
            `;
        }
        
        let discountInfo = '';
        if (saleDiscount > 0 || wholesaleDiscount > 0) {
            let discountText = '';
            
            if (saleDiscount > 0 && wholesaleDiscount > 0) {
                discountText = `Sale: ${saleDiscount}% + Bulk: ${wholesaleDiscount}%`;
            } else if (saleDiscount > 0) {
                discountText = `Sale: ${saleDiscount}% OFF`;
            } else if (wholesaleDiscount > 0) {
                discountText = `Bulk: ${wholesaleDiscount}% OFF`;
            }
            
            discountInfo = `
                <div style="background: #e8f5e8; border-left: 3px solid #28a745; 
                           padding: 6px 8px; margin: 6px 0; border-radius: 4px;">
                    <div style="color: #28a745; font-weight: bold; font-size: 11px;">
                        ${discountText}
                    </div>
                </div>
            `;
        }
        
        let priceDisplay;
        if (wholesaleDiscount > 0) {
            priceDisplay = `
                <div class="cart-item-price" style="font-weight: 700; font-size: 16px; color: #654321; margin-bottom: 8px;">
                    ₱${Math.round(finalPrice)}
                </div>
    
            `;
        } else {
            priceDisplay = `
                <div class="cart-item-price" style="font-weight: 700; font-size: 16px; color: #654321; margin-bottom: 8px;">
                    ₱${Math.round(finalPrice)}
                </div>
            `;
        }
        
        html += `
            <div class="ordered-product-item" style="display: flex; padding: 16px; border-bottom: 1px solid #eee; 
                                                        align-items: flex-start; gap: 12px; background: #f9f9f9; margin-bottom: 8px;">
                <img class="ordered-product-img" 
                     src="${escapeHtml(productImage)}" 
                     alt="${escapeHtml(productName)}"
                     style="width: 70px; height: 70px; object-fit: cover; border-radius: 8px; border: 1px solid #ddd;"
                     onerror="this.src='./images/placeholder.jpg'">
                <div class="ordered-product-info" style="flex: 1; min-width: 0;">
                    <div class="ordered-product-name" style="font-weight: 600; margin-bottom: 6px; color: #333; font-size: 14px;">
                        ${escapeHtml(productName)}
                    </div>
                    <div class="ordered-product-variant" style="font-size: 12px; color: #666; margin-bottom: 4px;">
                        <span style="background: #e3f2fd; color: #1976d2; padding: 2px 6px; border-radius: 10px; margin-right: 6px;">
                            Size: ${escapeHtml(selectedSize)}
                        </span>
                        <span style="background: #f3e5f5; color: #7b1fa2; padding: 2px 6px; border-radius: 10px;">
                            Color: ${escapeHtml(colorText)}
                        </span>
                    </div>
                    <div class="ordered-product-qty" style="font-size: 13px; color: #333; margin-bottom: 6px;">
                        <strong>Quantity:</strong> ${quantity}
                    </div>
                    ${discountInfo}
                    ${specialRequest}
                </div>
                ${priceDisplay}
            </div>
        `;
    });
    
    console.log('Final subtotal:', subtotal);
    
    container.innerHTML = html;
    updateCheckoutTotals(subtotal);
}

function updateCheckoutTotals(subtotal) {
    const subtotalEl = document.getElementById('checkoutSubtotal');
    const totalEl = document.getElementById('checkoutTotal');
    
    if (subtotalEl) subtotalEl.textContent = `₱${subtotal.toFixed(2)}`;
    if (totalEl) totalEl.textContent = `₱${subtotal.toFixed(2)}`;
}

function placeOrder() {
    console.log('Starting place order process...');

    const itemsToOrder = window.checkoutItems || checkoutItems || [];
    
    if (!itemsToOrder || itemsToOrder.length === 0) {
        showToast('No items to checkout', 'error');
        return;
    }

    console.log('Items to order:', itemsToOrder);

    const paymentMethod = document.querySelector('input[name="payment_method"]:checked');
    if (!paymentMethod) {
        showToast('Please select a payment method', 'warning');
        return;
    }

    // Get buyer_id
    const buyerId = window.currentBuyerId || window.currentUserId || window.buyerId || '1';

    // Get form values
    const fullName = document.getElementById('fullName')?.value?.trim();
    const phoneNumber = document.getElementById('phoneNumber')?.value?.trim();

    const regionSelect = document.getElementById('region');
    const provinceSelect = document.getElementById('province');
    const citySelect = document.getElementById('city');
    const barangaySelect = document.getElementById('barangay');
    const postalCodeInput = document.querySelector('input[name="postal_code"]');
    const streetAddressInput = document.querySelector('input[name="street_address"]');
    const addressLabelInput = document.querySelector('input[name="address_label"]:checked');

    const region = regionSelect?.options[regionSelect.selectedIndex]?.text?.trim();
    const province = provinceSelect?.options[provinceSelect.selectedIndex]?.text?.trim();
    const city = citySelect?.options[citySelect.selectedIndex]?.text?.trim();
    const barangay = barangaySelect?.options[barangaySelect.selectedIndex]?.text?.trim();
    const postalCode = postalCodeInput?.value?.trim();
    const streetAddress = streetAddressInput?.value?.trim();
    const addressLabel = addressLabelInput?.value || 'Home';

    // Validate required fields
    const missingFields = [];
    if (!fullName) missingFields.push('Full Name');
    if (!phoneNumber) missingFields.push('Phone Number');
    if (!region || region === 'Select Region') missingFields.push('Region');
    if (!province || province === 'Select Province') missingFields.push('Province');
    if (!city || city === 'Select City') missingFields.push('City');
    if (!barangay || barangay === 'Select Barangay') missingFields.push('Barangay');
    if (!postalCode) missingFields.push('Postal Code');
    if (!streetAddress) missingFields.push('Street Address');

    if (missingFields.length > 0) {
        showToast(`Please fill in all required fields: ${missingFields.join(', ')}`, 'warning');
        return;
    }

    // Calculate totals
    let subtotal = 0;
    itemsToOrder.forEach(item => {
        subtotal += parseFloat(item.item_subtotal) || 0;
    });
    const total = subtotal;

    // Prepare order items
    const orderItems = itemsToOrder.map((item, index) => {
        console.log(`Preparing order item ${index}:`, {
            cart_item_id: item.cart_item_id,
            product_id: item.product_id,
            shoe_id: item.shoe_id,
            selected_color: item.selected_color,
            is_custom_color: item.is_custom_color
        });

        const productId = parseInt(item.product_id || item.shoe_id) || 0;
        
        if (productId === 0) {
            console.error('Invalid product ID for item:', item);
        }

        return {
            product_id: productId,
            shoe_id: productId,
            product_name: item.product_name || '',
            product_price: parseFloat(item.product_price || (item.item_subtotal / item.quantity) || 0),
            quantity: parseInt(item.quantity) || 1,
            selected_size: item.selected_size || '',
            selected_color: item.selected_color || '',
            is_custom_color: item.is_custom_color ? 1 : 0,
            custom_color_details: item.custom_color_details || '',
            general_customization: item.general_customization || item.special_request || '',
            item_subtotal: parseFloat(item.item_subtotal || 0),
            cart_item_id: item.cart_item_id && !item.cart_item_id.toString().startsWith('buynow_') 
                         ? parseInt(item.cart_item_id) 
                         : null
        };
    });

    console.log('Processed order items:', orderItems);

    // Save address before placing order
    saveAddress();

    // Prepare order data
    const orderData = {
        action: 'place_order',
        buyer_id: String(buyerId),
        full_name: fullName,
        phone_number: phoneNumber,
        region: region,
        province: province,
        city: city,
        barangay: barangay,
        postal_code: postalCode,
        street_address: streetAddress,
        address_label: addressLabel,
        payment_method: paymentMethod.value.toLowerCase(),
        subtotal: subtotal,
        total: total,
        order_items: orderItems
    };

    console.log('Final order data being sent:', orderData);
    console.log('Order items count:', orderData.order_items.length);

    // Show loading state
    const placeOrderBtn = document.getElementById('btnPlaceOrder');
    const originalText = placeOrderBtn ? placeOrderBtn.textContent : '';
    if (placeOrderBtn) {
        placeOrderBtn.disabled = true;
        placeOrderBtn.textContent = 'Placing Order...';
    }

    // Send order to backend
    fetch('./Backend/checkout-process.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(orderData)
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        console.log('Server response:', data);

        if (data.success) {
            showToast('Order placed successfully!', 'success');
            closeCheckoutModal();

            if (window.cartData && window.cartData.selectedItems) {
                window.cartData.selectedItems.clear();
            }

            window.checkoutItems = [];
            checkoutItems = [];

            setTimeout(() => {
                window.location.reload();
            }, 1000);

        } else {
            throw new Error(data.message || 'Failed to place order');
        }
    })
    .catch(error => {
        console.error('Order placement error:', error);
        showToast('Error: ' + error.message, 'error');
    })
    .finally(() => {
        if (placeOrderBtn) {
            placeOrderBtn.disabled = false;
            placeOrderBtn.textContent = originalText;
        }
    });
}

// =====================================================
// ADDRESS MANAGEMENT SYSTEM
// =====================================================

// Philippine Address API Functions
function fetchRegions() {
    return new Promise((resolve, reject) => {
        fetch("https://psgc.gitlab.io/api/regions/")
            .then(response => response.json())
            .then(data => {
                const regionSelect = document.getElementById('region');
                if (regionSelect) {
                    populateSelect(regionSelect, data, 'Select Region');
                }
                resolve(data);
            })
            .catch(error => {
                console.error('Error fetching regions:', error);
                reject(error);
            });
    });
}

function fetchProvinces(regionCode) {
    return new Promise((resolve, reject) => {
        fetch(`https://psgc.gitlab.io/api/regions/${regionCode}/provinces/`)
            .then(response => response.json())
            .then(data => {
                const provinceSelect = document.getElementById('province');
                const citySelect = document.getElementById('city');
                const barangaySelect = document.getElementById('barangay');
                
                if (provinceSelect) populateSelect(provinceSelect, data, 'Select Province');
                if (citySelect) populateSelect(citySelect, null, 'Select City');
                if (barangaySelect) populateSelect(barangaySelect, null, 'Select Barangay');
                
                resolve(data);
            })
            .catch(error => {
                console.error('Error fetching provinces:', error);
                reject(error);
            });
    });
}

function fetchCities(provinceCode) {
    return new Promise((resolve, reject) => {
        fetch(`https://psgc.gitlab.io/api/provinces/${provinceCode}/cities-municipalities/`)
            .then(response => response.json())
            .then(data => {
                const citySelect = document.getElementById('city');
                const barangaySelect = document.getElementById('barangay');
                
                if (citySelect) populateSelect(citySelect, data, 'Select City');
                if (barangaySelect) populateSelect(barangaySelect, null, 'Select Barangay');
                
                resolve(data);
            })
            .catch(error => {
                console.error('Error fetching cities:', error);
                reject(error);
            });
    });
}

function fetchBarangays(cityCode) {
    return new Promise((resolve, reject) => {
        fetch(`https://psgc.gitlab.io/api/cities-municipalities/${cityCode}/barangays/`)
            .then(response => response.json())
            .then(data => {
                const barangaySelect = document.getElementById('barangay');
                if (barangaySelect) populateSelect(barangaySelect, data, 'Select Barangay');
                resolve(data);
            })
            .catch(error => {
                console.error('Error fetching barangays:', error);
                reject(error);
            });
    });
}

function populateSelect(selectElement, data, placeholder) {
    selectElement.innerHTML = `<option value="">${placeholder}</option>`;
    if (data) {
        data.forEach(item => {
            const option = document.createElement('option');
            option.value = item.code;
            option.textContent = item.name;
            selectElement.appendChild(option);
        });
    }
}

function setupLocationEventListeners() {
    const regionSelect = document.getElementById('region');
    const provinceSelect = document.getElementById('province');
    const citySelect = document.getElementById('city');

    if (regionSelect) {
        regionSelect.addEventListener('change', (e) => {
            const selectedRegionCode = e.target.value;
            if (selectedRegionCode) {
                fetchProvinces(selectedRegionCode);
            } else {
                if (provinceSelect) populateSelect(provinceSelect, null, 'Select Province');
                if (document.getElementById('city')) populateSelect(document.getElementById('city'), null, 'Select City');
                if (document.getElementById('barangay')) populateSelect(document.getElementById('barangay'), null, 'Select Barangay');
            }
        });
    }

    if (provinceSelect) {
        provinceSelect.addEventListener('change', (e) => {
            const selectedProvinceCode = e.target.value;
            if (selectedProvinceCode) {
                fetchCities(selectedProvinceCode);
            } else {
                if (document.getElementById('city')) populateSelect(document.getElementById('city'), null, 'Select City');
                if (document.getElementById('barangay')) populateSelect(document.getElementById('barangay'), null, 'Select Barangay');
            }
        });
    }

    if (citySelect) {
        citySelect.addEventListener('change', (e) => {
            const selectedCityCode = e.target.value;
            if (selectedCityCode) {
                fetchBarangays(selectedCityCode);
            } else {
                if (document.getElementById('barangay')) populateSelect(document.getElementById('barangay'), null, 'Select Barangay');
            }
        });
    }
}

function saveAddress() {
    const addressData = {
        fullName: document.getElementById('fullName')?.value?.trim() || '',
        phoneNumber: document.getElementById('phoneNumber')?.value?.trim() || '',
        region: {
            code: document.getElementById('region')?.value || '',
            text: document.getElementById('region')?.options[document.getElementById('region')?.selectedIndex]?.text || ''
        },
        province: {
            code: document.getElementById('province')?.value || '',
            text: document.getElementById('province')?.options[document.getElementById('province')?.selectedIndex]?.text || ''
        },
        city: {
            code: document.getElementById('city')?.value || '',
            text: document.getElementById('city')?.options[document.getElementById('city')?.selectedIndex]?.text || ''
        },
        barangay: {
            code: document.getElementById('barangay')?.value || '',
            text: document.getElementById('barangay')?.options[document.getElementById('barangay')?.selectedIndex]?.text || ''
        },
        postalCode: document.querySelector('input[name="postal_code"]')?.value?.trim() || '',
        streetAddress: document.querySelector('input[name="street_address"]')?.value?.trim() || '',
        addressLabel: document.querySelector('input[name="address_label"]:checked')?.value || 'Home',
        savedAt: new Date().toISOString()
    };

    window.persistentAddressStorage.save(addressData);
    console.log('Address saved with timestamp:', addressData.savedAt);
    return addressData;
}

function loadSavedAddress() {
    const addressData = window.persistentAddressStorage.load();
    
    if (!addressData) {
        console.log('No saved address found');
        return null;
    }

    console.log('Loading saved address:', addressData);

    if (addressData.fullName) {
        const fullNameField = document.getElementById('fullName');
        if (fullNameField) fullNameField.value = addressData.fullName;
    }

    if (addressData.phoneNumber) {
        const phoneField = document.getElementById('phoneNumber');
        if (phoneField) phoneField.value = addressData.phoneNumber;
    }

    if (addressData.postalCode) {
        const postalField = document.querySelector('input[name="postal_code"]');
        if (postalField) postalField.value = addressData.postalCode;
    }

    if (addressData.streetAddress) {
        const streetField = document.querySelector('input[name="street_address"]');
        if (streetField) streetField.value = addressData.streetAddress;
    }

    if (addressData.addressLabel) {
        const labelRadio = document.querySelector(`input[name="address_label"][value="${addressData.addressLabel}"]`);
        if (labelRadio) labelRadio.checked = true;
    }

    loadLocationCascade(addressData);

    return addressData;
}

async function loadLocationCascade(addressData) {
    try {
        // Wait for regions to be populated first
        await new Promise(resolve => {
            if (document.getElementById('region').options.length > 1) {
                resolve();
            } else {
                setTimeout(resolve, 1000);
            }
        });
        
        if (addressData.region && addressData.region.code) {
            const regionSelect = document.getElementById('region');
            if (regionSelect) {
                regionSelect.value = addressData.region.code;
                
                await fetchProvinces(addressData.region.code);
                
                if (addressData.province && addressData.province.code) {
                    const provinceSelect = document.getElementById('province');
                    if (provinceSelect) {
                        provinceSelect.value = addressData.province.code;
                        
                        await fetchCities(addressData.province.code);
                        
                        if (addressData.city && addressData.city.code) {
                            const citySelect = document.getElementById('city');
                            if (citySelect) {
                                citySelect.value = addressData.city.code;
                                
                                await fetchBarangays(addressData.city.code);
                                
                                if (addressData.barangay && addressData.barangay.code) {
                                    const barangaySelect = document.getElementById('barangay');
                                    if (barangaySelect) {
                                        barangaySelect.value = addressData.barangay.code;
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    } catch (error) {
        console.error('Error loading location cascade:', error);
    }
}


// =====================================================
// SELLER INFO SYSTEM
// =====================================================

// Updated updateSellerInfo function to properly handle seller profile images
function updateSellerInfo(product) {
    console.log('Updating seller info for product:', {
        seller_id: product.seller_id,
        seller_username: product.seller_username,
        seller_firstname: product.seller_firstname,
        seller_lastname: product.seller_lastname,
        seller_profileimage: product.seller_profileimage
    });
    
    // Determine display name
    let displayName = 'Unknown Seller';
    if (product.seller_username && product.seller_username.trim() !== '') {
        displayName = product.seller_username.trim();
    } else {
        const firstName = (product.seller_firstname || '').trim();
        const lastName = (product.seller_lastname || '').trim();
        const fullName = `${firstName} ${lastName}`.trim();
        if (fullName) {
            displayName = fullName;
        }
    }
    
    // Update seller name
    const modalSellerName = document.getElementById('modalSellerName');
    if (modalSellerName) {
        modalSellerName.textContent = displayName + "'s Shop";
        modalSellerName.style.cursor = 'pointer';
        modalSellerName.style.color = '#8B4513';
        modalSellerName.style.textDecoration = 'underline';
        modalSellerName.onclick = function() {
            if (product.seller_id) {
                openSellerShop(product.seller_id);
            }
        };
    }
    
    // Update seller image or initials
    const sellerImg = document.getElementById('modalSellerImage');
    const sellerInitials = document.getElementById('modalSellerInitials');
    
    // Check if seller has a profile image
    if (product.seller_profileimage && product.seller_profileimage.trim() !== '') {
        let imagePath = product.seller_profileimage;
        
        // Construct the correct path from BUYER/src/ to LOGIN/uploads/
        // Since we're in LOGIN/BUYER/src/ and need to go to LOGIN/uploads/
        if (imagePath.startsWith('uploads/')) {
            imagePath = '../../' + imagePath;  // Go up 2 levels: src -> BUYER -> LOGIN, then into uploads
        } else if (!imagePath.startsWith('../../') && !imagePath.startsWith('../') && !imagePath.startsWith('./') && !imagePath.startsWith('/')) {
            // If it's just a filename, assume it's in uploads folder
            imagePath = '../../uploads/' + imagePath;
        }
        
        if (sellerImg) {
            sellerImg.src = imagePath;
            sellerImg.style.display = 'block';
            sellerImg.alt = displayName + "'s profile picture";
            
            // Handle image load success
            sellerImg.onload = function() {
                console.log('Seller image loaded successfully:', imagePath);
                if (sellerInitials) {
                    sellerInitials.style.display = 'none';
                }
            };
            
            // Handle image load failure
            sellerImg.onerror = function() {
                console.log('Seller image failed to load:', imagePath);
                console.log('Showing initials instead for:', displayName);
                this.style.display = 'none';
                if (sellerInitials) {
                    sellerInitials.style.display = 'flex';
                    sellerInitials.textContent = getSellerInitials(displayName);
                    setInitialsStyle(sellerInitials);
                }
            };
        }
        
        // Hide initials initially when we have an image
        if (sellerInitials) {
            sellerInitials.style.display = 'none';
        }
    } else {
        // No profile image available, show initials
        console.log('No profile image found for seller, showing initials');
        if (sellerImg) {
            sellerImg.style.display = 'none';
        }
        if (sellerInitials) {
            sellerInitials.style.display = 'flex';
            sellerInitials.textContent = getSellerInitials(displayName);
            setInitialsStyle(sellerInitials);
        }
    }
    
    // Update seller actions
    const messageButton = document.querySelector('.btn-message');
    if (messageButton) {
        messageButton.onclick = function() {
            messageSeller(product.seller_id);
        };
    }
    
    console.log('Seller info updated successfully');
}

function getSellerInitials(displayName) {
    if (!displayName || displayName === 'Unknown Seller') return 'S';
    
    const nameParts = displayName.split(' ').filter(part => part.length > 0);
    
    if (nameParts.length >= 2) {
        return (nameParts[0].charAt(0) + nameParts[nameParts.length - 1].charAt(0)).toUpperCase();
    } else if (nameParts.length === 1) {
        return nameParts[0].charAt(0).toUpperCase();
    }
    
    return 'S';
}

function setInitialsStyle(initialsElement) {
    initialsElement.style.width = '50px';
    initialsElement.style.height = '50px';
    initialsElement.style.borderRadius = '50%';
    initialsElement.style.background = '#8B4513';
    initialsElement.style.color = 'white';
    initialsElement.style.display = 'flex';
    initialsElement.style.alignItems = 'center';
    initialsElement.style.justifyContent = 'center';
    initialsElement.style.fontWeight = 'bold';
    initialsElement.style.fontSize = '18px';
}

function openSellerShop(sellerId) {
    console.log('Opening seller shop for ID:', sellerId);
    
    if (!sellerId) {
        showToast('Unable to open seller shop - missing seller ID', 'error');
        return;
    }
    
    const validSellerId = parseInt(sellerId);
    if (isNaN(validSellerId) || validSellerId <= 0) {
        showToast('Invalid seller ID', 'error');
        return;
    }
    
    // Close the product modal first
    closeDashboardProductModal();
    
    showToast('Opening seller shop...', 'info');
    
    setTimeout(() => {
        window.location.href = `./seller-shop.php?seller_id=${validSellerId}`;
    }, 300);
}

function messageSeller(sellerId) {
    console.log('Message seller clicked for seller ID:', sellerId);
    
    if (!sellerId) {
        showToast('Unable to message seller - missing seller ID', 'error');
        return;
    }
    
    showToast('Messaging feature coming soon!', 'info');
}



// Make functions globally available
window.openDashboardProductModal = openDashboardProductModal;
window.closeDashboardProductModal = closeDashboardProductModal;
window.previousImage = previousImage;
window.nextImage = nextImage;
window.setActiveImage = setActiveImage;
window.increaseQuantity = increaseQuantity;
window.decreaseQuantity = decreaseQuantity;
window.validateQuantity = validateQuantity;
window.addToCart = addToCart;
window.buyNow = buyNow;
window.openCartModal = openCartModal;
window.closeCartViewModal = closeCartViewModal;
window.loadCartItems = loadCartItems;
window.displayCartItems = displayCartItems;
window.updateItemQuantity = updateItemQuantity;
window.removeCartItem = removeCartItem;
window.toggleSelectAll = toggleSelectAll;
window.toggleItemSelection = toggleItemSelection;
window.openCheckoutModal = openCheckoutModal;
window.closeCheckoutModal = closeCheckoutModal;
window.renderOrderedItems = renderOrderedItems;
window.updateCheckoutTotals = updateCheckoutTotals;
window.placeOrder = placeOrder;
window.saveAddress = saveAddress;
window.loadSavedAddress = loadSavedAddress;
window.fetchRegions = fetchRegions;
window.fetchProvinces = fetchProvinces;
window.fetchCities = fetchCities;
window.fetchBarangays = fetchBarangays;
window.populateSelect = populateSelect;
window.openSellerShop = openSellerShop;
window.messageSeller = messageSeller;