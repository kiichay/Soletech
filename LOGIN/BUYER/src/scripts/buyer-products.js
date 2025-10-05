(function() {
    'use strict';
    
    console.log('🚀 BUYER PRODUCTS SYSTEM - Starting...');
    
    // =====================================================
    // SECTION 1: INITIALIZATION & GLOBAL VARIABLES
    // =====================================================
    
    // Prevent multiple loads
    if (window.buyerProductsLoaded) {
        console.log('⚠️ Already loaded, skipping...');
        return;
    }
    window.buyerProductsLoaded = true;

    // Global state variables
    let currentProduct = null;
    let currentImageIndex = 0;
    let currentImageArray = [];
    let selectedSize = null;
    let selectedColor = null;
    let isCustomColor = false;
    let allProducts = [];

    // Cart system variables
    window.cartData = window.cartData || {
        items: [],
        totals: { subtotal: 0, total: 0 },
        selectedItems: new Set()
    };
    const cartData = window.cartData;

    // Debug logging utility
    const log = (message, data = '') => {
        const timestamp = new Date().toISOString().substr(11, 8);
        console.log(`[${timestamp}] ${message}`, data);
    };

    // =====================================================
    // SECTION 2: SYSTEM INITIALIZATION
    // =====================================================
    
    document.addEventListener('DOMContentLoaded', function() {
        log('=== INITIALIZING COMPLETE SYSTEM ===');
        
        try {
            addAnimationStyles();
            setupEventListeners();
            setupCartSystem();
            
            // Load cart count on page load
            setTimeout(loadCartCount, 500);
            
            log('✅ COMPLETE SYSTEM READY');
            
        } catch (error) {
            console.error('❌ Initialization error:', error);
        }
    });

    // =====================================================
    // SECTION 3: PRODUCT MODAL SYSTEM
    // =====================================================
    
    // Product Modal Opening & Display
    function openProductModal(element) {
    console.log('Opening product modal for element:', element);
    
    try {
        const data = element.dataset;
        
        // Create the product object
        const productData = {
            id: data.productId || '',
            name: data.productName || 'Unknown Product',
            images: parseJSON(data.productImages, []),
            price: parseFloat(data.productPrice) || 0,
            sale: parseFloat(data.productSale) || 0,
            rating: parseFloat(data.productRating) || 0,
            sales: parseInt(data.productSales) || 0,
            description: data.productDescription || 'No description available',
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
            sellerAddress: data.sellerAddress || ''
        };
        
        // FIXED: Set BOTH global variables
        window.currentProduct = productData;
        currentProduct = productData;
        
        console.log('Product data successfully set:', currentProduct);
        console.log('Images data:', currentProduct.images);
        
        processProductImages();
        fillModalData();
        showProductModal();
        
        console.log('Product modal opened successfully');
        
    } catch (error) {
        console.error('Product modal error:', error);
        showModalToast('Failed to open product details. Please try again.', 'error');
    }
}

    function showProductModal() {
        log('📱 Showing product modal...');
        
        const modal = document.getElementById('productModal');
        if (!modal) {
            console.error('❌ Product modal element not found!');
            return;
        }
        
        overrideBrowserAlerts();
        
        // Set modal styles and animation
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
        modal.style.boxSizing = 'border-box';
        
        setTimeout(() => {
            modal.style.opacity = '1';
            modal.classList.add('show');
        }, 10);
        
        document.body.style.overflow = 'hidden';
        log('✅ Product modal displayed');
    }

    function closeProductModal() {
        log('🔒 Closing product modal...');
        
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
        log('✅ Product modal closed');
    }

    function processProductImages() {
    console.log('Processing product images...');
    
    //null check
    if (!currentProduct) {
        console.error('ERROR: currentProduct is null in processProductImages');
        currentImageArray = ['./images/placeholder.jpg'];
        currentImageIndex = 0;
        return;
    }
    
    currentImageArray = [];
    
    console.log('currentProduct.images:', currentProduct.images);
    
    // for images
    if (currentProduct.images && Array.isArray(currentProduct.images) && currentProduct.images.length > 0) {
        currentImageArray = currentProduct.images.filter(img => img && typeof img === 'string' && img.trim() !== '');
        console.log('Filtered images:', currentImageArray);
    }
    
    // Fallback to placeholder if no valid images
    if (currentImageArray.length === 0) {
        console.log('No valid images found, using placeholder');
        currentImageArray = ['./images/placeholder.jpg'];
    }
    
    currentImageIndex = 0;
    console.log('Final processed images:', currentImageArray);
}


function fillModalData() {
    console.log('Filling modal with data...');
    
    // Add null check
    if (!currentProduct) {
        console.error('ERROR: currentProduct is null in fillModalData');
        return;
    }
    
    try {
        // Update product name
        const nameEl = document.getElementById('modalProductName');
        if (nameEl) {
            nameEl.textContent = currentProduct.name;
            console.log('Updated product name:', currentProduct.name);
        }
        
        // Update product description
        const descEls = document.querySelectorAll('#modalProductDescription');
        descEls.forEach(el => {
            if (el) {
                el.textContent = currentProduct.description;
            }
        });
        
        // Update material
        const materialEl = document.getElementById('modalMaterial');
        if (materialEl) {
            materialEl.textContent = currentProduct.material;
        }
        
        // Call other update functions with error handling
        try { updatePricing(); } catch(e) { console.error('updatePricing error:', e); }
        try { updateRating(); } catch(e) { console.error('updateRating error:', e); }
        try { updateImages(); } catch(e) { console.error('updateImages error:', e); }
        try { updateColorOptionsWithCustom(); } catch(e) { console.error('updateColorOptions error:', e); }
        try { updateSizeOptions(); } catch(e) { console.error('updateSizeOptions error:', e); }
        try { updateStock(); } catch(e) { console.error('updateStock error:', e); }
        try { setupCustomizationBox(); } catch(e) { console.error('setupCustomization error:', e); }
        try { setupQuantityInput(); } catch(e) { console.error('setupQuantity error:', e); }
        
        // Update seller information
        try { updateSellerInfoInModal(); } catch(e) { console.error('updateSellerInfo error:', e); }
        
        // Load product reviews - THIS IS THE NEW ADDITION
        try { 
            if (currentProduct.id) {
                console.log('Loading reviews for product ID:', currentProduct.id);
                loadProductReviews(currentProduct.id); 
            } else {
                console.warn('No product ID available for loading reviews');
            }
        } catch(e) { 
            console.error('loadProductReviews error:', e); 
        }
        
        console.log('Modal data filled successfully');
        
    } catch (error) {
        console.error('Fill modal data error:', error);
    }
}

    function resetProductModalState() {
    console.log('Resetting product modal state...');
    
    // Clear all global variables
    currentProduct = null;
    window.currentProduct = null;
    currentImageIndex = 0;
    currentImageArray = [];
    selectedSize = null;
    selectedColor = null;
    isCustomColor = false;
    
    // Reset form inputs
    const qtyInput = document.getElementById('quantity');
    if (qtyInput) qtyInput.value = 1;
    
    const customInput = document.querySelector('.customization-input');
    if (customInput) customInput.value = '';
    
    // Clear selections
    document.querySelectorAll('.color-option, .size-option').forEach(el => {
        el.classList.remove('active');
    });
    
    // Clear messages and toasts
    clearCustomColorMessage();
    clearStockMessages();
    clearModalToasts();
    clearAllModalMessages();
    
    console.log('Product modal state reset complete');
}

    // =====================================================
    // SECTION 4: PRODUCT SELECTION SYSTEM
    // =====================================================
    
    // Color Selection System
    function updateColorOptionsWithCustom() {
        const container = document.getElementById('colorOptions');
        if (!container) return;
        
        container.innerHTML = '';
        
        // Regular colors from product data
        if (currentProduct.colors && currentProduct.colors.length > 0) {
            currentProduct.colors.forEach(color => {
                const div = document.createElement('div');
                div.className = 'color-option';
                div.style.backgroundColor = color;
                div.title = `Color: ${color}`;
                div.onclick = () => selectColor(div, color, false);
                container.appendChild(div);
            });
        }
        
        // Custom color option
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
        
        selectedColor = null;
        isCustomColor = false;
    }

    function selectColor(element, color, isCustom = false) {
        log('🎨 Selecting color:', { color, isCustom });
        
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
            
            showCustomColorMessage();
            updateCustomizationBoxForCustomColor();
            startCustomColorValidation();
        } else {
            element.style.transform = 'scale(1.1)';
            element.style.border = '4px solid #654321';
            element.style.boxShadow = '0 0 0 2px rgba(101, 67, 33, 0.3)';
            
            clearCustomColorMessage();
            resetCustomizationBox();
            clearCustomColorValidation();
        }
        
        log('✅ Color selected:', { selectedColor, isCustomColor });
    }

    // Size Selection System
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
        log('📏 Size selected:', size);
    }

    // =====================================================
    // SECTION 5: QUANTITY & VALIDATION SYSTEM
    // =====================================================
    
    function setupQuantityInput() {
        const qtyInput = document.getElementById('quantity');
        if (!qtyInput) return;
        
        qtyInput.min = '1';
        qtyInput.step = '1';
        qtyInput.value = '1';
        
        qtyInput.addEventListener('input', function(e) {
            validateQuantity(this);
        });
        
        qtyInput.addEventListener('paste', function(e) {
            e.preventDefault();
            let pastedText = (e.clipboardData || window.clipboardData).getData('text');
            let numValue = parseInt(pastedText.replace(/[^\d]/g, '')) || 1;
            
            if (numValue < 1) numValue = 1;
            
            const stock = currentProduct ? currentProduct.stock : 1;
            if (numValue > stock) {
                numValue = stock;
                showModalMessage('stock', `Only ${stock} items available in stock`, 'warning');
            }
            
            this.value = numValue;
        });
        
        qtyInput.addEventListener('keydown', function(e) {
            if ([8, 9, 27, 13, 46].indexOf(e.keyCode) !== -1 ||
                (e.keyCode === 65 && e.ctrlKey === true) ||
                (e.keyCode === 67 && e.ctrlKey === true) ||
                (e.keyCode === 86 && e.ctrlKey === true) ||
                (e.keyCode === 88 && e.ctrlKey === true) ||
                (e.keyCode >= 35 && e.keyCode <= 39)) {
                return;
            }
            
            if ((e.shiftKey || (e.keyCode < 48 || e.keyCode > 57)) && (e.keyCode < 96 || e.keyCode > 105)) {
                e.preventDefault();
            }
            
            if (e.keyCode === 189 || e.keyCode === 109) {
                e.preventDefault();
            }
        });
        
        qtyInput.addEventListener('focus', function() {
            if (this.value === '0' || this.value === '') {
                this.value = '1';
            }
        });
        
        qtyInput.addEventListener('blur', function() {
            validateQuantity(this);
        });
    }

    function validateQuantity(input) {
        let value = input.value;
        value = value.replace(/[^\d]/g, '');
        let numValue = parseInt(value) || 1;
        
        if (numValue < 1) {
            numValue = 1;
        }
        
        const stock = currentProduct ? currentProduct.stock : 1;
        if (numValue > stock) {
            numValue = stock;
            showModalMessage('stock', `Only ${stock} items available in stock`, 'warning');
        } else {
            clearModalMessage('quantity');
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
            showModalMessage('stock', `Only ${stock} items available in stock`, 'warning');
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
        clearModalMessage('quantity');
        clearModalMessage('stock');
    }

    // Validation Functions
    function validateSizeSelection() {
        if (currentProduct && currentProduct.sizes && currentProduct.sizes.length > 0 && !selectedSize) {
            showModalMessage('size', 'Please select a size first', 'warning');
            return false;
        }
        clearModalMessage('size');
        return true;
    }

    function validateColorSelection() {
        if (currentProduct && currentProduct.colors && currentProduct.colors.length > 0 && !selectedColor) {
            showModalMessage('color', 'Please select a color first', 'warning');
            return false;
        }
        
        if (isCustomColor) {
            const customBox = document.querySelector('.customization-input');
            if (!customBox || !customBox.value || customBox.value.trim() === '') {
                showModalMessage('color', 'Please describe your custom color preference in the customization box', 'warning');
                if (customBox) customBox.focus();
                return false;
            }
        }
        
        clearModalMessage('color');
        return true;
    }

    // =====================================================
    // SECTION 6: PURCHASE SYSTEM (ADD TO CART & BUY NOW)
    // =====================================================
    
    // Add to Cart Function
    function addToCart() {
        log('🛒 Adding to cart...');
        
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
            showModalToast(`Only ${currentProduct.stock} items available in stock`, 'warning');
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
        
        log('🛒 Cart request data:', cartRequestData);
        
        const cartBtn = document.querySelector('.btn-cart');
        const originalText = cartBtn?.textContent;
        if (cartBtn) {
            cartBtn.disabled = true;
            cartBtn.textContent = '🔄 Adding...';
        }
        
        fetch('./Backend/add-to-cart-process.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams(cartRequestData)
        })
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            log('📥 Cart response:', data);
            
            if (data.success) {
                showModalToast('🛒 ' + data.message, 'success');
                updateCartCount(data.cart_count);
                
                setTimeout(() => {
                    closeProductModal();
                }, 1500);
            } else {
                throw new Error(data.message || 'Failed to add item to cart');
            }
        })
        .catch(error => {
            console.error('❌ Cart error:', error);
            showModalToast('❌ ' + error.message, 'error');
        })
        .finally(() => {
            if (cartBtn) {
                cartBtn.disabled = false;
                cartBtn.textContent = originalText || '🛒 ADD TO CART';
            }
        });
    }

    // Buy Now Function with Wholesale Discount
    function buyNow() {
    console.log('Buy Now clicked (Products Page) - Starting process...');
    
    if (!currentProduct) {
        console.error('currentProduct is null or undefined');
        showModalToast('Product data not available', 'error');
        return;
    }
    
    // Validate selections
    if (!validateSizeSelection()) return;
    if (!validateColorSelection()) return;
    
    const customBox = document.querySelector('.customization-input');
    const customizationText = customBox?.value.trim() || '';
    const qtyInput = document.getElementById('quantity');
    const quantity = parseInt(qtyInput?.value) || 1;
    
    if (quantity > currentProduct.stock) {
        showModalToast(`Only ${currentProduct.stock} items available in stock`, 'warning');
        return;
    }
    
    // Calculate pricing with WHOLE NUMBERS
    const originalPrice = Math.round(currentProduct.price);
    const saleDiscountPercent = Math.round(currentProduct.sale > 0 ? currentProduct.sale : 0);
    
    // Step 1: Apply sale discount
    let priceAfterSale = originalPrice;
    if (saleDiscountPercent > 0) {
        priceAfterSale = Math.round(originalPrice * (1 - saleDiscountPercent / 100));
    }
    
    // Step 2: Apply wholesale discount
    const wholesaleInfo = calculateWholesaleDiscount(quantity, priceAfterSale);
    const finalPrice = wholesaleInfo.finalPrice;
    const wholesaleDiscountPercent = Math.round(wholesaleInfo.discount);
    
    console.log('Complete pricing (WHOLE NUMBERS):', {
        originalPrice: originalPrice,
        saleDiscountPercent: saleDiscountPercent,
        priceAfterSale: priceAfterSale,
        wholesaleDiscountPercent: wholesaleDiscountPercent,
        finalPrice: finalPrice,
        totalSavings: originalPrice - finalPrice
    });
    
    // Show discount notification
    if (saleDiscountPercent > 0 || wholesaleDiscountPercent > 0) {
        let message = '';
        if (saleDiscountPercent > 0 && wholesaleDiscountPercent > 0) {
            message = `Sale ${saleDiscountPercent}% + Bulk ${wholesaleDiscountPercent}% discounts applied!`;
        } else if (saleDiscountPercent > 0) {
            message = `Sale discount ${saleDiscountPercent}% applied!`;
        } else if (wholesaleDiscountPercent > 0) {
            message = `Bulk discount ${wholesaleDiscountPercent}% applied!`;
        }
        showModalToast(message, 'success');
    }
    
    // Create buy now item with WHOLE NUMBERS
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
    
    console.log('Buy Now item with WHOLE NUMBERS:', buyNowItem);
    
    window.checkoutItems = [buyNowItem];
    if (typeof checkoutItems !== 'undefined') {
        checkoutItems = [buyNowItem];
    }
    
    showModalToast('Preparing checkout...', 'info');
    
    setTimeout(() => {
        closeProductModal();
        setTimeout(() => {
            if (typeof openCheckoutModal === 'function') {
                openCheckoutModal();
            } else {
                console.error('openCheckoutModal function not found');
                showToast('Unable to open checkout', 'error');
            }
        }, 300);
    }, 500);
}

    // Wholesale Discount Calculator
        function calculateWholesaleDiscount(quantity, basePrice) {
        console.log('Calculating wholesale discount for qty:', quantity, 'price:', basePrice);
        
        let discountPercent = 0;
        let applicableTier = null;
        
        // Get wholesale tiers from current product
        const wholesaleTiersStr = window.currentProduct?.wholesale_tiers || currentProduct?.wholesale_tiers || '';
        
        console.log('Wholesale tiers from product:', wholesaleTiersStr);
        
        if (wholesaleTiersStr && wholesaleTiersStr !== '') {
            // Parse tiers string (format: "10-35:10|36-50:15")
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
            
            console.log('Parsed wholesale tiers:', tiers);
            
            // Find applicable tier for quantity
            for (const tier of tiers) {
                if (quantity >= tier.minQty && quantity <= tier.maxQty) {
                    discountPercent = tier.discount;
                    applicableTier = tier;
                    console.log(`Found matching tier: ${tier.minQty}-${tier.maxQty} = ${tier.discount}%`);
                    break;
                }
            }
        } else {
            console.log('No wholesale tiers available for this product');
        }
        
        const finalPrice = discountPercent > 0 ? 
            Math.round(basePrice * (1 - discountPercent / 100)) : 
            Math.round(basePrice);
        
        const result = {
            discount: discountPercent,
            finalPrice: finalPrice,
            originalPrice: Math.round(basePrice),
            savings: Math.round(basePrice - finalPrice),
            tier: applicableTier
        };
        
        console.log('Discount calculation result:', result);
        
        return result;
    }

    // =====================================================
    // RIVIEWS & RATINGS SYSTEM
    // =====================================================

    // REVIEWS FUNCTIONS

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
    
    fetch('./Backend/get-product-reviews.php?product_id=' + productId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showReviews(data.reviews, data.average_rating);
            } else {
                document.getElementById('reviewsContainer').innerHTML = 
                    '<p style="text-align: center; color: #dc3545; padding: 20px;">Failed to load reviews</p>';
            }
        })
        .catch(error => {
            console.error('Error loading reviews:', error);
            document.getElementById('reviewsContainer').innerHTML = 
                '<p style="text-align: center; color: #dc3545; padding: 20px;">Error loading reviews</p>';
        });
}

