// =====================================================
// BUYER PRODUCTS SYSTEM 
// =====================================================

(function() {
    'use strict';
    
    console.log('🚀 Buyer Products System Starting...');
    
    // Prevent multiple initialization
    if (window.buyerProductsLoaded) {
        console.log('⚠️ Already loaded, skipping');
        return;
    }
    window.buyerProductsLoaded = true;

    // =====================================================
    // GLOBAL STATE VARIABLES
    // =====================================================
    
    let currentProduct = null;
    let currentImageIndex = 0;
    let currentImageArray = [];
    let selectedSize = null;
    let selectedColor = null;
    let isCustomColor = false;
    let itemToRemove = null;
    let reviewCarouselInterval = null;
// =====================================================
// COLOR MAPPING FUNCTION - new
// =====================================================

function getColorHexFromName(colorName) {
    const colorMap = {
        'black': '#000000',
        'grey': '#DCDCDC',
        'gray': '#DCDCDC',
        'white': '#FFFFFF',
        'green': '#10B981',
        'yellow': '#f1e421',
        'orange': '#ee9b1e',
        'khaki': '#c4b388',
        'beige': '#EBCB90',
        'brown': '#654320',
        'mahogany': '#592309',
        'purple': '#8B5CF6',
        'pink': '#EC4899',
        'blue': '#3B82F6',
        'navy blue': '#123458',
        'red': '#E62727',
        'maroon': '#660B05'
    };
    
    const normalized = colorName.toLowerCase().trim();
    return colorMap[normalized] || colorName;
}

/**
 * Get color name from hex value (optional helper)
 */
function getColorNameFromHex(hexValue) {
    const hexMap = {
        '#000000': 'Black',
        '#DCDCDC': 'Grey',
        '#FFFFFF': 'White',
        '#10B981': 'Green',
        '#f1e421': 'Yellow',
        '#ee9b1e': 'Orange',
        '#c4b388': 'Khaki',
        '#EBCB90': 'Beige',
        '#654320': 'Brown',
        '#592309': 'Mahogany',
        '#8B5CF6': 'Purple',
        '#EC4899': 'Pink',
        '#3B82F6': 'Blue',
        '#123458': 'Navy Blue',
        '#E62727': 'Red',
        '#660B05': 'Maroon'
    };
    
    return hexMap[hexValue] || hexValue;
}


    // Cart system
    window.cartData = window.cartData || {
        items: [],
        totals: { subtotal: 0, total: 0 },
        selectedItems: new Set()
    };

    // Checkout system
    let checkoutItems = [];
    const ADDRESS_STORAGE_KEY = 'checkout_saved_address';

    // =====================================================
    // INITIALIZATION
    // =====================================================
    
    document.addEventListener('DOMContentLoaded', function() {
        console.log('Initializing complete system...');
        
        try {
            addAnimationStyles();
            setupEventListeners();
            setupCartSystem();
            setupCheckoutSystem();
            initializePagination();
            
            setTimeout(loadCartCount, 500);
            
            console.log('✅ System initialized successfully');
        } catch (error) {
            console.error('❌ Initialization error:', error);
        }
    });

    // =====================================================
    // PRODUCT MODAL - OPEN & CLOSE
    // =====================================================
    window.openProductModal = openProductModal;
    function openProductModal(element) {
        console.log('Opening product modal');
        
        try {
            const data = element.dataset;
            
            const productData = {
                id: data.productId || '',
                name: data.productName || 'Unknown Product',
                images: parseJSON(data.productImages, []),
                price: parseFloat(data.productPrice) || 0,
                sale: parseFloat(data.productSale) || 0,
                rating: parseFloat(data.productRating) || 0,

                 reviews: parseInt(data.productReviews) || 0,

                sales: parseInt(data.productSales) || 0,
                description: data.productDescription || 'No description',
                sizes: parseJSON(data.productSizes, []),
                colors: parseJSON(data.productColors, []),
                material: data.productMaterial || 'Not specified',
                stock: parseInt(data.productStock) || 0,
                wholesale_tiers: data.wholesaleTiers || '',
                
                sellerId: parseInt(data.sellerId) || null,
                sellerName: data.sellerName || '',
                sellerFirstname: data.sellerFirstname || '',
                sellerLastname: data.sellerLastname || '',
                sellerMiddleinitial: data.sellerMiddleinitial || '',
                sellerImage: data.sellerImage || '',
                sellerContact: data.sellerContact || '',
                sellerAddress: data.sellerAddress || '',
                sellerStatus: data.sellerStatus || 'Active'
            };
            
            window.currentProduct = productData;
            currentProduct = productData;
            
            processProductImages();
            fillModalData();
            showProductModal();
            
        } catch (error) {
            console.error('Product modal error:', error);
            showModalToast('Failed to open product details', 'error');
        }
    }

    function closeProductModal() {
        console.log('Closing product modal');
        
        const modal = document.getElementById('productModal');
        if (modal) {
            modal.style.opacity = '0';
            modal.classList.remove('show');
            
            setTimeout(() => {
                modal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }, 300);
        }
        
        resetProductModalState();
    }

    function showProductModal() {
        const modal = document.getElementById('productModal');
        if (!modal) {
            console.error('Product modal element not found');
            return;
        }
        
        overrideBrowserAlerts();
        
        modal.style.display = 'flex';
        modal.style.position = 'fixed';
        modal.style.zIndex = '99999';
        modal.style.left = '0';
        modal.style.top = '0';
        modal.style.width = '100vw';
        modal.style.height = '100vh';
        modal.style.backgroundColor = 'rgba(0, 0, 0, 0.8)';
        modal.style.alignItems = 'center';
        modal.style.justifyContent = 'center';
        modal.style.opacity = '0';
        modal.style.transition = 'opacity 0.3s ease-in-out';
        modal.style.overflow = 'auto';
        modal.style.padding = '20px';
        
        setTimeout(() => {
            modal.style.opacity = '1';
            modal.classList.add('show');
        }, 10);
        
        document.body.style.overflow = 'hidden';
    }

    function resetProductModalState() {
        currentProduct = null;
        window.currentProduct = null;
        currentImageIndex = 0;
        currentImageArray = [];
        window.originalCurrentImageArray = null;
        selectedSize = null;
        selectedColor = null;
        isCustomColor = false;
        
        const qtyInput = document.getElementById('quantity');
        if (qtyInput) qtyInput.value = 1;
        
        const customInput = document.querySelector('.customization-input');
        if (customInput) customInput.value = '';
        
        document.querySelectorAll('.color-option, .size-option').forEach(el => {
            el.classList.remove('active');
        });
        
        clearCustomColorMessage();
        clearAllModalMessages();
        clearModalToasts();
    }

    // =====================================================
    // PRODUCT DATA PROCESSING
    // =====================================================
    
    function processProductImages() {
        if (!currentProduct) {
            currentImageArray = ['./images/placeholder.jpg'];
            currentImageIndex = 0;
            return;
        }
        
        currentImageArray = [];
        
        if (currentProduct.images && Array.isArray(currentProduct.images) && currentProduct.images.length > 0) {
            currentImageArray = currentProduct.images.filter(img => 
                img && typeof img === 'string' && img.trim() !== ''
            );
        }
        
        if (currentImageArray.length === 0) {
            currentImageArray = ['./images/placeholder.jpg'];
        }
        
        currentImageIndex = 0;
    }

    function fillModalData() {
        if (!currentProduct) {
            console.error('No current product available');
            return;
        }
        
        try {
            // Update product name
            const nameEl = document.getElementById('modalProductName');
            if (nameEl) nameEl.textContent = currentProduct.name;
            
            // Update description
            const descEls = document.querySelectorAll('#modalProductDescription');
            descEls.forEach(el => {
                if (el) el.textContent = currentProduct.description;
            });
            
            // Update material
            const materialEl = document.getElementById('modalMaterial');
            if (materialEl) materialEl.textContent = currentProduct.material;

            // Store original images for color switching
            if (!window.originalCurrentImageArray) {
                window.originalCurrentImageArray = [...currentImageArray];
            }
        
            // Update all product details
            updatePricing();
            updateRating();
            updateImages();
            updateColorOptionsWithCustom();
            updateSizeOptions();
            updateStock();
            setupCustomizationBox();
            setupQuantityInput();
            updateSellerInfoInModal();

            // ADDED NEW SECTION - Check seller status
            const isSellerInactive = currentProduct.sellerStatus === 'Inactive';
            if (isSellerInactive) {
                handleInactiveSeller();
            } else {
                handleActiveSeller();
            }
            
            // Load reviews
            if (currentProduct.id) {
                loadProductReviews(currentProduct.id);
            }
            
        } catch (error) {
            console.error('Fill modal error:', error);
        }
    }

    //ADDED NEW FUNCTION - Handle inactive seller - disable purchase actions
    function handleInactiveSeller() {
        // Hide action buttons
        const actionButtons = document.getElementById('actionButtons');
        if (actionButtons) {
            actionButtons.style.display = 'none';
        }
        
        // Show warning message
        showInactiveSellerWarning();
        
        // Update seller info display
        markSellerAsInactive();
    }

    //Handle active seller - show normal interface
    function handleActiveSeller() {
        // Show action buttons
        const actionButtons = document.getElementById('actionButtons');
        if (actionButtons) {
            actionButtons.style.display = 'flex';
        }
        
        // Remove any inactive warnings
        removeInactiveSellerWarning();
        
        // Ensure seller info is normal
        restoreSellerDisplay();
    }

    //Display warning banner for inactive seller
    function showInactiveSellerWarning() {
        const descriptionSection = document.querySelector('.product-description');
        if (!descriptionSection) return;
        
        // Remove existing message if any
        removeInactiveSellerWarning();
        
        // Create warning message
        const warningDiv = document.createElement('div');
        warningDiv.id = 'inactiveSellerMessage';
        warningDiv.style.cssText = `
            background: linear-gradient(135deg, #fff3cd 0%, #ffe69c 100%);
            border: 2px solid #ffc107;
            border-radius: 12px;
            padding: 20px;
            margin-top: 20px;
            text-align: center;
        `;
        warningDiv.innerHTML = `
            <div style="display: flex; align-items: center; justify-content: center; gap: 12px; margin-bottom: 12px;">
                <i class="fas fa-exclamation-triangle" style="font-size: 28px; color: #856404;"></i>
                <h3 style="margin: 0; font-size: 20px; font-weight: 700; color: #856404;">Seller Unavailable</h3>
            </div>
            <p style="margin: 0; font-size: 15px; color: #856404; line-height: 1.6;">
                This seller is currently inactive. You can add this product to your cart, 
                but purchases are temporarily unavailable. The seller may become active again in the future.
            </p>
        `;
        
        descriptionSection.after(warningDiv);
    }

    // Remove inactive seller warning
    function removeInactiveSellerWarning() {
        const existingMessage = document.getElementById('inactiveSellerMessage');
        if (existingMessage) {
            existingMessage.remove();
        }
    }

    //Mark seller as inactive in UI
    function markSellerAsInactive() {
        const sellerNameElement = document.getElementById('modalSellerName');
        const sellerImage = document.getElementById('modalSellerImage');
        const sellerInitials = document.getElementById('modalSellerInitials');
        
        if (sellerNameElement) {
            const fullName = `${currentProduct.sellerFirstname} ${currentProduct.sellerLastname}`.trim() || currentProduct.sellerName;
            
            sellerNameElement.innerHTML = `
                ${fullName} 
                <span style="
                    display: inline-block;
                    background: #dc3545;
                    color: white;
                    font-size: 10px;
                    padding: 2px 8px;
                    border-radius: 12px;
                    margin-left: 8px;
                    font-weight: 600;
                    vertical-align: middle;
                ">INACTIVE</span>
            `;
            
            sellerNameElement.style.color = '#6c757d';
            sellerNameElement.style.cursor = 'not-allowed';
            sellerNameElement.style.textDecoration = 'none';
        }
        
        // Grayscale seller image
        if (sellerImage && sellerImage.style.display !== 'none') {
            sellerImage.style.filter = 'grayscale(100%) opacity(0.6)';
        }
        
        // Dim initials
        if (sellerInitials && sellerInitials.style.display !== 'none') {
            sellerInitials.style.opacity = '0.6';
            sellerInitials.style.background = '#6c757d';
        }
    }

    //Restore normal seller display
    function restoreSellerDisplay() {
        const sellerNameElement = document.getElementById('modalSellerName');
        const sellerImage = document.getElementById('modalSellerImage');
        const sellerInitials = document.getElementById('modalSellerInitials');
        
        if (sellerNameElement) {
            sellerNameElement.style.color = '#8B4513';
            sellerNameElement.style.cursor = 'pointer';
            sellerNameElement.style.textDecoration = 'underline';
        }
        
        if (sellerImage) {
            sellerImage.style.filter = 'none';
        }
        
        if (sellerInitials) {
            sellerInitials.style.opacity = '1';
            sellerInitials.style.background = '#8B4513';
        }
    }
    //end of Handle inactive seller functions

    function updatePricing() {
        if (!currentProduct) return;
        
        const currentPriceEl = document.getElementById('modalCurrentPrice');
        const originalPriceEl = document.getElementById('modalOriginalPrice');
        
        let finalPrice = currentProduct.price;
        
        if (currentProduct.sale > 0) {
            finalPrice = currentProduct.price * (1 - currentProduct.sale / 100);
            if (currentPriceEl) currentPriceEl.textContent = `₱${Math.round(finalPrice)}`;
            if (originalPriceEl) {
                originalPriceEl.textContent = `₱${Math.round(currentProduct.price)}`;
                originalPriceEl.style.display = 'inline';
            }
        } else {
            if (currentPriceEl) currentPriceEl.textContent = `₱${Math.round(currentProduct.price)}`;
            if (originalPriceEl) originalPriceEl.style.display = 'none';
        }
    }

    function updateRating() {
    if (!currentProduct) return;
    
    const starsEl = document.getElementById('modalStars');
    if (starsEl) {
        const rating = parseFloat(currentProduct.rating) || 0;
        const reviews = parseInt(currentProduct.reviews) || 0;
        
        let starsHTML = '<div class="star">';
        for (let i = 0; i < 5; i++) {
            starsHTML += i < Math.floor(rating) ? '★' : '☆';
        }
        starsHTML += '</div>';
        starsHTML += `<span class="rating-value">(${rating. toFixed(1)})</span>`;
        starsEl.innerHTML = starsHTML;
    }
    
    const ratingTextEl = document.getElementById('modalRatingText');
    if (ratingTextEl) {
        const reviews = parseInt(currentProduct.reviews) || 0;
        const sales = parseInt(currentProduct.sales) || 0;
        ratingTextEl.textContent = `${reviews} Review${reviews !== 1 ? 's' : ''} | ${sales} Sold`;
    }
}

    function updateStock() {
    if (!currentProduct) return;
    
    // Update stock quantity display
    const stockEl = document.getElementById('modalStockQuantity');
    if (stockEl) stockEl.textContent = currentProduct.stock;
    
    // Update quantity input
    const qtyInput = document.getElementById('quantity');
    if (qtyInput) {
        qtyInput.value = 1;
        qtyInput.max = currentProduct.stock;
        qtyInput.disabled = currentProduct.stock === 0;
    }
    
    // Get buttons
    const cartBtn = document.querySelector('.btn-cart');
    const buyBtn = document.querySelector('.btn-buy');
    
    // Handle sold out state
    if (currentProduct.stock === 0) {
        // Disable cart button with gray styling
        if (cartBtn) {
            cartBtn.disabled = true;
            cartBtn.textContent = 'OUT OF STOCK';
            cartBtn.style.backgroundColor = '#cccccc';
            cartBtn.style.color = '#666666';
            cartBtn.style.cursor = 'not-allowed';
            cartBtn.style.opacity = '0.7';
            cartBtn.style.border = 'none';
            cartBtn.style.pointerEvents = 'none';
        }
        
        // Disable buy button with gray styling
        if (buyBtn) {
            buyBtn.disabled = true;
            buyBtn.textContent = 'OUT OF STOCK';
            buyBtn.style.backgroundColor = '#cccccc';
            buyBtn.style.color = '#666666';
            buyBtn.style.cursor = 'not-allowed';
            buyBtn.style.opacity = '0.7';
            buyBtn.style.border = 'none';
            buyBtn.style.pointerEvents = 'none';
        }
    } 
    // Handle available stock state
    else {
        // Reset cart button to normal
        if (cartBtn) {
            cartBtn.disabled = false;
            cartBtn.textContent = '🛒 ADD TO CART';
            cartBtn.style.backgroundColor = '';
            cartBtn.style.color = '';
            cartBtn.style.cursor = 'pointer';
            cartBtn.style.opacity = '1';
            cartBtn.style.border = '';
            cartBtn.style.pointerEvents = 'auto';
        }
        
        // Reset buy button to normal
        if (buyBtn) {
            buyBtn.disabled = false;
            buyBtn.textContent = 'BUY NOW';
            buyBtn.style.backgroundColor = '';
            buyBtn.style.color = '';
            buyBtn.style.cursor = 'pointer';
            buyBtn.style.opacity = '1';
            buyBtn.style.border = '';
            buyBtn.style.pointerEvents = 'auto';
        }
    }
}

    // =====================================================
    // COLOR & SIZE SELECTION
    // =====================================================
    
    function updateColorOptionsWithCustom() {
    const container = document.getElementById('colorOptions');
    if (!container) return;
    
    container.innerHTML = '';
    
    // Add all colors from product
    if (currentProduct.colors && Array.isArray(currentProduct.colors) && currentProduct.colors.length > 0) {
        currentProduct.colors.forEach(function(colorValue, colorIndex) {
            if (!colorValue) return;
            
            let colorName = '';
            let hexColor = '';
            
            // Parse "ColorName|#hexvalue" format
            if (typeof colorValue === 'string' && colorValue.includes('|')) {
                const parts = colorValue.split('|');
                colorName = parts[0].trim();
                hexColor = parts[1].trim();
            } else {
                // hexColor = colorValue;
                // colorName = colorValue;
                colorName = colorValue;
                hexColor = getColorHexFromName(colorValue);
            }
            
            // Create color circle with correct hex color background
            const div = document.createElement('div');
            div.className = 'color-option';
            div.style.width = '40px';
            div.style.height = '40px';
            div.style.borderRadius = '50%';
            div.style.margin = '5px';
            div.style.cursor = 'pointer';
            div.style.border = '3px solid #ddd';
            div.style.backgroundColor = hexColor;
            div.style.transition = 'all 0.3s ease';
            div.style.display = 'inline-block';
            div.style.boxSizing = 'border-box';
            div.title = colorName;
            div.dataset.colorHex = hexColor;
            div.dataset.colorName = colorName;

            // First color selected by default
            if (colorIndex === 0) {
                div.classList.add('active');
                div.style.transform = 'scale(1.1)';
                div.style.border = '4px solid #654321';
                div.style.boxShadow = '0 0 0 2px rgba(101, 67, 33, 0.3)';
                selectedColor = colorValue;
                setTimeout(() => {
                    if (currentProduct && currentProduct.id) {
                        loadColorSpecificImages(currentProduct.id, hexColor);
                    }}, 100);
            }           
            div.onclick = function() {
                selectColor(div, colorValue, false);
            };            
            container.appendChild(div);
        });
    }
    
    // Add "Request Custom Color" button
    const customDiv = document.createElement('div');
    customDiv.className = 'color-option custom-color-option';
    customDiv.style.cssText = `
        width: 40px; height: 40px; border: 3px dashed #654321; border-radius: 50%;
        margin: 5px; cursor: pointer; display: inline-flex; align-items: center;
        justify-content: center; background: linear-gradient(45deg, #f8f9fa 25%, transparent 25%),
        linear-gradient(-45deg, #f8f9fa 25%, transparent 25%),
        linear-gradient(45deg, transparent 75%, #f8f9fa 75%),
        linear-gradient(-45deg, transparent 75%, #f8f9fa 75%);
        background-size: 8px 8px; color: #654321; font-size: 12px; font-weight: bold;
        transition: all 0.3s ease; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        box-sizing: border-box;
    `;
    customDiv.innerHTML = '<i class="fas fa-palette" style="font-size: 16px;"></i>';
    customDiv.title = 'Request a custom color';
    customDiv.onclick = function() {
        selectColor(customDiv, 'custom', true);
    };
    
    container.appendChild(customDiv);
    selectedColor = null;
    isCustomColor = false;
}

function selectColor(element, color, isCustom) {
    if (isCustom === undefined) isCustom = false;

    document.querySelectorAll('.color-option').forEach(function(el) {
        el.classList.remove('active');
        el.style.transform = '';
        el.style.boxShadow = '';
        el.style.border = el.classList.contains('custom-color-option') 
            ? '3px dashed #654321' 
            : '3px solid #ddd';
    });
    
    // Set active state
    element.classList.add('active');
    element.style.transform = 'scale(1.1)';
    element.style.border = '4px solid #654321';
    element.style.boxShadow = '0 0 0 2px rgba(101, 67, 33, 0.3)';
    
    selectedColor = color;
    isCustomColor = isCustom;
    
    if (isCustom === true) {
        element.style.transform = 'scale(1.15)';
        element.style.border = '4px solid #8B4513';
        element.style.boxShadow = '0 0 0 3px rgba(139, 69, 19, 0.3)';
        showCustomColorMessage();
        updateCustomizationBoxForCustomColor();
    } else {
        clearCustomColorMessage();
        resetCustomizationBox();

        let hexColor = element.dataset.colorHex;
        
        // If color contains "|", it's a custom color in format "Name|#hex"
        if (color && color.includes('|')) {
            hexColor = color.split('|')[1].trim();
        } else if (!hexColor) {
            hexColor = getColorHexFromName(color);
        }

        // ACTIVATE COLOR-SPECIFIC IMAGE LOADING
        // const hexColor = element.dataset.colorHex;
        if (hexColor && currentProduct && currentProduct.id) {
            loadColorSpecificImages(currentProduct.id, hexColor);
        }
    }
}

/**
 * Load color-specific images when a color is selected
 */
function loadColorSpecificImages(shoeId, colorHex) {
    console.log('Modal color picked:', colorHex, 'product:', shoeId);
    
    fetch(`./Backend/dashboard-get-color-images.php?shoe_id=${shoeId}&color=${encodeURIComponent(colorHex)}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            console.log('Color images response:', data);
            
            if (data.success && data.images && data.images.length > 0) {
                if (!window.originalCurrentImageArray) {
                    window.originalCurrentImageArray = [...currentImageArray];
                }
                
                // Map color-specific images
                const colorImages = data.images.map(img => {
                    if (!img) return null;
                    
                    if (img.startsWith('http://') || img.startsWith('https://') || img.startsWith('../')) {
                        return img;
                    }
                    
                    if (img.startsWith('uploads/')) {
                        return '../../SellerCodes/' + img;
                    } else if (img.startsWith('./uploads/')) {
                        return '../../SellerCodes/' + img.substring(2);
                    } else if (img.startsWith('/uploads/')) {
                        return '../..' + img;
                    }
                    
                    return '../../SellerCodes/uploads/items/' + img;
                }).filter(img => img !== null);
                
                // If no valid images, keep original
                if (colorImages.length === 0) {
                    console.warn('No valid color images found');
                    currentImageArray = [...window.originalCurrentImageArray];
                } else {
                    // Show color-specific images first
                    const remainingOriginals = window.originalCurrentImageArray.filter(
                        origImg => !colorImages.includes(origImg)
                    );
                    currentImageArray = [...colorImages, ...remainingOriginals];
                }
                
                // Reset to first image
                currentImageIndex = 0;
                updateImages();
                        
            } else if (data.fallback) {
                // No color-images, restore originals
                if (window.originalCurrentImageArray) {
                    currentImageArray = [...window.originalCurrentImageArray];
                    currentImageIndex = 0;
                    updateImages();
                }
                console.log('Using fallback images');
            }
        })
        .catch(error => {
            console.error('Error loading color images:', error);
            // Restore original images
            if (window.originalCurrentImageArray) {
                currentImageArray = [...window.originalCurrentImageArray];
                currentImageIndex = 0;
                updateImages();
            }
        });
}

    function updateSizeOptions() {
        const container = document.getElementById('sizeOptions');
        if (!container) return;
        
        container.innerHTML = '';
        
        if (currentProduct.sizes && currentProduct.sizes.length > 0) {
            currentProduct.sizes.forEach(size => {
                const div = document.createElement('div');
                div.className = 'size-option';
                div.textContent = size;
                div.onclick = () => selectSize(div, size);
                container.appendChild(div);
            });
        }
        
        selectedSize = null;
    }

    function selectSize(element, size) {
        document.querySelectorAll('.size-option').forEach(el => {
            el.classList.remove('active');
        });
        
        element.classList.add('active');
        selectedSize = size;
    }

    // =====================================================
    // QUANTITY MANAGEMENT
    // =====================================================
    
    function setupQuantityInput() {
        const qtyInput = document.getElementById('quantity');
        if (!qtyInput) return;
        
        qtyInput.min = '1';
        qtyInput.step = '1';
        qtyInput.value = '1';
        
        qtyInput.addEventListener('input', function() {
            validateQuantity(this);
        });
        
        qtyInput.addEventListener('keydown', function(e) {
            const allowedKeys = [8, 9, 27, 13, 46];
            if (allowedKeys.indexOf(e.keyCode) !== -1 ||
                (e.keyCode === 65 && e.ctrlKey === true) ||
                (e.keyCode >= 35 && e.keyCode <= 39)) {
                return;
            }
            
            if ((e.shiftKey || (e.keyCode < 48 || e.keyCode > 57)) && 
                (e.keyCode < 96 || e.keyCode > 105)) {
                e.preventDefault();
            }
        });
        
        qtyInput.addEventListener('blur', function() {
            validateQuantity(this);
        });
    }

    function validateQuantity(input) {
        let value = input.value.replace(/[^\d]/g, '');
        let numValue = parseInt(value) || 1;
        
        if (numValue < 1) numValue = 1;
        
        const stock = currentProduct ? currentProduct.stock : 1;
        if (numValue > stock) {
            numValue = stock;
            showModalMessage('stock', `Only ${stock} items available`, 'warning');
        } else {
            clearModalMessage('stock');
        }
        
        input.value = numValue;
    }

    function increaseQuantity() {
        const input = document.getElementById('quantity');
        if (!input || !currentProduct) return;
        
        const current = parseInt(input.value) || 1;
        const stock = currentProduct.stock || 0;
        
        if (current >= stock) {
            showModalMessage('stock', `Only ${stock} items available`, 'warning');
            return;
        }
        
        input.value = current + 1;
        clearModalMessage('stock');
    }

    function decreaseQuantity() {
        const input = document.getElementById('quantity');
        if (!input) return;
        
        const current = parseInt(input.value) || 1;
        if (current <= 1) {
            input.value = 1;
            return;
        }
        
        input.value = current - 1;
        clearModalMessage('stock');
    }

    // =====================================================
    // VALIDATION
    // =====================================================
    
    function validateSizeSelection() {
        if (currentProduct && currentProduct.sizes && 
            currentProduct.sizes.length > 0 && !selectedSize) {
            // showModalMessage('size', 'Please select a size first', 'warning');
            showModalToast('Please select a size first', 'warning');
            return false;
        }
        clearModalMessage('size');
        return true;
    }

    function validateColorSelection() {
        if (currentProduct && currentProduct.colors && 
            currentProduct.colors.length > 0 && !selectedColor) {
            // showModalMessage('color', 'Please select a color first', 'warning');
            showModalToast('Please select a color first', 'warning');
            return false;
        }
        
        if (isCustomColor) {
            const customBox = document.querySelector('.customization-input');
            if (!customBox || !customBox.value || customBox.value.trim() === '') {
                showModalMessage('color', 'Please describe your custom color', 'warning');
                if (customBox) customBox.focus();
                return false;
            }
        }
        
        clearModalMessage('color');
        return true;
    }

    // =====================================================
    // ADD TO CART (NO TOAST MESSAGES)
    // =====================================================
    window.addToCart = addToCart;
    function addToCart() {
        console.log('Adding to cart...');
        
        if (!currentProduct) {
            showModalToast('Product data not available', 'error');
            return;
        }
        
        if (!validateSizeSelection()) return;
        if (!validateColorSelection()) return;
        
        const customBox = document.querySelector('.customization-input');
        const customizationText = customBox?.value.trim() || '';
        const qtyInput = document.getElementById('quantity');
        const quantity = parseInt(qtyInput?.value) || 1;
        
        if (quantity > currentProduct.stock) {
            showModalToast(`Only ${currentProduct.stock} items available`, 'warning');
            return;
        }
        
        let finalPrice = currentProduct.price;
        if (currentProduct.sale > 0) {
            finalPrice = currentProduct.price * (1 - currentProduct.sale / 100);
        }
        
        const cartRequestData = {
            action: 'add_to_cart',
            shoe_id: currentProduct.id,
            product_name: currentProduct.name,
            product_price: Math.round(finalPrice),
            selected_color: isCustomColor ? 'Custom Color' : selectedColor,
            is_custom_color: isCustomColor ? 1 : 0,
            custom_color_details: isCustomColor ? customizationText : '',
            general_customization: isCustomColor ? '' : customizationText,
            selected_size: selectedSize,
            quantity: quantity
        };
        
        const cartBtn = document.querySelector('.btn-cart');
        const originalText = cartBtn?.textContent;
        if (cartBtn) {
            cartBtn.disabled = true;
            cartBtn.textContent = '🔄 Adding...';
        }
        
        fetch('./Backend/add-to-cart-process.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams(cartRequestData)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // NO TOAST - Just update count and close modal
                showModalToast('Added to cart successfully', 'success');
                updateCartCount(data.cart_count);
                setTimeout(() => closeProductModal(), 1000);
            } else {
                throw new Error(data.message || 'Failed to add to cart');
            }
        })
        .catch(error => {
            console.error('Cart error:', error);
            showModalToast('❌ ' + error.message, 'error');
        })
        .finally(() => {
            if (cartBtn) {
                cartBtn.disabled = false;
                cartBtn.textContent = originalText || '🛒 ADD TO CART';
            }
        });
    }

    // =====================================================
    // BUY NOW
    // =====================================================
    window.buyNow = buyNow;
function buyNow() {
    console.log('Buy Now clicked');
    
    if (!currentProduct) {
        showModalToast('Product data not available', 'error');
        return;
    }

    // CHECK SELLER STATUS - ADD THIS
    if (currentProduct.sellerStatus === 'Inactive') {
        showModalToast('Cannot purchase from inactive seller', 'error');
        return;
    }
    
    if (!validateSizeSelection()) return;
    if (!validateColorSelection()) return;
    
    const customBox = document.querySelector('.customization-input');
    const customizationText = customBox?.value.trim() || '';
    const qtyInput = document.getElementById('quantity');
    const quantity = parseInt(qtyInput?.value) || 1;
    
    if (quantity > currentProduct.stock) {
        showModalToast(`Only ${currentProduct.stock} items available`, 'warning');
        return;
    }
    
    const originalPrice = Math.round(currentProduct.price);
    const saleDiscountPercent = Math.round(currentProduct.sale > 0 ? currentProduct.sale : 0);
    
    let priceAfterSale = originalPrice;
    if (saleDiscountPercent > 0) {
        priceAfterSale = Math.round(originalPrice * (1 - saleDiscountPercent / 100));
    }
    
    const wholesaleInfo = calculateWholesaleDiscount(quantity, priceAfterSale);
    const finalPrice = wholesaleInfo.finalPrice;
    const wholesaleDiscountPercent = Math.round(wholesaleInfo.discount);
    
    const buyNowItem = {
        cart_item_id: `buynow_${Date.now()}`,
        product_id: currentProduct.id || currentProduct.shoe_id,
        shoe_id: currentProduct.id || currentProduct.shoe_id,
        product_name: currentProduct.name,
        product_price: finalPrice,
        original_price: originalPrice,
        price_after_sale: priceAfterSale,
        product_image: currentProduct.images && currentProduct.images.length > 0 ? 
            currentProduct.images[0] : './images/placeholder.jpg',
        selected_size: selectedSize,
        selected_color: isCustomColor ? 'Custom Color' : selectedColor,
        is_custom_color: isCustomColor ? 1 : 0,
        custom_color_details: isCustomColor ? customizationText : '',
        general_customization: isCustomColor ? '' : customizationText,
        special_request: customizationText,
        quantity: quantity,
        sale_discount: saleDiscountPercent,
        wholesale_discount: wholesaleDiscountPercent,
        item_subtotal: finalPrice * quantity,
        original_subtotal: originalPrice * quantity
    };
    
    window.checkoutItems = [buyNowItem];
    if (typeof checkoutItems !== 'undefined') {
        checkoutItems = [buyNowItem];
    }
    
    // ✅ NEW: SET SOURCE - User came from buy now
    checkoutSource = 'buynow';
    // ✅ NEW: SAVE PRODUCT STATE - Store for back navigation
    buyNowProduct = {
        element: currentProduct,
        selectedSize: selectedSize,
        selectedColor: selectedColor,
        isCustomColor: isCustomColor,
        customization: customizationText,
        quantity: quantity
    };
    
    setTimeout(() => {
        closeProductModal();
        setTimeout(() => {
            if (typeof openCheckoutModal === 'function') {
                openCheckoutModal();
            } else {
                showToast('Unable to open checkout', 'error');
            }
        }, 300);
    }, 500);
}


    function calculateWholesaleDiscount(quantity, basePrice) {
        let discountPercent = 0;
        let applicableTier = null;
        
        const wholesaleTiersStr = window.currentProduct?.wholesale_tiers || 
                                  currentProduct?.wholesale_tiers || '';
        
        if (wholesaleTiersStr && wholesaleTiersStr !== '') {
            const tiers = [];
            const tierPairs = wholesaleTiersStr.split('|');
            
            tierPairs.forEach(pair => {
                const [range, discount] = pair.split(':');
                if (range && discount) {
                    const [min, max] = range.split('-');
                    tiers.push({
                        minQty: parseInt(min),
                        maxQty: parseInt(max),
                        discount: Math.round(parseFloat(discount))
                    });
                }
            });
            
            for (const tier of tiers) {
                if (quantity >= tier.minQty && quantity <= tier.maxQty) {
                    discountPercent = tier.discount;
                    applicableTier = tier;
                    break;
                }
            }
        }
        
        const finalPrice = discountPercent > 0 ? 
            Math.round(basePrice * (1 - discountPercent / 100)) : 
            Math.round(basePrice);
        
        return {
            discount: discountPercent,
            finalPrice: finalPrice,
            originalPrice: Math.round(basePrice),
            savings: Math.round(basePrice - finalPrice),
            tier: applicableTier
        };
    }

    // =====================================================
    // CART MODAL SYSTEM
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
    }
    window.openCartModal = openCartModal;
    function openCartModal() {
    const modal = document.getElementById('cartViewModal');
    if (!modal) return;
    
    modal.style.display = 'flex';
    setTimeout(() => modal.classList.add('show'), 10);
    
    document.body.style.overflow = 'hidden';
    
    // Preserve existing selections when reopening cart
    const existingSelections = window.cartData?.selectedItems ? 
        new Set(window.cartData.selectedItems) : new Set();
    
    loadCartItems().then(() => {
        // Restore selections after items are loaded
        if (existingSelections.size > 0) {
            window.cartData.selectedItems = existingSelections;
            restoreCartSelections();
        }
    });
}


   function closeCartViewModal() {
    const modal = document.getElementById('cartViewModal');
    if (modal) {
        modal.classList.remove('show');
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
}



    function loadCartItems() {
    showCartState('loading');
    
    return fetch('./Backend/fetch-cart-items.php', {
        method: 'GET',
        headers: { 'Content-Type': 'application/json' }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            if (!window.cartData) {
                window.cartData = {
                    items: [],
                    totals: { subtotal: 0, total: 0 },
                    selectedItems: new Set()
                };
            }
            
            // Preserve existing selections
            const previousSelections = new Set(window.cartData.selectedItems);
            
            // Update cart data
            window.cartData.items = data.items;
            window.cartData.totals = data.totals;
            
            // Restore selections for items that still exist
            if (previousSelections.size > 0) {
                const currentItemIds = data.items.map(item => item.cart_item_id);
                previousSelections.forEach(itemId => {
                    if (currentItemIds.includes(itemId)) {
                        window.cartData.selectedItems.add(itemId);
                    }
                });
            }
            
            // Display cart based on items
            if (data.items.length === 0) {
                showCartState('empty');
            } else {
                showCartState('items');
                displayCartItems(data.items);
                renderCartSummary(data.totals);
            }
            
            // Return success (for promise chain)
            return data;
        } else {
            throw new Error(data.message || 'Failed to load cart');
        }
    })
    .catch(error => {
        console.error('Load cart error:', error);
        showCartState('error', error.message);
        throw error; // Re-throw for promise chain
    });
}

function restoreCartSelections() {
    const cartData = getCartData();
    if (!cartData.selectedItems || cartData.selectedItems.size === 0) return;
    
    // Update individual item checkboxes
    document.querySelectorAll('.cart-item-checkbox').forEach(checkbox => {
        const itemId = parseInt(checkbox.closest('.cart-item').dataset.itemId);
        if (cartData.selectedItems.has(itemId)) {
            checkbox.checked = true;
        }
    });
    
    // Update "Select All" checkbox
    const selectAllCheckbox = document.getElementById('selectAllCart');
    if (selectAllCheckbox) {
        const totalItems = cartData.items.length;
        const selectedCount = cartData.selectedItems.size;
        
        selectAllCheckbox.checked = selectedCount === totalItems;
        selectAllCheckbox.indeterminate = selectedCount > 0 && selectedCount < totalItems;
    }
    
    // Update remove button and summary
    updateRemoveSelectedButton();
    renderCartSummary(cartData.totals);
}

window.restoreCartSelections = restoreCartSelections;

function displayCartItems(items) {
    const container = document.getElementById('cartItems');
    if (!container) return;

    //ADD: Check if any items are from inactive sellers
    //const hasInactiveItems = items.some(item => item.is_seller_inactive === true);

    //ADD Count only AVAILABLE items
    const availableItemsCount = items.filter(item => item.is_seller_inactive !== true).length;

    // NEW: Combined header with Select All and Remove Selected side by side
   let html = `
        <div class="select-all-section" style="
            padding: 12px; 
            border-bottom: 1px solid #eee; 
            background: #f8f9fa;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        ">
            <label style="display: flex; align-items: center; gap: 8px; font-weight: 500; cursor: pointer;">
                <input type="checkbox" id="selectAllCart" class="select-all-checkbox" 
                    onchange="window.toggleSelectAll()" style="width: 16px; height: 16px;">
                <span>Select All (${availableItemsCount} items)</span>
            </label>
            
            <!-- UPDATED: Icon-only trash button -->
            <button class="btn-remove-selected" 
                    id="removeSelectedBtn"
                    onclick="window.removeSelectedItems()" 
                    title="Remove selected items"
                    style="
                        background: #dc3545;
                        color: white;
                        border: none;
                        width: 36px;
                        height: 36px;
                        border-radius: 50%;
                        cursor: pointer;
                        display: none;
                        align-items: center;
                        justify-content: center;
                        transition: all 0.3s ease;
                        box-shadow: 0 2px 4px rgba(220, 53, 69, 0.3);
                    ">
               <i class="fas fa-trash-alt"></i>
                <span id="removeSelectedText"></span>
            </button>
        </div>
    `;

    items.forEach(function(item) {
        const isSelected = window.cartData?.selectedItems?.has(item.cart_item_id) || false;
        const isInactive = item.is_seller_inactive === true; //ADD: Check if seller is inactive
        
        // EXTRACT ONLY COLOR NAME - NO HEX VALUE
        let displayColorName = '';
        if (item.selected_color && item.selected_color.includes('|')) {
            const colorParts = item.selected_color.split('|');
            displayColorName = colorParts[0].trim();
        } else if (item.selected_color === 'Custom Color') {
            displayColorName = '🎨 Custom Color';
        } else {
            displayColorName = item.selected_color || 'No Color';
        }
        
        let specialRequest = '';
        if (item.is_custom_color && item.custom_color_details) {
            specialRequest = `
                <div style="font-size: 11px; color: #f57c00; margin-bottom: 6px; 
                           font-style: italic; background: #fff3e0; padding: 4px 8px; border-radius: 4px;">
                    🎨 Custom Color: ${escapeHtml(item.custom_color_details)}
                </div>`;
        } else if (!item.is_custom_color && item.general_customization) {
            specialRequest = `
                <div style="font-size: 11px; color: #8B4513; margin-bottom: 6px; 
                           font-style: italic; background: #f9f7f4; padding: 4px 8px; border-radius: 4px;">
                    Special Request: ${escapeHtml(item.general_customization)}
                </div>`;
        }

        // FIXED CALCULATION
        const originalPrice = parseFloat(item.original_price || item.product_price);
        const saleDiscount = parseFloat(item.sale_discount) || 0;
        const wholesaleDiscount = parseFloat(item.wholesale_discount) || 0;
        const quantity = parseInt(item.quantity);

        const subtotal = originalPrice * quantity;

        let priceAfterSale = originalPrice;
        let saleDiscountAmount = 0;
        if (saleDiscount > 0) {
            priceAfterSale = originalPrice * (1 - saleDiscount / 100);
            saleDiscountAmount = (originalPrice - priceAfterSale) * quantity;
        }

        let finalPricePerUnit = priceAfterSale;
        let bulkDiscountAmount = 0;
        if (wholesaleDiscount > 0) {
            finalPricePerUnit = priceAfterSale * (1 - wholesaleDiscount / 100);
            bulkDiscountAmount = (priceAfterSale - finalPricePerUnit) * quantity;
        }

        const finalTotal = Math.round(finalPricePerUnit * quantity * 100) / 100;
        const displayPrice = Math.round(originalPrice);

        let discountBadges = '';
        if (saleDiscount > 0) {
            discountBadges += `<span style="background: #ff6b6b; color: white; padding: 2px 8px; 
                                      border-radius: 12px; font-size: 11px; margin-right: 4px; 
                                      font-weight: 600;">Sale -${Math.round(saleDiscount)}%</span>`;
        }
        if (wholesaleDiscount > 0) {
            discountBadges += `<span style="background: #4caf50; color: white; padding: 2px 8px; 
                                      border-radius: 12px; font-size: 11px; 
                                      font-weight: 600;">Bulk -${Math.round(wholesaleDiscount)}%</span>`;
        }

        //ADD: Add "UNAVAILABLE" badge if seller is inactive
        let unavailableBadge = '';
        if (isInactive) {
            unavailableBadge = `
                <span style="background: #dc3545; color: white; padding: 3px 10px; 
                             border-radius: 12px; font-size: 11px; font-weight: 700; 
                             margin-left: 8px; letter-spacing: 0.5px;">
                    UNAVAILABLE
                </span>`;
        }

        //ADD: Add opacity and grayscale for inactive items
        const itemStyle = isInactive ? 'opacity: 0.6; filter: grayscale(50%);' : '';

        html += `
            <div class="cart-item" data-item-id="${item.cart_item_id}" 
                style="display: flex; padding: 16px; border-bottom: 1px solid #eee; gap: 12px;">
                <input type="checkbox" class="cart-item-checkbox" 
                    ${isSelected ? 'checked' : ''} 
                    ${isInactive ? 'disabled' : ''}
                    onchange="window.toggleItemSelection(${item.cart_item_id})"
                    style="width: 16px; height: 16px; margin-top: 4px; ${isInactive ? 'cursor: not-allowed;' : ''}"> 
                <img src="${escapeHtml(item.product_image)}" 
                    alt="${escapeHtml(item.product_name)}" 
                    onerror="this.src='./images/placeholder.jpg'"
                    style="width: 80px; height: 80px; object-fit: cover; border-radius: 8px;">
                <div class="cart-item-details" style="flex: 1;">
                    <div style="font-weight: 600; font-size: 14px; margin-bottom: 6px;">
                        ${escapeHtml(item.product_name)}
                        ${unavailableBadge}
                    </div>
                    <div style="display: flex; gap: 6px; margin-bottom: 8px; flex-wrap: wrap;">
                        <span style="background: #e3f2fd; color: #1976d2; padding: 2px 8px; 
                                    border-radius: 12px; font-size: 11px;">
                            Size: ${escapeHtml(item.selected_size)}
                        </span>
                        <span style="background: #f3e5f5; color: #7b1fa2; padding: 2px 8px; 
                                    border-radius: 12px; font-size: 11px;">
                            ${escapeHtml(displayColorName)}
                        </span>
                    </div>
                    ${discountBadges ? `<div style="margin-bottom: 8px;">${discountBadges}</div>` : ''}
                    ${specialRequest}
                    ${isInactive ? `
                        <div style="background: #fff3cd; border-left: 3px solid #ffc107; padding: 8px; 
                                   margin-top: 8px; border-radius: 4px;">
                            <span style="color: #856404; font-size: 12px; font-weight: 600;">
                                ⚠️ The seller is currently unavailable
                            </span>
                        </div>` : ''}
                    <div style="display: flex; justify-content: space-between; margin-top: 12px;">
                        <div style="display: flex; gap: 8px; background: #f5f5f5; border-radius: 6px; padding: 2px;">
                            <button onclick="window.updateItemQuantity(${item.cart_item_id}, ${item.quantity - 1})"
                                ${item.quantity <= 1 || isInactive ? 'disabled' : ''}
                                style="width: 28px; height: 28px; border: none; 
                                       background: ${item.quantity <= 1 || isInactive ? '#ccc' : '#654321'}; 
                                       color: white; border-radius: 4px; cursor: ${item.quantity <= 1 || isInactive ? 'not-allowed' : 'pointer'}; font-weight: bold;">−</button>
                            <input type="number" value="${item.quantity}" min="1" max="${item.stock_available}"
                                ${isInactive ? 'disabled' : ''}
                                onchange="window.updateItemQuantity(${item.cart_item_id}, this.value)"
                                style="width: 60px; height: 32px; text-align: center; border: 1px solid #ddd; 
                                    border-radius: 4px; font-weight: 600;">
                            <button onclick="window.updateItemQuantity(${item.cart_item_id}, ${item.quantity + 1})"
                                ${item.quantity >= item.stock_available || isInactive ? 'disabled' : ''}
                                style="width: 28px; height: 28px; border: none; 
                                       background: ${item.quantity >= item.stock_available || isInactive ? '#ccc' : '#654321'}; 
                                       color: white; border-radius: 4px; cursor: ${item.quantity >= item.stock_available || isInactive ? 'not-allowed' : 'pointer'}; font-weight: bold;">+</button>
                        </div>
                        <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 8px;">
                            <div style="font-weight: 700; font-size: 16px; color: #654321;">
                                ₱${displayPrice.toLocaleString()}
                            </div>
                            <button onclick="window.removeCartItem(${item.cart_item_id})" 
                                style="background: #dc3545; color: white; border: none; padding: 6px 10px; 
                                       border-radius: 4px; cursor: pointer; font-size: 12px;">Remove</button>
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
    
    // Show/hide remove button based on selection
    updateRemoveSelectedButton();
}

    function updateItemQuantity(cartItemId, newQuantity) {
    newQuantity = parseInt(newQuantity);
    if (newQuantity <= 0) return;
    
    fetch('./Backend/add-to-cart-process.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
            action: 'update_quantity',
            cart_item_id: cartItemId,
            quantity: newQuantity
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Reload cart items (selections will be preserved)
            loadCartItems();
        } else {
            throw new Error(data.message);
        }
    })
    .catch(error => {
        console.error('Update quantity error:', error);
        loadCartItems();
    });
}

    // =====================================================
    // REMOVE ITEM MODAL (NO TOAST MESSAGES)
    // =====================================================
    
    function removeCartItem(cartItemId) {
    const itemId = parseInt(cartItemId);
    if (!itemId || itemId <= 0 || isNaN(itemId)) return;
    
    // Reset all multiple removal flags
    window.isRemovingMultiple = false;
    window.itemsToRemove = null;
    
    // Set single item removal
    itemToRemove = itemId;
    
    // Reset modal message to single item
    const modalMessage = document.querySelector('.remove-modal-message');
    if (modalMessage) {
        modalMessage.textContent = 'Are you sure you want to remove this item from your cart?';
    }
    
    // Open modal
    openRemoveModal();
}

function openRemoveModal() {
    const modal = document.getElementById('removeItemModal');
    if (!modal) return;
    
    // Hide cart modal temporarily
    const cartModal = document.getElementById('cartViewModal');
    if (cartModal) {
        cartModal.style.visibility = 'hidden';
        cartModal.style.opacity = '0';
    }
    
    document.body.style.overflow = 'hidden';
    
    // Show remove modal
    modal.style.display = 'flex';
    modal.style.visibility = 'visible';
    modal.style.opacity = '0';
    
    requestAnimationFrame(() => {
        modal.style.opacity = '1';
        const container = modal.querySelector('.remove-modal-container');
        if (container) {
            container.style.transform = 'scale(1)';
            container.style.opacity = '1';
        }
    });
}

function closeRemoveModal() {
    const modal = document.getElementById('removeItemModal');
    if (!modal) return;
    
    // Animate out
    modal.style.opacity = '0';
    const container = modal.querySelector('.remove-modal-container');
    if (container) {
        container.style.transform = 'scale(0.9)';
        container.style.opacity = '0';
    }
    
    setTimeout(() => {
        modal.style.display = 'none';
        modal.style.visibility = 'hidden';
        
        // RESET ALL removal flags and variables
        itemToRemove = null;
        window.isRemovingMultiple = false;
        window.itemsToRemove = null;
        
        // Reset modal message to default single-item message
        const modalMessage = document.querySelector('.remove-modal-message');
        if (modalMessage) {
            modalMessage.textContent = 'Are you sure you want to remove this item from your cart?';
        }
        
        // Restore cart modal
        const cartModal = document.getElementById('cartViewModal');
        if (cartModal) {
            cartModal.style.display = 'flex';
            cartModal.style.visibility = 'visible';
            cartModal.style.opacity = '1';
        }
        
        document.body.style.overflow = 'hidden';
    }, 300);
}

function confirmRemoveItem() {
    // Check if removing multiple items
    if (window.isRemovingMultiple === true && window.itemsToRemove && window.itemsToRemove.length > 0) {
        confirmRemoveMultipleItems();
        return;
    }
    
    // Check if removing single item
    if (!itemToRemove || itemToRemove === null) {
        closeRemoveModal();
        return;
    }
    
    // Execute single item removal
    executeSingleItemRemoval(itemToRemove);
}

function executeSingleItemRemoval(cartItemId) {
    // Close remove modal
    const removeModal = document.getElementById('removeItemModal');
    if (removeModal) {
        removeModal.style.display = 'none';
        removeModal.style.visibility = 'hidden';
    }
    
    // Show cart modal
    const cartModal = document.getElementById('cartViewModal');
    if (cartModal) {
        cartModal.style.display = 'flex';
        cartModal.style.visibility = 'visible';
        cartModal.style.opacity = '1';
    }
    
    // Reset flag
    itemToRemove = null;
    
    // Send removal request
    fetch('./Backend/add-to-cart-process.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
            action: 'remove_item',
            cart_item_id: cartItemId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Remove from selected items if it was selected
            if (window.cartData && window.cartData.selectedItems) {
                window.cartData.selectedItems.delete(cartItemId);
            }
            
            // Reload cart
            loadCartItems();
            loadCartCount();
            
            // Ensure cart modal stays open
            if (cartModal) {
                cartModal.style.display = 'flex';
                cartModal.style.visibility = 'visible';
                document.body.style.overflow = 'hidden';
            }
        } else {
            throw new Error(data.message || 'Failed to remove item');
        }
    })
    .catch(error => {
        console.error('Remove item error:', error);
        
        // Restore cart modal on error
        if (cartModal) {
            cartModal.style.display = 'flex';
            cartModal.style.visibility = 'visible';
            cartModal.style.opacity = '1';
            document.body.style.overflow = 'hidden';
        }
        
        loadCartItems();
    });
}

function confirmRemoveMultipleItems() {
    const selectedIds = window.itemsToRemove;
    const selectedCount = selectedIds.length;
    
    // Close remove modal
    const removeModal = document.getElementById('removeItemModal');
    if (removeModal) {
        removeModal.style.display = 'none';
        removeModal.style.visibility = 'hidden';
    }
    
    // Show cart modal
    const cartModal = document.getElementById('cartViewModal');
    if (cartModal) {
        cartModal.style.display = 'flex';
        cartModal.style.visibility = 'visible';
        cartModal.style.opacity = '1';
    }
    
    // Reset flags
    window.isRemovingMultiple = false;
    window.itemsToRemove = null;
    
    // Send removal request
    fetch('./Backend/add-to-cart-process.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
            action: 'remove_selected',
            cart_item_ids: selectedIds.join(',')
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Clear selection
            if (window.cartData && window.cartData.selectedItems) {
                window.cartData.selectedItems.clear();
            }
            
            // Reload cart
            loadCartItems();
            loadCartCount();
            
            // Ensure cart modal stays open
            if (cartModal) {
                cartModal.style.display = 'flex';
                cartModal.style.visibility = 'visible';
                cartModal.style.opacity = '1';
                document.body.style.overflow = 'hidden';
            }
            
            showToast(`${selectedCount} item${selectedCount > 1 ? 's' : ''} removed`, 'success');
        } else {
            throw new Error(data.message || 'Failed to remove items');
        }
    })
    .catch(error => {
        console.error('Remove selected error:', error);
        showToast('Error: ' + error.message, 'error');
        
        // Restore cart modal on error
        if (cartModal) {
            cartModal.style.display = 'flex';
            cartModal.style.visibility = 'visible';
            cartModal.style.opacity = '1';
            document.body.style.overflow = 'hidden';
        }
        
        loadCartItems();
    });
}

// ------------------------------------------------------
//  select all items and remove all
// -----------------------------------------------------

function removeSelectedItems() {
    const cartData = getCartData();
    
    if (!cartData.selectedItems || cartData.selectedItems.size === 0) {
        showToast('Please select items to remove', 'warning');
        return;
    }
    
    const selectedCount = cartData.selectedItems.size;
    const selectedIds = Array.from(cartData.selectedItems);
    
    // Reset single item removal flag
    itemToRemove = null;
    
    // Set multiple removal flags
    window.itemsToRemove = selectedIds;
    window.isRemovingMultiple = true;
    
    // Update modal message for multiple items
    const modalMessage = document.querySelector('.remove-modal-message');
    if (modalMessage) {
        modalMessage.textContent = `Are you sure you want to remove ${selectedCount} selected item${selectedCount > 1 ? 's' : ''} from your cart?`;
    }
    
    // Open modal
    openRemoveModal();
}

function updateRemoveModalForMultiple(count) {
    const modalMessage = document.querySelector('.remove-modal-message');
    if (modalMessage) {
        modalMessage.textContent = `Are you sure you want to remove ${count} selected item${count > 1 ? 's' : ''} from your cart?`;
    }
}

function updateRemoveSelectedButton() {
    const removeBtn = document.getElementById('removeSelectedBtn');
    
    if (!removeBtn) return;
    
    const cartData = getCartData();
    const selectedCount = cartData?.selectedItems?.size || 0;
    
    // Only show when 2 or more items are selected
    if (selectedCount >= 2) {
        removeBtn.style.display = 'flex';
        removeBtn.title = `Remove ${selectedCount} selected items`;
        
        // Add hover effect
        removeBtn.onmouseenter = function() {
            this.style.background = '#c82333';
            this.style.transform = 'scale(1.1)';
            this.style.boxShadow = '0 4px 8px rgba(220, 53, 69, 0.5)';
        };
        removeBtn.onmouseleave = function() {
            this.style.background = '#dc3545';
            this.style.transform = 'scale(1)';
            this.style.boxShadow = '0 2px 4px rgba(220, 53, 69, 0.3)';
        };
    } else {
        removeBtn.style.display = 'none';
    }
}

// Helper function to get cart data
function getCartData() {
    if (typeof window.cartData !== 'undefined') {
        return window.cartData;
    }
    // Initialize if doesn't exist
    window.cartData = {
        items: [],
        totals: { subtotal: 0, total: 0 },
        selectedItems: new Set()
    };
    return window.cartData;
}

    function toggleSelectAll() {
    const selectAllCheckbox = document.getElementById('selectAllCart');
    const itemCheckboxes = document.querySelectorAll('.cart-item-checkbox');
    
    const cartData = getCartData();
    
    if (selectAllCheckbox.checked) {
        // Select all items
        cartData.selectedItems.clear();
        itemCheckboxes.forEach(checkbox => {
            //ADD: Skip disabled checkboxes (unavailable items)
            if (checkbox.disabled) return;
            
            const itemId = parseInt(checkbox.closest('.cart-item').dataset.itemId);
            const item = cartData.items?.find(i => i.cart_item_id === itemId);
            
            //ADD: Only select items from active sellers
            if (item && item.is_seller_inactive !== true) {
                checkbox.checked = true;
                cartData.selectedItems.add(itemId);
            }
        });
    } else {
        // Deselect all items
        cartData.selectedItems.clear();
        itemCheckboxes.forEach(checkbox => {
            checkbox.checked = false;
        });
    }
    
    // Update UI
    renderCartSummary(cartData.totals);
    updateRemoveSelectedButton();
}


    function toggleItemSelection(itemId) {
    const cartData = getCartData();
    
    if (cartData.selectedItems.has(itemId)) {
        cartData.selectedItems.delete(itemId);
    } else {
        cartData.selectedItems.add(itemId);
    }
    
    // Update "Select All" checkbox state
    const selectAllCheckbox = document.getElementById('selectAllCart');
    const totalItems = cartData.items.length;
    const selectedCount = cartData.selectedItems.size;
    
    if (selectAllCheckbox) {
        selectAllCheckbox.checked = selectedCount === totalItems;
        selectAllCheckbox.indeterminate = selectedCount > 0 && selectedCount < totalItems;
    }
    
    // Update UI
    renderCartSummary(cartData.totals);
    updateRemoveSelectedButton();
}

    function renderCartSummary(totals) {
    const totalEl = document.getElementById('cartTotal');
    const footer = document.getElementById('cartFooter');
    const checkoutBtn = document.getElementById('btnCheckout');

    // Calculate totals with proper sequential discount
    let originalSubtotal = 0;
    let finalTotal = 0;
    let itemsCount = 0;
    const selectedIds = window.cartData?.selectedItems ? 
        Array.from(window.cartData.selectedItems) : [];

    //ADD: Check if any selected items are from inactive sellers
    let hasInactiveItems = false;

    if (window.cartData?.items) {
        window.cartData.items.forEach(item => {
            if (selectedIds.includes(item.cart_item_id)) {
                //ADD: Check seller status
                if (item.is_seller_inactive === true) {
                    hasInactiveItems = true;
                }

                const originalPrice = parseFloat(item.original_price) || parseFloat(item.product_price) || 0;
                const saleDiscount = parseFloat(item.sale_discount) || 0;
                const wholesaleDiscount = parseFloat(item.wholesale_discount) || 0;
                const quantity = parseInt(item.quantity) || 1;

                // Original subtotal
                originalSubtotal += originalPrice * quantity;

                // Apply sale discount
                let priceAfterSale = originalPrice;
                if (saleDiscount > 0) {
                    priceAfterSale = originalPrice * (1 - saleDiscount / 100);
                }

                // Apply bulk discount on ALREADY DISCOUNTED price
                let finalPricePerUnit = priceAfterSale;
                if (wholesaleDiscount > 0) {
                    finalPricePerUnit = priceAfterSale * (1 - wholesaleDiscount / 100);
                }

                // Round and add to total
                finalTotal += Math.round(finalPricePerUnit * quantity * 100) / 100;
                itemsCount++;
            }
        });
    }

    // Round to 2 decimal places
    // originalSubtotal = Math.round(originalSubtotal * 100) / 100;
    // finalTotal = Math.round(finalTotal * 100) / 100;
    originalSubtotal = Math.round(originalSubtotal);
    finalTotal = Math.round(finalTotal);

    // if (totalEl) totalEl.textContent = `₱${finalTotal.toFixed(2)}`;
    if (totalEl) totalEl.textContent = `₱${finalTotal.toLocaleString()}`;
    
    if (footer) footer.style.display = 'block';
    if (checkoutBtn) {
        checkoutBtn.disabled = itemsCount === 0;
        checkoutBtn.innerHTML = itemsCount > 0 ?
            `<i class="fas fa-credit-card"></i> Checkout (${itemsCount})` :
            'Select items to checkout';
    }
    
    if (window.cartData?.totals) {
        window.cartData.totals.subtotal = finalTotal;
        window.cartData.totals.total = finalTotal;
    }
    
    if (typeof setupCheckoutButton === 'function') {
        setupCheckoutButton();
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

    function loadCartCount() {
        fetch('./Backend/add-to-cart-process.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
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
// IMAGE NAVIGATION
// =====================================================

function previousImage() {
    if (currentImageIndex > 0) {
        currentImageIndex--;
        updateImages();
    }
}

function nextImage() {
    if (currentImageIndex < currentImageArray.length - 1) {
        currentImageIndex++;
        updateImages();
    }
}

function setActiveImage(index) {
    currentImageIndex = index;
    updateImages();
}

function updateImages() {
    if (!currentProduct || !currentImageArray || currentImageArray.length === 0) return;
    
    const mainImg = document.getElementById('mainProductImage');
    if (mainImg) {
        const imageUrl = currentImageArray[currentImageIndex] || './images/placeholder.jpg';
        mainImg.src = imageUrl;
        mainImg.alt = currentProduct.name;
        
        // image clickable for fullscreen view
        mainImg.style.cursor = 'zoom-in';
        mainImg.onclick = function() {
            openProductImageViewer(currentImageArray, currentImageIndex);
        };
        
        mainImg.onerror = function() {
            this.src = './images/placeholder.jpg';
        };
    }
    
    const container = document.querySelector('.thumbnail-images');
    if (container) {
        container.innerHTML = '';
        
        currentImageArray.forEach((img, index) => {
            const thumb = document.createElement('div');
            thumb.className = `thumbnail ${index === currentImageIndex ? 'active' : ''}`;
            
            const thumbImg = document.createElement('img');
            thumbImg.src = img;
            thumbImg.alt = `Thumbnail ${index + 1}`;
            thumbImg.onerror = function() {
                this.src = './images/placeholder.jpg';
            };
            
            thumb.appendChild(thumbImg);
            thumb.onclick = () => setActiveImage(index);
            container.appendChild(thumb);
        });
    }
}

// =====================================================
// PRODUCT IMAGE VIEWER (FULLSCREEN)
// =====================================================

/**
 * Open fullscreen image viewer for product images
 */
function openProductImageViewer(images, startIndex = 0) {
    if (!images || images.length === 0) {
        showModalToast('No images available', 'info');
        return;
    }

    // Prevent duplicate modals
    if (document.getElementById('productImageViewerModal')) return;

    let currentViewerIndex = startIndex;

    // Create modal backdrop
    const modal = document.createElement('div');
    modal.id = 'productImageViewerModal';
    modal.style.cssText = `
        position: fixed; 
        top: 0; 
        left: 0; 
        width: 100vw; 
        height: 100vh;
        background: rgba(0,0,0,0.95); 
        z-index: 100002; 
        display: flex;
        align-items: center; 
        justify-content: center; 
        padding: 20px;
        animation: fadeIn 0.3s ease;
    `;

    function renderProductImage() {
        const currentImage = images[currentViewerIndex] || './images/placeholder.jpg';

        // Navigation buttons (only if multiple images)
        const navButtons = images.length > 1 ? `
            <button onclick="window.changeProductImageViewer(-1)" 
                    style="position: absolute; left: 20px; top: 50%; transform: translateY(-50%);
                           background: rgba(255,255,255,0.95); border: none; width: 50px; height: 50px;
                           border-radius: 50%; cursor: pointer; font-size: 24px; color: #333;
                           display: ${currentViewerIndex > 0 ? 'flex' : 'none'};
                           align-items: center; justify-content: center;
                           box-shadow: 0 4px 12px rgba(0,0,0,0.3); 
                           transition: all 0.3s;
                           font-weight: bold;"
                    onmouseover="this.style.background='white'; this.style.transform='translateY(-50%) scale(1.1)'"
                    onmouseout="this.style.background='rgba(255,255,255,0.95)'; this.style.transform='translateY(-50%) scale(1)'">
                ‹
            </button>
            <button onclick="window.changeProductImageViewer(1)" 
                    style="position: absolute; right: 20px; top: 50%; transform: translateY(-50%);
                           background: rgba(255,255,255,0.95); border: none; width: 50px; height: 50px;
                           border-radius: 50%; cursor: pointer; font-size: 24px; color: #333;
                           display: ${currentViewerIndex < images.length - 1 ? 'flex' : 'none'};
                           align-items: center; justify-content: center;
                           box-shadow: 0 4px 12px rgba(0,0,0,0.3); 
                           transition: all 0.3s;
                           font-weight: bold;"
                    onmouseover="this.style.background='white'; this.style.transform='translateY(-50%) scale(1.1)'"
                    onmouseout="this.style.background='rgba(255,255,255,0.95)'; this.style.transform='translateY(-50%) scale(1)'">
                ›
            </button>
            <div style="position: absolute; bottom: 20px; left: 50%; transform: translateX(-50%);
                       color: white; background: rgba(0,0,0,0.7); padding: 8px 16px; 
                       border-radius: 20px; font-size: 14px; font-weight: 500;
                       box-shadow: 0 2px 8px rgba(0,0,0,0.3);">
                ${currentViewerIndex + 1} / ${images.length}
            </div>
        ` : '';

        modal.innerHTML = `
            <button onclick="window.closeProductImageViewer()" 
                    style="position: absolute; top: 20px; right: 20px; 
                           background: rgba(255,255,255,0.95); border: none; 
                           width: 45px; height: 45px; border-radius: 50%; cursor: pointer;
                           font-size: 24px; color: #333; z-index: 10;
                           box-shadow: 0 4px 12px rgba(0,0,0,0.3); 
                           transition: all 0.3s;
                           display: flex; align-items: center; justify-content: center;
                           font-weight: bold;"
                    onmouseover="this.style.background='white'; this.style.transform='scale(1.1) rotate(90deg)'"
                    onmouseout="this.style.background='rgba(255,255,255,0.95)'; this.style.transform='scale(1) rotate(0deg)'">
                ✕
            </button>
            
            <img src="${currentImage}" 
                 style="max-width: 90vw; max-height: 90vh; object-fit: contain; 
                       border-radius: 8px; box-shadow: 0 8px 32px rgba(0,0,0,0.5);
                       animation: zoomIn 0.3s ease;"
                 alt="${currentProduct?.name || 'Product Image'}"
                 onerror="this.src='./images/placeholder.jpg';">
            
            ${navButtons}
        `;
    }

    // Change image function
    window.changeProductImageViewer = function(direction) {
        currentViewerIndex += direction;
        if (currentViewerIndex < 0) currentViewerIndex = 0;
        if (currentViewerIndex >= images.length) currentViewerIndex = images.length - 1;
        renderProductImage();
    };

    // Close viewer function
    window.closeProductImageViewer = function() {
        modal.style.animation = 'fadeOut 0.3s ease';
        setTimeout(() => {
            modal.remove();
            delete window.changeProductImageViewer;
            delete window.closeProductImageViewer;
            // Keep product modal scroll locked
            document.body.style.overflow = 'hidden';
        }, 300);
    };

    renderProductImage();
    document.body.appendChild(modal);
    document.body.style.overflow = 'hidden';

    // Close on background click
    modal.addEventListener('click', function(e) {
        if (e.target === modal) window.closeProductImageViewer();
    });

    // Keyboard controls
    const handleKeyboard = function(e) {
        if (e.key === 'Escape') {
            window.closeProductImageViewer();
            document.removeEventListener('keydown', handleKeyboard);
        } else if (e.key === 'ArrowLeft' && currentViewerIndex > 0) {
            window.changeProductImageViewer(-1);
        } else if (e.key === 'ArrowRight' && currentViewerIndex < images.length - 1) {
            window.changeProductImageViewer(1);
        }
    };
    document.addEventListener('keydown', handleKeyboard);
}

// Export to window
window.openProductImageViewer = openProductImageViewer;

// =====================================================
// CUSTOMIZATION BOX
// =====================================================

function setupCustomizationBox() {
    const customBox = document.querySelector('.customization-input');
    if (!customBox) return;
    
    customBox.placeholder = 'Any special customization requests...';
    
    customBox.addEventListener('focus', function() {
        this.style.borderColor = '#654321';
        this.style.boxShadow = '0 0 0 3px rgba(101, 67, 33, 0.1)';
    });
    
    customBox.addEventListener('blur', function() {
        this.style.borderColor = '#e9ecef';
        this.style.boxShadow = '0 2px 6px rgba(0, 0, 0, 0.05)';
    });
}

function updateCustomizationBoxForCustomColor() {
    const customBox = document.querySelector('.customization-input');
    if (customBox) {
        customBox.placeholder = 'Describe your preferred custom color...';
        customBox.style.borderColor = '#8B4513';
        customBox.style.boxShadow = '0 0 0 3px rgba(139, 69, 19, 0.2)';
        customBox.focus();
    }
}

function resetCustomizationBox() {
    const customBox = document.querySelector('.customization-input');
    if (customBox) {
        customBox.placeholder = 'Any special customization requests...';
        customBox.style.borderColor = '#e9ecef';
        customBox.style.boxShadow = '0 2px 6px rgba(0, 0, 0, 0.05)';
    }
}

function showCustomColorMessage() {
    clearCustomColorMessage();
    
    const messageDiv = document.createElement('div');
    messageDiv.className = 'custom-color-message';
    messageDiv.style.cssText = `
        margin: 8px 0 0 0; padding: 6px 10px; background: #d4edda;
        border: 1px solid #c3e6cb; border-left: 3px solid #28a745;
        color: #155724; border-radius: 4px; font-size: 11px;
        font-weight: 500; animation: fadeIn 0.3s ease-out;
    `;
    
    messageDiv.innerHTML = 'Please describe your preferred color in the customization box';
    
    const colorOptions = document.getElementById('colorOptions');
    if (colorOptions && colorOptions.parentElement) {
        colorOptions.parentElement.insertBefore(messageDiv, colorOptions.nextSibling);
    }
}

function clearCustomColorMessage() {
    const messages = document.querySelectorAll('.custom-color-message');
    messages.forEach(msg => msg.remove());
}

// =====================================================
// REVIEWS SYSTEM
// =====================================================

function loadProductReviews(productId) {
    const productDetails = document.querySelector('.product-details');
    if (!productDetails) return;

    // Remove existing reviews section if it exists
    const existingReviews = productDetails.querySelector('.product-reviews-section');
    if (existingReviews) {
        existingReviews.remove();
    }
    
    const reviewsHTML = `
        <div class="product-reviews-section" style="margin-top: 30px; padding-top: 20px; 
                                                    border-top: 2px solid #e0d0b8;">
            <h3 style="font-size: 18px; font-weight: bold; color: #5d4037; margin-bottom: 15px;">
                Customer Reviews
            </h3>
            <div id="reviewsContainer">
                <p style="text-align: center; color: #999; padding: 20px;">Loading reviews...</p>
            </div>
        </div>
    `;
    
    productDetails.insertAdjacentHTML('beforeend', reviewsHTML);
    
    fetch('./Backend/get-product-reviews.php?product_id=' + productId)
        .then(response => response.json())
        .then(data => {
            console.log('Reviews loaded:', data); // Debug log
            if (data.success) {
                showReviews(data.reviews, data.average_rating);
            } else {
                document.getElementById('reviewsContainer').innerHTML = 
                    '<p style="text-align: center; color: #dc3545; padding: 20px;">Failed to load reviews</p>';
            }
        })
        .catch(error => {
            console.error('❌ Error loading reviews:', error);
            document.getElementById('reviewsContainer').innerHTML = 
                '<p style="text-align: center; color: #dc3545; padding: 20px;">Error loading reviews</p>';
        });
}

function showReviews(reviews, averageRating) {
    const container = document.getElementById('reviewsContainer');
    
    if (reviews.length === 0) {
        container.innerHTML = `
            <div style="text-align: center; padding: 40px; background: #fafafa; border-radius: 8px;">
                <p style="font-size: 16px; color: #666; margin-bottom: 5px;">No reviews yet</p>
                <p style="font-size: 13px; color: #999;">Be the first to review this product!</p>
            </div>
        `;
        return;
    }
    
    let html = '<div style="position: relative; min-height: 200px;">' +
               '<div id="reviewSlides" style="position: relative; overflow: hidden;">';
    
    reviews.forEach((review, index) => {
        const reviewStars = createStars(review.rating);
        
        // updated_at to show when feedback was last modified
        let displayDate = '';
        let isEdited = false;
        
        // Check if feedback was edited (updated_at != created_at)
        if (review.updated_at && review.created_at) {
            const updatedTime = new Date(review.updated_at). getTime();
            const createdTime = new Date(review.created_at).getTime();
            
            // If updated_at is different from created_at, it was edited
            if (updatedTime > createdTime) {
                displayDate = formatDate(review.updated_at);
                isEdited = true;
            } else {
                displayDate = formatDate(review.created_at);
                isEdited = false;
            }
        } else {
            // Fallback to feedback_date if timestamps missing
            displayDate = formatDate(review.feedback_date || review.created_at);
            isEdited = false;
        }
        
        const initials = getInitials(review. buyer_name);
        
        // Profile image HTML
        let profileHTML = '';
        if (review. buyer_profile_image) {
            profileHTML = `
                <img src="${review.buyer_profile_image}" alt="${review.buyer_name}" 
                     style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover; 
                            border: 2px solid #8B4513; display: block;"
                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                <div style="width: 40px; height: 40px; border-radius: 50%; background: #8B4513; 
                           color: white; display: none; align-items: center; justify-content: center; 
                           font-weight: bold;">${initials}</div>
            `;
        } else {
            profileHTML = `
                <div style="width: 40px; height: 40px; border-radius: 50%; background: #8B4513; 
                           color: white; display: flex; align-items: center; justify-content: center; 
                           font-weight: bold;">${initials}</div>
            `;
        }
        
        // Media gallery (unchanged)
        let mediaHTML = '';
        if (review.media && review.media.length > 0) {
            mediaHTML = `
                <div style="margin-top: 12px; display: grid; grid-template-columns: repeat(auto-fill, minmax(80px, 1fr)); 
                           gap: 8px; max-width: 400px;">
            `;
            
            review.media.forEach((item, mediaIndex) => {
                let mediaPath = item.path;
                if (mediaPath.startsWith('./')) {
                    mediaPath = mediaPath.substring(2);
                }
                const fullMediaPath = './' + mediaPath;
                
                if (item.type === 'image') {
                    mediaHTML += `
                        <div class="review-media-item" 
                             style="position: relative; width: 100%; padding-bottom: 100%; 
                                   border-radius: 8px; overflow: hidden; cursor: pointer;
                                   border: 2px solid #e0d0b8; background: #f5f5f5;
                                   transition: transform 0.2s, box-shadow 0.2s;"
                             onclick="window.openMediaViewer(${review.feedback_id}, ${mediaIndex})"
                             onmouseover="this.style.transform='scale(1.05)'; this.style.boxShadow='0 4px 12px rgba(0,0,0,0.15)';"
                             onmouseout="this.style.transform='scale(1)'; this.style.boxShadow='none';">
                            <img src="${fullMediaPath}" 
                                 style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; 
                                       object-fit: cover;"
                                 loading="lazy"
                                 onerror="console.error('Failed to load:', this.src); this.parentElement.innerHTML='<div style=\\'position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; color: #999; font-size: 11px;\\'>Failed to load</div>';">
                            <div style="position: absolute; top: 4px; right: 4px; background: rgba(0,0,0,0.6); 
                                       color: white; padding: 2px 6px; border-radius: 10px; font-size: 10px;">
                                <i class="fas fa-image"></i>
                            </div>
                        </div>
                    `;
                } else if (item.type === 'video') {
                    mediaHTML += `
                        <div class="review-media-item" 
                             style="position: relative; width: 100%; padding-bottom: 100%; 
                                   border-radius: 8px; overflow: hidden; cursor: pointer;
                                   border: 2px solid #e0d0b8; background: #f5f5f5;
                                   transition: transform 0. 2s, box-shadow 0.2s;"
                             onclick="window.openMediaViewer(${review.feedback_id}, ${mediaIndex})"
                             onmouseover="this.style. transform='scale(1.05)'; this.style.boxShadow='0 4px 12px rgba(0,0,0,0.15)';"
                             onmouseout="this. style.transform='scale(1)'; this.style.boxShadow='none';">
                            <video style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; 
                                         object-fit: cover;"
                                   muted
                                   onerror="console.error('Failed to load video:', this.src); this.parentElement.innerHTML='<div style=\\'position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; color: #999; font-size: 11px;\\'>Failed to load</div>';">
                                <source src="${fullMediaPath}" type="video/mp4">
                            </video>
                            <div style="position: absolute; inset: 0; display: flex; align-items: center; 
                                       justify-content: center; background: rgba(0,0,0,0.3);">
                                <div style="width: 36px; height: 36px; border-radius: 50%; 
                                           background: rgba(255,255,255,0.95); display: flex; 
                                           align-items: center; justify-content: center;
                                           box-shadow: 0 2px 8px rgba(0,0,0,0.2);">
                                    <i class="fas fa-play" style="color: #8B4513; font-size: 14px; margin-left: 2px;"></i>
                                </div>
                            </div>
                            <div style="position: absolute; top: 4px; right: 4px; background: rgba(0,0,0,0. 6); 
                                       color: white; padding: 2px 6px; border-radius: 10px; font-size: 10px;">
                                <i class="fas fa-video"></i>
                            </div>
                        </div>
                    `;
                }
            });
            
            mediaHTML += '</div>';
        }
        
        // Build review slide with updated_at date and "Edited" badge
        html += `
            <div class="review-slide" data-slide="${index}" 
                 data-review-id="${review.feedback_id}"
                 style="display: ${index === 0 ? 'block' : 'none'}; padding: 15px 0;">
                <div style="display: flex; gap: 12px;">
                    <div style="flex-shrink: 0;">${profileHTML}</div>
                    <div style="flex: 1;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 5px; flex-wrap: wrap; gap: 8px;">
                            <div style="font-weight: 600; color: #5d4037; font-size: 15px;">${review.buyer_name}</div>
                            <div style="font-size: 12px; color: #999; display: flex; align-items: center; gap: 6px;">
                                ${displayDate}
                                ${isEdited ?  '<span style="color: #28a745; font-weight: 600; font-style: italic;">• Edited</span>' : ''}
                            </div>
                        </div>
                        <div style="color: #ffd700; font-size: 16px; margin-bottom: 8px;">${reviewStars}</div>
                        ${review.review ?  `
                            <p style="color: #5d4037; line-height: 1.6; margin: 0 0 8px 0; font-size: 14px;">
                                ${escapeHtml(review.review)}
                            </p>
                        ` : ''}
                        ${mediaHTML}
                    </div>
                </div>
            </div>
        `;
    });
    
    html += '</div>';
    
    // Pagination dots (unchanged)
    if (reviews.length > 1) {
        html += '<div style="display: flex; justify-content: center; gap: 8px; margin-top: 20px;">';
        for (let i = 0; i < reviews.length; i++) {
            html += `
                <div class="review-dot" data-dot="${i}" 
                     style="width: 8px; height: 8px; border-radius: 50%; 
                            background: ${i === 0 ? '#8B4513' : '#e0d0b8'}; 
                            cursor: pointer; transition: background 0.3s;"></div>
            `;
        }
        html += '</div>';
    }
    
    html += '</div>';
    container.innerHTML = html;
    window.reviewsData = reviews;
    
    if (reviews.length > 1) {
        initializeCarousel(reviews. length);
    }
}
// Media viewer functionality
window.openMediaViewer = function(reviewId, mediaIndex) {
    const review = window.reviewsData.find(r => r.feedback_id === reviewId);
    if (!review || !review.media || !review.media[mediaIndex]) return;
    
    const media = review.media;
    let currentMediaIndex = mediaIndex;
    
    // Create modal backdrop
    const modal = document.createElement('div');
    modal.id = 'mediaViewerModal';
    modal.style.cssText = `
        position: fixed; top: 0; left: 0; width: 100vw; height: 100vh;
        background: rgba(0,0,0,0.95); z-index: 100000; display: flex;
        align-items: center; justify-content: center; padding: 20px;
        animation: fadeIn 0.3s ease;
    `;
    
    function renderMedia() {
        const currentMedia = media[currentMediaIndex];
        
        // CORRECT PATH CONSTRUCTION
       let mediaPath = currentMedia.path.trim();
       if (mediaPath.startsWith('./')) {
        mediaPath = mediaPath.substring(2);
    } else if (mediaPath.startsWith('.')) {
        mediaPath = mediaPath.substring(1);
    }
    
    // ✅ CORRECT PATH - No spaces
    const fullMediaPath = './' + mediaPath.replace(/\s+/g, ''); // Remove all spaces
        
        let mediaContent = '';
        
        if (currentMedia.type === 'image') {
            mediaContent = `
                <img src="${fullMediaPath}" 
                     style="max-width: 90vw; max-height: 90vh; object-fit: contain; 
                           border-radius: 8px; box-shadow: 0 8px 32px rgba(0,0,0,0.5);"
                     onerror="this.src='./images/placeholder.jpg'; console.error('Failed to load:', '${fullMediaPath}')">
            `;
        } else if (currentMedia.type === 'video') {
            mediaContent = `
                <video controls autoplay 
                       style="max-width: 90vw; max-height: 90vh; border-radius: 8px;
                             box-shadow: 0 8px 32px rgba(0,0,0,0.5);">
                    <source src="${fullMediaPath}" type="video/mp4">
                    Your browser does not support video playback.
                </video>
            `;
        }
        
        // Navigation buttons (only if multiple media)
        const navButtons = media.length > 1 ? `
            <button onclick="window.changeMedia(-1)" 
                    ${currentMediaIndex === 0 ? 'disabled' : ''}
                    style="position: absolute; left: 20px; top: 50%; transform: translateY(-50%);
                           background: rgba(255,255,255,0.95); border: none; width: 48px; height: 48px;
                           border-radius: 50%; cursor: pointer; font-size: 24px; color: #333;
                           box-shadow: 0 4px 12px rgba(0,0,0,0.3); transition: all 0.3s;
                           display: ${currentMediaIndex > 0 ? 'flex' : 'none'};
                           align-items: center; justify-content: center;">
                ‹
            </button>
            <button onclick="window.changeMedia(1)" 
                    ${currentMediaIndex >= media.length - 1 ? 'disabled' : ''}
                    style="position: absolute; right: 20px; top: 50%; transform: translateY(-50%);
                           background: rgba(255,255,255,0.95); border: none; width: 48px; height: 48px;
                           border-radius: 50%; cursor: pointer; font-size: 24px; color: #333;
                           box-shadow: 0 4px 12px rgba(0,0,0,0.3); transition: all 0.3s;
                           display: ${currentMediaIndex < media.length - 1 ? 'flex' : 'none'};
                           align-items: center; justify-content: center;">
                ›
            </button>
            <div style="position: absolute; bottom: 20px; left: 50%; transform: translateX(-50%);
                       color: white; background: rgba(0,0,0,0.7); padding: 8px 16px; 
                       border-radius: 20px; font-size: 14px; font-weight: 500;
                       box-shadow: 0 2px 8px rgba(0,0,0,0.3);">
                ${currentMediaIndex + 1} / ${media.length}
            </div>
        ` : '';
        
        modal.innerHTML = `
            <button onclick="window.closeMediaViewer()" 
                    style="position: absolute; top: 20px; right: 20px; 
                           background: rgba(255,255,255,0.95); border: none; 
                           width: 48px; height: 48px; border-radius: 50%; cursor: pointer;
                           font-size: 24px; color: #333; z-index: 10;
                           box-shadow: 0 4px 12px rgba(0,0,0,0.3); transition: all 0.3s;
                           display: flex; align-items: center; justify-content: center;">
                ✕
            </button>
            ${mediaContent}
            ${navButtons}
        `;
    }
    
    // Change media function
    window.changeMedia = function(direction) {
        currentMediaIndex += direction;
        if (currentMediaIndex < 0) currentMediaIndex = 0;
        if (currentMediaIndex >= media.length) currentMediaIndex = media.length - 1;
        renderMedia();
    };
    
    // Close viewer function
    window.closeMediaViewer = function() {
        modal.style.animation = 'fadeOut 0.3s ease';
        setTimeout(() => {
            modal.remove();
            delete window.changeMedia;
            delete window.closeMediaViewer;
        }, 300);
    };
    
    renderMedia();
    document.body.appendChild(modal);
    
    // Close on background click
    modal.addEventListener('click', function(e) {
        if (e.target === modal) window.closeMediaViewer();
    });
    
    // Close on Escape key
    const handleEscape = function(e) {
        if (e.key === 'Escape') {
            window.closeMediaViewer();
            document.removeEventListener('keydown', handleEscape);
        }
    };
    document.addEventListener('keydown', handleEscape);
    
    // Arrow key navigation
    const handleArrows = function(e) {
        if (e.key === 'ArrowLeft' && currentMediaIndex > 0) {
            window.changeMedia(-1);
        } else if (e.key === 'ArrowRight' && currentMediaIndex < media.length - 1) {
            window.changeMedia(1);
        }
    };
    document.addEventListener('keydown', handleArrows);
};

// Add fade animations
if (!document.querySelector('#media-viewer-styles')) {
    const style = document.createElement('style');
    style.id = 'media-viewer-styles';
    style.textContent = `
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes fadeOut {
            from { opacity: 1; }
            to { opacity: 0; }
        }
        
        .review-media-item:hover {
            transform: scale(1.05);
        }
        
        #mediaViewerModal button:hover:not(:disabled) {
            background: white !important;
            transform: scale(1.1);
        }
    `;
    document.head.appendChild(style);
}

function initializeCarousel(totalSlides) {
    let currentSlide = 0;
    const slides = document.querySelectorAll('.review-slide');
    const dots = document.querySelectorAll('.review-dot');
    
    function showSlide(index) {
        slides.forEach((slide, i) => {
            slide.style.display = i === index ? 'block' : 'none';
        });
        dots.forEach((dot, i) => {
            dot.style.background = i === index ? '#8B4513' : '#e0d0b8';
        });
        currentSlide = index;
    }
    
    function nextSlide() {
        const next = (currentSlide + 1) % totalSlides;
        showSlide(next);
    }
    
    dots.forEach((dot, index) => {
        dot.addEventListener('click', () => {
            showSlide(index);
            clearInterval(reviewCarouselInterval);
            reviewCarouselInterval = setInterval(nextSlide, 5000);
        });
    });
    
    if (reviewCarouselInterval) {
        clearInterval(reviewCarouselInterval);
    }
    reviewCarouselInterval = setInterval(nextSlide, 5000);
}

function createStars(rating) {
    const fullStars = Math.floor(rating);
    const emptyStars = 5 - fullStars;
    return '★'.repeat(fullStars) + '☆'.repeat(emptyStars);
}

function formatDate(dateString) {
    const date = new Date(dateString);
    
    // Format: "Nov 26, 2025 at 12:30 PM"
    const dateOptions = { year: 'numeric', month: 'short', day: 'numeric' };
    const timeOptions = { hour: 'numeric', minute: '2-digit', hour12: true };
    
    const datePart = date.toLocaleDateString('en-US', dateOptions);
    const timePart = date.toLocaleTimeString('en-US', timeOptions);
    
    return `${datePart} at ${timePart}`;
}

function getInitials(name) {
    if (!name || name === 'Anonymous') return 'A';
    const parts = name.split(' ');
    if (parts.length >= 2) return parts[0][0] + parts[1][0];
    return name[0];
}


// =====================================================
// CHECKOUT SYSTEM 
// =====================================================
let buyNowProduct = null;
let checkoutSource = null;

function setupCheckoutButton() {
    setTimeout(() => {
        const checkoutBtn = document.getElementById('btnCheckout');
        
        if (checkoutBtn) {
            const newBtn = checkoutBtn.cloneNode(true);
            checkoutBtn.parentNode.replaceChild(newBtn, checkoutBtn);
            
            newBtn.addEventListener('click', async function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                if (!window.cartData?.selectedItems || window.cartData.selectedItems.size === 0) {
                    showToast('Please select items to checkout', 'warning');
                    return;
                }
                
                // Preserve selections before closing cart
                const selectedIds = new Set(window.cartData.selectedItems);
                
                const selectedCartItems = getSelectedCartItems();
                if (selectedCartItems.length === 0) {
                    showToast('No items selected for checkout', 'warning');
                    return;
                }
                
                try {
                    const enrichedItems = await fetchProductDataForCheckout(selectedCartItems);
                    window.checkoutItems = enrichedItems;
                    if (typeof checkoutItems !== 'undefined') {
                        checkoutItems = enrichedItems;
                    }
                    
                    // User came from cart
                    checkoutSource = 'cart';
                    buyNowProduct = null; // Clear any previous buy now product
                    
                    // Keep selections stored for when user returns
                    window.cartData.selectedItems = selectedIds;
                    
                    closeCartViewModal();
                    setTimeout(() => openCheckoutModal(), 300);
                } catch (error) {
                    console.error('Error preparing checkout:', error);
                    showToast('Failed to prepare checkout', 'error');
                }
            });
        }
    }, 100);
}


/**
 * NEW FUNCTION: Add back button to checkout modal header
 */
function addBackButtonToCheckout() {
    // Remove existing back button if present
    const existingBackBtn = document.querySelector('.checkout-back-btn');
    if (existingBackBtn) {
        existingBackBtn.remove();
    }
    
    // Find the checkout modal header (the h2 element)
    const modalContainer = document.querySelector('.checkout-modal-container');
    if (!modalContainer) return;
    
    const heading = modalContainer.querySelector('h2');
    if (!heading) return;
    
    // Create back button with ONLY arrow icon
    const backButton = document.createElement('button');
    backButton.className = 'checkout-back-btn';
    backButton.innerHTML = '<i class="fas fa-arrow-left"></i>'; // Only arrow, no text
    backButton.onclick = handleCheckoutBack;
    backButton.title = 'Back'; // Tooltip when hovering
    
    // Style the back button as icon-only
   backButton.style.cssText = `
    position: absolute;
    left: 20px;
    top: 20px;
    background: transparent;  // Changed from #8B4513
    color: #8B4513;           // Changed from white
    border: none;
    width: 40px;
    height: 40px;
   // border-radius: 0;         // Changed from 50%
   // cursor: pointer;
    font-size: 20px;          // Slightly larger arrow
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
    box-shadow: none;         // Changed from shadow
    z-index: 10;
`;
    
    // Add hover effect
    backButton.onmouseenter = function() {
    this.style.color = '#A0522D';          // Darker brown on hover
    this.style.transform = 'scale(1.2)';
    };

    backButton.onmouseleave = function() {
        this.style.color = '#8B4513';
        this.style.transform = 'scale(1)';
    };
    
    // Insert back button before heading
    modalContainer.insertBefore(backButton, heading);
    
    // Adjust heading to make room for back button (reduced padding since button is smaller)
    heading.style.paddingLeft = '66px';
}

/**
 * NEW FUNCTION: Handle back button click
 */
function handleCheckoutBack() {
    console.log('Back button clicked. Source:', checkoutSource);
    
    // Close checkout modal first
    closeCheckoutModal();
    
    // Wait for close animation
    setTimeout(() => {
        if (checkoutSource === 'cart') {
            // Return to cart modal - selections are preserved in window.cartData.selectedItems
            console.log('Returning to cart with preserved selections:', window.cartData?.selectedItems);
            openCartModal();
        } else if (checkoutSource === 'buynow' && buyNowProduct) {
            // Return to product modal with saved state
            console.log('Returning to product modal');
            reopenProductModal();
        } else {
            // Fallback: just close and stay on page
            console.log('No specific source, staying on page');
            showToast('Checkout cancelled', 'info');
        }
    }, 400);
}

/**
 * NEW FUNCTION: Reopen product modal with saved state
 */
function reopenProductModal() {
    if (!buyNowProduct || !buyNowProduct.element) {
        console.error('No product data to reopen');
        showToast('Unable to return to product', 'error');
        return;
    }
    
    // Restore currentProduct
    window.currentProduct = buyNowProduct.element;
    currentProduct = buyNowProduct.element;
    
    // Process and show modal
    processProductImages();
    fillModalData();
    showProductModal();
    
    // Restore user selections after modal opens
    setTimeout(() => {
        // Restore size selection
        if (buyNowProduct.selectedSize) {
            const sizeOptions = document.querySelectorAll('.size-option');
            sizeOptions.forEach(option => {
                if (option.textContent === buyNowProduct.selectedSize) {
                    selectSize(option, buyNowProduct.selectedSize);
                }
            });
        }
        
        // Restore color selection
        if (buyNowProduct.selectedColor) {
            const colorOptions = document.querySelectorAll('.color-option');
            colorOptions.forEach(option => {
                const colorValue = option.dataset.colorName || option.title;
                if (colorValue === buyNowProduct.selectedColor || 
                    (buyNowProduct.isCustomColor && option.classList.contains('custom-color-option'))) {
                    selectColor(option, buyNowProduct.selectedColor, buyNowProduct.isCustomColor);
                }
            });
        }
        
        // Restore quantity
        const qtyInput = document.getElementById('quantity');
        if (qtyInput && buyNowProduct.quantity) {
            qtyInput.value = buyNowProduct.quantity;
        }
        
        // Restore customization text
        const customBox = document.querySelector('.customization-input');
        if (customBox && buyNowProduct.customization) {
            customBox.value = buyNowProduct.customization;
        }
        
        // showModalToast('Returned to product', 'info');
    }, 200);
}

async function fetchProductDataForCheckout(cartItems) {
    const enrichedItems = [];
    
    for (const item of cartItems) {
        try {
            // USE DISCOUNT DATA ALREADY IN CART ITEM - DON'T RECALCULATE
            const originalPrice = Math.round(parseFloat(item.original_price || item.product_price));
            const finalPrice = Math.round(parseFloat(item.product_price));
            const saleDiscount = Math.round(parseFloat(item.sale_discount) || 0);
            const wholesaleDiscount = Math.round(parseFloat(item.wholesale_discount) || 0);
            const quantity = parseInt(item.quantity);
            
            // Calculate price after sale (if any)
            let priceAfterSale = originalPrice;
            if (saleDiscount > 0) {
                priceAfterSale = Math.round(originalPrice * (1 - saleDiscount / 100));
            }
            
            const enrichedItem = {
                cart_item_id: item.cart_item_id,
                product_id: item.product_id || item.shoe_id,
                shoe_id: item.shoe_id || item.product_id,
                product_name: item.product_name,
                product_price: finalPrice,
                original_price: originalPrice,
                price_after_sale: priceAfterSale,
                product_image: item.product_image,
                selected_size: item.selected_size,
                selected_color: item.selected_color,
                is_custom_color: item.is_custom_color,
                custom_color_details: item.custom_color_details || '',
                general_customization: item.general_customization || '',
                special_request: item.special_request || item.general_customization || item.custom_color_details || '',
                quantity: quantity,
                sale_discount: saleDiscount,
                wholesale_discount: wholesaleDiscount,
                item_subtotal: finalPrice * quantity,
                original_subtotal: originalPrice * quantity
            };
            
            enrichedItems.push(enrichedItem);
        } catch (error) {
            console.error(`Error processing item ${item.product_id}:`, error);
            // Fallback: use item data as-is
            enrichedItems.push({
                ...item,
                product_price: Math.round(parseFloat(item.product_price)),
                original_price: Math.round(parseFloat(item.original_price || item.product_price)),
                sale_discount: Math.round(parseFloat(item.sale_discount) || 0),
                wholesale_discount: Math.round(parseFloat(item.wholesale_discount) || 0),
                item_subtotal: Math.round(parseFloat(item.item_subtotal)),
                quantity: parseInt(item.quantity)
            });
        }
    }
    
    return enrichedItems;
}

function calculateWholesaleDiscountForCart(quantity, basePrice, wholesaleTiersStr) {
    let discountPercent = 0;
    let applicableTier = null;
    
    if (wholesaleTiersStr && wholesaleTiersStr !== '') {
        const tiers = [];
        const tierPairs = wholesaleTiersStr.split('|');
        
        tierPairs.forEach(pair => {
            const [range, discount] = pair.split(':');
            if (range && discount) {
                const [min, max] = range.split('-');
                tiers.push({
                    minQty: parseInt(min),
                    maxQty: parseInt(max),
                    discount: Math.round(parseFloat(discount))
                });
            }
        });
        
        for (const tier of tiers) {
            if (quantity >= tier.minQty && quantity <= tier.maxQty) {
                discountPercent = tier.discount;
                applicableTier = tier;
                break;
            }
        }
    }
    
    const finalPrice = discountPercent > 0 ? 
        Math.round(basePrice * (1 - discountPercent / 100)) : 
        Math.round(basePrice);
    
    return {
        discount: discountPercent,
        finalPrice: finalPrice,
        originalPrice: Math.round(basePrice),
        savings: Math.round(basePrice - finalPrice),
        tier: applicableTier
    };
}

function getSelectedCartItems() {
    if (!window.cartData?.selectedItems || !window.cartData.items) return [];
    
    const selectedIds = Array.from(window.cartData.selectedItems);
    if (selectedIds.length === 0) return [];
    
    const selectedItems = window.cartData.items.filter(item => 
        selectedIds.includes(item.cart_item_id)
    );
    
    return selectedItems.filter(item => {
        return item.product_name && item.cart_item_id && 
               item.quantity && item.item_subtotal;
    });
}
window.loadCoupons = loadCoupons;
async function loadCoupons() {
        try {
            const res = await fetch('./Backend/buyer-coupons.php');
            const data = await res.json();

            const couponSelect = document.getElementById('Coupon');
            couponSelect.innerHTML = '<option value="">Select a coupon...</option>';

            if (data.coupons && data.coupons.length > 0) {
                data.coupons.forEach(c => {
                    if (c.usable) {
                        const opt = document.createElement('option');
                        opt.value = c.coupon_id;
                        opt.dataset.name = c.coupon_name;
                        opt.dataset.value = c.discount_value;
                        opt.dataset.unit = (c.discount_unit === 'percentage') ? '%' : '₱';
                        opt.dataset.type = c.coupon_type; // important
                        opt.dataset.isPayLater = (c.coupon_type === 'pay_later') ? "1" : "0";

                        opt.textContent = `${c.coupon_name} - ${c.discount_value}${opt.dataset.unit}`;
                        couponSelect.appendChild(opt);
                    }
                });
            } else {
                const opt = document.createElement('option');
                opt.value = '';
                opt.textContent = 'No available coupons';
                couponSelect.appendChild(opt);
            }
    } catch (err) {
            console.error('Failed to load coupons:', err);
    }
}

async function openCheckoutModal() {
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
    loadCoupons();
    
    modal.style.display = 'flex';
    modal.style.visibility = 'visible';
    modal.style.opacity = '1';
    document.body.style.overflow = 'hidden';
    
    // BACK BUTTON
    addBackButtonToCheckout();
    
    // Render items first
    setTimeout(() => renderOrderedItems(), 50);
    
    // Load regions first
    await fetchRegions();
    
    // Then load saved address
    setTimeout(async () => {
        await loadSavedAddress();
    }, 200);
}

function closeCheckoutModal(clearSource = false) {
    const modal = document.getElementById('checkoutModal');
    if (modal) {
        modal.style.display = 'none';
        modal.style.visibility = 'hidden';
        modal.style.opacity = '0';
        document.body.style.overflow = 'auto';
    }
    
    // Remove back button
    const backBtn = document.querySelector('.checkout-back-btn');
    if (backBtn) backBtn.remove();
    
    // Only clear checkout data if explicitly requested
    if (clearSource) {
        window.checkoutItems = [];
        if (typeof checkoutItems !== 'undefined') {
            checkoutItems = [];
        }
        checkoutSource = null;
        buyNowProduct = null;
    }
    
    const orderedItemsContainer = document.getElementById('orderedItems');
    if (orderedItemsContainer) orderedItemsContainer.innerHTML = '';
    
    const subtotalEl = document.getElementById('checkoutSubtotal');
    const totalEl = document.getElementById('checkoutTotal');
    
    if (subtotalEl) subtotalEl.textContent = '₱0';
    if (totalEl) totalEl.textContent = '₱0';
}

// Utility to round numbers to 2 decimals
function round2(n) {
    return Math.round(n * 100) / 100;
}

// -------------------------------
// Validate Pay Later eligibility
// -------------------------------
function validatePayLaterEligibility(subtotal) {
    const couponSelect = document.getElementById('Coupon');
    if (!couponSelect) return;

    [...couponSelect.options].forEach(opt => {
        // Only for Pay Later coupons
        if (opt.dataset.isPayLater === "1") {
            const originalValue = Number(opt.dataset.value); // always use original value
            if (subtotal > originalValue) {
                opt.disabled = true;
                opt.textContent = `${opt.dataset.name} - ₱${originalValue.toLocaleString()} (Cannot use)`;
            } else {
                opt.disabled = false;
                opt.textContent = `${opt.dataset.name} - ₱${originalValue.toLocaleString()}`;
            }
        }
    });
}

// -------------------------------
// Coupon selection handler
// -------------------------------
document.getElementById('Coupon').addEventListener('change', (e) => {
    const selectedOption = e.target.selectedOptions[0];
    if (!selectedOption) return;

    const isPayLater = selectedOption.dataset.isPayLater === "1";
    const couponValue = Number(selectedOption.dataset.value);

    // Prevent Pay Later if subtotal too high
    if (isPayLater && window.currentSubtotal > couponValue) {
        alert(`Cannot use Pay Later: total must be below ₱${couponValue.toLocaleString()}.`);
        e.target.value = ""; // reset selection
        return;
    }

    // Apply coupon
    const coupon = {
        code: selectedOption.dataset.name,
        type: selectedOption.dataset.type,
        value: couponValue,
        isPayLater: isPayLater
    };

    window.appliedCoupons = window.appliedCoupons || [];
    const existingIndex = window.appliedCoupons.findIndex(c => c.code === coupon.code);
    if (existingIndex >= 0) window.appliedCoupons[existingIndex] = coupon;
    else window.appliedCoupons.push(coupon);

    renderOrderedItems(); // refresh totals and UI
});
// -------------------------------
// Render items + totals
// -------------------------------
window.renderOrdersItems = renderOrderedItems;
function renderOrderedItems() {
    const container = document.getElementById('orderedItems');
    if (!container) return;

    let items = window.checkoutItems || checkoutItems || [];
    if (!items.length) {
        container.innerHTML = `<div style="text-align:center;color:#666;padding:20px;">
            <p>No items selected for checkout</p>
        </div>`;
        updateCheckoutTotals(0, 0, 0, 0, [], []);
        return;
    }

    let grandSubtotal = 0,
        totalSaleDiscount = 0,
        totalBulkDiscount = 0,
        grandTotal = 0,
        discountDetails = [],
        html = '';

    items.forEach(item => {
        const originalPrice = Number(item.original_price || item.product_price || 0);
        const quantity = Number(item.quantity || 1);
        const saleDiscount = Number(item.sale_discount || 0);
        const wholesaleDiscount = Number(item.wholesale_discount || 0);

        const subtotal = originalPrice * quantity;
        grandSubtotal += subtotal;

        // Sale discount
        const priceAfterSale = originalPrice * (1 - saleDiscount / 100);
        const saleAmount = (originalPrice - priceAfterSale) * quantity;
        totalSaleDiscount += saleAmount;

        // Bulk discount
        const priceAfterBulk = priceAfterSale * (1 - wholesaleDiscount / 100);
        const bulkAmount = (priceAfterSale - priceAfterBulk) * quantity;
        totalBulkDiscount += bulkAmount;

        const itemTotal = priceAfterBulk * quantity;
        grandTotal += itemTotal;

        if (saleDiscount > 0 || wholesaleDiscount > 0) {
            discountDetails.push({
                productName: item.product_name,
                saleDiscount,
                wholesaleDiscount,
                saleAmount: round2(saleAmount),
                bulkAmount: round2(bulkAmount)
            });
        }

        // Extract display color
        let displayColor = item.selected_color || 'No Color';
        if (displayColor.includes('|')) {
            displayColor = displayColor.split('|')[0];
        } else if (displayColor === 'Custom Color') {
            displayColor = '🎨 Custom Color';
        }

        // Special Request
        const requestText = item.custom_color_details || item.general_customization || item.special_request || '';
        let specialRequestHtml = '';
        if (requestText) {
            const bgColor = item.is_custom_color ? '#f5e6d3' : '#f9f7f4';
            const label = item.is_custom_color ? '🎨 Custom Color' : 'Special Request';

            specialRequestHtml = `
                <div style="font-size:11px;color:#8B4513;margin-top:4px;
                    font-style:italic;background:${bgColor};
                    padding:4px 8px;border-radius:4px;">
                    ${label}: ${escapeHtml(requestText)}
                </div>`;
        }

        // Item HTML
        html += `
        <div style="display:flex;padding:16px;border-bottom:1px solid #e0d0b8;
            align-items:flex-start;gap:12px;background:#faf8f5;
            margin-bottom:8px;border-radius:4px;">
            
            <img src="${escapeHtml(item.product_image || './images/placeholder.jpg')}"
                alt="${escapeHtml(item.product_name)}"
                style="width:70px;height:70px;object-fit:cover;border-radius:8px;border:2px solid #d4a574;"
                onerror="this.src='./images/placeholder.jpg'">

            <div style="flex:1;">
                <div style="font-weight:600;margin-bottom:6px;color:#5d4037;font-size:14px;">
                    ${escapeHtml(item.product_name)}
                </div>

                <div style="font-size:11px;color:#8B4513;margin-bottom:4px;">
                    <span style="background:#d4a574;color:white;padding:2px 6px;border-radius:10px;margin-right:4px;">
                        Size: ${escapeHtml(item.selected_size)}
                    </span>
                    <span style="background:#8B4513;color:white;padding:2px 6px;border-radius:10px;">
                        ${escapeHtml(displayColor)}
                    </span>
                </div>

                <div style="font-size:12px;color:#5d4037;margin-top:6px;">
                    <strong>Quantity:</strong> ${quantity}
                </div>

                ${specialRequestHtml}
            </div>

            <div style="font-weight:700;font-size:16px;color:#8B4513;text-align:right;">
                ₱${Math.round(originalPrice).toLocaleString()}
            </div>
        </div>`;
    });

    container.innerHTML = html;

    // Apply coupons
    let couponDiscounts = [];
    let totalCouponAmount = 0;

    if (window.appliedCoupons?.length) {
        window.appliedCoupons.forEach(coupon => {
            let amount = coupon.type === 'percent'
                ? grandTotal * (coupon.value / 100)
                : coupon.value;

            amount = Math.min(amount, grandTotal);
            totalCouponAmount += amount;

            couponDiscounts.push({
                name: coupon.code,
                unit: coupon.type === 'percent' ? `${coupon.value}%` : `₱${coupon.value}`,
                amount: round2(amount),
                isPayLater: coupon.isPayLater
            });
        });

        grandTotal -= totalCouponAmount;
    }

    // Validate Pay Later
    validatePayLaterEligibility(grandSubtotal);

    // Round values
    grandSubtotal = round2(grandSubtotal);
    totalSaleDiscount = round2(totalSaleDiscount);
    totalBulkDiscount = round2(totalBulkDiscount);
    grandTotal = round2(grandTotal);

    updateCheckoutTotals(
        grandSubtotal,
        totalSaleDiscount,
        totalBulkDiscount,
        grandTotal,
        discountDetails,
        couponDiscounts
    );

    // 🔥 NEW: show note if delivery is selected
    showDeliveryNote();
}


function showDeliveryNote() {
    const noteContainer = document.getElementById('deliveryNote');
    if (!noteContainer) return;

    const paymentMethod = document.getElementById('paymentMethod')?.value || "";

    const isDelivery = paymentMethod.includes("delivery");

    if (isDelivery) {
        noteContainer.innerHTML = `
            <div style="
                margin-top:10px;
                padding:10px;
                background:#fff7e6;
                color:#8B4513;
                border-left:4px solid #d4a574;
                border-radius:4px;
                font-size:13px;
            ">
                📌 <strong>Note:</strong> Shipping fee will be based on <strong>Maxim delivery rates</strong>.
            </div>`;
    } else {
        noteContainer.innerHTML = "";
    }
}
window.showDeliveryNote = showDeliveryNote;

window.updateCheckoutTotals = updateCheckoutTotals;
function updateCheckoutTotals(subtotal, saleDiscountTotal, bulkDiscountTotal, finalTotal, discountDetails = [], couponDiscounts = []) {
    const subtotalEl = document.getElementById('checkoutSubtotal');
    const totalEl = document.getElementById('checkoutTotal');
    const discountContainer = document.getElementById('discountBreakdown');

    // Round numbers
    // subtotal = Math.round(subtotal * 100) / 100;
    // saleDiscountTotal = Math.round(saleDiscountTotal * 100) / 100;
    // bulkDiscountTotal = Math.round(bulkDiscountTotal * 100) / 100;
    // finalTotal = Math.round(finalTotal * 100) / 100;

    subtotal = Math.round(subtotal);
    saleDiscountTotal = Math.round(saleDiscountTotal);
    bulkDiscountTotal = Math.round(bulkDiscountTotal);
    finalTotal = Math.round(finalTotal);

    // Display subtotal
    if (subtotalEl) {
        subtotalEl.textContent = `₱${subtotal.toLocaleString()}`;
        subtotalEl.style.color = '#8B4513';
        subtotalEl.style.fontWeight = '700';
        subtotalEl.style.fontSize = '18px';
    }

    // Calculate total discounts including coupons (with rounding)
    //const couponTotal = Math.round(couponDiscounts.reduce((acc, c) => acc + c.amount, 0) * 100) / 100;
    const couponTotal = Math.round(couponDiscounts.reduce((acc, c) => acc + c.amount, 0));
    
    // Round individual bulk discounts and recalculate total
    let roundedBulkTotal = 0;
    discountDetails.forEach(d => {
        if (d.bulkAmount > 0) {
            // d.bulkAmount = Math.round(d.bulkAmount * 100) / 100;
            d.bulkAmount = Math.round(d.bulkAmount);
            roundedBulkTotal += d.bulkAmount;
        }
    });
    roundedBulkTotal = Math.round(roundedBulkTotal * 100) / 100;
    
    // Calculate total savings with rounded values
    // const totalSavings = Math.round((saleDiscountTotal + roundedBulkTotal + couponTotal) * 100) / 100;
    const totalSavings = Math.round(saleDiscountTotal + roundedBulkTotal + couponTotal);

    // Build discount HTML
    let discountHTML = '';

    // Sale discounts
    if (saleDiscountTotal > 0) {
        const salePercent = discountDetails.find(d => d.saleDiscount > 0)?.saleDiscount || 0;
        discountHTML += `
        <div style="display:flex;justify-content:space-between; padding:8px 0;">
            <span style="color:#6B4423;">Sale Discount (${Math.round(salePercent)}%):</span>
            <span style="color:#A0522D;">- ₱${saleDiscountTotal.toLocaleString()}</span>
        </div>`;
    }

    // Bulk discounts (total per item, not per unit) - with rounding
    if (roundedBulkTotal > 0) {
        discountDetails.forEach(d => {
            if (d.bulkAmount > 0) {
                discountHTML += `
            <div style="display:flex;justify-content:space-between; padding:8px 0;">
                <span style="color:#6B4423;">Bulk Discount (${Math.round(d. wholesaleDiscount)}% - ${d.productName}):</span>
                <span style="color:#A0522D;">- ₱${d.bulkAmount.toLocaleString()}</span>
            </div>`;
            }
        });
    }

    // Coupon discounts - with rounding
    if (couponDiscounts.length > 0) {
        couponDiscounts.forEach(c => {
            // const roundedCouponAmount = Math.round(c.amount * 100) / 100;
            const roundedCouponAmount = Math.round(c.amount);
            discountHTML += `
        <div style="display:flex;justify-content:space-between; padding:8px 0;">
            <span style="color:#6B4423;">${c.name} (${c.unit}):</span>
            <span style="color:#A0522D;">- ₱${roundedCouponAmount.toLocaleString()}</span>
        </div>`;
        });
    }

    if (totalSavings > 0 && discountContainer) {
        discountHTML += `
    <div style="display:flex;justify-content:space-between; padding:10px 0; background:#f5f0e8; border-radius:4px;">
        <span style="color:#6B4423; font-weight:700;">Total Savings:</span>
        <span style="color:#2d7a2d; font-weight:700;">- ₱${totalSavings.toLocaleString()}</span>
    </div>`;
        discountContainer.style.display = 'block';
        discountContainer.innerHTML = discountHTML;
    } else if (discountContainer) {
        discountContainer.style.display = 'none';
        discountContainer.innerHTML = '';
    }

    // Update final total
    if (totalEl) {
        totalEl.textContent = `₱${finalTotal.toLocaleString()}`;
        totalEl.style.color = '#8B4513';
        totalEl.style.fontWeight = 'bold';
        totalEl.style.fontSize = '28px';
    }
}

window.toggleAddressSection = toggleAddressSection;
function toggleAddressSection() {
    const paymentSelect = document.getElementById('paymentMethod');
    const addressSection = document.getElementById('addressForm');
    
    if (!addressSection || !paymentSelect) return;
    
    const selectedValue = paymentSelect.value;
    
    if (selectedValue.includes('delivery')) {
        addressSection.style.display = 'block';
        hidePickupAddress();
    } else if (selectedValue.includes('pickup')) {
        addressSection.style.display = 'none';
        displayPickupAddress();
    } else {
        addressSection.style.display = 'none';
        hidePickupAddress();
    }
}

async function displayPickupAddress() {
    const paymentSelect = document.getElementById('paymentMethod');
    const selectedValue = paymentSelect?.value;
    
    if (selectedValue && selectedValue.includes('pickup')) {
        if (!window.checkoutItems || window.checkoutItems.length === 0) {
            hidePickupAddress();
            return;
        }
        
        const firstItem = window.checkoutItems[0];
        const productId = firstItem.product_id || firstItem.shoe_id;
        
        if (!productId) {
            hidePickupAddress();
            return;
        }
        
        try {
            showPickupAddress({
                seller_username: 'Loading',
                seller_fullname: '',
                seller_address: 'Fetching pickup location...',
                seller_contact: ''
            });
            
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
                seller_address: 'Unable to load pickup location.',
                seller_contact: ''
            });
        }
    } else {
        hidePickupAddress();
    }
}

function showPickupAddress(sellerData) {
    hidePickupAddress();
    
    const paymentMethodContainer = document.querySelector('#paymentMethod')?.closest('.checkout-section');
    if (!paymentMethodContainer) return;
    
    const pickupInfo = document.createElement('div');
    pickupInfo.id = 'pickupLocationInfo';
    pickupInfo.style.cssText = `
        padding: 20px; background: #fff8f3; border: 2px solid #8B4513; 
        border-radius: 8px; box-shadow: 0 2px 8px rgba(139, 69, 19, 0.1);
    `;
    
    const shopName = sellerData.seller_username || sellerData.seller_name || 'Seller';
    const fullName = sellerData.seller_fullname || '';
    
    let sellerNameHTML = '';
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
    
    let contactHTML = '';
    if (sellerData.seller_contact) {
        contactHTML = `
            <p style="margin: 8px 0 0 0; color: #8B4513; font-size: 14px;">
                <strong>Contact:</strong> ${sellerData.seller_contact}
            </p>
        `;
    }
    
    pickupInfo.innerHTML = `
        <h3 style="color: #8B4513; margin: 0 0 16px 0; font-size: 18px; font-weight: 700;">
            <span style="margin-right: 8px; font-size: 22px;">📍</span> Pickup Location
        </h3>
        <div style="background: white; padding: 18px; border-radius: 8px; border: 1px solid #e8ddd4;">
            ${sellerNameHTML}
            <p style="margin: 0 0 8px 0; color: #5d4037; line-height: 1.6; font-size: 14px;">
                <strong>Address:</strong> ${sellerData.seller_address}
            </p>
            ${contactHTML}
        </div>
        <p style="margin: 16px 0 0 0; font-size: 12px; color: #666; font-style: italic;">
            <span style="margin-right: 4px;">ℹ️</span>
            Please coordinate with the seller for pickup schedule and payment details.
        </p>
    `;
    
    paymentMethodContainer.insertAdjacentElement('afterend', pickupInfo);
}

function hidePickupAddress() {
    const pickupInfo = document.getElementById('pickupLocationInfo');
    if (pickupInfo) pickupInfo.remove();
}
    // Run when coupon changes
    document.getElementById("Coupon").addEventListener("change", updateOrderSummary);

    // Helper to clean numbers (removes commas, ₱, etc.)
    function cleanNumber(value) {
        return Number(value.toString().replace(/[^0-9.]/g, "")) || 0;
    }

    // Main Summary Function
    function updateOrderSummary() {
        const items = window.checkoutItems || [];
        if (!items.length) return;

        // -------------------------
        // 1. CALCULATE SUBTOTAL AND EXISTING DISCOUNTS
        // -------------------------
        let subtotal = 0, discountDetails = [];
        let saleDiscountTotal = 0, bulkDiscountTotal = 0;

        items.forEach(item => {
            const originalPrice = parseFloat(item.original_price) || parseFloat(item.product_price) || 0;
            const saleDiscount = parseFloat(item.sale_discount) || 0;
            const wholesaleDiscount = parseFloat(item.wholesale_discount) || 0;
            const quantity = parseInt(item.quantity) || 1;

            const subtotalItem = originalPrice * quantity;
            subtotal += subtotalItem;

            let priceAfterSale = originalPrice;
            let saleAmount = 0;
            if (saleDiscount > 0) {
                priceAfterSale = originalPrice * (1 - saleDiscount / 100);
                saleAmount = (originalPrice - priceAfterSale) * quantity;
                saleDiscountTotal += saleAmount;
            }

            let finalPricePerUnit = priceAfterSale;
            let bulkAmount = 0;
            if (wholesaleDiscount > 0) {
                finalPricePerUnit = priceAfterSale * (1 - wholesaleDiscount / 100);
                bulkAmount = (priceAfterSale - finalPricePerUnit) * quantity;
                bulkDiscountTotal += bulkAmount;
            }

            discountDetails.push({
                productName: item.product_name,
                saleDiscount,
                wholesaleDiscount,
                saleAmount,
                bulkAmount
            });
        });

        // -------------------------
        // 2. APPLY SELECTED COUPON
        // -------------------------
        const couponSelect = document.getElementById('Coupon');
        const selectedOption = couponSelect.selectedOptions[0];

        let couponDiscounts = [];

        if (selectedOption && selectedOption.value) {
            const name = selectedOption.dataset.name;
            const value = parseFloat(selectedOption.dataset.value);
            const unit = selectedOption.dataset.unit;
            const type = selectedOption.dataset.type;

            if (type === "item_discount") {
                let amount = unit === "%" ? subtotal * (value / 100) : value;

                // Ensure discount does not exceed subtotal
                const totalDiscountSoFar = saleDiscountTotal + bulkDiscountTotal;
                if (amount + totalDiscountSoFar > subtotal) amount = subtotal - totalDiscountSoFar;

                couponDiscounts.push({ name, amount, unit });
            }
        }

        const totalDiscount = Math.round((saleDiscountTotal + bulkDiscountTotal + couponDiscounts.reduce((a, b) => a + b.amount, 0)) * 100) / 100;
        const finalTotal = subtotal - totalDiscount;

        // -------------------------
        // 3. UPDATE UI
        // -------------------------
        updateCheckoutTotals(subtotal, saleDiscountTotal, bulkDiscountTotal, finalTotal, discountDetails, couponDiscounts);
    }



// // Function to initialize variables
// function initializeVariables() {
//   checkoutItems = window.checkoutItems || []
//   showToast =
//     window.showToast ||
//     ((message, type) => {
//       console.log(`Toast: ${message} (${type})`)
//     })
//   openPaymentModal =
//     window.openPaymentModal ||
//     ((options) => {
//       console.log("Opening payment modal with options:", options)
//     })
// }


// // Add this to your existing JavaScript file

// /**
//  * Open Xendit payment modal
//  */
// async function openPaymentModal(orderData) {
//     try {
//         showToast('Preparing payment...', 'info');
        
//         // Create payment invoice via backend
//         const response = await fetch('./Backend/xendit_payment.php', {
//             method: 'POST',
//             headers: { 'Content-Type': 'application/json' },
//             body: JSON.stringify(orderData)
//         });
        
//         const result = await response.json();
        
//         if (result.success && result.invoice_url) {
//             // Close checkout modal
//             closeCheckoutModal(true);
            
//             // Show success message
//             showToast('Redirecting to payment...', 'success');
            
//             // Redirect to Xendit payment page
//             setTimeout(() => {
//                 window.location.href = result.invoice_url;
//             }, 1000);
//         } else {
//             throw new Error(result.message || 'Failed to create payment invoice');
//         }
//     } catch (error) {
//         console.error('Payment error:', error);
//         showToast('Payment Error: ' + error.message, 'error');
//     }
// }

// /**
//  * Validate delivery info before payment
//  */
function validateDeliveryInfo() {
    const fullName = document.getElementById('fullName')?.value?.trim();
    const phoneNumber = document.getElementById('phoneNumber')?.value?.trim();
    const region = document.getElementById('region')?.selectedOptions[0]?.text?.trim();
    const province = document.getElementById('province')?.selectedOptions[0]?.text?.trim();
    const city = document.getElementById('city')?.selectedOptions[0]?.text?.trim();
    const barangay = document.getElementById('barangay')?.selectedOptions[0]?.text?.trim();
    const streetAddress = document.querySelector('input[name="street_address"]')?.value?.trim();
    
    const missing = [];
    
    if (!fullName) missing.push('Full Name');
    if (!phoneNumber) missing.push('Phone Number');
    if (!region || region === 'Select Region') missing.push('Region');
    if (!province || province === 'Select Province') missing.push('Province');
    if (!city || city === 'Select City') missing.push('City');
    if (!barangay || barangay === 'Select Barangay') missing.push('Barangay');
    if (!streetAddress) missing.push('Street Address');
    
    // Validate phone number format
    if (phoneNumber && (phoneNumber.length !== 11 || !isValidPhilippineNumber(phoneNumber))) {
        missing.push('Valid Phone Number');
    }
    
    return {
        valid: missing.length === 0,
        missing: missing
    };
}

// /**
//  * Calculate order total
//  */
function calculateOrderTotal() {
    const itemsToOrder = window.checkoutItems || checkoutItems || [];
    
    let subtotal = 0;
    
    itemsToOrder.forEach(item => {
        const originalPrice = parseFloat(item.original_price) || 0;
        const saleDiscount = parseFloat(item.sale_discount) || 0;
        const wholesaleDiscount = parseFloat(item.wholesale_discount) || 0;
        const quantity = parseInt(item.quantity) || 1;
        
        // Calculate price after sale discount
        const priceAfterSale = originalPrice * (1 - saleDiscount / 100);
        
        // Calculate price after wholesale discount
        const priceAfterWholesale = priceAfterSale * (1 - wholesaleDiscount / 100);
        
        // Add to subtotal
        subtotal += priceAfterWholesale * quantity;
    });
    
    // Apply coupon discount if any
    const couponSelect = document.getElementById('Coupon');
    const selectedOption = couponSelect?.selectedOptions[0];
    
    if (selectedOption && selectedOption.value) {
        const value = parseFloat(selectedOption.dataset.value);
        const unit = selectedOption.dataset.unit;
        const type = selectedOption.dataset.type;
        
        if (type === "item_discount") {
            let couponDiscount = 0;
            if (unit === "%") {
                couponDiscount = subtotal * (value / 100);
            } else {
                couponDiscount = value;
            }
            
            // Ensure discount doesn't exceed subtotal
            couponDiscount = Math.min(couponDiscount, subtotal);
            subtotal -= couponDiscount;
        }
    }
    
    return Math.round(subtotal * 100) / 100;
}

/**
 * Validate Philippine phone number
 */
function isValidPhilippineNumber(phone) {
    // Philippine mobile numbers start with 09 and have 11 digits
    const pattern = /^09\d{9}$/;
    return pattern.test(phone);
}

// Make function globally accessible
    async function placeOrder() {
        const itemsToOrder = window.checkoutItems || checkoutItems || [];

        if (!itemsToOrder || itemsToOrder.length === 0) {
            showToast('No items to checkout', 'error');
            return;
        }

        const paymentSelect = document.getElementById('paymentMethod');
        const finalPaymentMethod = paymentSelect?.value;

        if (!finalPaymentMethod) {
            showToast('Please select a payment and delivery method', 'warning');
            paymentSelect?.focus();
            return;
        }

        const buyerId = window.currentBuyerId || window.currentUserId || window.buyerId || 1;
        const isDelivery = finalPaymentMethod.includes("delivery");

        // -------------------------
        // 1. HANDLE DELIVERY INFO
        // -------------------------
        let fullName = '', phoneNumber = '', region = '', province = '', city = '', barangay = '', streetAddress = '', buyer_email = '';

        if (isDelivery) {
            fullName = document.getElementById('fullName')?.value?.trim();
            phoneNumber = document.getElementById('phoneNumber')?.value?.trim();
            region = document.getElementById('region')?.selectedOptions[0]?.text?.trim();
            province = document.getElementById('province')?.selectedOptions[0]?.text?.trim();
            city = document.getElementById('city')?.selectedOptions[0]?.text?.trim();
            barangay = document.getElementById('barangay')?.selectedOptions[0]?.text?.trim();
            streetAddress = document.querySelector('input[name="street_address"]')?.value?.trim();
            buyer_email = document.getElementById('email')?.value?.trim();

            const missingFields = [];
            if (!fullName) missingFields.push('Full Name');
            if (!phoneNumber) missingFields.push('Phone Number');
            if (!region || region === 'Select Region') missingFields.push('Region');
            if (!province || province === 'Select Province') missingFields.push('Province');
            if (!city || city === 'Select City') missingFields.push('City');
            if (!barangay || barangay === 'Select Barangay') missingFields.push('Barangay');
            if (!streetAddress) missingFields.push('Street Address');

            if (missingFields.length > 0) {
                showToast(`Please fill in: ${missingFields.join(', ')}`, 'warning');
                return;
            }

            if (phoneNumber.length !== 11 || !isValidPhilippineNumber(phoneNumber)) {
                showToast('Invalid Philippine phone number', 'error');
                document.getElementById('phoneNumber')?.focus();
                return;
            }
        }

        // -------------------------
        // 2. CALCULATE ORDER TOTAL
        // -------------------------
        let subtotal = 0, saleDiscountTotal = 0, bulkDiscountTotal = 0;

        const orderItems = itemsToOrder.map(item => {
            const originalPrice = parseFloat(item.original_price) || 0;
            const saleDiscount = parseFloat(item.sale_discount) || 0;
            const wholesaleDiscount = parseFloat(item.wholesale_discount) || 0;
            const quantity = parseInt(item.quantity) || 1;

            const priceAfterSale = originalPrice * (1 - saleDiscount / 100);
            const saleAmount = (originalPrice - priceAfterSale) * quantity;

            const priceAfterWholesale = priceAfterSale * (1 - wholesaleDiscount / 100);
            const bulkAmount = (priceAfterSale - priceAfterWholesale) * quantity;

            subtotal += originalPrice * quantity;
            saleDiscountTotal += saleAmount;
            bulkDiscountTotal += bulkAmount;

            return {
                product_id: parseInt(item.product_id || item.shoe_id) || 0,
                product_name: item.product_name || '',
                product_price: Math.round(priceAfterSale * 100) / 100,
                quantity,
                selected_size: item.selected_size || '',
                selected_color: item.selected_color || '',
                is_custom_color: item.is_custom_color ? 1 : 0,
                custom_color_details: item.custom_color_details || '',
                general_customization: item.general_customization || '',
                cart_item_id: item.cart_item_id && !item.cart_item_id.toString().startsWith('buynow_')
                    ? parseInt(item.cart_item_id) : null,
                item_subtotal: Math.round(priceAfterWholesale * quantity * 100) / 100,
                sale_discount_percent: saleDiscount,
                wholesale_discount_percent: wholesaleDiscount,
                sale_discount_amount: Math.round(saleAmount * 100) / 100,
                wholesale_discount_amount: Math.round(bulkAmount * 100) / 100
            };
        });

        subtotal = Math.round(subtotal * 100) / 100;
        saleDiscountTotal = Math.round(saleDiscountTotal * 100) / 100;
        bulkDiscountTotal = Math.round(bulkDiscountTotal * 100) / 100;

        // -------------------------
        // 3. HANDLE COUPON (INCLUDING PAY LATER)
        // -------------------------
        const couponSelect = document.getElementById('Coupon');
        const selectedOption = couponSelect?.selectedOptions[0];

        let couponDiscount = 0, appliedCoupon = null;
        let discountBase = orderItems.reduce((sum, item) => sum + item.item_subtotal, 0);
        let isPayLaterCoupon = false; // Track if Pay Later coupon is used

        if (selectedOption && selectedOption.value) {
            const name = selectedOption.dataset.name;
            const value = parseFloat(selectedOption.dataset.value);
            const unit = selectedOption.dataset.unit;
            const type = selectedOption.dataset.type;

            if (type === "item_discount") {
                if (unit === "%") couponDiscount = discountBase * (value / 100);
                else couponDiscount = value;

                couponDiscount = Math.min(couponDiscount, discountBase);
                couponDiscount = Math.round(couponDiscount * 100) / 100;

                appliedCoupon = {
                    coupon_id: parseInt(selectedOption.value),
                    coupon_name: name,
                    discount_value: value,
                    discount_unit: unit,
                    discount_amount: couponDiscount,
                    type: "item_discount"
                };
            } else if (type === "pay_later") {
                isPayLaterCoupon = true; // Set flag for Pay Later

                appliedCoupon = {
                    coupon_id: parseInt(selectedOption.value),
                    coupon_name: name,
                    discount_value: value,
                    discount_unit: unit,
                    discount_amount: 0,
                    type: "pay_later"
                };

                if (discountBase > value) {
                    showToast(`Pay Later coupon can only be used for orders <= ₱${value.toLocaleString()}`, 'error');
                    return;
                }
            }
        }

        const finalTotal = Math.round((discountBase - couponDiscount) * 100) / 100;
        const paymentTotal = Math.round(finalTotal);

        // -------------------------
        // 4. SAVE DELIVERY ADDRESS IF NEEDED
        // -------------------------
        if (isDelivery) saveAddress();

        // -------------------------
        // 5. SEND ORDER TO BACKEND
        // -------------------------
        const placeOrderBtn = document.getElementById('btnPlaceOrder');
        const originalText = placeOrderBtn?.textContent || '';
        if (placeOrderBtn) {
            placeOrderBtn.disabled = true;
            placeOrderBtn.textContent = 'Placing Order...';
        }

        try {
            const res = await fetch('./Backend/checkout-process.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'place_order',
                    buyer_id: buyerId,
                    full_name: isDelivery ? fullName : '',
                    phone_number: isDelivery ? phoneNumber : '',
                    region: isDelivery ? region : '',
                    province: isDelivery ? province : '',
                    city: isDelivery ? city : '',
                    barangay: isDelivery ? barangay : '',
                    street_address: isDelivery ? streetAddress : '',
                    payment_method: finalPaymentMethod,
                    subtotal,
                    sale_discount: saleDiscountTotal,
                    bulk_discount: bulkDiscountTotal,
                    coupon_discount: couponDiscount,
                    total: finalTotal,
                    applied_coupon: appliedCoupon,
                    order_items: orderItems
                })
            });

            const data = await res.json();
            if (!data.success) throw new Error(data.message || 'Failed to place order');

            const orderId = data.checkout_id;

            // ✅ GCASH PAYMENT: Open Xendit modal ONLY if NOT using Pay Later coupon
            if (finalPaymentMethod.includes("gcash") && !isPayLaterCoupon) {
                console.log('🔄 Opening Xendit payment for checkout_id:', orderId);

                // Format phone number for Xendit (must start with +63)
                let formattedPhone = phoneNumber;
                if (phoneNumber && phoneNumber.startsWith('09')) {
                    formattedPhone = '+63' + phoneNumber.substring(1);
                } else if (phoneNumber && !phoneNumber.startsWith('+')) {
                    formattedPhone = '+63' + phoneNumber;
                }

                openPaymentModal({
                    order_id: orderId, // Real checkout_id from database
                    amount: paymentTotal, // Changed from 'total' to 'amount'
                    buyer_name: fullName || "Guest",
                    buyer_email: buyer_email || "buyer@example.com",
                    phone_number: formattedPhone || "+639000000000",
                    items: orderItems.map(item => ({
                        product_id: item.product_id,
                        product_name: item.product_name,
                        quantity: item.quantity,
                        product_price: item.product_price
                    }))
                });

                // Don't proceed with normal order completion
                if (placeOrderBtn) {
                    placeOrderBtn.disabled = false;
                    placeOrderBtn.textContent = originalText;
                }
                return;
            }

            // ✅ NON-GCASH PAYMENT OR PAY LATER: Continue normal order flow
            showToast('Order placed successfully!', 'success');

            // Send coupon usage
            if (appliedCoupon && appliedCoupon.coupon_id) {
                await fetch('./Backend/buyer-coupons-apply.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        coupon_id: appliedCoupon.coupon_id,
                        order_id: orderId,
                        discount_amount: appliedCoupon.discount_amount
                    })
                });
            }

            // Mark cart items as ordered
            if (checkoutSource === 'cart') {
                const cartItemIds = orderItems
                    .map(item => item.cart_item_id)
                    .filter(id => id !== null && id !== undefined && !id.toString().startsWith('buynow_'));

                if (cartItemIds.length > 0) {
                    try {
                        const requestBody = new URLSearchParams({
                            action: 'mark_as_ordered',
                            cart_item_ids: cartItemIds.join(',')
                        });

                        const response = await fetch('./Backend/cart_handler.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: requestBody
                        });

                        const result = await response.json();
                        if (result.success) {
                            console.log('✅ Cart items marked as ordered');
                        }
                    } catch (error) {
                        console.error('❌ Error marking items as ordered:', error);
                    }
                }
            }

            if (window.cartData?.selectedItems) window.cartData.selectedItems.clear();
            closeCheckoutModal(true);
            window.checkoutItems = [];
            checkoutItems = [];

            setTimeout(() => window.location.reload(), 1000);

        } catch (error) {
            console.error('Order error:', error);
            showToast('Error: ' + error.message, 'error');
        } finally {
            if (placeOrderBtn && (!finalPaymentMethod.includes("gcash") || isPayLaterCoupon)) {
                placeOrderBtn.disabled = false;
                placeOrderBtn.textContent = originalText;
            }
        }
    }
// =====================================================
// ADDRESS MANAGEMENT SYSTEM
// =====================================================

window.persistentAddressStorage = {
    save: async function(addressData) {
        window.savedAddress = addressData;
        
        try {
            const response = await fetch('./Backend/save-checkout-address.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(addressData)
            });
            
            const result = await response.json();
            if (!result.success) {
                console.warn('Failed to save address to server:', result.message);
            }
            
            return result.success;
        } catch (error) {
            console.error('Error saving address:', error);
            return false;
        }
    },
    
    load: async function() {
        if (window.savedAddress) return window.savedAddress;
        
        try {
            const response = await fetch('./Backend/load-checkout-address.php');
            const result = await response.json();
            
            if (result.success && result.address) {
                window.savedAddress = result.address;
                return result.address;
            }
            
            return null;
        } catch (error) {
            console.error('Error loading address:', error);
            return null;
        }
    },
    
    clear: async function() {
        window.savedAddress = null;
        
        try {
            await fetch('./Backend/save-checkout-address.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({})
            });
        } catch (error) {
            console.error('Error clearing address:', error);
        }
    }
};

function saveAddress() {
    const addressData = {
        fullName: document.getElementById('fullName')?.value?. trim() || '',
        phoneNumber: document.getElementById('phoneNumber')?.value?.trim() || '',
        region: {
            code: CENTRAL_VISAYAS_CODE,  // ✅ Always Central Visayas
            text: 'Central Visayas (Region VII)'
        },
        province: {
            code: CEBU_PROVINCE_CODE,  // ✅ Always Cebu
            text: 'Cebu'
        },
        city: {
            code: document.getElementById('city')?.value || '',
            text: document.getElementById('city')?.options[document.getElementById('city')?. selectedIndex]?.text || ''
        },
        barangay: {
            code: document.getElementById('barangay')?.value || '',
            text: document.getElementById('barangay')?.options[document.getElementById('barangay')?.selectedIndex]?.text || ''
        },
        streetAddress: document.querySelector('input[name="street_address"]')?.value?. trim() || '',
        savedAt: new Date().toISOString()
    };

    // Save to backend
    window.persistentAddressStorage.save(addressData);
    return addressData;
}

async function loadSavedAddress() {
    const addressData = await window.persistentAddressStorage.load();
    if (!addressData) return null;

    if (addressData.fullName) {
        const fullNameField = document.getElementById('fullName');
        if (fullNameField) fullNameField.value = addressData.fullName;
    }

    if (addressData.phoneNumber) {
        const phoneField = document.getElementById('phoneNumber');
        if (phoneField) phoneField.value = addressData.phoneNumber;
    }

    if (addressData.streetAddress) {
        const streetField = document.querySelector('input[name="street_address"]');
        if (streetField) streetField.value = addressData.streetAddress;
    }

    await loadLocationCascade(addressData);
    return addressData;
}

async function loadLocationCascade(addressData) {
    try {
        console.log('🔄 Starting location cascade.. .');
        
        // ✅ STEP 1: Wait for regions to load
        await fetchRegions();
        await waitForSelectPopulated('region');
        
        // ✅ STEP 2: Load Cebu province (always Cebu)
        await fetchProvinces(CENTRAL_VISAYAS_CODE);
        await waitForSelectPopulated('province');
        console.log('📍 Province locked to Cebu');
        
        // ✅ STEP 3: Load cities in Cebu
        if (addressData.city && addressData.city.code) {
            await fetchCities(CEBU_PROVINCE_CODE); // Use Cebu code
            await waitForSelectPopulated('city');
            
            // ✅ STEP 4: Set city value
            const citySelect = document. getElementById('city');
            if (citySelect) {
                citySelect.value = addressData.city.code;
                console.log(`📍 Set city: ${addressData.city.text}`);
                
                // ✅ STEP 5: Load barangays
                if (addressData.barangay && addressData.barangay.code) {
                    await fetchBarangays(addressData.city.code);
                    await waitForSelectPopulated('barangay');
                    
                    // ✅ STEP 6: Set barangay value
                    const barangaySelect = document.getElementById('barangay');
                    if (barangaySelect) {
                        barangaySelect.value = addressData.barangay. code;
                        console.log(`📍 Set barangay: ${addressData.barangay.text}`);
                    }
                }
            }
        } else {
            // ✅ If no saved city, just load cities for Cebu
            await fetchCities(CEBU_PROVINCE_CODE);
        }
        
        console.log('✅ Location cascade completed (Region: Central Visayas, Province: Cebu)');
    } catch (error) {
        console.error('❌ Error in location cascade:', error);
        // showToast('Some address fields failed to load', 'warning');
    }
}

const CENTRAL_VISAYAS_CODE = '070000000';
const CEBU_PROVINCE_CODE = '072200000';

function fetchRegions() {
    return new Promise((resolve, reject) => {
        fetch("https://psgc.gitlab.io/api/regions/")
            .then(response => response.json())
            .then(data => {
                // Filter to only show Central Visayas
                const centralVisayas = data.filter(region => region.code === CENTRAL_VISAYAS_CODE);
                
                const regionSelect = document.getElementById('region');
                if (regionSelect) {
                    populateSelect(regionSelect, centralVisayas, 'Central Visayas (Region VII)');
                    
                    // Auto-select Central Visayas and load its provinces
                    if (centralVisayas.length > 0) {
                        regionSelect.value = CENTRAL_VISAYAS_CODE;
                        fetchProvinces(CENTRAL_VISAYAS_CODE);
                    }
                }
                resolve(centralVisayas);
            })
            .catch(reject);
    });
}

function fetchProvinces(regionCode) {
    return new Promise((resolve, reject) => {
        fetch(`https://psgc.gitlab.io/api/regions/${regionCode}/provinces/`)
            .then(response => response.json())
            .then(data => {
                // ✅ Filter to only show Cebu province
                const cebuProvince = data.filter(province => province.code === CEBU_PROVINCE_CODE);
                
                if (cebuProvince.length === 0) {
                    console.warn('⚠️ Cebu province not found in API response');
                    reject(new Error('Cebu province not found'));
                    return;
                }
                
                const provinceSelect = document.getElementById('province');
                if (provinceSelect) {
                    // ✅ Populate with only Cebu and auto-select it
                    populateSelect(provinceSelect, cebuProvince, 'Cebu');
                    
                    // ✅ Auto-select Cebu
                    provinceSelect.value = CEBU_PROVINCE_CODE;
                    
                    // ✅ Disable province selection (locked to Cebu)
                    provinceSelect.disabled = true;
                    provinceSelect.style.backgroundColor = '#f5f5f5';
                    provinceSelect.style.cursor = 'not-allowed';
                    
                    // ✅ FIX: Auto-load cities for Cebu after province is set
                    console.log('🔄 Auto-loading cities for Cebu.. .');
                    fetchCities(CEBU_PROVINCE_CODE). then(() => {
                        console.log('✅ Cities loaded for Cebu');
                    }). catch(err => {
                        console.error('❌ Failed to load cities:', err);
                    });
                }
                
                console.log('✅ Province locked to Cebu');
                resolve(cebuProvince);
            })
            .catch(error => {
                console.error('❌ Error fetching provinces:', error);
                
                const provinceSelect = document.getElementById('province');
                if (provinceSelect) {
                    provinceSelect.innerHTML = '<option value="">Unable to load province</option>';
                }
                
                reject(error);
            });
    });
}

