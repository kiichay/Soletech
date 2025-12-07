// buyer-dashboard.js

// =====================================================
// DASHBOARD SYSTEM - 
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
    const phoneInput = document.getElementById('phoneNumber');
    
    // Add real-time phone number formatting and validation
    if (phoneInput) {
        phoneInput.addEventListener('input', function(e) {
            // Remove all non-digit characters
            let value = e.target.value.replace(/\D/g, '');
            
            // Limit to 11 digits
            if (value.length > 11) {
                value = value.slice(0, 11);
            }
            
            e.target.value = value;
            
            // Visual feedback
            if (value.length > 0 && value.length < 11) {
                e.target.style.borderColor = '#ffc107';
            } else if (value.length === 11 && isValidPhilippineNumber(value)) {
                e.target.style.borderColor = '#28a745';
            } else if (value.length === 11) {
                e.target.style.borderColor = '#dc3545';
            } else {
                e.target.style.borderColor = '#e9ecef';
            }
        });
        
        // Set input attributes
        phoneInput.setAttribute('maxlength', '11');
        phoneInput.setAttribute('pattern', '[0-9]{11}');
        phoneInput.setAttribute('placeholder', '09XXXXXXXXX');
    }
    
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
            
            // Validate phone number length first
            if (phoneNumber.length !== 11) {
                showToast('Phone number must be exactly 11 digits', 'error');
                if (phoneInput) {
                    phoneInput.focus();
                    phoneInput.style.borderColor = '#dc3545';
                }
                return false;
            }
            
            // Validate Philippine phone number format
            if (!isValidPhilippineNumber(phoneNumber)) {
                showToast('Invalid phone number. Must start with 09 and match a valid network prefix.', 'error');
                if (phoneInput) {
                    phoneInput.focus();
                    phoneInput.style.borderColor = '#dc3545';
                }
                return false;
            }

            const savedAddress = saveAddress();
            console.log('Address submitted and saved:', savedAddress);
            showToast('Address saved successfully!', 'success');
            
            return false;
        };
    }
}

/**
 * Validate if a phone number is a valid Philippine mobile number
 * @param {string} phoneNumber - Phone number to validate
 * @returns {boolean} True if valid Philippine number
 */