// Global variable to store carousel interval
let reviewCarouselInterval = null;

// Display reviews in carousel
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
    
    let html = `
        <div style="position: relative; min-height: 200px;">
            <div id="reviewSlides" style="position: relative; overflow: hidden;">
    `;
    
    reviews.forEach((review, index) => {
        const reviewStars = createStars(review.rating);
        const date = formatDate(review.feedback_date);
        const initials = getInitials(review.buyer_name);
        
        // Build profile image HTML with fallback to initials
        let profileHTML = '';
        
        if (review.buyer_profile_image) {
            profileHTML = `
                <img src="${review.buyer_profile_image}" 
                     alt="${review.buyer_name}" 
                     style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid #8B4513; display: block;"
                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                <div style="width: 40px; height: 40px; border-radius: 50%; background: #8B4513; color: white; display: none; align-items: center; justify-content: center; font-weight: bold; flex-shrink: 0;">
                    ${initials}
                </div>
            `;
        } else {
            profileHTML = `
                <div style="width: 40px; height: 40px; border-radius: 50%; background: #8B4513; color: white; display: flex; align-items: center; justify-content: center; font-weight: bold; flex-shrink: 0;">
                    ${initials}
                </div>
            `;
        }
        
        html += `
            <div class="review-slide" data-slide="${index}" style="display: ${index === 0 ? 'block' : 'none'}; padding: 15px 0;">
                <div style="display: flex; gap: 12px;">
                    <div style="flex-shrink: 0;">
                        ${profileHTML}
                    </div>
                    
                    <div style="flex: 1;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                            <div style="font-weight: 600; color: #5d4037;">${review.buyer_name}</div>
                            <div style="font-size: 12px; color: #999;">${date}</div>
                        </div>
                        
                        <div style="color: #ffd700; font-size: 16px; margin-bottom: 8px;">${reviewStars}</div>
                        
                        ${review.review ? `
                            <p style="color: #5d4037; line-height: 1.6; margin: 0; font-size: 14px;">
                                ${review.review}
                            </p>
                        ` : ''}
                    </div>
                </div>
            </div>
        `;
    });
    
    html += `
            </div>
            
            <div style="display: flex; justify-content: center; gap: 8px; margin-top: 20px;">
    `;
    
    for (let i = 0; i < reviews.length; i++) {
        html += `
            <div class="review-dot" data-dot="${i}" 
                 style="width: 8px; height: 8px; border-radius: 50%; background: ${i === 0 ? '#8B4513' : '#e0d0b8'}; cursor: pointer; transition: background 0.3s;">
            </div>
        `;
    }
    
    html += `
            </div>
        </div>
    `;
    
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
    // SECTION 7: CART MODAL SYSTEM
    // =====================================================
    
    function setupCartSystem() {
        log('🔧 Setting up cart system...');
        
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
        
        log('✅ Cart system ready');
    }

    function openCartModal() {
        log('🛒 Opening cart modal...');
        
        const modal = document.getElementById('cartViewModal');
        if (!modal) {
            console.error('❌ Cart modal not found');
            return;
        }
        
        modal.style.display = 'flex';
        setTimeout(() => modal.classList.add('show'), 10);
        
        document.body.style.overflow = 'hidden';
        
        loadCartItems();
        
        log('✅ Cart modal opened');
    }

    function closeCartViewModal() {
        const modal = document.getElementById('cartViewModal');
        if (modal) {
            modal.classList.remove('show');
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
        cartData.selectedItems.clear();
    }

    // Cart Items Management
    function loadCartItems() {
        console.log('📦 Loading cart items...');
        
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
            console.log('📥 Cart data received:', data);
            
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
            console.error('❌ Load cart error:', error);
            showCartState('error', error.message);
        });
    }

    function displayCartItems(items) {
    const container = document.getElementById('cartItems');
    if (!container) return;

    let html = `
        <div class="select-all-section" style="padding: 12px; border-bottom: 1px solid #eee; background: #f8f9fa;">
            <label style="display: flex; align-items: center; gap: 8px; font-weight: 500; color: #333; cursor: pointer;">
                <input type="checkbox" id="selectAllCart" class="select-all-checkbox" onchange="window.toggleSelectAll()" 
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

        // ✅ FIX: Ensure whole numbers for display
        const displayPrice = Math.round(parseFloat(item.original_price || item.product_price));
        const saleDiscount = Math.round(parseFloat(item.sale_discount) || 0);
        const wholesaleDiscount = Math.round(parseFloat(item.wholesale_discount) || 0);

        // Build discount badges
        let discountBadges = '';
        if (saleDiscount > 0) {
            discountBadges += `<span style="background: #ff6b6b; color: white; padding: 2px 8px; border-radius: 12px; font-size: 11px; margin-right: 4px; font-weight: 600;">Sale -${saleDiscount}%</span>`;
        }
        if (wholesaleDiscount > 0) {
            discountBadges += `<span style="background: #4caf50; color: white; padding: 2px 8px; border-radius: 12px; font-size: 11px; font-weight: 600;">Bulk -${wholesaleDiscount}%</span>`;
        }

        html += `
            <div class="cart-item" data-item-id="${item.cart_item_id}" 
                style="display: flex; padding: 16px; border-bottom: 1px solid #eee; gap: 12px; align-items: flex-start;">
                <input type="checkbox" class="cart-item-checkbox" 
                    ${isSelected ? 'checked' : ''} 
                    onchange="window.toggleItemSelection(${item.cart_item_id})"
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
                            <button onclick="window.updateItemQuantity(${item.cart_item_id}, ${item.quantity - 1})"
                                ${item.quantity <= 1 ? 'disabled' : ''}
                                style="width: 28px; height: 28px; border: none; background: ${item.quantity <= 1 ? '#ccc' : '#654321'}; color: white; border-radius: 4px; cursor: ${item.quantity <= 1 ? 'not-allowed' : 'pointer'};">
                                -
                            </button>
                            <input type="number" value="${item.quantity}" min="1" max="${item.stock_available}"
                                onchange="window.updateItemQuantity(${item.cart_item_id}, this.value)"
                                style="width: 50px; text-align: center; border: 1px solid #ddd; border-radius: 4px; padding: 4px;">
                            <button onclick="window.updateItemQuantity(${item.cart_item_id}, ${item.quantity + 1})"
                                ${item.quantity >= item.stock_available ? 'disabled' : ''}
                                style="width: 28px; height: 28px; border: none; background: ${item.quantity >= item.stock_available ? '#ccc' : '#654321'}; color: white; border-radius: 4px; cursor: ${item.quantity >= item.stock_available ? 'not-allowed' : 'pointer'};">
                                +
                            </button>
                        </div>
                        <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 8px;">
                            <div class="cart-item-price" style="font-weight: 700; font-size: 16px; color: #654321;">
                                ₱${displayPrice.toLocaleString()}
                            </div>
                            <button onclick="window.removeCartItem(${item.cart_item_id})" 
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

    // Cart Operations
    function updateItemQuantity(cartItemId, newQuantity) {
        newQuantity = parseInt(newQuantity);
        if (newQuantity <= 0) return;
        
        log(`📝 Updating quantity for item ${cartItemId} to ${newQuantity}`);
        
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
                showToast('📝 Quantity updated', 'success');
            } else {
                throw new Error(data.message);
            }
        })
        .catch(error => {
            console.error('❌ Update quantity error:', error);
            showToast('❌ ' + error.message, 'error');
            loadCartItems();
        });
    }