function fetchCities(provinceCode) {
    return new Promise((resolve, reject) => {
        fetch(`https://psgc.gitlab.io/api/provinces/${provinceCode}/cities-municipalities/`)
            .then(response => response.json())
            .then(data => {
                populateSelect(document.getElementById('city'), data, 'Select City');
                populateSelect(document.getElementById('barangay'), null, 'Select Barangay');
                resolve(data);
            })
            .catch(reject);
    });
}

function fetchBarangays(cityCode) {
    return new Promise((resolve, reject) => {
        fetch(`https://psgc.gitlab.io/api/cities-municipalities/${cityCode}/barangays/`)
            .then(response => response.json())
            .then(data => {
                populateSelect(document.getElementById('barangay'), data, 'Select Barangay');
                resolve(data);
            })
            .catch(reject);
    });
}

function populateSelect(selectElement, data, placeholder) {
    if (!selectElement) return;
    
    // ✅ Special handling for Central Visayas (Region)
    if (placeholder === 'Central Visayas (Region VII)' && data && data.length === 1) {
        selectElement.innerHTML = '';
        const option = document.createElement('option');
        option.value = data[0].code;
        option.textContent = 'Central Visayas (Region VII)';
        option.selected = true;
        selectElement. appendChild(option);
        
        // Disable region selection
        selectElement.disabled = true;
        selectElement.style.backgroundColor = '#f5f5f5';
        selectElement. style.cursor = 'not-allowed';
        return;
    }
    
    // ✅ NEW: Special handling for Cebu Province
    if (placeholder === 'Cebu' && data && data.length === 1) {
        selectElement. innerHTML = '';
        const option = document.createElement('option');
        option.value = data[0]. code;
        option.textContent = 'Cebu';
        option.selected = true;
        selectElement.appendChild(option);
        
        // Disable province selection
        selectElement.disabled = true;
        selectElement.style.backgroundColor = '#f5f5f5';
        selectElement. style.cursor = 'not-allowed';
        return;
    }
    
    // Normal handling for other dropdowns (City, Barangay)
    selectElement.innerHTML = `<option value="">${placeholder}</option>`;
    if (data) {
        data.forEach(item => {
            const option = document.createElement('option');
            option.value = item.code;
            option.textContent = item. name;
            selectElement.appendChild(option);
        });
    }
}