function isValidPhilippineNumber(phoneNumber) {
    // Remove all non-digit characters
    const cleaned = phoneNumber.replace(/\D/g, '');
    
    // Must be exactly 11 digits
    if (cleaned.length !== 11) {
        return false;
    }
    
    // Must start with 09
    if (!cleaned.startsWith('09')) {
        return false;
    }
    
    // Valid Philippine mobile prefixes (Globe, Smart, Sun, DITO, TNT, etc.)
    const validPrefixes = [
        '0813', '0817', '0905', '0906', '0915', '0916', '0917', '0926', '0927', '0935', '0936', '0945', '0953', '0954', '0955', '0956', '0965', '0966', '0967', '0975', '0976', '0977', '0978', '0979', '0995', '0996', '0997', // Globe
        '0908', '0909', '0910', '0912', '0918', '0919', '0920', '0921', '0928', '0929', '0930', '0938', '0939', '0946', '0947', '0948', '0949', '0950', '0951', '0961', '0962', '0963', '0964', '0968', '0969', '0970', '0971', '0980', '0981', '0989', '0992', '0993', '0994', '0998', '0999', // Smart
        '0922', '0923', '0924', '0925', '0931', '0932', '0933', '0934', '0940', '0941', '0942', '0943', // Sun
        '0895', '0896', '0897', '0898', '0991' // DITO
    ];
    
    // Check if the first 4 digits match any valid prefix
    const prefix = cleaned.substring(0, 4);
    return validPrefixes.includes(prefix);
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
        const discountAmount = Math.round(originalPrice * (salePercentage / 100));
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
            modalOriginalPrice.textContent = `₱${originalPrice.toLocaleString('en-PH', { 
                maximumFractionDigits: 0 
            })}`;
            modalOriginalPrice.style.display = 'inline';
        } else {
            modalOriginalPrice.style.display = 'none';
        }
    }

    // Display star rating
    const rating = parseFloat(product.average_rating) || 0;
    displayStarRating(rating, 'modalStars');

    // Update rating text
    if (modalRatingText) {
        const totalSales = parseInt(product.total_sales_quantity) || 0;
        modalRatingText.textContent = `${totalSales} Sold`;
    }
  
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
    loadProductReviews(product.shoe_id);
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
    // Calculate final price with wholesale discount
    const originalPrice = parseFloat(currentProductData.shoe_price) || 0;
    const salePercentage = parseFloat(currentProductData.shoe_sale) || 0;

    // Step 1: Apply sale discount first
    let priceAfterSale = originalPrice;
    if (salePercentage > 0) {
        priceAfterSale = originalPrice * (1 - salePercentage / 100);
    }

    // Step 2: Apply wholesale discount on the price after sale
    const wholesaleTiers = currentProductData.wholesale_tiers || '';
    const wholesaleInfo = calculateWholesaleDiscount(quantity, priceAfterSale, wholesaleTiers);
    const finalPrice = wholesaleInfo.finalPrice;
    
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
    const originalPrice = parseFloat(currentProductData.shoe_price) || 0;
    const salePercentage = parseFloat(currentProductData.shoe_sale) || 0;
    
    let priceAfterSale = originalPrice;
    if (salePercentage > 0) {
        priceAfterSale = originalPrice * (1 - salePercentage / 100);
    }
    
    // Apply wholesale discount if applicable
    const wholesaleTiers = currentProductData.wholesale_tiers || '';
    const wholesaleInfo = calculateWholesaleDiscount(quantity, priceAfterSale, wholesaleTiers);
    const finalPrice = wholesaleInfo.finalPrice;
    
    // Create checkout item
    const buyNowItem = {
        cart_item_id: `buynow_${Date.now()}`,
        product_id: currentProductData.shoe_id,
        shoe_id: currentProductData.shoe_id,
        product_name: currentProductData.shoe_name,
        product_price: Math.round(finalPrice),
        original_price: Math.round(originalPrice),
        price_after_sale: Math.round(priceAfterSale),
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
        wholesale_tier: wholesaleInfo.tier,
        item_subtotal: Math.round(finalPrice) * quantity,
        original_subtotal: Math.round(originalPrice) * quantity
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
/**
 * Calculate wholesale discount based on quantity and product's wholesale tiers
 * @param {number} quantity - Quantity being purchased
 * @param {number} basePrice - Base price per item (after sale discount if applicable)
 * @param {string} wholesaleTiers - Wholesale tiers string from database (format: "10-19:5|20-49:10|50-99:15")
 * @returns {object} Object containing discount percentage, final price, and savings
 */
function calculateWholesaleDiscount(quantity, basePrice, wholesaleTiers) {
    console.log('Calculating wholesale discount:', { quantity, basePrice, wholesaleTiers });
    
    let discountPercent = 0;
    let applicableTier = null;
    
    // Parse wholesale tiers from the database format
    // Format example: "10-19:5|20-49:10|50-99:15"
    // This means: 10-19 items = 5% off, 20-49 items = 10% off, 50-99 items = 15% off
    if (wholesaleTiers && typeof wholesaleTiers === 'string' && wholesaleTiers.trim() !== '') {
        const tiers = wholesaleTiers.split('|');
        
        for (const tier of tiers) {
            // Split each tier into range and discount
            const parts = tier.split(':');
            if (parts.length !== 2) continue;
            
            const [range, discount] = parts;
            const rangeParts = range.split('-');
            if (rangeParts.length !== 2) continue;
            
            const minQty = parseInt(rangeParts[0]);
            const maxQty = parseInt(rangeParts[1]);
            const discountValue = parseFloat(discount);
            
            // Check if quantity falls within this tier's range
            if (quantity >= minQty && quantity <= maxQty) {
                discountPercent = discountValue;
                applicableTier = {
                    minQty: minQty,
                    maxQty: maxQty,
                    discount: discountValue
                };
                console.log('Applicable tier found:', applicableTier);
                break;
            }
        }
    }
    
    // Calculate final price with discount applied
    const finalPrice = discountPercent > 0 
        ? basePrice * (1 - discountPercent / 100) 
        : basePrice;
    
    const savings = basePrice - finalPrice;
    
    const result = {
        discount: discountPercent,
        finalPrice: Math.round(finalPrice),
        originalPrice: Math.round(basePrice),
        savings: Math.round(savings),
        tier: applicableTier
    };
    
    console.log('Wholesale discount calculation result:', result);
    
    return result;
}

/**
 * Calculate the complete final price including both sale and wholesale discounts
 * @param {number} originalPrice - Original product price
 * @param {number} salePercentage - Sale discount percentage
 * @param {number} quantity - Quantity being purchased
 * @param {string} wholesaleTiers - Wholesale tiers from database
 * @returns {object} Complete price breakdown
 */
function calculateCompletePricing(originalPrice, salePercentage, quantity, wholesaleTiers) {
    console.log('Calculating complete pricing:', { 
        originalPrice, 
        salePercentage, 
        quantity, 
        wholesaleTiers 
    });
    
    let priceAfterSale = originalPrice;
    
    // Step 1: Apply sale discount first (if any)
    if (salePercentage > 0) {
        priceAfterSale = originalPrice * (1 - salePercentage / 100);
    }
    
    // Step 2: Apply wholesale discount on the sale price
    const wholesaleInfo = calculateWholesaleDiscount(quantity, priceAfterSale, wholesaleTiers);
    
    return {
        originalPrice: Math.round(originalPrice),
        priceAfterSale: Math.round(priceAfterSale),
        finalPrice: wholesaleInfo.finalPrice,
        saleDiscount: salePercentage,
        wholesaleDiscount: wholesaleInfo.discount,
        totalSavingsPerItem: Math.round(originalPrice - wholesaleInfo.finalPrice),
        totalSubtotal: wholesaleInfo.finalPrice * quantity,
        wholesaleTier: wholesaleInfo.tier
    };
}

// Make functions globally available
window.calculateCompletePricing = calculateCompletePricing;

// REVIEWS FUNCTIONS

function displayStarRating(rating, elementId) {
    const starsContainer = document.getElementById(elementId);
    if (!starsContainer) return;
    
    const fullStars = Math.floor(rating);
    const hasHalfStar = rating % 1 >= 0.5;
    const emptyStars = 5 - fullStars - (hasHalfStar ? 1 : 0);
    
    // Create star string (matching review section format)
    let starString = '';
    
    // Full stars
    starString += '★'.repeat(fullStars);
    
    // Half star (if needed)
    if (hasHalfStar) {
        starString += '★';
    }
    
    // Empty stars
    starString += '☆'.repeat(emptyStars);
    
    // Build HTML with same structure as reviews
    let starsHTML = `
        <span class="star" style="color: #ffd700; font-size: 18px; letter-spacing: 2px; text-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
            ${starString}
        </span>
        <span class="rating-value" style="font-weight: 700; color: #2c3e50; font-size: 16px; margin-left: 4px;">
            ${rating.toFixed(1)}
        </span>
    `;
    
    starsContainer.innerHTML = starsHTML;
}

// Load reviews from database
function loadProductReviews(productId) {
    console.log('Loading reviews for product:', productId);
    
    const productDetails = document.querySelector('.product-details');
    if (!productDetails) {
        console.log('Product details section not found');
        return;
    }
    
    const reviewsHTML = `
        <div class="product-reviews-section" style="margin-top: 30px; padding-top: 20px; border-top: 2px solid #e0d0b8;">
            <h3 style="font-size: 18px; font-weight: bold; color: #5d4037; margin-bottom: 15px;">
                Customer Reviews
            </h3>
            <div id="reviewsContainer">
                <p style="text-align: center; color: #999; padding: 20px;">Loading reviews...</p>
            </div>
        </div>
    `;
    
    productDetails.insertAdjacentHTML('beforeend', reviewsHTML);
    
    // Fetch reviews with better error handling
    fetch('./Backend/get-product-reviews.php?product_id=' + productId)
        .then(response => {
            console.log('Response status:', response.status);
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            console.log('Reviews data received:', data);
            if (data.success) {
                showReviews(data.reviews, data.average_rating);
            } else {
                throw new Error(data.message || 'Failed to load reviews');
            }
        })
        .catch(error => {
            console.error('Error loading reviews:', error);
            document.getElementById('reviewsContainer').innerHTML = `
                <div style="text-align: center; padding: 20px; background: #fff3cd; border: 1px solid #ffc107; border-radius: 8px;">
                    <p style="color: #856404; margin-bottom: 10px; font-weight: 600;">Unable to load reviews</p>
                    <p style="color: #856404; font-size: 13px; margin: 0;">Error: ${error.message}</p>
                    <p style="color: #666; font-size: 12px; margin-top: 10px;">Check browser console for details</p>
                </div>
            `;
        });
}

// Global variable to store carousel interval
let reviewCarouselInterval = null;

// Display reviews in carousel
function showReviews(reviews, averageRating) {
    const container = document.getElementById('reviewsContainer');
    
    // No reviews case
    if (reviews.length === 0) {
        container.innerHTML = `
            <div style="text-align: center; padding: 40px; background: #fafafa; border-radius: 8px;">
                <p style="font-size: 16px; color: #666; margin-bottom: 5px;">No reviews yet</p>
                <p style="font-size: 13px; color: #999;">Be the first to review this product!</p>
            </div>
        `;
        return;
    }
    
    // Build carousel HTML
    let html = `
        <div style="position: relative; min-height: 200px;">
            <div id="reviewSlides" style="position: relative; overflow: hidden;">
    `;
    
    // Loop through each review
    reviews.forEach((review, index) => {
        const stars = createStars(review.rating);
        const date = formatDate(review.feedback_date);
        const buyerName = review.buyer_name || 'Anonymous';
        
        // Profile image or initials
        let avatarHTML = '';
        
        if (review.buyer_profile_image) {
            // Show image with fallback to initials
            avatarHTML = `
                <img src="${escapeHtml(review.buyer_profile_image)}" 
                     alt="${escapeHtml(buyerName)}" 
                     style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid #8B4513;"
                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                     
                <div style="width: 40px; height: 40px; border-radius: 50%; background: #8B4513; color: white; display: none; align-items: center; justify-content: center; font-weight: bold;">
                    ${getInitials(buyerName)}
                </div>
            `;
        } else {
            // Show initials only
            avatarHTML = `
                <div style="width: 40px; height: 40px; border-radius: 50%; background: #8B4513; color: white; display: flex; align-items: center; justify-content: center; font-weight: bold;">
                    ${getInitials(buyerName)}
                </div>
            `;
        }
        
        // Build review slide
        html += `
            <div class="review-slide" data-slide="${index}" 
                 style="display: ${index === 0 ? 'block' : 'none'}; padding: 15px 0;">
                <div style="display: flex; gap: 12px;">
                    <div style="flex-shrink: 0;">
                        ${avatarHTML}
                    </div>
                    
                    <div style="flex: 1;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                            <div style="font-weight: 600; color: #5d4037;">
                                ${escapeHtml(buyerName)}
                            </div>
                            <div style="font-size: 12px; color: #999;">
                                ${date}
                            </div>
                        </div>
                        
                        <div style="color: #ffd700; font-size: 16px; margin-bottom: 8px;">
                            ${stars}
                        </div>
                        
                        ${review.review ? `
                            <p style="color: #5d4037; line-height: 1.6; margin: 0; font-size: 14px;">
                                ${escapeHtml(review.review)}
                            </p>
                        ` : ''}
                    </div>
                </div>
            </div>
        `;
    });
    
    html += `</div>`;
    
    // Add navigation dots
    html += `<div style="display: flex; justify-content: center; gap: 8px; margin-top: 20px;">`;
    
    for (let i = 0; i < reviews.length; i++) {
        html += `
            <div class="review-dot" data-dot="${i}" 
                 style="width: 8px; height: 8px; border-radius: 50%; 
                        background: ${i === 0 ? '#8B4513' : '#e0d0b8'}; 
                        cursor: pointer; transition: background 0.3s;">
            </div>
        `;
    }
    
    html += `</div></div>`;
    
    container.innerHTML = html;
    initializeCarousel(reviews.length);
}

// Initialize carousel functionality
function initializeCarousel(totalSlides) {
    let currentSlide = 0;
    const slides = document.querySelectorAll('.review-slide');
    const dots = document.querySelectorAll('.review-dot');
    
    // Function to show specific slide
    function showSlide(index) {
        slides.forEach((slide, i) => {
            slide.style.display = i === index ? 'block' : 'none';
        });
        
        dots.forEach((dot, i) => {
            dot.style.background = i === index ? '#8B4513' : '#e0d0b8';
        });
        
        currentSlide = index;
    }
    
    // Function to go to next slide
    function nextSlide() {
        const next = (currentSlide + 1) % totalSlides;
        showSlide(next);
    }
    
    // Add click handlers to dots
    dots.forEach((dot, index) => {
        dot.addEventListener('click', () => {
            showSlide(index);
            // Reset auto-slide timer when user manually navigates
            clearInterval(reviewCarouselInterval);
            reviewCarouselInterval = setInterval(nextSlide, 5000);
        });
    });
    
    // Clear any existing interval
    if (reviewCarouselInterval) {
        clearInterval(reviewCarouselInterval);
    }
    
    // Auto-slide every 5 seconds
    reviewCarouselInterval = setInterval(nextSlide, 5000);
}

// Helper function: Create star symbols based on rating
function createStars(rating) {
    const fullStars = Math.floor(rating);
    const emptyStars = 5 - fullStars;
    return '★'.repeat(fullStars) + '☆'.repeat(emptyStars);
}

// Helper function: Format date nicely
function formatDate(dateString) {
    const date = new Date(dateString);
    const options = { year: 'numeric', month: 'short', day: 'numeric' };
    return date.toLocaleDateString('en-US', options);
}

// Helper function: Get initials from name
function getInitials(name) {
    if (!name || name === 'Anonymous') return 'A';
    
    const parts = name.split(' ');
    if (parts.length >= 2) {
        return parts[0][0] + parts[1][0];
    }
    return name[0];
}

// Make functions available globally
window.loadProductReviews = loadProductReviews;
window.showReviews = showReviews;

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

    //ADD: COUNT ONLY AVAILABLE ITEMS
    const availableItemsCount = items.filter(item => item.is_seller_inactive !== true).length;

    let html = `
        <div class="select-all-section" style="...">
            <label style="...">
                <input type="checkbox" id="selectAllCart" class="select-all-checkbox" 
                    onchange="window.toggleSelectAll()" style="width: 16px; height: 16px;">
                <span>Select All (${availableItemsCount} items)</span>
            </label>
            ...
        </div>
    `;

    items.forEach(item => {
        const isSelected = window.cartData?.selectedItems?.has(item.cart_item_id) || false;
        let colorText = item.is_custom_color ? 'Custom Color' : item.selected_color;
        //ADD: Check if seller is inactive
        const isInactive = item.is_seller_inactive === true;
        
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

        const originalPrice = Math.round(parseFloat(item.original_price || item.product_price));

        let discountBadges = '';
        if (item.sale_discount > 0) {
            const saleDiscount = Math.round(parseFloat(item.sale_discount));
            discountBadges += `<span style="background: #ff6b6b; color: white; padding: 2px 8px; border-radius: 12px; font-size: 11px; margin-right: 4px; font-weight: 600;">Sale -${saleDiscount}%</span>`;
        }
        if (item.wholesale_discount > 0) {
            const bulkDiscount = Math.round(parseFloat(item.wholesale_discount));
            discountBadges += `<span style="background: #4caf50; color: white; padding: 2px 8px; border-radius: 12px; font-size: 11px; font-weight: 600;">Bulk -${bulkDiscount}%</span>`;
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
                    ${discountBadges ? `<div style="margin-bottom: 8px;">${discountBadges}</div>` : ''}
                    ${specialRequest}
                    <div class="cart-item-controls" style="display: flex; justify-content: space-between; align-items: center; margin-top: 12px;">
                        <div class="quantity-control" style="display: flex; align-items: center; gap: 8px; background: #f5f5f5; border-radius: 6px; padding: 2px;">
                            <button onclick="updateItemQuantity(${item.cart_item_id}, ${item.quantity - 1})"
                                ${item.quantity <= 1 ? 'disabled' : ''}
                                style="width: 28px; height: 28px; border: none; background: ${item.quantity <= 1 ? '#ccc' : '#654321'}; color: white; border-radius: 4px; cursor: ${item.quantity <= 1 ? 'not-allowed' : 'pointer'};">
                                -
                            </button>
                            <input type="number" value="${item.quantity}" min="1" max="${item.stock_available}"
                                onchange="updateItemQuantity(${item.cart_item_id}, this.value)"
                                style="width: 50px; text-align: center; border: 1px solid #ddd; border-radius: 4px; padding: 4px;">
                            <button onclick="updateItemQuantity(${item.cart_item_id}, ${item.quantity + 1})"
                                ${item.quantity >= item.stock_available ? 'disabled' : ''}
                                style="width: 28px; height: 28px; border: none; background: ${item.quantity >= item.stock_available ? '#ccc' : '#654321'}; color: white; border-radius: 4px; cursor: ${item.quantity >= item.stock_available ? 'not-allowed' : 'pointer'};">
                                +
                            </button>
                        </div>
                        <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 8px;">
                            <div class="cart-item-price" style="font-weight: 700; font-size: 16px; color: #654321;">
                                ₱${Math.round(originalPrice).toLocaleString()}
                            </div>
                            <button onclick="removeCartItem(${item.cart_item_id})" 
                                style="background: #dc3545; color: white; border: none; padding: 6px 10px; border-radius: 4px; cursor: pointer; font-size: 12px;">
                                Remove
                            </button>
                        </div>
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

// Global variable to track item to remove
let itemToRemove = null;

/**
 * Initialize remove modal when DOM is ready
 */
document.addEventListener('DOMContentLoaded', function() {
    // Add click outside modal to close
    const modal = document.getElementById('removeItemModal');
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeRemoveModal();
            }
        });
    }
    
    // Add ESC key to close modal
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && itemToRemove !== null) {
            closeRemoveModal();
        }
    });
});