// =====================================================
// REMOVE ITEM MODAL SYSTEM - FULLY FUNCTIONAL
// =====================================================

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
    console.log('🗑️ Remove cart item triggered for ID:', cartItemId);
    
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
    console.log('📂 Opening remove confirmation modal');
    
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
        console.log('✅ Cart modal hidden');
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
    
    console.log('✅ Remove modal opened');
}

/**
 * Close the remove confirmation modal and show cart modal again
 */
function closeRemoveModal() {
    console.log('🔒 Closing remove confirmation modal');
    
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
            console.log('✅ Cart modal restored');
        }
        
        // Keep body scroll hidden since cart modal is now visible
        document.body.style.overflow = 'hidden';
    }, 300);
    
    console.log('✅ Remove modal closed');
}

/**
 * Confirm and execute item removal
 */
function confirmRemoveItem() {
    console.log('✔️ Confirming item removal for ID:', itemToRemove);
    
    if (!itemToRemove) {
        console.error('No item selected for removal');
        closeRemoveModal();
        return;
    }
    
    const cartItemId = itemToRemove;
    
    // Close remove modal first
    const removeModal = document.getElementById('removeItemModal');
    if (removeModal) {
        removeModal.style.display = 'none';
        removeModal.style.visibility = 'hidden';
    }
    
    // Show cart modal immediately
    const cartModal = document.getElementById('cartViewModal');
    if (cartModal) {
        cartModal.style.display = 'flex';
        cartModal.style.visibility = 'visible';
        cartModal.style.opacity = '1';
    }
    
    // Reset item to remove
    itemToRemove = null;
    
    // Show loading state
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
            console.log('✅ Item removed successfully');
            
            // Remove from selected items if selection feature exists
            if (window.cartData && window.cartData.selectedItems) {
                window.cartData.selectedItems.delete(cartItemId);
            }
            
            // Update cart display
            if (typeof loadCartItems === 'function') {
                loadCartItems();
            }
            
            // Update cart count in header/badge
            if (typeof loadCartCount === 'function') {
                loadCartCount();
            } else if (data.cart_count !== undefined && typeof updateCartCountBadge === 'function') {
                updateCartCountBadge(data.cart_count);
            }
            
            // Show success message
            if (typeof showToast === 'function') {
                showToast(data.message || 'Item removed from cart', 'success');
            }
            
            // Ensure cart modal stays visible
            const cartModal = document.getElementById('cartViewModal');
            if (cartModal) {
                cartModal.style.display = 'flex';
                cartModal.style.visibility = 'visible';
                document.body.style.overflow = 'hidden';
            }
            
            // Scroll to top of cart if empty
            const cartContainer = document.querySelector('.cart-items-container');
            if (cartContainer && data.cart_count === 0) {
                cartContainer.scrollTop = 0;
            }
        } else {
            throw new Error(data.message || 'Failed to remove item');
        }
    })
    .catch(error => {
        console.error('❌ Remove item error:', error);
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
        
        const currentCartData = window.cartData || { items: [], selectedItems: new Set() };
        
        if (!currentCartData.selectedItems) {
            currentCartData.selectedItems = new Set();
        }
        
        if (selectAllCheckbox.checked) {
            currentCartData.selectedItems.clear();
            itemCheckboxes.forEach(checkbox => {
                checkbox.checked = true;
                const itemId = parseInt(checkbox.closest('.cart-item').dataset.itemId);
                currentCartData.selectedItems.add(itemId);
            });
        } else {
            currentCartData.selectedItems.clear();
            itemCheckboxes.forEach(checkbox => {
                checkbox.checked = false;
            });
        }
        
        if (typeof cartData !== 'undefined') {
            cartData.selectedItems = currentCartData.selectedItems;
        }
        
        window.cartData = currentCartData;
        renderCartSummary(currentCartData.totals);
    }

    function toggleItemSelection(itemId) {
        const currentCartData = window.cartData || { items: [], selectedItems: new Set() };
        
        if (!currentCartData.selectedItems) {
            currentCartData.selectedItems = new Set();
        }
        
        if (currentCartData.selectedItems.has(itemId)) {
            currentCartData.selectedItems.delete(itemId);
        } else {
            currentCartData.selectedItems.add(itemId);
        }
        
        if (typeof cartData !== 'undefined') {
            cartData.selectedItems = currentCartData.selectedItems;
        }
        
        window.cartData = currentCartData;
        
        const selectAllCheckbox = document.getElementById('selectAllCart');
        const totalItems = currentCartData.items.length;
        const selectedCount = currentCartData.selectedItems.size;
        
        if (selectAllCheckbox) {
            selectAllCheckbox.checked = selectedCount === totalItems;
            selectAllCheckbox.indeterminate = selectedCount > 0 && selectedCount < totalItems;
        }
        
        renderCartSummary(currentCartData.totals);
    }

    function renderCartSummary(totals) {
        const subtotalEl = document.getElementById('cartSubtotal');
        const totalEl = document.getElementById('cartTotal');
        const footer = document.getElementById('cartFooter');
        const checkoutBtn = document.getElementById('btnCheckout');

        const currentCartData = window.cartData || { items: [], selectedItems: new Set() };

        let subtotal = 0;
        let itemsCount = 0;
        const selectedIds = currentCartData.selectedItems ? Array.from(currentCartData.selectedItems) : [];

        currentCartData.items.forEach(item => {
            if (selectedIds.includes(item.cart_item_id)) {
                subtotal += parseFloat(item.item_subtotal) || 0;
                itemsCount++;
            }
        });

        if (subtotalEl) subtotalEl.textContent = `₱${subtotal.toFixed(2)}`;
        if (totalEl) totalEl.textContent = `₱${subtotal.toFixed(2)}`;
        
        if (footer) footer.style.display = 'block';
        if (checkoutBtn) {
            checkoutBtn.disabled = itemsCount === 0;
            checkoutBtn.innerHTML = itemsCount > 0 ?
                `<i class="fas fa-credit-card"></i> Checkout (${itemsCount})` :
                'Select items to checkout';
        }
        
        if (currentCartData.totals) {
            currentCartData.totals.subtotal = subtotal;
            currentCartData.totals.total = subtotal;
        }
        
        if (window.setupCheckoutButton && typeof window.setupCheckoutButton === 'function') {
            window.setupCheckoutButton();
        }
    }

    // =====================================================
    // SECTION 8: CHECKOUT MODAL SYSTEM
    // =====================================================
    
    // Global checkout variables
    let checkoutItems = [];
    const ADDRESS_STORAGE_KEY = 'checkout_saved_address';

    // Persistent Address Storage System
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
            
            let hiddenStorage = document.getElementById('hiddenAddressStorage');
            if (!hiddenStorage) {
                hiddenStorage = document.createElement('div');
                hiddenStorage.id = 'hiddenAddressStorage';
                hiddenStorage.style.display = 'none';
                hiddenStorage.setAttribute('data-address', '');
                document.body.appendChild(hiddenStorage);
            }
            hiddenStorage.setAttribute('data-address', JSON.stringify(addressData));
            
            console.log('Address saved to multiple storage methods:', addressData);
        },
        
        load: function() {
            if (window.savedAddress) {
                console.log('Loaded address from memory:', window.savedAddress);
                return window.savedAddress;
            }
            
            const cookieAddress = getAddressCookie(ADDRESS_STORAGE_KEY);
            if (cookieAddress) {
                window.savedAddress = cookieAddress;
                console.log('Loaded address from cookie:', cookieAddress);
                return cookieAddress;
            }
            
            const hiddenStorage = document.getElementById('hiddenAddressStorage');
            if (hiddenStorage) {
                const dataAddress = hiddenStorage.getAttribute('data-address');
                if (dataAddress && dataAddress !== '') {
                    try {
                        const parsedAddress = JSON.parse(dataAddress);
                        window.savedAddress = parsedAddress;
                        console.log('Loaded address from hidden storage:', parsedAddress);
                        return parsedAddress;
                    } catch (e) {
                        console.log('Failed to parse hidden storage address');
                    }
                }
            }
            
            console.log('No saved address found in any storage method');
            return null;
        },
        
        clear: function() {
            window.savedAddress = null;
            document.cookie = `${ADDRESS_STORAGE_KEY}=;expires=Thu, 01 Jan 1970 00:00:00 GMT;path=/`;
            
            const hiddenStorage = document.getElementById('hiddenAddressStorage');
            if (hiddenStorage) {
                hiddenStorage.setAttribute('data-address', '');
            }
            
            console.log('All saved addresses cleared');
        }
    };

    // Checkout Modal Functions
    function setupCheckoutButton() {
    console.log('Setting up checkout button (Products Page)...');
    
    setTimeout(() => {
        const checkoutBtn = document.getElementById('btnCheckout');
        
        if (checkoutBtn) {
            const newCheckoutBtn = checkoutBtn.cloneNode(true);
            checkoutBtn.parentNode.replaceChild(newCheckoutBtn, checkoutBtn);
            
            newCheckoutBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                console.log('Checkout button clicked from products cart!');
                
                if (!window.cartData || !window.cartData.selectedItems || window.cartData.selectedItems.size === 0) {
                    showToast('Please select items to checkout', 'warning');
                    return;
                }
                
                const selectedCartItems = getSelectedCartItems();
                
                if (selectedCartItems.length === 0) {
                    showToast('No items selected for checkout', 'warning');
                    return;
                }
                
                // ✅ FIX: Fetch product data to get wholesale tiers and recalculate discounts
                fetchProductDataForCheckout(selectedCartItems)
                    .then(enrichedItems => {
                        window.checkoutItems = enrichedItems;
                        if (typeof checkoutItems !== 'undefined') {
                            checkoutItems = enrichedItems;
                        }
                        
                        console.log('Cart items converted to checkout format with recalculated discounts:', window.checkoutItems);
                        
                        closeCartViewModal();
                        setTimeout(() => openCheckoutModal(), 300);
                    })
                    .catch(error => {
                        console.error('Error preparing checkout:', error);
                        showToast('Failed to prepare checkout', 'error');
                    });
            });
        }
    }, 100);
}