function setupAddressForm() {
    const addressForm = document.getElementById('addressForm');
    const phoneInput = document.getElementById('phoneNumber');
    
    if (phoneInput) {
        phoneInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 11) value = value.slice(0, 11);
            e.target.value = value;
            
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
        
        phoneInput.setAttribute('maxlength', '11');
        phoneInput.setAttribute('pattern', '[0-9]{11}');
        phoneInput.setAttribute('placeholder', '09XXXXXXXXX');
    }
    
    if (addressForm) {
        addressForm.onsubmit = function(e) {
            e.preventDefault();
            
            const fullName = document.getElementById('fullName')?.value?.trim();
            const phoneNumber = document.getElementById('phoneNumber')?.value?.trim();

            if (!fullName || !phoneNumber) {
                showToast('Please fill in all fields', 'warning');
                return false;
            }
            
            if (phoneNumber.length !== 11 || !isValidPhilippineNumber(phoneNumber)) {
                showToast('Invalid phone number', 'error');
                if (phoneInput) {
                    phoneInput.focus();
                    phoneInput.style.borderColor = '#dc3545';
                }
                return false;
            }

            saveAddress();
            showToast('Address saved successfully!', 'success');
            return false;
        };
    }
}

function isValidPhilippineNumber(phoneNumber) {
    const cleaned = phoneNumber.replace(/\D/g, '');
    if (cleaned.length !== 11 || !cleaned.startsWith('09')) return false;
    
    const validPrefixes = [
        '0813', '0817', '0905', '0906', '0915', '0916', '0917', '0926', '0927', '0935', '0936', 
        '0945', '0953', '0954', '0955', '0956', '0965', '0966', '0967', '0975', '0976', '0977', 
        '0978', '0979', '0995', '0996', '0997', '0908', '0909', '0910', '0912', '0918', '0919', 
        '0920', '0921', '0928', '0929', '0930', '0938', '0939', '0946', '0947', '0948', '0949', 
        '0950', '0951', '0961', '0962', '0963', '0964', '0968', '0969', '0970', '0971', '0980', 
        '0981', '0989', '0992', '0993', '0994', '0998', '0999', '0922', '0923', '0924', '0925', 
        '0931', '0932', '0933', '0934', '0940', '0941', '0942', '0943', '0895', '0896', '0897', 
        '0898', '0991'
    ];
    
    const prefix = cleaned.substring(0, 4);
    return validPrefixes.includes(prefix);
}