/**
 * Trigger remove modal for a specific cart item
 * @param {number} cartItemId - The cart item ID to remove
 */
function removeCartItem(cartItemId) {
    console.log('Remove cart item triggered for ID:', cartItemId);
    
    // Convert to number and validate
    const itemId = parseInt(cartItemId);
    
    if (!itemId || itemId <= 0 || isNaN(itemId)) {
        console.error('Invalid cart item ID:', cartItemId);
        if (typeof showToast === 'function') {
            showToast('Invalid item selected', 'error');
        }
        return;
    }
    
    itemToRemove = itemId;
    openRemoveModal();
}

/**
 * Open the remove confirmation modal with animation
 */
function openRemoveModal() {
    console.log('Opening remove confirmation modal');
    
    const modal = document.getElementById('removeItemModal');
    if (!modal) {
        console.error('Remove modal element not found');
        return;
    }
    
    // Hide the cart modal but keep it in memory
    const cartModal = document.getElementById('cartViewModal');
    if (cartModal) {
        cartModal.style.visibility = 'hidden';
        cartModal.style.opacity = '0';
        console.log('Cart modal hidden');
    }
    
    // Keep body scroll locked
    document.body.style.overflow = 'hidden';
    
    // Display remove modal with animation
    modal.style.display = 'flex';
    modal.style.visibility = 'visible';
    modal.style.opacity = '0';
    
    // Trigger animation
    requestAnimationFrame(() => {
        modal.style.opacity = '1';
        const container = modal.querySelector('.remove-modal-container');
        if (container) {
            container.style.transform = 'scale(1)';
            container.style.opacity = '1';
        }
    });
    
    console.log('Remove modal opened');
}