async function fetchProductDataForCheckout(cartItems) {
    console.log('Fetching product data to recalculate discounts...');
    
    const enrichedItems = [];
    
    for (const item of cartItems) {
        try {
            // Find the product card to get wholesale tiers
            const productCard = document.querySelector(`[data-product-id="${item.product_id}"]`);
            
            let wholesaleTiers = '';
            let saleDiscount = 0;
            
            if (productCard) {
                wholesaleTiers = productCard.dataset.wholesaleTiers || '';
                saleDiscount = Math.round(parseFloat(productCard.dataset.productSale) || 0);
            }
            
            console.log(`Product ${item.product_id} data:`, {
                wholesaleTiers,
                saleDiscount,
                quantity: item.quantity
            });
            
            // Calculate original price (before any discounts)
            const originalPrice = Math.round(parseFloat(item.original_price || item.product_price));
            
            // Step 1: Apply sale discount to get price_after_sale
            let priceAfterSale = originalPrice;
            if (saleDiscount > 0) {
                priceAfterSale = Math.round(originalPrice * (1 - saleDiscount / 100));
            }
            
            // Step 2: Calculate wholesale discount based on quantity
            const wholesaleInfo = calculateWholesaleDiscountForCart(
                parseInt(item.quantity), 
                priceAfterSale, 
                wholesaleTiers
            );
            
            const finalPrice = wholesaleInfo.finalPrice;
            const wholesaleDiscount = Math.round(wholesaleInfo.discount);
            
            console.log(`Discount calculation for ${item.product_name}:`, {
                originalPrice,
                saleDiscount,
                priceAfterSale,
                wholesaleDiscount,
                finalPrice,
                quantity: item.quantity
            });
            
            // Create enriched item with WHOLE NUMBER values
            const enrichedItem = {
                cart_item_id: item.cart_item_id,
                product_id: item.product_id || item.shoe_id,
                shoe_id: item.shoe_id || item.product_id,
                product_name: item.product_name,
                product_price: finalPrice,  // Final price after all discounts
                original_price: originalPrice,  // Original price before discounts
                price_after_sale: priceAfterSale,  // Price after sale discount only
                product_image: item.product_image,
                selected_size: item.selected_size,
                selected_color: item.selected_color,
                is_custom_color: item.is_custom_color,
                custom_color_details: item.custom_color_details || '',
                general_customization: item.general_customization || '',
                special_request: item.special_request || '',
                quantity: parseInt(item.quantity),
                sale_discount: saleDiscount,  // Whole number
                wholesale_discount: wholesaleDiscount,  // Whole number
                item_subtotal: finalPrice * parseInt(item.quantity),  // Whole number
                original_subtotal: originalPrice * parseInt(item.quantity)  // Whole number
            };
            
            enrichedItems.push(enrichedItem);
            
        } catch (error) {
            console.error(`Error processing item ${item.product_id}:`, error);
            // Fallback: use item as-is but ensure whole numbers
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
    console.log('Calculating wholesale discount for cart item:', {
        quantity,
        basePrice,
        wholesaleTiersStr
    });
    
    let discountPercent = 0;
    let applicableTier = null;
    
    if (wholesaleTiersStr && wholesaleTiersStr !== '') {
        // Parse tiers string (format: "10-35:10|36-50:15")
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
        
        console.log('Parsed wholesale tiers:', tiers);
        
        // Find applicable tier for quantity
        for (const tier of tiers) {
            if (quantity >= tier.minQty && quantity <= tier.maxQty) {
                discountPercent = tier.discount;
                applicableTier = tier;
                console.log(`Found matching tier: ${tier.minQty}-${tier.maxQty} = ${tier.discount}%`);
                break;
            }
        }
    }
    
    const finalPrice = discountPercent > 0 ? 
        Math.round(basePrice * (1 - discountPercent / 100)) : 
        Math.round(basePrice);
    
    const result = {
        discount: discountPercent,
        finalPrice: finalPrice,
        originalPrice: Math.round(basePrice),
        savings: Math.round(basePrice - finalPrice),
        tier: applicableTier
    };
    
    console.log('Cart wholesale discount result:', result);
    
    return result;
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

    function openCheckoutModal() {
        console.log('🚀 Opening checkout modal...');
        console.log('Pre-render checkoutItems:', window.checkoutItems);
        
        const modal = document.getElementById('checkoutModal');
        if (!modal) {
            console.error('❌ Checkout modal not found');
            showToast('Checkout modal not available', 'error');
            return;
        }
        
        if (!window.checkoutItems || window.checkoutItems.length === 0) {
            console.error('❌ No checkout items available');
            showToast('No items available for checkout', 'error');
            return;
        }
        
        modal.style.display = 'flex';
        modal.style.visibility = 'visible';
        modal.style.opacity = '1';
        document.body.style.overflow = 'hidden';
        
        setTimeout(() => {
            console.log('📊 About to render items...');
            renderOrderedItems();
        }, 50);
        
        setTimeout(() => {
            if (typeof loadSavedAddress === 'function') {
                loadSavedAddress();
            }
        }, 100);
        
        console.log('✅ Checkout modal opened successfully');
    }

    function closeCheckoutModal() {
        console.log('🔒 Closing checkout modal with cleanup...');
        
        const modal = document.getElementById('checkoutModal');
        if (modal) {
            modal.style.display = 'none';
            modal.style.visibility = 'hidden';
            modal.style.opacity = '0';
            document.body.style.overflow = 'auto';
        }
        
        window.checkoutItems = [];
        if (typeof checkoutItems !== 'undefined') {
            checkoutItems = [];
        }
        
        const orderedItemsContainer = document.getElementById('orderedItems');
        if (orderedItemsContainer) {
            orderedItemsContainer.innerHTML = '';
        }
        
        const subtotalEl = document.getElementById('checkoutSubtotal');
        const totalEl = document.getElementById('checkoutTotal');
        const savingsEl = document.getElementById('checkoutSavings');
        
        if (subtotalEl) subtotalEl.textContent = '₱0.00';
        if (totalEl) totalEl.textContent = '₱0.00';
        if (savingsEl) savingsEl.style.display = 'none';
        
        const paymentRadios = document.querySelectorAll('input[name="payment_method"]');
        paymentRadios.forEach(radio => {
            radio.checked = false;
        });
        
        console.log('✅ Checkout modal closed and cleaned up');
    }

    // =====================================================
// PICKUP ADDRESS DISPLAY SYSTEM
// =====================================================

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
            console.error('No checkout items available');
            hidePickupAddress();
            return;
        }
        
        const firstItem = window.checkoutItems[0];
        const productId = firstItem.product_id || firstItem.shoe_id;
        
        if (!productId) {
            console.error('No product ID found');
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
                seller_address: 'Unable to load pickup location. Please try again.',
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
    
    if (!paymentMethodContainer) {
        console.error('Payment method section not found');
        return;
    }
    
    const pickupInfo = document.createElement('div');
    pickupInfo.id = 'pickupLocationInfo';
    pickupInfo.style.cssText = `
        padding: 20px;
        background: #fff8f3;
        border: 2px solid #8B4513;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(139, 69, 19, 0.1);
    `;
    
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
    
    let contactHTML = '';
    if (sellerData.seller_contact) {
        contactHTML = `
            <p style="margin: 8px 0 0 0; color: #8B4513; font-size: 14px; display: flex; align-items: center; gap: 6px;">
                <strong>Contact:</strong> ${sellerData.seller_contact}
            </p>
        `;
    }
    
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
    
    paymentMethodContainer.insertAdjacentElement('afterend', pickupInfo);
}

function hidePickupAddress() {
    const pickupInfo = document.getElementById('pickupLocationInfo');
    if (pickupInfo) {
        pickupInfo.remove();
    }
}

// Export to global scope
window.toggleAddressSection = toggleAddressSection;
window.displayPickupAddress = displayPickupAddress;
window.showPickupAddress = showPickupAddress;
window.hidePickupAddress = hidePickupAddress;

    // =====================================================
    // SECTION 9: ORDER PROCESSING SYSTEM
    // =====================================================
    
    function renderOrderedItems() {
    console.log('=== RENDERING ORDERED ITEMS (Products Page) ===');
    
    const container = document.getElementById('orderedItems');
    if (!container) {
        console.error('ERROR: orderedItems container not found');
        return;
    }
    
    let itemsToRender = window.checkoutItems || checkoutItems || [];
    
    if (!itemsToRender || itemsToRender.length === 0) {
        container.innerHTML = `
            <div style="text-align: center; color: #666; padding: 20px;">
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
        
        const originalPrice = Math.round(parseFloat(item.original_price) || parseFloat(item.product_price) || 0);
        const finalPrice = Math.round(parseFloat(item.product_price) || originalPrice);
        const quantity = parseInt(item.quantity) || 1;

        const itemOriginalTotal = originalPrice * quantity;
        const itemFinalTotal = finalPrice * quantity;

        originalTotal += itemOriginalTotal;
        finalTotal += itemFinalTotal;

        // Round discount percentages to whole numbers
        const saleDiscount = Math.round(parseFloat(item.sale_discount) || 0);
        const wholesaleDiscount = Math.round(parseFloat(item.wholesale_discount) || 0);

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
                    ₱${originalPrice.toLocaleString()}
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
    
    // Ensure whole numbers
    originalTotal = Math.round(originalTotal);
    finalTotal = Math.round(finalTotal);
    const totalSavings = originalTotal - finalTotal;
    const hasDiscount = totalSavings > 0;
    
    // Update subtotal (original prices) - whole number
    if (subtotalEl) {
        subtotalEl.textContent = `₱${originalTotal.toLocaleString()}`;
        subtotalEl.style.color = '#8B4513';
        subtotalEl.style.fontWeight = '600';
    }
    
    // Show discount details as plain text - all whole numbers
    if (hasDiscount && discountContainer) {
        let discountHTML = '';
        
        // Group discounts by type
        const saleDiscounts = discountDetails.filter(d => d.saleDiscount > 0);
        const bulkDiscounts = discountDetails.filter(d => d.wholesaleDiscount > 0);
        
        // Show sale discounts FIRST
        if (saleDiscounts.length > 0) {
            saleDiscounts.forEach(item => {
                discountHTML += `
                    <div style="display: flex; justify-content: space-between; padding: 4px 0;">
                        <span style="color: #5d4037; font-size: 13px;">Discount Sale (${item.productName}):</span>
                        <span style="color: #8B4513; font-size: 13px; font-weight: 600;">-${item.saleDiscount}%</span>
                    </div>
                `;
            });
        }
        
        // Show bulk discounts SECOND
        if (bulkDiscounts.length > 0) {
            bulkDiscounts.forEach(item => {
                discountHTML += `
                    <div style="display: flex; justify-content: space-between; padding: 4px 0;">
                        <span style="color: #5d4037; font-size: 13px;">Discount Bulk (${item.productName}):</span>
                        <span style="color: #8B4513; font-size: 13px; font-weight: 600;">-${item.wholesaleDiscount}%</span>
                    </div>
                `;
            });
        }
        
        // Show total savings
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
    } else if (discountContainer) {
        discountContainer.style.display = 'none';
    }
    
    // Update final total - whole number
    if (totalEl) {
        totalEl.textContent = `₱${finalTotal.toLocaleString()}`;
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
    // SECTION 10: ADDRESS MANAGEMENT SYSTEM
    // =====================================================
    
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

        if (addressData.savedAt) {
            const savedDate = new Date(addressData.savedAt);
            console.log(`Address was saved on: ${savedDate.toLocaleString()}`);
        }

        return addressData;
    }

    async function loadLocationCascade(addressData) {
        try {
            await fetchRegions();
            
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

    // =====================================================
    // SECTION 11: UI COMPONENTS & UTILITIES
    // =====================================================
    
    // Modal Message System
    function showModalMessage(type, message, messageType = 'info') {
        clearModalMessage(type);
        
        let targetElement;
        let insertPosition;
        
        switch (type) {
            case 'color':
                targetElement = document.getElementById('colorOptions');
                insertPosition = 'after';
                break;
            case 'size':
                targetElement = document.getElementById('sizeOptions');
                insertPosition = 'after';
                break;
            case 'stock':
                targetElement = document.getElementById('modalStockQuantity');
                if (targetElement) {
                    targetElement = targetElement.closest('.stock-info') || targetElement.parentElement;
                }
                insertPosition = 'after';
                break;
            case 'quantity':
                targetElement = document.querySelector('.quantity-controls');
                insertPosition = 'after';
                break;
            default:
                return;
        }
        
        if (!targetElement) {
            console.warn(`Target element for message type '${type}' not found`);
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
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        `;
        
        messageDiv.innerHTML = message;
        
        if (insertPosition === 'after') {
            targetElement.parentElement.insertBefore(messageDiv, targetElement.nextSibling);
        } else {
            targetElement.parentElement.insertBefore(messageDiv, targetElement);
        }
        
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
        const messages = document.querySelectorAll('.modal-message, .custom-color-message, .stock-message');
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
            position: absolute; top: 20px; right: 20px; background: ${colors[type] || colors.info};
            color: white; padding: 12px 16px; border-radius: 6px; z-index: 100000;
            font-size: 13px; font-weight: 500; box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            animation: modalSlideIn 0.3s ease-out; max-width: 280px; word-wrap: break-word;
        `;
        
        const modal = document.getElementById('productModal');
        if (modal) {
            modal.appendChild(toast);
        } else {
            document.body.appendChild(toast);
        }
        
        if (!document.getElementById('modalToastStyles')) {
            const style = document.createElement('style');
            style.id = 'modalToastStyles';
            style.textContent = `
                @keyframes modalSlideIn {
                    from { transform: translateX(100%); opacity: 0; }
                    to { transform: translateX(0); opacity: 1; }
                }
                @keyframes modalSlideOut {
                    from { transform: translateX(0); opacity: 1; }
                    to { transform: translateX(100%); opacity: 0; }
                }
            `;
            document.head.appendChild(style);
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
        
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.style.animation = 'slideOutRight 0.3s ease-in forwards';
            setTimeout(() => toast.remove(), 300);
        }, 4000);
    }

    // Image Navigation Functions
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
    console.log('Updating modal images...');
    
    if (!currentProduct || !currentImageArray || currentImageArray.length === 0) {
        console.error('Missing data for updateImages');
        return;
    }
    
    // Update main image
    const mainImg = document.getElementById('mainProductImage');
    if (mainImg && currentImageArray.length > 0) {
        const imageUrl = currentImageArray[currentImageIndex] || './images/placeholder.jpg';
        mainImg.src = imageUrl;
        mainImg.alt = currentProduct.name;
        
        mainImg.onerror = function() {
            console.log('Image failed to load:', this.src);
            this.src = './images/placeholder.jpg';
        };
        
        console.log('Updated main image to:', imageUrl);
    }
    
    // Update thumbnail images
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
        
        console.log('Updated thumbnail images');
    }
}

    // Product Display Updates
function updatePricing() {
    if (!currentProduct) {
        console.error('currentProduct is null in updatePricing');
        return;
    }
    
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
    if (!currentProduct) {
        console.error('currentProduct is null in updateRating');
        return;
    }
    
    const starsEl = document.getElementById('modalStars');
    if (starsEl) {
        let starsHTML = '<div class="star">';
        for (let i = 0; i < 5; i++) {
            starsHTML += i < Math.floor(currentProduct.rating) ? '★' : '☆';
        }
        starsHTML += `</div><span class="rating-value">(${currentProduct.rating.toFixed(1)})</span>`;
        starsEl.innerHTML = starsHTML;
    }
    
    const ratingTextEl = document.getElementById('modalRatingText');
    if (ratingTextEl) {
        ratingTextEl.textContent = `${currentProduct.sales} Sold`;
    }
}

    function updateStock() {
    if (!currentProduct) {
        console.error('currentProduct is null in updateStock');
        return;
    }
    
    const stockEl = document.getElementById('modalStockQuantity');
    if (stockEl) stockEl.textContent = currentProduct.stock;
    
    const qtyInput = document.getElementById('quantity');
    if (qtyInput) {
        qtyInput.value = 1;
        qtyInput.max = currentProduct.stock;
        qtyInput.disabled = currentProduct.stock === 0;
    }
    
    const cartBtn = document.querySelector('.btn-cart');
    const buyBtn = document.querySelector('.btn-buy');
    
    if (currentProduct.stock === 0) {
        if (cartBtn) {
            cartBtn.disabled = true;
            cartBtn.textContent = 'OUT OF STOCK';
        }
        if (buyBtn) {
            buyBtn.disabled = true;
            buyBtn.textContent = 'OUT OF STOCK';
        }
    } else {
        if (cartBtn) {
            cartBtn.disabled = false;
            cartBtn.textContent = 'ADD TO CART';
        }
        if (buyBtn) {
            buyBtn.disabled = false;
            buyBtn.textContent = 'BUY NOW';
        }
    }
}

    // =====================================================
    // SECTION 12: CUSTOMIZATION SYSTEM
    // =====================================================
    
    function setupCustomizationBox() {
        const customBox = document.querySelector('.customization-input');
        if (customBox) {
            customBox.placeholder = 'Any special customization requests (size adjustments, special instructions, etc.)...';
            
            customBox.addEventListener('focus', function() {
                this.style.borderColor = '#654321';
                this.style.boxShadow = '0 0 0 3px rgba(101, 67, 33, 0.1)';
            });
            
            customBox.addEventListener('blur', function() {
                this.style.borderColor = '#e9ecef';
                this.style.boxShadow = '0 2px 6px rgba(0, 0, 0, 0.05)';
            });
            
            customBox.addEventListener('input', function() {
                if (isCustomColor && this.value.trim() !== '') {
                    clearCustomColorValidation();
                }
            });
        }
    }

    function updateCustomizationBoxForCustomColor() {
        const customBox = document.querySelector('.customization-input');
        if (customBox) {
            customBox.placeholder = 'Describe your preferred custom color (e.g., "navy blue", "forest green", "burgundy red")...';
            customBox.style.borderColor = '#8B4513';
            customBox.style.boxShadow = '0 0 0 3px rgba(139, 69, 19, 0.2)';
            customBox.focus();
        }
    }

    function resetCustomizationBox() {
        const customBox = document.querySelector('.customization-input');
        if (customBox) {
            customBox.placeholder = 'Any special customization requests (size adjustments, special instructions, etc.)...';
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
        
        messageDiv.innerHTML = 'Please describe your preferred color in the customization box below';
        
        const colorOptions = document.getElementById('colorOptions');
        if (colorOptions && colorOptions.parentElement) {
            colorOptions.parentElement.insertBefore(messageDiv, colorOptions.nextSibling);
        }
    }

    function clearCustomColorMessage() {
        const messages = document.querySelectorAll('.custom-color-message');
        messages.forEach(msg => msg.remove());
    }

    function clearStockMessages() {
        const messages = document.querySelectorAll('.stock-message');
        messages.forEach(msg => msg.remove());
    }

    // Custom Color Validation
    let customColorTimer = null;
    
    function startCustomColorValidation() {
        clearCustomColorValidation();
    }
    
    function clearCustomColorValidation() {
        if (customColorTimer) {
            clearTimeout(customColorTimer);
            customColorTimer = null;
        }
    }

    // =====================================================
    // SECTION 13: CART UTILITY FUNCTIONS
    // =====================================================
    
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

    function getColorText(color, isCustomColor) {
        if (isCustomColor) return "Custom Color";
        return color;
    }

    // =====================================================
    // SECTION 14: EVENT LISTENERS & MODAL HANDLING
    // =====================================================
    
    function setupEventListeners() {
        log('Setting up event listeners...');
        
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
                if (event.target === productModal) {
                    closeProductModal();
                }
            });
        }
        
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                const productModal = document.getElementById('productModal');
                const cartModal = document.getElementById('cartViewModal');
                const checkoutModal = document.getElementById('checkoutModal');
                
                if (checkoutModal && checkoutModal.style.display === 'flex') {
                    closeCheckoutModal();
                } else if (productModal && productModal.classList.contains('show')) {
                    closeProductModal();
                } else if (cartModal && cartModal.classList.contains('show')) {
                    closeCartViewModal();
                }
            }
        });
        
        log('Event listeners configured');
    }

    function setupModalCloseHandlers() {
        console.log('Setting up modal close handlers...');
        
        const closeBtns = document.querySelectorAll('.checkout-modal-close, .close-checkout');
        closeBtns.forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                console.log('Close button clicked');
                closeCheckoutModal();
            });
        });
        
        const checkoutModal = document.getElementById('checkoutModal');
        if (checkoutModal) {
            checkoutModal.addEventListener('click', function(e) {
                if (e.target === checkoutModal) {
                    console.log('Background clicked - closing checkout modal');
                    closeCheckoutModal();
                }
            });
        }
        
        console.log('Modal close handlers configured');
    }

    function initializeModalSystem() {
        console.log('Initializing modal system...');
        setupModalCloseHandlers();
        console.log('Modal system initialized');
    }

    function overrideBrowserAlerts() {
        if (typeof window !== 'undefined') {
            window.alert = function(message) {
                showModalToast(message, 'warning');
                return true;
            };
            
            window.confirm = function(message) {
                showModalToast(message, 'info');
                return true;
            };
        }
    }

    // =====================================================
    // SECTION 15: ANIMATION STYLES
    // =====================================================
    
    function addAnimationStyles() {
        if (!document.querySelector('#modal-animation-styles')) {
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
                
                @keyframes slideInRight {
                    from { transform: translateX(100%); opacity: 0; }
                    to { transform: translateX(0); opacity: 1; }
                }
                
                @keyframes slideOutRight {
                    from { transform: translateX(0); opacity: 1; }
                    to { transform: translateX(100%); opacity: 0; }
                }
                
                .custom-color-message {
                    animation: fadeIn 0.3s ease-out;
                }
            `;
            document.head.appendChild(style);
        }
    }

    // =====================================================
    // SECTION 16: UTILITY FUNCTIONS
    // =====================================================
    
    function parseJSON(jsonString, fallback = []) {
    try {
        // Handle null, undefined, empty string cases
        if (!jsonString || jsonString === 'null' || jsonString === 'undefined' || jsonString.trim() === '') {
            return fallback;
        }
        
        // Try to parse the JSON
        const parsed = JSON.parse(jsonString);
        
        // Return parsed data or fallback if parsed is null/undefined
        return parsed !== null && parsed !== undefined ? parsed : fallback;
        
    } catch (error) {
        console.warn('JSON parse error for:', jsonString, 'Error:', error.message);
        return fallback;
    }
}

    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text.toString();
        return div.innerHTML;
    }

    function initializeCheckoutSystem() {
        console.log('Initializing checkout system...');
        
        setTimeout(() => {
            const savedAddress = window.persistentAddressStorage.load();
            if (savedAddress) {
                console.log('Found saved address during initialization:', savedAddress);
            }
        }, 100);
        
        setupAddressForm();
        
        const closeBtn = document.querySelector('.checkout-modal-close');
        if (closeBtn) {
            closeBtn.onclick = closeCheckoutModal;
        }
        
        const overlay = document.getElementById('checkoutModal');
        if (overlay) {
            overlay.addEventListener('click', function(e) {
                if (e.target === overlay) {
                    closeCheckoutModal();
                }
            });
        }
        
        console.log('Checkout system initialized');
    }

    // =====================================================
    // SECTION 17: DEBUG UTILITIES (FOR DEVELOPMENT)
    // =====================================================
    
    function debugCartData() {
        console.log('=== CART DATA DEBUG ===');
        console.log('window.cartData:', window.cartData);
        
        if (window.cartData) {
            console.log('Cart items count:', window.cartData.items ? window.cartData.items.length : 'no items');
            console.log('Selected items count:', window.cartData.selectedItems ? window.cartData.selectedItems.size : 'no selectedItems');
            
            if (window.cartData.items) {
                window.cartData.items.forEach((item, index) => {
                    console.log(`Item ${index}:`, {
                        cart_item_id: item.cart_item_id,
                        product_name: item.product_name,
                        selected_color: item.selected_color,
                        is_custom_color: item.is_custom_color,
                        item_subtotal: item.item_subtotal,
                        quantity: item.quantity
                    });
                });
            }
            
            if (window.cartData.selectedItems) {
                console.log('Selected item IDs:', Array.from(window.cartData.selectedItems));
            }
        }
        
        console.log('checkoutItems:', checkoutItems);
        console.log('=== END CART DATA DEBUG ===');
    }

    function debugSavedAddress() {
        console.log('=== SAVED ADDRESS DEBUG ===');
        console.log('window.savedAddress:', window.savedAddress);
        
        console.log('Testing storage methods:');
        console.log('1. Memory storage:', window.savedAddress);
        console.log('2. Cookie storage:', getAddressCookie(ADDRESS_STORAGE_KEY));
        
        const hiddenStorage = document.getElementById('hiddenAddressStorage');
        if (hiddenStorage) {
            const hiddenData = hiddenStorage.getAttribute('data-address');
            console.log('3. Hidden div storage:', hiddenData);
            if (hiddenData) {
                try {
                    console.log('3. Hidden div storage (parsed):', JSON.parse(hiddenData));
                } catch (e) {
                    console.log('3. Hidden div storage parse error:', e);
                }
            }
        } else {
            console.log('3. Hidden div storage: not found');
        }
        
        console.log('=== END SAVED ADDRESS DEBUG ===');
    }

    function clearSavedAddress() {
        window.persistentAddressStorage.clear();
        showToast('Saved address cleared!', 'info');
        
        const form = document.getElementById('addressForm');
        if (form) {
            form.reset();
            
            const selects = form.querySelectorAll('select');
            selects.forEach(select => {
                if (select.options.length > 0) {
                    select.selectedIndex = 0;
                }
            });
        }
    }

    // =====================================================
    // SECTION 18: GLOBAL EXPORTS 1.1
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

    // Cart Modal Functions
    window.openCartModal = openCartModal;
    window.closeCartViewModal = closeCartViewModal;
    window.loadCartItems = loadCartItems;
    window.displayCartItems = displayCartItems;
    window.renderCartItems = displayCartItems;
    window.updateItemQuantity = updateItemQuantity;

    // Remove button
    window.removeCartItem = removeCartItem;
    window.openRemoveModal = openRemoveModal;
    window.closeRemoveModal = closeRemoveModal;
    window.confirmRemoveItem = confirmRemoveItem;
    window.updateCartCountBadge = updateCartCountBadge;
    window.toggleSelectAll = toggleSelectAll;
    window.toggleItemSelection = toggleItemSelection;

    // Checkout Functions
    window.setupCheckoutButton = setupCheckoutButton;
    window.calculateWholesaleDiscount = calculateWholesaleDiscount;
    window.getSelectedCartItems = getSelectedCartItems;
    window.setupModalCloseHandlers = setupModalCloseHandlers;
    window.initializeModalSystem = initializeModalSystem;
    window.updateSimplifiedCheckoutTotals = updateSimplifiedCheckoutTotals;
    window.openCheckoutModal = openCheckoutModal;
    window.closeCheckoutModal = closeCheckoutModal;
    window.placeOrder = placeOrder;
    window.renderOrderedItems = renderOrderedItems;
    window.updateCheckoutTotals = updateSimplifiedCheckoutTotals;
    window.updateCheckoutTotalsWithSavings = updateSimplifiedCheckoutTotals;

    // Address Management Functions
    window.saveAddress = saveAddress;
    window.loadSavedAddress = loadSavedAddress;
    window.fetchRegions = fetchRegions;
    window.fetchProvinces = fetchProvinces;
    window.fetchCities = fetchCities;
    window.fetchBarangays = fetchBarangays;
    window.populateSelect = populateSelect;
    //window.persistentAddressStorage = window.persistentAddressStorage;

    // Utility Functions
    window.getColorText = getColorText;
    window.escapeHtml = escapeHtml;
    window.showToast = showToast;
    window.initializeCheckoutSystem = initializeCheckoutSystem;

    // Debug Functions (for development)
    window.debugCartData = debugCartData;
    window.debugSavedAddress = debugSavedAddress;
    window.clearSavedAddress = clearSavedAddress;

    // Initialize checkout system when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeCheckoutSystem);
    } else {
        initializeCheckoutSystem();
    }

    log('✅ COMPLETE SYSTEM LOADED SUCCESSFULLY!');

})();