function setupCheckoutSystem() {
    setTimeout(async () => {
        const savedAddress = await window.persistentAddressStorage.load();
        if (savedAddress) {
            console.log('Found saved address');
        }
    }, 100);
    
    setupAddressForm();
    setupLocationEventListeners();
    
    const closeBtn = document.querySelector('.checkout-modal-close');
    if (closeBtn) closeBtn.onclick = closeCheckoutModal;
    
    const overlay = document.getElementById('checkoutModal');
    if (overlay) {
        overlay.addEventListener('click', function(e) {
            if (e.target === overlay) closeCheckoutModal();
        });
    }
}

function setupLocationEventListeners() {
    // Region is fixed to Central Visayas - no listener needed
    // Province is fixed to Cebu - no listener needed

    // ONLY listen for City changes
    const citySelect = document.getElementById('city');
    if (citySelect) {
        citySelect.addEventListener('change', (e) => {
            const code = e.target.value;
            if (code) {
                fetchBarangays(code);
            } else {
                populateSelect(document.getElementById('barangay'), null, 'Select Barangay');
            }
        });
    }
}
// =====================================================
// SELLER INFORMATION SYSTEM
// =====================================================

function updateSellerInfoInModal() {
    if (!window.currentProduct) {
        setDefaultSellerInfo();
        return;
    }
    
    updateCompleteSellerInfo();
}