/**
 * Close the remove confirmation modal and show cart modal again
 */
function closeRemoveModal() {
    console.log('Closing remove confirmation modal');
    
    const modal = document.getElementById('removeItemModal');
    if (!modal) return;
    
    // Animate out
    modal.style.opacity = '0';
    const container = modal.querySelector('.remove-modal-container');
    if (container) {
        container.style.transform = 'scale(0.9)';
        container.style.opacity = '0';
    }
    
    // Hide after animation completes
    setTimeout(() => {
        modal.style.display = 'none';
        modal.style.visibility = 'hidden';
        itemToRemove = null;
        
        // Show the cart modal again
        const cartModal = document.getElementById('cartViewModal');
        if (cartModal) {
            cartModal.style.display = 'flex';
            cartModal.style.visibility = 'visible';
            cartModal.style.opacity = '1';
            console.log('Cart modal restored');
        }
        
        // Keep body scroll hidden since cart modal is now visible
        document.body.style.overflow = 'hidden';
    }, 300);
    
    console.log('Remove modal closed');
}

/**
 * Confirm and execute item removal
 */
function confirmRemoveItem() {
    console.log('Confirming item removal for ID:', itemToRemove);
    
    if (!itemToRemove) {
        console.error('No item selected for removal');
        closeRemoveModal();
        return;
    }
    
    const cartItemId = itemToRemove;
    
    // Close remove modal with animation
    const removeModal = document.getElementById('removeItemModal');
    if (removeModal) {
        removeModal.style.opacity = '0';
        const container = removeModal.querySelector('.remove-modal-container');
        if (container) {
            container.style.transform = 'scale(0.9)';
            container.style.opacity = '0';
        }
        
        setTimeout(() => {
            removeModal.style.display = 'none';
            removeModal.style.visibility = 'hidden';
        }, 300);
    }
    
    // Show cart modal immediately with loading state
    const cartModal = document.getElementById('cartViewModal');
    if (cartModal) {
        cartModal.style.display = 'flex';
        cartModal.style.visibility = 'visible';
        cartModal.style.opacity = '1';
    }
    
    // Show loading state in cart
    if (typeof showCartState === 'function') {
        showCartState('loading');
    }
    
    // Reset item to remove
    itemToRemove = null;
    
    // Show loading toast
    if (typeof showToast === 'function') {
        showToast('Removing item...', 'info');
    }
    
    // Send remove request to backend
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
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            console.log('Item removed successfully');
            
            // Remove from selected items if selection feature exists
            if (window.cartData && window.cartData.selectedItems) {
                window.cartData.selectedItems.delete(cartItemId);
            }
            
            // Show success message
            if (typeof showToast === 'function') {
                showToast(data.message || 'Item removed from cart', 'success');
            }
            
            // Reload cart items to show updated list
            if (typeof loadCartItems === 'function') {
                setTimeout(() => {
                    loadCartItems();
                }, 300);
            }
            
            // Update cart count in header/badge
            if (typeof loadCartCount === 'function') {
                loadCartCount();
            } else if (data.cart_count !== undefined && typeof updateCartCountBadge === 'function') {
                updateCartCountBadge(data.cart_count);
            }
            
            // Ensure cart modal stays visible
            const cartModal = document.getElementById('cartViewModal');
            if (cartModal) {
                cartModal.style.display = 'flex';
                cartModal.style.visibility = 'visible';
                cartModal.style.opacity = '1';
                document.body.style.overflow = 'hidden';
            }
        } else {
            throw new Error(data.message || 'Failed to remove item');
        }
    })
    .catch(error => {
        console.error('Remove item error:', error);
        if (typeof showToast === 'function') {
            showToast(error.message || 'Failed to remove item. Please try again.', 'error');
        }
        
        // Ensure cart modal is visible on error
        const cartModal = document.getElementById('cartViewModal');
        if (cartModal) {
            cartModal.style.display = 'flex';
            cartModal.style.visibility = 'visible';
            cartModal.style.opacity = '1';
            document.body.style.overflow = 'hidden';
        }
        
        // Reload cart to ensure consistency
        if (typeof loadCartItems === 'function') {
            loadCartItems();
        }
    });
}

/**
 * Update cart count badge in navigation
 * @param {number} count - New cart count
 */