// =====================================================
//SELLER PARA MO VIEW AND BUYER NA NAGBA-BROWSE NG PRODUCTS
// ====================================================

// =====================================================
// COMPLETE SELLER INFORMATION SYSTEM - FINAL VERSION
// =====================================================

(function() {
    'use strict';
    
    console.log('Loading Complete Seller Information System...');
    
    // =====================================================
    // SECTION 1: CORE SELLER DATA MANAGEMENT
    // =====================================================
    
    function updateSellerInfoInModal() {
        console.log('Updating seller information in modal...');
        
        if (!window.currentProduct) {
            console.warn('No current product available');
            setDefaultSellerInfo();
            return;
        }
        
        console.log('Current product seller data:', {
            sellerId: window.currentProduct.sellerId,
            sellerName: window.currentProduct.sellerName,
            sellerFirstname: window.currentProduct.sellerFirstname,
            sellerLastname: window.currentProduct.sellerLastname,
            sellerImage: window.currentProduct.sellerImage,
            sellerContact: window.currentProduct.sellerContact,
            sellerAddress: window.currentProduct.sellerAddress
        });
        
        updateCompleteSellerInfo();
        console.log('Seller information updated in modal');
    }
    
    function updateCompleteSellerInfo() {
        if (!window.currentProduct) {
            console.warn('No current product for seller info update');
            setDefaultSellerInfo();
            return;
        }
        
        const displayName = getSellerDisplayName();
        console.log('Determined seller display name:', displayName);
        
        updateSellerNameElements(displayName);
        updateSellerContactInfo();
        updateSellerProfileImage(displayName);
        setupSellerActionButtons();
        
        console.log('Complete seller info updated');
    }
    
    // =====================================================
    // SECTION 2: SELLER NAME AND DISPLAY LOGIC
    // =====================================================
    
    function getSellerDisplayName() {
        if (!window.currentProduct) return 'Unknown Seller';
        
        const product = window.currentProduct;
        
        if (product.sellerName && 
            product.sellerName.trim() !== '' && 
            product.sellerName !== 'Unknown Seller') {
            return product.sellerName.trim();
        }
        
        const firstName = (product.sellerFirstname || '').trim();
        const lastName = (product.sellerLastname || '').trim();
        const fullName = `${firstName} ${lastName}`.trim();
        
        if (fullName && fullName !== '') {
            return fullName;
        }
        
        return 'Unknown Seller';
    }
    
    function getSellerFullName() {
        if (!window.currentProduct) return 'Unknown Seller';
        
        const product = window.currentProduct;
        const firstName = (product.sellerFirstname || '').trim();
        const lastName = (product.sellerLastname || '').trim();
        const middleInitial = (product.sellerMiddleinitial || '').trim();
        
        let fullName = firstName;
        if (middleInitial) {
            fullName += ` ${middleInitial}.`;
        }
        if (lastName) {
            fullName += ` ${lastName}`;
        }
        
        return fullName.trim() || 'Unknown Seller';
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
    
    // =====================================================
    // SECTION 3: DOM ELEMENT UPDATES
    // =====================================================
    
    function updateSellerNameElements(displayName) {
    const sellerNameSelectors = [
        '.seller-name',
        '#modalSellerName',
        '.seller-info .seller-name',
        '.seller-details .seller-name',
        '.seller-name-link'
    ];
    
    // Add "Shop" extension to the display name
    const shopDisplayName = displayName + "'s Shop";
    
    sellerNameSelectors.forEach(selector => {
        const elements = document.querySelectorAll(selector);
        elements.forEach(element => {
            if (element) {
                // Display the name with "Shop" extension
                element.textContent = shopDisplayName;
                
                const newElement = element.cloneNode(true);
                element.parentNode.replaceChild(newElement, element);
                
                newElement.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    console.log('Seller shop clicked, seller ID:', window.currentProduct.sellerId);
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
                
                console.log('Updated seller name element with shop extension:', selector);
            }
        });
    });
}

    
   function updateSellerContactInfo() {
    const contactElements = [
        '#modalSellerContact',
        '.seller-contact',
        '.seller-contact-info'
    ];
    
    contactElements.forEach(selector => {
        const element = document.querySelector(selector);
        if (element) {
            // Hide the contact information completely
            element.style.display = 'none';
            
            console.log('Hidden seller contact info element:', selector);
        }
    });
}
    
function updateSellerProfileImage(displayName) {
    const sellerImg = document.getElementById('modalSellerImage');
    const sellerInitials = document.getElementById('modalSellerInitials');
    
    if (!sellerImg && !sellerInitials) {
        console.warn('Seller image elements not found');
        return;
    }
    
    const product = window.currentProduct;
    
    if (product && product.sellerImage && product.sellerImage.trim() !== '') {
        // Construct the correct path for seller profile images
        let imagePath = product.sellerImage;
        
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
            sellerImg.alt = `${displayName}'s profile picture`;
            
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
        
        console.log('Using seller profile image with path:', imagePath);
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
}

    
    function setupSellerActionButtons() {
        if (!window.currentProduct || !window.currentProduct.sellerId) {
            console.warn('Cannot setup seller action buttons - missing seller ID');
            disableSellerActionButtons();
            return;
        }
        
        const sellerId = window.currentProduct.sellerId;
        
        const messageButtons = document.querySelectorAll('.btn-message, .seller-message-btn');
        messageButtons.forEach(button => {
            button.onclick = function(e) {
                e.preventDefault();
                e.stopPropagation();
                console.log('Message button clicked, seller ID:', sellerId);
                messageSeller(sellerId);
            };
            
            button.disabled = false;
            button.style.cursor = 'pointer';
            button.style.opacity = '1';
        });
        
        const viewShopButtons = document.querySelectorAll('.btn-view-shop, .seller-shop-btn');
        viewShopButtons.forEach(button => {
            button.onclick = function(e) {
                e.preventDefault();
                e.stopPropagation();
                console.log('View shop button clicked, seller ID:', sellerId);
                openSellerShop(sellerId);
            };
            
            button.disabled = false;
            button.style.cursor = 'pointer';
            button.style.opacity = '1';
        });
        
        console.log('Seller action buttons configured for seller ID:', sellerId);
    }
    
    function disableSellerActionButtons() {
        const actionButtons = document.querySelectorAll('.btn-message, .btn-view-shop, .seller-message-btn, .seller-shop-btn');
        actionButtons.forEach(button => {
            button.disabled = true;
            button.style.cursor = 'not-allowed';
            button.style.opacity = '0.5';
            button.onclick = function(e) {
                e.preventDefault();
                e.stopPropagation();
                showToast('Seller information not available', 'warning');
            };
        });
    }
    
    function setDefaultSellerInfo() {
        console.log('Setting default seller info...');
        
        const sellerNameElements = document.querySelectorAll('.seller-name, #modalSellerName');
        sellerNameElements.forEach(element => {
            if (element) {
                element.textContent = 'Loading seller...';
                element.style.cursor = 'default';
                element.style.textDecoration = 'none';
                element.style.color = '#666';
                element.onclick = null;
            }
        });
        
        const contactElements = document.querySelectorAll('#modalSellerContact, .seller-contact');
        contactElements.forEach(element => {
            if (element) {
                element.textContent = 'Contact information not available';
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
    
    // =====================================================
    // SECTION 4: NAVIGATION FUNCTIONS
    // =====================================================
    
    function openSellerShop(sellerId, sellerName = null) {
        console.log('Opening seller shop for seller ID:', sellerId);
        
        if (!sellerId) {
            console.error('Seller ID is required');
            showToast('Unable to open seller shop - missing seller ID', 'error');
            return;
        }
        
        const validSellerId = parseInt(sellerId);
        if (isNaN(validSellerId) || validSellerId <= 0) {
            console.error('Invalid seller ID:', sellerId);
            showToast('Invalid seller ID', 'error');
            return;
        }
        
        if (typeof closeProductModal === 'function') {
            closeProductModal();
        }
        
        if (typeof showToast === 'function') {
            showToast('Opening seller shop...', 'info');
        }
        
        const shopUrl = `./seller-shop.php?seller_id=${validSellerId}`;
        console.log('Navigating to:', shopUrl);
        
        setTimeout(() => {
            window.location.href = shopUrl;
        }, 300);
    }
    
    function messageSeller(sellerId) {
        console.log('Message seller clicked for seller ID:', sellerId);
        
        if (!sellerId) {
            if (typeof showToast === 'function') {
                showToast('Unable to message seller - missing seller ID', 'error');
            }
            return;
        }
        
        if (typeof showToast === 'function') {
            showToast('Messaging feature coming soon!', 'info');
        }
    }

    // =====================================================
    // SECTION 8: GLOBAL EXPORTS
    // =====================================================
    
    // Export all functions to global scope
    window.updateSellerInfoInModal = updateSellerInfoInModal;
    window.updateCompleteSellerInfo = updateCompleteSellerInfo;
    window.getSellerDisplayName = getSellerDisplayName;
    window.getSellerFullName = getSellerFullName;
    window.getSellerInitials = getSellerInitials;
    window.updateSellerNameElements = updateSellerNameElements;
    window.updateSellerContactInfo = updateSellerContactInfo;
    window.updateSellerProfileImage = updateSellerProfileImage;
    window.setupSellerActionButtons = setupSellerActionButtons;
    window.setDefaultSellerInfo = setDefaultSellerInfo;
    window.openSellerShop = openSellerShop;
    window.messageSeller = messageSeller;


    
})();