function updateCompleteSellerInfo() {
    if (!window.currentProduct) {
        setDefaultSellerInfo();
        return;
    }
    
    const displayName = getSellerDisplayName();
    updateSellerNameElements(displayName);
    updateSellerContactInfo();
    updateSellerProfileImage(displayName);
    setupSellerActionButtons();
}

function getSellerDisplayName() {
    if (!window.currentProduct) return 'Unknown Seller';
    
    const product = window.currentProduct;
    
    if (product.sellerName && product.sellerName.trim() !== '' && 
        product.sellerName !== 'Unknown Seller') {
        return product.sellerName.trim();
    }
    
    const firstName = (product.sellerFirstname || '').trim();
    const lastName = (product.sellerLastname || '').trim();
    const fullName = `${firstName} ${lastName}`.trim();
    
    return fullName && fullName !== '' ? fullName : 'Unknown Seller';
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

function updateSellerNameElements(displayName) {
    const sellerNameSelectors = [
        '.seller-name', '#modalSellerName', 
        '.seller-info .seller-name', '.seller-details .seller-name'
    ];
    
    const shopDisplayName = displayName + "'s Shop";
    
    sellerNameSelectors.forEach(selector => {
        const elements = document.querySelectorAll(selector);
        elements.forEach(element => {
            if (!element) return;
            
            element.textContent = shopDisplayName;
            const newElement = element.cloneNode(true);
            element.parentNode.replaceChild(newElement, element);
            
            newElement.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                openSellerShop(window.currentProduct.sellerId, displayName);
            });
            
            newElement.style.cursor = 'pointer';
            newElement.style.color = '#8B4513';
            newElement.style.textDecoration = 'underline';
            newElement.title = `Click to view ${shopDisplayName}`;
            
            newElement.addEventListener('mouseenter', function() {
                this.style.color = '#A0522D';
            });
            
            newElement.addEventListener('mouseleave', function() {
                this.style.color = '#8B4513';
            });
        });
    });
}