function updateCartCountBadge(count) {
    const badge = document.querySelector('.cart-count-badge');
    if (badge) {
        badge.textContent = count;
        badge.style.display = count > 0 ? 'flex' : 'none';
    }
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
            //ADD: SKIP UNAVAILABLE ITEMS
            if (checkbox.disabled) return;
            
            const itemId = parseInt(checkbox.closest('.cart-item').dataset.itemId);
            const item = window.cartData.items?.find(i => i.cart_item_id === itemId);
            
            //ADD: ONLY SELECT AVAILABLE ITEMS
            if (item && item.is_seller_inactive !== true) {
                checkbox.checked = true;
                window.cartData.selectedItems.add(itemId);
            }
        });
    } else {
        window.cartData.selectedItems.clear();
        itemCheckboxes.forEach(checkbox => {
            checkbox.checked = false;
        });
    }
    
    renderCartSummary(window.cartData.totals);
    updateRemoveSelectedButton(); //ADD
}

function toggleItemSelection(itemId) {
    if (!window.cartData) {
        window.cartData = { items: [], selectedItems: new Set() };
    }
    
    if (!window.cartData.selectedItems) {
        window.cartData.selectedItems = new Set();
    }

    //ADD: Check if item is from inactive seller
    const item = window.cartData.items?.find(i => i.cart_item_id === itemId);
    if (item && item.is_seller_inactive === true) {
        showToast('Cannot select unavailable items', 'warning');
        return; // Prevent selection
    }
    
    if (window.cartData.selectedItems.has(itemId)) {
        window.cartData.selectedItems.delete(itemId);
    } else {
        window.cartData.selectedItems.add(itemId);
    }
    
    const selectAllCheckbox = document.getElementById('selectAllCart');
    //const totalItems = window.cartData.items ? window.cartData.items.length : 0;
    //UPDATE
    const totalItems = window.cartData.items.length;
    const selectedCount = window.cartData.selectedItems.size;
    
    if (selectAllCheckbox) {
        selectAllCheckbox.checked = selectedCount === totalItems;
        selectAllCheckbox.indeterminate = selectedCount > 0 && selectedCount < totalItems;
    }
    
    renderCartSummary(window.cartData.totals);
    updateRemoveSelectedButton(); //ADD
}

// function renderCartSummary(totals) {
//     const subtotalEl = document.getElementById('cartSubtotal');
//     const totalEl = document.getElementById('cartTotal');
//     const footer = document.getElementById('cartFooter');
//     const checkoutBtn = document.getElementById('btnCheckout');

//     let subtotal = 0;
//     let itemsCount = 0;
    
//     if (window.cartData && window.cartData.selectedItems && window.cartData.items) {
//         const selectedIds = Array.from(window.cartData.selectedItems);
        
//         window.cartData.items.forEach(item => {
//             if (selectedIds.includes(item.cart_item_id)) {
//                 // Calculate subtotal using original price (no discounts in cart view)
//                 const originalPrice = parseFloat(item.original_price || item.product_price);
//                 const quantity = parseInt(item.quantity) || 1;
//                 subtotal += Math.round(originalPrice * quantity);
//                 itemsCount++;
//             }
//         });
//     }

//     if (subtotalEl) subtotalEl.textContent = `₱${subtotal.toLocaleString()}`;
//     if (totalEl) totalEl.textContent = `₱${subtotal.toLocaleString()}`;
    
//     if (footer) footer.style.display = 'block';
//     if (checkoutBtn) {
//         checkoutBtn.disabled = itemsCount === 0;
//         checkoutBtn.innerHTML = itemsCount > 0 ?
//             `Checkout (${itemsCount})` :
//             'Select items to checkout';
//     }
// }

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
                // Get the original price
                const originalPrice = Math.round(parseFloat(item.original_price || item.product_price));
                const quantity = parseInt(item.quantity) || 1;
                const saleDiscount = Math.round(parseFloat(item.sale_discount) || 0);
                const wholesaleDiscount = Math.round(parseFloat(item.wholesale_discount) || 0);
                
                // Step 1: Apply sale discount
                let priceAfterSale = originalPrice;
                if (saleDiscount > 0) {
                    priceAfterSale = Math.round(originalPrice * (1 - saleDiscount / 100));
                }
                
                // Step 2: Apply wholesale discount
                let finalPrice = priceAfterSale;
                if (wholesaleDiscount > 0) {
                    finalPrice = Math.round(priceAfterSale * (1 - wholesaleDiscount / 100));
                }
                
                // Calculate item subtotal with final discounted price
                const itemSubtotal = finalPrice * quantity;
                subtotal += itemSubtotal;
                itemsCount++;
            }
        });
    }

    if (subtotalEl) subtotalEl.textContent = `₱${subtotal.toLocaleString()}`;
    if (totalEl) totalEl.textContent = `₱${subtotal.toLocaleString()}`;
    
    if (footer) footer.style.display = 'block';
    if (checkoutBtn) {
        //ADD: MODIFIED TO Check if any SELECTED items are from inactive sellers
        const selectedIds = window.cartData?.selectedItems ? 
            Array.from(window.cartData.selectedItems) : [];
        
        const hasSelectedInactiveItems = selectedIds.some(id => {
            const item = window.cartData.items.find(i => i.cart_item_id === id);
            return item && item.is_seller_inactive === true;
        });
        
        const isDisabled = itemsCount === 0 || hasSelectedInactiveItems;
        checkoutBtn.disabled = isDisabled;
        
        if (hasSelectedInactiveItems) {
            checkoutBtn.innerHTML = '<i class="fas fa-ban"></i> Cannot checkout (Unavailable items)';
            checkoutBtn.style.background = '#dc3545';
            checkoutBtn.style.cursor = 'not-allowed';
        } else if (itemsCount > 0) {
            checkoutBtn.innerHTML = `<i class="fas fa-credit-card"></i> Checkout (${itemsCount})`;
            checkoutBtn.style.background = '';
            checkoutBtn.style.cursor = 'pointer';
        } else {
            checkoutBtn.innerHTML = 'Select items to checkout';
            checkoutBtn.style.background = '';
            checkoutBtn.style.cursor = 'not-allowed';
        }
    }
}