function updateSellerContactInfo() {
    const contactElements = ['#modalSellerContact', '.seller-contact', '.seller-contact-info'];
    contactElements.forEach(selector => {
        const element = document.querySelector(selector);
        if (element) element.style.display = 'none';
    });
}

function updateSellerProfileImage(displayName) {
    const sellerImg = document.getElementById('modalSellerImage');
    const sellerInitials = document.getElementById('modalSellerInitials');
    
    if (!sellerImg && !sellerInitials) return;
    
    const product = window.currentProduct;
    
    if (product && product.sellerImage && product.sellerImage.trim() !== '') {
        let imagePath = product.sellerImage;
        
        if (imagePath.startsWith('uploads/')) {
            imagePath = '../../' + imagePath;
        } else if (!imagePath.startsWith('../../') && !imagePath.startsWith('../') && 
                   !imagePath.startsWith('./') && !imagePath.startsWith('/')) {
            imagePath = '../../uploads/' + imagePath;
        }
        
        if (sellerImg) {
            sellerImg.src = imagePath;
            sellerImg.style.display = 'block';
            sellerImg.alt = `${displayName}'s profile picture`;
            
            sellerImg.onload = function() {
                if (sellerInitials) sellerInitials.style.display = 'none';
            };
            
            sellerImg.onerror = function() {
                this.style.display = 'none';
                if (sellerInitials) {
                    sellerInitials.style.display = 'flex';
                    sellerInitials.textContent = getSellerInitials(displayName);
                }
            };
        }
        
        if (sellerInitials) sellerInitials.style.display = 'none';
    } else {
        if (sellerImg) sellerImg.style.display = 'none';
        if (sellerInitials) {
            sellerInitials.style.display = 'flex';
            sellerInitials.textContent = getSellerInitials(displayName);
        }
    }
}

function setupSellerActionButtons() {
    if (!window.currentProduct || !window.currentProduct.sellerId) {
        disableSellerActionButtons();
        return;
    }
    
    const sellerId = window.currentProduct.sellerId;
    
    const messageButtons = document.querySelectorAll('.btn-message, .seller-message-btn');
    messageButtons.forEach(button => {
        button.onclick = function(e) {
            e.preventDefault();
            e.stopPropagation();
            messageSeller(sellerId);
        };
        button.disabled = false;
        button.style.cursor = 'pointer';
        button.style.opacity = '1';
    });
}

function disableSellerActionButtons() {
    const actionButtons = document.querySelectorAll('.btn-message, .btn-view-shop, .seller-message-btn');
    actionButtons.forEach(button => {
        button.disabled = true;
        button.style.cursor = 'not-allowed';
        button.style.opacity = '0.5';
    });
}

function setDefaultSellerInfo() {
    const sellerNameElements = document.querySelectorAll('.seller-name, #modalSellerName');
    sellerNameElements.forEach(element => {
        if (element) {
            element.textContent = 'Loading seller...';
            element.style.cursor = 'default';
            element.style.textDecoration = 'none';
            element.style.color = '#666';
        }
    });
    
    const sellerImg = document.getElementById('modalSellerImage');
    const sellerInitials = document.getElementById('modalSellerInitials');
    
    if (sellerImg) sellerImg.style.display = 'none';
    if (sellerInitials) {
        sellerInitials.style.display = 'flex';
        sellerInitials.textContent = 'S';
    }
    
    disableSellerActionButtons();
}