function setupCheckoutButton() {
    console.log('Setting up checkout button...');
    
    setTimeout(() => {
        const checkoutBtn = document.getElementById('btnCheckout');
        
        if (checkoutBtn) {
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
                    
                    return {
                        cart_item_id: item.cart_item_id,
                        product_id: item.product_id || item.shoe_id,
                        shoe_id: item.shoe_id || item.product_id,
                        product_name: item.product_name,
                        product_price: parseFloat(item.discounted_price || item.product_price),
                        original_price: parseFloat(item.original_price || item.product_price),
                        price_after_sale: parseFloat(item.price_after_sale || item.product_price),
                        product_image: item.product_image,
                        selected_size: item.selected_size,
                        selected_color: item.selected_color,
                        is_custom_color: item.is_custom_color,
                        custom_color_details: item.custom_color_details || '',
                        general_customization: item.general_customization || '',
                        special_request: item.special_request || '',
                        quantity: parseInt(item.quantity),
                        sale_discount: parseFloat(item.sale_discount) || 0,
                        wholesale_discount: parseFloat(item.wholesale_discount) || 0,
                        item_subtotal: parseFloat(item.item_subtotal),
                        original_subtotal: parseFloat(item.original_price || item.product_price) * parseInt(item.quantity),
                        formatted_subtotal: `₱${parseFloat(item.item_subtotal).toFixed(2)}`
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
    
    // Initialize payment options display
    setTimeout(() => {
        togglePaymentOptions();
    }, 150);
    
    console.log('Checkout modal opened successfully');
}

function togglePaymentOptions() {
    const paymentMethod = document.querySelector('input[name="payment_method"]:checked');
    const deliveryOptionsDiv = document.getElementById('deliveryOptions');
    
    if (!paymentMethod || !deliveryOptionsDiv) return;
    
    // Show delivery options for all payment methods
    deliveryOptionsDiv.style.display = 'flex';
    
    // Auto-select delivery if none selected
    const deliveryRadios = document.querySelectorAll('input[name="delivery_option"]');
    const hasSelected = Array.from(deliveryRadios).some(radio => radio.checked);
    if (!hasSelected && deliveryRadios.length > 0) {
        deliveryRadios[0].checked = true;
    }
    
    // Toggle address section based on delivery selection
    toggleAddressSection();
}

function toggleAddressSection() {
    const paymentSelect = document.getElementById('paymentMethod');
    const addressSection = document.getElementById('addressForm');
    
    if (!addressSection || !paymentSelect) return;
    
    const selectedValue = paymentSelect.value;
    
    // Show address only for delivery options
    if (selectedValue.includes('delivery')) {
        addressSection.style.display = 'block';
        hidePickupAddress();
    } else if (selectedValue.includes('pickup')) {
        addressSection.style.display = 'none';
        // Display pickup address when pickup is selected
        displayPickupAddress();
    } else {
        // No selection yet - hide both
        addressSection.style.display = 'none';
        hidePickupAddress();
    }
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
        updateSimplifiedCheckoutTotals(0, 0, []);
        return;
    }
    
    let html = '';
    let originalTotal = 0;
    let finalTotal = 0;
    let discountDetails = [];
    
    itemsToRender.forEach((item, index) => {
        console.log(`Processing item ${index}:`, item);
        
        const originalPrice = parseFloat(item.original_price) || parseFloat(item.product_price) || 0;
        const finalPrice = parseFloat(item.product_price) || originalPrice;
        const quantity = parseInt(item.quantity) || 1;

        const itemOriginalTotal = originalPrice * quantity;
        const itemFinalTotal = finalPrice * quantity;

        originalTotal += itemOriginalTotal;
        finalTotal += itemFinalTotal;

        const saleDiscount = parseFloat(item.sale_discount) || 0;
        const wholesaleDiscount = parseFloat(item.wholesale_discount) || 0;

        // Collect discount details for summary
        if (saleDiscount > 0 || wholesaleDiscount > 0) {
            discountDetails.push({
                productName: item.product_name,
                saleDiscount: saleDiscount,
                wholesaleDiscount: wholesaleDiscount
            });
        }
        
        const productName = item.product_name || 'Unknown Product';
        const selectedSize = item.selected_size || 'N/A';
        const productImage = item.product_image || './images/placeholder.jpg';
        
        let colorText = item.is_custom_color ? 'Custom Color' : (item.selected_color || 'Unknown Color');
        
        const requestText = item.custom_color_details || item.general_customization || item.special_request || '';
        let specialRequest = '';
        if (requestText) {
            const bgColor = item.is_custom_color ? '#f5e6d3' : '#f9f7f4';
            const textColor = '#8B4513';
            const label = item.is_custom_color ? 'Custom Color' : 'Special Request';
            
            specialRequest = `
                <div style="font-size: 11px; color: ${textColor}; margin-top: 4px; font-style: italic; 
                           background: ${bgColor}; padding: 4px 8px; border-radius: 4px;">
                    ${label}: ${escapeHtml(requestText)}
                </div>
            `;
        }
        
        html += `
            <div class="ordered-product-item" style="display: flex; padding: 16px; border-bottom: 1px solid #e0d0b8; 
                                                        align-items: flex-start; gap: 12px; background: #faf8f5; margin-bottom: 8px; border-radius: 4px;">
                <img class="ordered-product-img" 
                     src="${escapeHtml(productImage)}" 
                     alt="${escapeHtml(productName)}"
                     style="width: 70px; height: 70px; object-fit: cover; border-radius: 8px; border: 2px solid #d4a574;"
                     onerror="this.src='./images/placeholder.jpg'">
                <div class="ordered-product-info" style="flex: 1; min-width: 0;">
                    <div class="ordered-product-name" style="font-weight: 600; margin-bottom: 6px; color: #5d4037; font-size: 14px;">
                        ${escapeHtml(productName)}
                    </div>
                    <div class="ordered-product-variant" style="font-size: 11px; color: #8B4513; margin-bottom: 4px;">
                        <span style="background: #d4a574; color: white; padding: 2px 6px; border-radius: 10px; margin-right: 4px;">
                            Size: ${escapeHtml(selectedSize)}
                        </span>
                        <span style="background: #8B4513; color: white; padding: 2px 6px; border-radius: 10px;">
                            ${escapeHtml(colorText)}
                        </span>
                    </div>
                    <div class="ordered-product-qty" style="font-size: 12px; color: #5d4037;">
                        <strong>Quantity:</strong> ${quantity}
                    </div>
                    ${specialRequest}
                </div>
                <div style="font-weight: 700; font-size: 16px; color: #8B4513; text-align: right;">
                    ₱${Math.round(originalPrice).toLocaleString()}
                </div>
            </div>
        `;
    });
    
    container.innerHTML = html;
    updateSimplifiedCheckoutTotals(originalTotal, finalTotal, discountDetails);
}

function updateSimplifiedCheckoutTotals(originalTotal, finalTotal, discountDetails = []) {
    const subtotalEl = document.getElementById('checkoutSubtotal');
    const totalEl = document.getElementById('checkoutTotal');
    const discountContainer = document.getElementById('discountBreakdown');
    
    const totalSavings = Math.round(originalTotal - finalTotal);
    const hasDiscount = totalSavings > 0;
    
    // Update subtotal (original prices) - whole number
    if (subtotalEl) {
        subtotalEl.textContent = `₱${Math.round(originalTotal).toLocaleString()}`;
        subtotalEl.style.color = '#8B4513';
        subtotalEl.style.fontWeight = '600';
    }
    
    // Show discount details as plain text - all whole numbers
    if (hasDiscount && discountContainer) {
        let discountHTML = '';
        
        // Group discounts by type
        const saleDiscounts = discountDetails.filter(d => d.saleDiscount > 0);
        const bulkDiscounts = discountDetails.filter(d => d.wholesaleDiscount > 0);
        
        // Show sale discounts FIRST - round percentages
        if (saleDiscounts.length > 0) {
            saleDiscounts.forEach(item => {
                const roundedSaleDiscount = Math.round(parseFloat(item.saleDiscount));
                discountHTML += `
                    <div style="display: flex; justify-content: space-between; padding: 4px 0;">
                        <span style="color: #5d4037; font-size: 13px;">Discount Sale (${item.productName}):</span>
                        <span style="color: #8B4513; font-size: 13px; font-weight: 600;">-${roundedSaleDiscount}%</span>
                    </div>
                `;
            });
        }
        
        // Show bulk discounts SECOND - round percentages
        if (bulkDiscounts.length > 0) {
            bulkDiscounts.forEach(item => {
                const roundedBulkDiscount = Math.round(parseFloat(item.wholesaleDiscount));
                discountHTML += `
                    <div style="display: flex; justify-content: space-between; padding: 4px 0;">
                        <span style="color: #5d4037; font-size: 13px;">Discount Bulk (${item.productName}):</span>
                        <span style="color: #8B4513; font-size: 13px; font-weight: 600;">-${roundedBulkDiscount}%</span>
                    </div>
                `;
            });
        }
        
        // Show total savings - whole number
        discountHTML += `
            <div style="display: flex; justify-content: space-between; padding: 4px 0; margin-top: 4px; border-top: 1px solid #e0d0b8;">
                <span style="color: #8B4513; font-size: 14px; font-weight: 600;">Total Savings:</span>
                <span style="color: #8B4513; font-size: 14px; font-weight: 700;">-₱${totalSavings.toLocaleString()}</span>
            </div>
        `;
        
        discountContainer.innerHTML = discountHTML;
        discountContainer.style.display = 'block';
        discountContainer.style.margin = '8px 0';
        discountContainer.style.padding = '0';
        discountContainer.style.background = 'transparent';
        discountContainer.style.border = 'none';
        discountContainer.style.borderRadius = '0';
    } else if (discountContainer) {
        discountContainer.style.display = 'none';
    }
    
    // Update final total - whole number
    if (totalEl) {
        totalEl.textContent = `₱${Math.round(finalTotal).toLocaleString()}`;
        totalEl.style.color = '#8B4513';
        totalEl.style.fontWeight = 'bold';
        totalEl.style.fontSize = '20px';
    }
}

function placeOrder() {
    console.log('Starting place order process...');

    const itemsToOrder = window.checkoutItems || checkoutItems || [];
    
    if (!itemsToOrder || itemsToOrder.length === 0) {
        showToast('No items to checkout', 'error');
        return;
    }

    // Get payment method from dropdown
    const paymentSelect = document.getElementById('paymentMethod');
    const finalPaymentMethod = paymentSelect?.value;
    
    if (!finalPaymentMethod) {
        showToast('Please select a payment and delivery method', 'warning');
        paymentSelect?.focus();
        return;
    }

    // Get buyer_id
    const buyerId = window.currentBuyerId || window.currentUserId || window.buyerId || '1';

    // Check if address is required (only for delivery)
    const isDelivery = finalPaymentMethod.includes('delivery');
    const isPickup = finalPaymentMethod.includes('pickup');
    
    // Initialize address variables
    let fullName = '';
    let phoneNumber = '';
    let region = '';
    let province = '';
    let city = '';
    let barangay = '';
    let postalCode = '';
    let streetAddress = '';
    let addressLabel = 'Home';

    // Only validate and collect address for delivery orders
    if (isDelivery) {
        fullName = document.getElementById('fullName')?.value?.trim();
        phoneNumber = document.getElementById('phoneNumber')?.value?.trim();

        const regionSelect = document.getElementById('region');
        const provinceSelect = document.getElementById('province');
        const citySelect = document.getElementById('city');
        const barangaySelect = document.getElementById('barangay');
        const postalCodeInput = document.querySelector('input[name="postal_code"]');
        const streetAddressInput = document.querySelector('input[name="street_address"]');
        const addressLabelInput = document.querySelector('input[name="address_label"]:checked');

        region = regionSelect?.options[regionSelect.selectedIndex]?.text?.trim();
        province = provinceSelect?.options[provinceSelect.selectedIndex]?.text?.trim();
        city = citySelect?.options[citySelect.selectedIndex]?.text?.trim();
        barangay = barangaySelect?.options[barangaySelect.selectedIndex]?.text?.trim();
        postalCode = postalCodeInput?.value?.trim();
        streetAddress = streetAddressInput?.value?.trim();
        addressLabel = addressLabelInput?.value || 'Home';

        // Validate required fields for delivery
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
            showToast(`Please fill in: ${missingFields.join(', ')}`, 'warning');
            return;
        }

        // Validate phone number for delivery
        if (phoneNumber.length !== 11) {
            showToast('Phone number must be exactly 11 digits', 'error');
            document.getElementById('phoneNumber')?.focus();
            return;
        }

        if (!isValidPhilippineNumber(phoneNumber)) {
            showToast('Invalid Philippine phone number', 'error');
            document.getElementById('phoneNumber')?.focus();
            return;
        }
    }

    // Calculate totals
    let subtotal = 0;
    itemsToOrder.forEach(item => {
        subtotal += parseFloat(item.item_subtotal) || 0;
    });
    const total = subtotal;

    // Prepare order items
    const orderItems = itemsToOrder.map(item => {
        const productId = parseInt(item.product_id || item.shoe_id) || 0;

        return {
            product_id: productId,
            shoe_id: productId,
            product_name: item.product_name || '',
            product_price: parseFloat(item.product_price || 0),
            quantity: parseInt(item.quantity) || 1,
            selected_size: item.selected_size || '',
            selected_color: item.selected_color || '',
            is_custom_color: item.is_custom_color ? 1 : 0,
            custom_color_details: item.custom_color_details || '',
            general_customization: item.general_customization || '',
            item_subtotal: parseFloat(item.item_subtotal || 0),
            cart_item_id: item.cart_item_id && !item.cart_item_id.toString().startsWith('buynow_') 
                         ? parseInt(item.cart_item_id) 
                         : null
        };
    });

    // Save address only if delivery
    if (isDelivery) {
        saveAddress();
    }

    // Prepare order data - include all fields but they'll be null for pickup
    const orderData = {
        action: 'place_order',
        buyer_id: String(buyerId),
        full_name: isDelivery ? fullName : '',
        phone_number: isDelivery ? phoneNumber : '',
        region: isDelivery ? region : '',
        province: isDelivery ? province : '',
        city: isDelivery ? city : '',
        barangay: isDelivery ? barangay : '',
        postal_code: isDelivery ? postalCode : '',
        street_address: isDelivery ? streetAddress : '',
        address_label: isDelivery ? addressLabel : '',
        payment_method: finalPaymentMethod,
        subtotal: subtotal,
        total: total,
        order_items: orderItems
    };

    console.log('Order data:', orderData);
    console.log('Order type:', isPickup ? 'PICKUP' : 'DELIVERY');

    const placeOrderBtn = document.getElementById('btnPlaceOrder');
    const originalText = placeOrderBtn?.textContent || '';
    if (placeOrderBtn) {
        placeOrderBtn.disabled = true;
        placeOrderBtn.textContent = isPickup ? 'Placing Pickup Order...' : 'Placing Delivery Order...';
    }

    fetch('./Backend/checkout-process.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(orderData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Order placed successfully!', 'success');
            // const orderType = data.order_type || (isPickup ? 'pickup' : 'delivery');
            // showToast(`${orderType.charAt(0).toUpperCase() + orderType.slice(1)} order placed successfully!`, 'success');
            closeCheckoutModal();
            
            if (window.cartData?.selectedItems) {
                window.cartData.selectedItems.clear();
            }
            
            window.checkoutItems = [];
            checkoutItems = [];
            
            setTimeout(() => window.location.reload(), 1000);
        } else {
            throw new Error(data.message || 'Failed to place order');
        }
    })
    .catch(error => {
        console.error('Order error:', error);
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
// fectching address for checkout modal
// =====================================================

async function displayPickupAddress() {
    const paymentSelect = document.getElementById('paymentMethod');
    const selectedValue = paymentSelect?.value;
    
    // Check if it's a pickup option
    if (selectedValue && selectedValue.includes('pickup')) {
        // Get the product_id from checkout items
        if (!window.checkoutItems || window.checkoutItems.length === 0) {
            console.error('No checkout items available');
            hidePickupAddress();
            return;
        }
        
        // Get product_id from first item (assuming all items are from same seller)
        const firstItem = window.checkoutItems[0];
        const productId = firstItem.product_id || firstItem.shoe_id;
        
        if (!productId) {
            console.error('No product ID found');
            hidePickupAddress();
            return;
        }
        
        try {
            // Show loading state
            showPickupAddress({
                seller_username: 'Loading',
                seller_fullname: '',
                seller_address: 'Fetching pickup location...',
                seller_contact: ''
            });
            
            // Fetch seller address
            const response = await fetch(`./Backend/get-seller-address.php?product_id=${productId}`);
            const data = await response.json();
            
            if (data.success) {
                showPickupAddress(data);
            } else {
                showPickupAddress({ 
                    seller_username: 'Seller',
                    seller_fullname: '',
                    seller_address: 'Seller address not available. Please contact the seller.',
                    seller_contact: ''
                });
            }
        } catch (error) {
            console.error('Error fetching seller address:', error);
            showPickupAddress({ 
                seller_username: 'Error',
                seller_fullname: '',
                seller_address: 'Unable to load pickup location. Please try again.',
                seller_contact: ''
            });
        }
    } else {
        // Hide pickup address when switching to delivery
        hidePickupAddress();
    }
}


function showPickupAddress(sellerData) {
    // Remove existing pickup info first
    hidePickupAddress();
    
    // Find the payment method section container
    const paymentMethodContainer = document.querySelector('#paymentMethod')?.closest('.checkout-section');
    
    if (!paymentMethodContainer) {
        console.error('Payment method section not found');
        return;
    }
    
    // Create pickup info container
    const pickupInfo = document.createElement('div');
    pickupInfo.id = 'pickupLocationInfo';
    pickupInfo.style.cssText = `
        padding: 20px;
        background: #fff8f3;
        border: 2px solid #8B4513;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(139, 69, 19, 0.1);
    `;

    //  margin-top: 10px;
    
    // Build seller name display
    let sellerNameHTML = '';
    const shopName = sellerData.seller_username || sellerData.seller_name || 'Seller';
    const fullName = sellerData.seller_fullname || '';
    
    if (fullName && fullName.trim() !== '') {
        sellerNameHTML = `
            <div style="margin-bottom: 12px;">
                <p style="margin: 0 0 4px 0; font-weight: 700; color: #2d1810; font-size: 16px;">
                    ${shopName}'s Shop
                </p>
                <p style="margin: 0; font-size: 13px; color: #666; font-style: italic;">
                   Seller Name: ${fullName}
                </p>
            </div>
        `;
    } else {
        sellerNameHTML = `
            <p style="margin: 0 0 12px 0; font-weight: 700; color: #2d1810; font-size: 16px;">
                ${shopName}'s Shop
            </p>
        `;
    }
    
    // Build contact HTML
    let contactHTML = '';
    if (sellerData.seller_contact) {
        contactHTML = `
            <p style="margin: 8px 0 0 0; color: #8B4513; font-size: 14px; display: flex; align-items: center; gap: 6px;">
                <span style="font-size: 16px;"></span> 
                <strong>Contact:</strong> ${sellerData.seller_contact}
            </p>
        `;
    }
    
    // Set the HTML content
    pickupInfo.innerHTML = `
        <h3 style="color: #8B4513; margin: 0 0 16px 0; font-size: 18px; display: flex; align-items: center; font-weight: 700;">
            <span style="margin-right: 8px; font-size: 22px;">📍</span> Pickup Location
        </h3>
        <div style="background: white; padding: 18px; border-radius: 8px; border: 1px solid #e8ddd4;">
            ${sellerNameHTML}
            <p style="margin: 0 0 8px 0; color: #5d4037; line-height: 1.6; font-size: 14px;">
                <strong>Address:</strong> ${sellerData.seller_address}
            </p>
            ${contactHTML}
        </div>
        <p style="margin: 16px 0 0 0; font-size: 12px; color: #666; font-style: italic; display: flex; align-items: start; gap: 6px;">
            <span style="margin-top: 2px;">ℹ️</span> 
            <span>Please coordinate with the seller for pickup schedule and payment details.</span>
        </p>
    `;
    
    // Insert the pickup info right after the payment method section
    paymentMethodContainer.insertAdjacentElement('afterend', pickupInfo);
    
    console.log('Pickup location displayed successfully');
}

// Remove pickup address display when switching to delivery
function hidePickupAddress() {
    const pickupInfo = document.getElementById('pickupLocationInfo');
    if (pickupInfo) {
        pickupInfo.remove();
        console.log('Pickup location hidden');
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

    // ✅ Redirect the buyer to the chat page with the seller ID
    window.location.href = `/LOGIN/BUYER/src/buyer_start_chat.php?seller_id=${sellerId}`;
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
window.openRemoveModal = openRemoveModal;
window.closeRemoveModal = closeRemoveModal;
window.confirmRemoveItem = confirmRemoveItem;
window.updateCartCountBadge = updateCartCountBadge;
window.toggleSelectAll = toggleSelectAll;
window.toggleItemSelection = toggleItemSelection;
window.openCheckoutModal = openCheckoutModal;
window.closeCheckoutModal = closeCheckoutModal;
window.renderOrderedItems = renderOrderedItems;
window.updateSimplifiedCheckoutTotals = updateSimplifiedCheckoutTotals
window.placeOrder = placeOrder;
window.togglePaymentOptions = togglePaymentOptions;
window.toggleAddressSection = toggleAddressSection;
window.displayPickupAddress = displayPickupAddress;
window.showPickupAddress = showPickupAddress;
window.hidePickupAddress = hidePickupAddress;
window.saveAddress = saveAddress;
window.loadSavedAddress = loadSavedAddress;
window.fetchRegions = fetchRegions;
window.fetchProvinces = fetchProvinces;
window.fetchCities = fetchCities;
window.fetchBarangays = fetchBarangays;
window.populateSelect = populateSelect;
window.openSellerShop = openSellerShop;
window.messageSeller = messageSeller;