function openSellerShop(sellerId, sellerName) {
    if (!currentProduct) {
        console.error('No current product data');
        return;
    }
    
    // Check if seller is inactive
    const isInactive = currentProduct.sellerStatus === 'Inactive';
    
    if (isInactive) {
        showToast('This seller is currently unavailable', 'warning');
        return;
    }
    
    // Navigate to seller shop for active sellers
    if (!sellerId) {
        showToast('Unable to open seller shop', 'error');
        return;
    }
    
    window.location.href = `/LOGIN/BUYER/src/seller-shop.php?seller_id=${sellerId}`;
}

function messageSeller(sellerId) {
    if (!currentProduct) {
        console.error('No current product data');
        return;
    }
    
    // Check if seller is inactive
    const isInactive = currentProduct.sellerStatus === 'Inactive';
    
    if (isInactive) {
        showToast('Cannot message inactive seller', 'warning');
        return;
    }
    
    // Proceed with messaging for active sellers
    window.location.href = `/LOGIN/BUYER/src/buyer_start_chat.php?seller_id=${sellerId}`;
}

// =====================================================
// UI MESSAGE & TOAST SYSTEM
// =====================================================

function showModalMessage(type, message, messageType = 'info') {
    clearModalMessage(type);
    
    let targetElement, insertPosition = 'after';
    
    switch (type) {
        case 'color':
            targetElement = document.getElementById('colorOptions');
            break;
        case 'size':
            targetElement = document.getElementById('sizeOptions');
            break;
        case 'stock':
            targetElement = document.getElementById('modalStockQuantity');
            if (targetElement) {
                targetElement = targetElement.closest('.stock-info') || targetElement.parentElement;
            }
            break;
        case 'quantity':
            targetElement = document.querySelector('.quantity-controls');
            break;
        default:
            return;
    }
    
    if (!targetElement) {
        showModalToast(message, messageType);
        return;
    }
    
    const messageDiv = document.createElement('div');
    messageDiv.className = `modal-message modal-message-${type} message-${messageType}`;
    
    const messageStyles = {
        success: { bg: '#d4edda', border: '#c3e6cb', borderLeft: '#28a745', color: '#155724' },
        error: { bg: '#f8d7da', border: '#f5c6cb', borderLeft: '#dc3545', color: '#721c24' },
        warning: { bg: '#fff3cd', border: '#ffeaa7', borderLeft: '#ffc107', color: '#856404' },
        info: { bg: '#d1ecf1', border: '#bee5eb', borderLeft: '#17a2b8', color: '#0c5460' }
    };
    
    const style = messageStyles[messageType] || messageStyles.info;
    
    messageDiv.style.cssText = `
        margin: 8px 0 0 0; padding: 8px 12px; background: ${style.bg};
        border: 1px solid ${style.border}; border-left: 3px solid ${style.borderLeft};
        color: ${style.color}; border-radius: 4px; font-size: 12px;
        font-weight: 500; animation: fadeIn 0.3s ease-out;
    `;
    
    messageDiv.innerHTML = message;
    targetElement.parentElement.insertBefore(messageDiv, targetElement.nextSibling);
    
    if (messageType === 'info' || messageType === 'warning') {
        setTimeout(() => {
            if (messageDiv.parentElement) {
                messageDiv.style.animation = 'fadeOut 0.3s ease-in forwards';
                setTimeout(() => messageDiv.remove(), 300);
            }
        }, 5000);
    }
}

function clearModalMessage(type) {
    const messages = document.querySelectorAll(`.modal-message-${type}`);
    messages.forEach(msg => {
        msg.style.animation = 'fadeOut 0.2s ease-in forwards';
        setTimeout(() => msg.remove(), 200);
    });
}

function clearAllModalMessages() {
    const messages = document.querySelectorAll('.modal-message, .custom-color-message');
    messages.forEach(msg => msg.remove());
}

function showModalToast(message, type = 'info') {
    clearModalToasts();
    
    const toast = document.createElement('div');
    toast.className = `modal-toast modal-toast-${type}`;
    toast.textContent = message;
    
    const colors = {
        success: '#28a745',
        error: '#dc3545',
        info: '#007bff',
        warning: '#ffc107'
    };
    
    toast.style.cssText = `
        position: absolute; top: 20px; right: 20px; 
        background: ${colors[type] || colors.info}; color: white; 
        padding: 12px 16px; border-radius: 6px; z-index: 100000;
        font-size: 13px; font-weight: 500; 
        box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        animation: modalSlideIn 0.3s ease-out; 
        max-width: 280px; word-wrap: break-word;
    `;
    
    const modal = document.getElementById('productModal');
    if (modal) {
        modal.appendChild(toast);
    } else {
        document.body.appendChild(toast);
    }
    
    setTimeout(() => {
        if (toast.parentElement) {
            toast.style.animation = 'modalSlideOut 0.3s ease-in forwards';
            setTimeout(() => toast.remove(), 300);
        }
    }, 4000);
}

function clearModalToasts() {
    const toasts = document.querySelectorAll('.modal-toast');
    toasts.forEach(toast => {
        toast.style.animation = 'modalSlideOut 0.2s ease-in forwards';
        setTimeout(() => toast.remove(), 200);
    });
}

function showToast(message, type = 'info') {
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
        position: fixed; top: 20px; right: 20px; 
        background: ${colors[type] || colors.info}; color: white; 
        padding: 12px 20px; border-radius: 6px; z-index: 99999;
        font-size: 14px; font-weight: 500; 
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        animation: slideInRight 0.3s ease-out; max-width: 300px;
    `;
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.animation = 'slideOutRight 0.3s ease-in forwards';
        setTimeout(() => toast.remove(), 300);
    }, 4000);
}

// =====================================================
// EVENT LISTENERS & MODAL HANDLING
// =====================================================

function setupEventListeners() {
    const closeBtns = document.querySelectorAll('.close-btn');
    closeBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            closeProductModal();
        });
    });
    
    const productModal = document.getElementById('productModal');
    if (productModal) {
        productModal.addEventListener('click', function(event) {
            if (event.target === productModal) closeProductModal();
        });
    }
    
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            const productModal = document.getElementById('productModal');
            const cartModal = document.getElementById('cartViewModal');
            const checkoutModal = document.getElementById('checkoutModal');
            const removeModal = document.getElementById('removeItemModal');
            
            if (checkoutModal && checkoutModal.style.display === 'flex') {
                closeCheckoutModal();
            } else if (removeModal && removeModal.style.display === 'flex') {
                closeRemoveModal();
            } else if (productModal && productModal.classList.contains('show')) {
                closeProductModal();
            } else if (cartModal && cartModal.classList.contains('show')) {
                closeCartViewModal();
            }
        }
    });
}

function overrideBrowserAlerts() {
    if (typeof window !== 'undefined') {
        window.alert = function(message) {
            showModalToast(message, 'warning');
            return true;
        };
    }
}

function addAnimationStyles() {
    if (document.querySelector('#modal-animation-styles')) return;
    
    const style = document.createElement('style');
    style.id = 'modal-animation-styles';
    style.textContent = `
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes fadeOut {
            from { opacity: 1; }
            to { opacity: 0; }
        }
        
        @keyframes zoomIn {
            from { 
                transform: scale(0.8);
                opacity: 0;
            }
            to { 
                transform: scale(1);
                opacity: 1;
            }
        }
        
        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        @keyframes slideOutRight {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
        
        @keyframes modalSlideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        @keyframes modalSlideOut {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
        
        /* Product image hover effect */
        #mainProductImage:hover {
            transform: scale(1.02);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
    `;
    document.head.appendChild(style);
}


// =====================================================
// UTILITY FUNCTIONS
// =====================================================

function parseJSON(jsonString, fallback = []) {
    try {
        if (!jsonString || jsonString === 'null' || jsonString === 'undefined' || jsonString.trim() === '') {
            return fallback;
        }
        
        const parsed = JSON.parse(jsonString);
        return parsed !== null && parsed !== undefined ? parsed : fallback;
    } catch (error) {
        console.warn('JSON parse error:', error.message);
        return fallback;
    }
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text
.toString();
    return div.innerHTML;
}

// =====================================================
// BUYER PRODUCTS SYSTEM WITH PAGINATION
// =====================================================

const ITEMS_PER_PAGE = 8;
let currentPage = 1;
let allProducts = [];
let filteredProducts = [];

function initializePagination() {
    const productList = document.querySelector('.product-list');
    if (!productList) {
        console.log('No product list found');
        return;
    }
    
    allProducts = Array.from(productList.querySelectorAll('.product-item'));
    filteredProducts = [...allProducts];
    
    if (allProducts.length === 0) {
        console.log('No products found');
        return;
    }
    
    console.log(`✅ Pagination initialized with ${allProducts.length} products`);
    
    createPaginationControls();
    showPage(1);
}

function createPaginationControls() {
    const mainContent = document.querySelector('.main-content');
    if (!mainContent) return;
    
    const existingPagination = document.querySelector('.pagination-container');
    if (existingPagination) {
        existingPagination.remove();
    }
    
    const totalPages = Math.ceil(filteredProducts.length / ITEMS_PER_PAGE);
    
    if (totalPages <= 1) {
        return;
    }
    
    const paginationHTML = `
        <div class="pagination-container">
            <button class="pagination-btn prev-btn" onclick="window.changePage(-1)">
                ←
            </button>
            <div id="pageNumbers" class="page-numbers"></div>
            <button class="pagination-btn next-btn" onclick="window.changePage(1)">
                →
            </button>
        </div>
    `;
    
    mainContent.insertAdjacentHTML('beforeend', paginationHTML);
    updatePageNumbers();
}

function showPage(page) {
    const totalPages = Math.ceil(filteredProducts.length / ITEMS_PER_PAGE);
    
    if (page < 1) page = 1;
    if (page > totalPages) page = totalPages;
    
    currentPage = page;
    
    allProducts.forEach(product => {
        product.style.display = 'none';
    });
    
    const startIndex = (page - 1) * ITEMS_PER_PAGE;
    const endIndex = startIndex + ITEMS_PER_PAGE;
    
    const productsToShow = filteredProducts.slice(startIndex, endIndex);
    productsToShow.forEach(product => {
        product.style.display = 'block';
    });
    
    updatePaginationControls();
    
    const categoryNav = document.querySelector('.category-navbar');
    if (categoryNav) {
        categoryNav.scrollIntoView({ behavior: 'smooth', block: 'start' });
    } else {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
}

function changePage(direction) {
    const newPage = currentPage + direction;
    showPage(newPage);
}

function goToPage(page) {
    showPage(page);
}

function updatePaginationControls() {
    const totalPages = Math.ceil(filteredProducts.length / ITEMS_PER_PAGE);
    
    const currentPageNum = document.getElementById('currentPageNum');
    const totalPagesEl = document.getElementById('totalPages');
    
    if (currentPageNum) currentPageNum.textContent = currentPage;
    if (totalPagesEl) totalPagesEl.textContent = totalPages;
    
    const prevBtn = document.querySelector('.prev-btn');
    const nextBtn = document.querySelector('.next-btn');
    
    if (prevBtn) {
        prevBtn.disabled = currentPage === 1;
    }
    
    if (nextBtn) {
        nextBtn.disabled = currentPage === totalPages;
    }
    
    updatePageNumbers();
}

function updatePageNumbers() {
    const totalPages = Math.ceil(filteredProducts.length / ITEMS_PER_PAGE);
    const pageNumbersContainer = document.getElementById('pageNumbers');
    
    if (!pageNumbersContainer) return;
    
    let pagesHTML = '';
    
    let startPage = Math.max(1, currentPage - 2);
    let endPage = Math.min(totalPages, currentPage + 2);
    
    if (currentPage <= 3) {
        endPage = Math.min(5, totalPages);
    }
    
    if (currentPage >= totalPages - 2) {
        startPage = Math.max(1, totalPages - 4);
    }
    
    if (startPage > 1) {
        pagesHTML += `<button class="pagination-btn" onclick="window.goToPage(1)">1</button>`;
        if (startPage > 2) {
            pagesHTML += `<span style="padding: 0 8px; color: #5a3d2b; user-select: none;">...</span>`;
        }
    }
    
    for (let i = startPage; i <= endPage; i++) {
        const activeClass = i === currentPage ? 'active' : '';
        pagesHTML += `<button class="pagination-btn ${activeClass}" onclick="window.goToPage(${i})">${i}</button>`;
    }
    
    if (endPage < totalPages) {
        if (endPage < totalPages - 1) {
            pagesHTML += `<span style="padding: 0 8px; color: #5a3d2b; user-select: none;">...</span>`;
        }
        pagesHTML += `<button class="pagination-btn" onclick="window.goToPage(${totalPages})">${totalPages}</button>`;
    }
    
    pageNumbersContainer.innerHTML = pagesHTML;
}

function filterProducts(category) {
    if (category === 'All' || !category) {
        filteredProducts = [...allProducts];
    } else {
        filteredProducts = allProducts.filter(product => {
            const productCategory = product.dataset.category || '';
            return productCategory.toLowerCase() === category.toLowerCase();
        });
    }
    
    currentPage = 1;
    createPaginationControls();
    showPage(1);
}

// ----------------------------------------------------
// sa sold out paras seller shop
// ----------------------------------------------------

// Store the original functions
const originalFillModalData = fillModalData;
const originalAddToCart = addToCart;
const originalBuyNow = buyNow;

// ===================================================
// MAIN: Update modal data and check if sold out
// ===================================================
window.fillModalData = function() {
    // Call the original function first
    originalFillModalData();
    
    // Check if product has no stock
    if (currentProduct && currentProduct.stock <= 0) {
        setTimeout(() => {
            disableSoldOutButtons();
            showSoldOutBanner();
        }, 150);
    }
};

// ===================================================
// DISABLE: Gray out and disable buttons
// ===================================================
function disableSoldOutButtons() {
    const cartBtn = document.querySelector('.btn-cart');
    const buyBtn = document.querySelector('.btn-buy');
    
    // Disable cart button
    if (cartBtn) {
        cartBtn.disabled = true;
        cartBtn.style.backgroundColor = '#cccccc';
        cartBtn.style.cursor = 'not-allowed';
        cartBtn.style.opacity = '0.6';
        cartBtn.style.pointerEvents = 'none';
    }
    
    // Disable buy button
    if (buyBtn) {
        buyBtn.disabled = true;
        buyBtn.style.backgroundColor = '#cccccc';
        buyBtn.style.cursor = 'not-allowed';
        buyBtn.style.opacity = '0.6';
        buyBtn.style.pointerEvents = 'none';
    }
}

// ===================================================
// DISPLAY: Show red banner in modal
// ===================================================
function showSoldOutBanner() {
    const productDetails = document.querySelector('.product-details');
    
    // Stop if no product details found
    if (!productDetails) return;
    
    // Stop if banner already exists
    if (document.querySelector('.sold-out-banner')) return;
    
    // Create banner element
    const banner = document.createElement('div');
    banner.className = 'sold-out-banner';
    banner.innerHTML = `
        <i class="fas fa-ban"></i>
        <span>This Product is Currently Sold Out</span>
    `;
    
    // Style the banner
    banner.style.cssText = `
        background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
        color: white;
        padding: 12px 16px;
        border-radius: 8px;
        margin-bottom: 16px;
        text-align: center;
        font-weight: bold;
        font-size: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        box-shadow: 0 4px 12px rgba(231, 76, 60, 0.3);
    `;
    
    // Add banner to the top of product details
    productDetails.insertBefore(banner, productDetails.firstChild);
}

// ===================================================
// PROTECT: Prevent adding sold out to cart
// ===================================================
window.addToCart = function() {
    // Check if product is sold out
    if (currentProduct && currentProduct.stock <= 0) {
        showModalToast('This product is sold out', 'error');
        return;
    }
    
    // Call original add to cart function
    originalAddToCart();
};

// ===================================================
// PROTECT: Prevent buying sold out product
// ===================================================
window.buyNow = function() {
    // Check if product is sold out
    if (currentProduct && currentProduct.stock <= 0) {
        showModalToast('This product is sold out', 'error');
        return;
    }
    
    // Call original buy now function
    originalBuyNow();
};



// =====================================================
// GLOBAL EXPORTS - MAKE FUNCTIONS AVAILABLE
// =====================================================

// Product Modal Functions
window.openProductModal = openProductModal;
window.closeProductModal = closeProductModal;
window.previousImage = previousImage;
window.nextImage = nextImage;
window.setActiveImage = setActiveImage;
window.increaseQuantity = increaseQuantity;
window.decreaseQuantity = decreaseQuantity;
window.validateQuantity = validateQuantity;
window.addToCart = addToCart;
window.buyNow = buyNow;
window.calculateWholesaleDiscount = calculateWholesaleDiscount;
window.loadColorSpecificImages = loadColorSpecificImages;

// Cart Modal Functions
window.openCartModal = openCartModal;
window.closeCartViewModal = closeCartViewModal;
window.loadCartItems = loadCartItems;
window.displayCartItems = displayCartItems;
window.updateItemQuantity = updateItemQuantity;
window.toggleSelectAll = toggleSelectAll;
window.toggleItemSelection = toggleItemSelection;
window.renderCartSummary = renderCartSummary;

// Remove Item Modal
window.removeCartItem = removeCartItem;
window.openRemoveModal = openRemoveModal;
window.closeRemoveModal = closeRemoveModal;
window.confirmRemoveItem = confirmRemoveItem;

// Remove Item Functions
window.removeCartItem = removeCartItem;
window.removeSelectedItems = removeSelectedItems; 
window.updateRemoveSelectedButton = updateRemoveSelectedButton; 


// Checkout Functions

window.openPaymentModal = openPaymentModal;
window.validateDeliveryInfo = validateDeliveryInfo;
window.calculateOrderTotal = calculateOrderTotal;
window.setupCheckoutButton = setupCheckoutButton;
window.fetchProductDataForCheckout = fetchProductDataForCheckout;
window.calculateWholesaleDiscountForCart = calculateWholesaleDiscountForCart;
window.getSelectedCartItems = getSelectedCartItems;
window.openCheckoutModal = openCheckoutModal;
window.closeCheckoutModal = closeCheckoutModal;
window.renderOrderedItems = renderOrderedItems;
window.updateCheckoutTotals = updateCheckoutTotals;
window.toggleAddressSection = toggleAddressSection;
window.displayPickupAddress = displayPickupAddress;
window.showPickupAddress = showPickupAddress;
window.hidePickupAddress = hidePickupAddress;
window.placeOrder = placeOrder;

// Address Management
window.saveAddress = saveAddress;
window.loadSavedAddress = loadSavedAddress;
window.loadLocationCascade = loadLocationCascade;
window.fetchRegions = fetchRegions;
window.fetchProvinces = fetchProvinces;
window.fetchCities = fetchCities;
window.fetchBarangays = fetchBarangays;
window.populateSelect = populateSelect;
window.isValidPhilippineNumber = isValidPhilippineNumber;

// Seller Information
window.updateSellerInfoInModal = updateSellerInfoInModal;
window.updateCompleteSellerInfo = updateCompleteSellerInfo;
window.getSellerDisplayName = getSellerDisplayName;
window.getSellerInitials = getSellerInitials;
window.updateSellerNameElements = updateSellerNameElements;
window.updateSellerContactInfo = updateSellerContactInfo;
window.updateSellerProfileImage = updateSellerProfileImage;
window.setupSellerActionButtons = setupSellerActionButtons;
window.setDefaultSellerInfo = setDefaultSellerInfo;
window.openSellerShop = openSellerShop;
window.messageSeller = messageSeller;

// Reviews System
window.loadProductReviews = loadProductReviews;
window.showReviews = showReviews;
window.createStars = createStars;
window.formatDate = formatDate;
window.getInitials = getInitials;

// Utility Functions
window.escapeHtml = escapeHtml;
window.showToast = showToast;
window.showModalToast = showModalToast;
window.showModalMessage = showModalMessage;
window.clearModalMessage = clearModalMessage;
window.clearAllModalMessages = clearAllModalMessages;

// Pagination Functions
window.showPage = showPage;
window.changePage = changePage;
window.goToPage = goToPage;
window.filterProducts = filterProducts;
window.initializePagination = initializePagination;

// Make buyer ID available globally
if (typeof currentBuyerId !== 'undefined') {
    window.currentUserId = currentBuyerId;
    window.currentBuyerId = currentBuyerId;
}

console.log('✅ Buyer Products System - FULLY LOADED & READY');

})();

