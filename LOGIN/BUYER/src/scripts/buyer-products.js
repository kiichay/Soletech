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
        
        // FIXED: Call functions in correct order with error handling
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
    
    // FIXED: Add null check
    if (!currentProduct) {
        console.error('ERROR: currentProduct is null in processProductImages');
        currentImageArray = ['./images/placeholder.jpg'];
        currentImageIndex = 0;
        return;
    }
    
    currentImageArray = [];
    
    console.log('currentProduct.images:', currentProduct.images);
    
    // FIXED: Better validation for images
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
    
    // FIXED: Add null check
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
        
        console.log('Modal data filled successfully');
        
    } catch (error) {
        console.error('Fill modal data error:', error);
    }
}


    // function fillModalData() {
    //     log('📝 Filling modal with data...');
        
    //     try {
    //         const nameEl = document.getElementById('modalProductName');
    //         if (nameEl) nameEl.textContent = currentProduct.name;
            
    //         const descEls = document.querySelectorAll('#modalProductDescription');
    //         descEls.forEach(el => {
    //             if (el) el.textContent = currentProduct.description;
    //         });
            
    //         const materialEl = document.getElementById('modalMaterial');
    //         if (materialEl) materialEl.textContent = currentProduct.material;
            
    //         updatePricing();
    //         updateRating();
    //         updateImages();
    //         updateColorOptionsWithCustom();
    //         updateSizeOptions();
    //         updateStock();
    //         setupCustomizationBox();
    //         setupQuantityInput();
            
    //         log('✅ Modal data filled successfully');
            
    //     } catch (error) {
    //         console.error('❌ Fill modal data error:', error);
    //     }
    // }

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
        console.log('🛒 Buy Now clicked - Starting process with enhanced discount calculation...');
        
        if (!currentProduct) {
            console.error('❌ currentProduct is null or undefined');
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
        
        // Calculate pricing with discounts
        const originalPrice = currentProduct.price;
        const saleDiscountPercent = currentProduct.sale > 0 ? currentProduct.sale : 0;
        
        let priceAfterSale = originalPrice;
        if (saleDiscountPercent > 0) {
            priceAfterSale = originalPrice * (1 - saleDiscountPercent / 100);
        }
        
        const wholesaleInfo = calculateWholesaleDiscount(quantity, priceAfterSale);
        const finalPrice = wholesaleInfo.finalPrice;
        const wholesaleDiscountPercent = wholesaleInfo.discount;
        
        console.log('🎯 Complete pricing breakdown:', {
            originalPrice: originalPrice,
            saleDiscountPercent: saleDiscountPercent,
            priceAfterSale: priceAfterSale,
            wholesaleDiscountPercent: wholesaleDiscountPercent,
            finalPrice: finalPrice,
            totalSavingsPerItem: originalPrice - finalPrice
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
        
        // Create buy now item
        const buyNowItem = {
            cart_item_id: `buynow_${Date.now()}`,
            product_id: currentProduct.id || currentProduct.shoe_id,
            shoe_id: currentProduct.id || currentProduct.shoe_id,
            product_name: currentProduct.name,
            product_price: Math.round(finalPrice),
            original_price: Math.round(originalPrice),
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
            price_after_sale: Math.round(priceAfterSale),
            item_subtotal: Math.round(finalPrice) * quantity,
            original_subtotal: Math.round(originalPrice) * quantity,
            formatted_subtotal: `₱${(Math.round(finalPrice) * quantity).toFixed(2)}`
        };
        
        console.log('🛒 Buy Now item created with separated discounts:', buyNowItem);
        
        window.checkoutItems = [buyNowItem];
        
        showModalToast('Preparing checkout...', 'info');
        setTimeout(() => {
            closeProductModal();
            setTimeout(() => {
                if (typeof openCheckoutModal === 'function') {
                    openCheckoutModal();
                }
            }, 300);
        }, 500);
    }

    // Wholesale Discount Calculator
    function calculateWholesaleDiscount(quantity, basePrice) {
        console.log('🧮 Calculating wholesale discount for qty:', quantity, 'price:', basePrice);
        
        let discountPercent = 0;
        
        const discountTiers = [
            { minQty: 50, discount: 25 },  // 25% off for 50+ items
            { minQty: 30, discount: 15 },  // 15% off for 30+ items  
            { minQty: 20, discount: 10 },  // 10% off for 20+ items
            { minQty: 10, discount: 5 }    // 5% off for 10+ items
        ];
        
        for (const tier of discountTiers) {
            if (quantity >= tier.minQty) {
                discountPercent = tier.discount;
                break;
            }
        }
        
        const finalPrice = discountPercent > 0 ? basePrice * (1 - discountPercent / 100) : basePrice;
        
        console.log('🎯 Discount result:', {
            quantity: quantity,
            discountPercent: discountPercent,
            originalPrice: basePrice,
            finalPrice: finalPrice,
            savings: basePrice - finalPrice
        });
        
        return {
            discount: discountPercent,
            finalPrice: finalPrice,
            originalPrice: basePrice,
            savings: basePrice - finalPrice
        };
    }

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
                    📝 Custom Color: ${escapeHtml(item.custom_color_details)}
                </div>`;
        } else if (!item.is_custom_color && item.general_customization) {
            specialRequest = `
                <div style="font-size: 11px; color: #8B4513; margin-bottom: 6px; font-style: italic; background: #f9f7f4; padding: 4px 8px; border-radius: 4px;">
                    📝 Special Request: ${escapeHtml(item.general_customization)}
                </div>`;
        }

        let discountMessage = '';
        if (item.wholesale_discount > 0) {
            discountMessage = `
                <div style="background: #e6f3ff; color: #3498db; font-size: 12px; font-weight: bold; padding: 4px 8px; border-radius: 4px; margin-bottom: 6px;">
                    📦 Bulk discount: ${item.wholesale_discount}% OFF
                </div>
            `;
        }

        // Calculate unit price display (with or without discount)
        let priceDisplay;
        if (item.wholesale_discount > 0) {

            //  <div style="text-decoration: line-through; color: #999; font-size: 12px;">
            //         ₱${Math.round(item.product_price)}
            //     </div>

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
                    ${specialRequest}
                    ${discountMessage}
                    ${priceDisplay}
                    <div class="cart-item-controls" style="display: flex; justify-content: space-between; align-items: center;">
                        <div class="quantity-control" style="display: flex; align-items: center; gap: 8px; background: #f5f5f5; border-radius: 6px; padding: 2px;">
                            <button onclick="window.updateItemQuantity(${item.cart_item_id}, ${item.quantity - 1})"
                                ${item.quantity <= 1 ? 'disabled' : ''}
                                style="width: 28px; height: 28px; border: none; background: ${item.quantity <= 1 ? '#ccc' : '#654321'}; color: white; border-radius: 4px;">
                                -
                            </button>
                            <input type="number" value="${item.quantity}" min="1" max="${item.stock_available}"
                                onchange="window.updateItemQuantity(${item.cart_item_id}, this.value)"
                                style="width: 50px; text-align: center; border: 1px solid #ddd; border-radius: 4px; padding: 4px;">
                            <button onclick="window.updateItemQuantity(${item.cart_item_id}, ${item.quantity + 1})"
                                ${item.quantity >= item.stock_available ? 'disabled' : ''}
                                style="width: 28px; height: 28px; border: none; background: ${item.quantity >= item.stock_available ? '#ccc' : '#654321'}; color: white; border-radius: 4px;">
                                +
                            </button>
                        </div>
                        <button onclick="window.removeCartItem(${item.cart_item_id})" 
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

    function removeCartItem(cartItemId) {
        if (!confirm('Remove this item from your cart?')) return;
        
        log(`🗑️ Removing item ${cartItemId}`);
        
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
                cartData.selectedItems.delete(cartItemId);
                loadCartItems();
                loadCartCount();
                showToast('🗑️ Item removed', 'success');
            } else {
                throw new Error(data.message);
            }
        })
        .catch(error => {
            console.error('❌ Remove item error:', error);
            showToast('❌ ' + error.message, 'error');
        });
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
        console.log('Setting up checkout button...');
        
        setTimeout(() => {
            const checkoutBtn = document.getElementById('btnCheckout');
            
            if (checkoutBtn) {
                const newCheckoutBtn = checkoutBtn.cloneNode(true);
                checkoutBtn.parentNode.replaceChild(newCheckoutBtn, checkoutBtn);
                
                newCheckoutBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    
                    console.log('🛒 Checkout button clicked from cart!');
                    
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
                    
                    console.log('✅ Cart items converted to checkout format with discount details:', window.checkoutItems);
                    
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
    // SECTION 9: ORDER PROCESSING SYSTEM
    // =====================================================
    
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
        
        // FIXED: Add proper validation and fallbacks for prices
        const originalPrice = parseFloat(item.original_price) || parseFloat(item.product_price) || 0;
        const finalPrice = parseFloat(item.product_price) || originalPrice || 0;
        const quantity = parseInt(item.quantity) || 1;
        const itemTotal = parseFloat(item.item_subtotal) || (finalPrice * quantity);
        
        // Validate that we have valid numbers
        if (isNaN(originalPrice) || isNaN(finalPrice) || isNaN(quantity)) {
            console.error('Invalid price data for item:', item);
            console.log('Parsed values:', { originalPrice, finalPrice, quantity });
            // Skip this item or use defaults
            return;
        }
        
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
        
        // FIXED: Ensure we have valid numbers before displaying prices
        let priceDisplay;
        if (wholesaleDiscount > 0 && originalPrice > finalPrice) {
            priceDisplay = `
                <div class="cart-item-price" style="font-weight: 700; font-size: 16px; color: #28a745; margin-bottom: 8px;">
                    ₱${Math.round(finalPrice).toLocaleString()}
                </div>
                <div style="text-decoration: line-through; color: #999; font-size: 12px;">
                    ₱${Math.round(originalPrice).toLocaleString()}
                </div>
            `;
        } else {
            priceDisplay = `
                <div class="cart-item-price" style="font-weight: 700; font-size: 16px; color: #654321; margin-bottom: 8px;">
                    ₱${Math.round(finalPrice).toLocaleString()}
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
    
    // FIXED: Ensure subtotal is a valid number
    if (isNaN(subtotal) || subtotal < 0) {
        console.error('Invalid subtotal calculated:', subtotal);
        subtotal = 0;
    }
    
    container.innerHTML = html;
    updateCheckoutTotals(subtotal);
}

    function updateSimplifiedCheckoutTotals(subtotal) {
        const subtotalEl = document.getElementById('checkoutSubtotal');
        const totalEl = document.getElementById('checkoutTotal');
        
        if (subtotalEl) subtotalEl.textContent = `₱${subtotal.toFixed(2)}`;
        if (totalEl) totalEl.textContent = `₱${subtotal.toFixed(2)}`;
        
        const savingsEl = document.getElementById('checkoutSavings');
        if (savingsEl) {
            savingsEl.style.display = 'none';
        }
    }

    function placeOrder() {
        console.log('Starting place order process...');

        const itemsToOrder = window.checkoutItems || [];
        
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
        const buyerId = window.currentBuyerId || window.currentUserId || window.buyerId || 
                       document.querySelector('meta[name="buyer-id"]')?.content || 
                       document.querySelector('[data-buyer-id]')?.dataset.buyerId || '1';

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
                if (typeof checkoutItems !== 'undefined') {
                    checkoutItems = [];
                }

                setTimeout(() => {
                    window.location.reload();
                }, 500);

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

        setupLocationEventListeners();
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
    // SECTION 18: GLOBAL EXPORTS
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
    window.removeCartItem = removeCartItem;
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
            
            // Or if you want to keep the element but make it empty
            // element.textContent = '';
            // element.style.fontSize = '12px';
            // element.style.color = '#666';
            // element.style.marginTop = '4px';
            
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
    // SECTION 5: PRODUCT MODAL INTEGRATION
    // =====================================================
    
    // function openProductModal(element) {
    //     console.log('Opening product modal for element:', element);
        
    //     try {
    //         const data = element.dataset;
            
    //         window.currentProduct = {
    //             id: data.productId || '',
    //             name: data.productName || 'Unknown Product',
    //             images: parseJSON(data.productImages, []),
    //             price: parseFloat(data.productPrice) || 0,
    //             sale: parseFloat(data.productSale) || 0,
    //             rating: parseFloat(data.productRating) || 0,
    //             sales: parseInt(data.productSales) || 0,
    //             description: data.productDescription || 'No description available',
    //             sizes: parseJSON(data.productSizes, []),
    //             colors: parseJSON(data.productColors, []),
    //             material: data.productMaterial || 'Not specified',
    //             stock: parseInt(data.productStock) || 0,
                
    //             sellerId: parseInt(data.sellerId) || null,
    //             sellerName: data.sellerName || '',
    //             sellerFirstname: data.sellerFirstname || '',
    //             sellerLastname: data.sellerLastname || '',
    //             sellerMiddleinitial: data.sellerMiddleinitial || '',
    //             sellerImage: data.sellerImage || '',
    //             sellerContact: data.sellerContact || '',
    //             sellerAddress: data.sellerAddress || ''
    //         };
            
    //         console.log('Extracted seller data:', {
    //             sellerId: window.currentProduct.sellerId,
    //             sellerName: window.currentProduct.sellerName,
    //             sellerFirstname: window.currentProduct.sellerFirstname,
    //             sellerLastname: window.currentProduct.sellerLastname,
    //             sellerContact: window.currentProduct.sellerContact
    //         });
            
    //         if (!window.currentProduct.sellerId) {
    //             console.warn('Product has no seller ID');
    //         }
            
    //         if (typeof processProductImages === 'function') {
    //             processProductImages();
    //         }
            
    //         if (typeof fillModalData === 'function') {
    //             fillModalData();
    //         }
            
    //         if (typeof showProductModal === 'function') {
    //             showProductModal();
    //         }
            
    //         console.log('Product modal opened successfully');
            
    //     } catch (error) {
    //         console.error('Product modal error:', error);
    //         if (typeof showModalToast === 'function') {
    //             showModalToast('Failed to open product details. Please try again.', 'error');
    //         }
    //     }
    // }
    
    // function fillModalData() {
    //     console.log('Filling modal with data...');
        
    //     try {
    //         const nameEl = document.getElementById('modalProductName');
    //         if (nameEl && window.currentProduct) {
    //             nameEl.textContent = window.currentProduct.name;
    //         }
            
    //         const descEls = document.querySelectorAll('#modalProductDescription');
    //         descEls.forEach(el => {
    //             if (el && window.currentProduct) {
    //                 el.textContent = window.currentProduct.description;
    //             }
    //         });
            
    //         const materialEl = document.getElementById('modalMaterial');
    //         if (materialEl && window.currentProduct) {
    //             materialEl.textContent = window.currentProduct.material;
    //         }
            
    //         if (typeof updatePricing === 'function') updatePricing();
    //         if (typeof updateRating === 'function') updateRating();
    //         if (typeof updateImages === 'function') updateImages();
    //         if (typeof updateColorOptionsWithCustom === 'function') updateColorOptionsWithCustom();
    //         if (typeof updateSizeOptions === 'function') updateSizeOptions();
    //         if (typeof updateStock === 'function') updateStock();
    //         if (typeof setupCustomizationBox === 'function') setupCustomizationBox();
    //         if (typeof setupQuantityInput === 'function') setupQuantityInput();
            
    //         updateSellerInfoInModal();
            
    //         console.log('Modal data filled successfully');
            
    //     } catch (error) {
    //         console.error('Fill modal data error:', error);
    //     }
    // }
    
    // =====================================================
    // SECTION 6: UTILITY FUNCTIONS
    // =====================================================
    
    function parseJSON(jsonString, fallback = []) {
        try {
            return jsonString ? JSON.parse(jsonString) : fallback;
        } catch (error) {
            console.warn('JSON parse error:', error);
            return fallback;
        }
    }
    
    function showToast(message, type = 'info') {
        if (typeof window.showToast === 'function') {
            window.showToast(message, type);
        } else {
            console.log(`Toast (${type}): ${message}`);
        }
    }
    
    // =====================================================
    // SECTION 7: TESTING FUNCTIONS
    // =====================================================
    
    function quickSellerTest() {
        console.log('=== QUICK SELLER TEST ===');
        
        const firstCard = document.querySelector('[data-product-id]');
        if (!firstCard) {
            console.log('❌ No product cards found');
            return;
        }
        
        console.log('Testing first product card...');
        console.log('Product:', firstCard.dataset.productName);
        console.log('Seller ID:', firstCard.dataset.sellerId);
        console.log('Seller Name:', firstCard.dataset.sellerName);
        console.log('Seller First Name:', firstCard.dataset.sellerFirstname);
        console.log('Seller Last Name:', firstCard.dataset.sellerLastname);
        
        if (firstCard.dataset.sellerId && (firstCard.dataset.sellerName || firstCard.dataset.sellerFirstname)) {
            console.log('✅ Seller data looks good!');
            console.log('Try clicking on a product to test the modal.');
        } else {
            console.log('❌ Seller data is missing or incomplete.');
            console.log('Check your PHP backend and database query.');
        }
        
        console.log('=== END QUICK SELLER TEST ===');
    }
    
    function testSellerDataIntegration() {
        console.log('=== SELLER DATA INTEGRATION TEST ===');
        
        const productCards = document.querySelectorAll('[data-product-id]');
        console.log(`Found ${productCards.length} product cards`);
        
        let cardsWithSellerData = 0;
        let cardsWithoutSellerData = 0;
        
        productCards.forEach((card, index) => {
            if (index < 5) {
                const sellerId = card.dataset.sellerId;
                const sellerName = card.dataset.sellerName;
                const sellerFirstname = card.dataset.sellerFirstname;
                const sellerLastname = card.dataset.sellerLastname;
                
                console.log(`Card ${index + 1}:`, {
                    productId: card.dataset.productId,
                    sellerId: sellerId,
                    sellerName: sellerName,
                    sellerFirstname: sellerFirstname,
                    sellerLastname: sellerLastname,
                    hasSellerData: !!(sellerId && (sellerName || sellerFirstname))
                });
                
                if (sellerId && (sellerName || sellerFirstname)) {
                    cardsWithSellerData++;
                } else {
                    cardsWithoutSellerData++;
                }
            }
        });
        
        console.log(`Cards with seller data: ${cardsWithSellerData}`);
        console.log(`Cards without seller data: ${cardsWithoutSellerData}`);
        
        const modalElements = {
            sellerName: document.getElementById('modalSellerName'),
            sellerContact: document.getElementById('modalSellerContact'),
            sellerImage: document.getElementById('modalSellerImage'),
            sellerInitials: document.getElementById('modalSellerInitials'),
            messageBtn: document.querySelector('.btn-message'),
            viewShopBtn: document.querySelector('.btn-view-shop')
        };
        
        Object.entries(modalElements).forEach(([key, element]) => {
            console.log(`${key}: ${element ? 'Found' : 'Missing'}`);
        });
        
        const hasSellerData = cardsWithSellerData > 0;
        const hasModalElements = modalElements.sellerName && modalElements.sellerContact;
        
        console.log('=== TEST SUMMARY ===');
        console.log(`✅ Seller data in product cards: ${hasSellerData ? 'PASS' : 'FAIL'}`);
        console.log(`✅ Modal elements present: ${hasModalElements ? 'PASS' : 'FAIL'}`);
        console.log(`✅ Functions available: ${typeof openSellerShop === 'function' ? 'PASS' : 'FAIL'}`);
        
        if (hasSellerData && hasModalElements) {
            console.log('🎉 Seller data integration appears to be working correctly!');
        } else {
            console.log('⚠️ There are issues with seller data integration.');
        }
        
        console.log('=== END SELLER DATA INTEGRATION TEST ===');
    }
    
    function testKnownSellers() {
        console.log('=== TESTING KNOWN SELLERS FROM DATABASE ===');
        
        const knownSellers = [
            { id: 1, username: 'kochi', firstname: 'kochi', lastname: 'noynay' },
            { id: 2, username: 'keiira', firstname: 'keiira', lastname: 'akach' },
            { id: 3, username: 'kendrew', firstname: 'kendrew', lastname: 'joklat' },
            { id: 4, username: 'diane', firstname: 'diane', lastname: 'jhones' }
        ];
        
        console.log('Known sellers in your database:', knownSellers);
        
        const productCards = document.querySelectorAll('[data-product-id]');
        const foundSellers = new Set();
        
        productCards.forEach(card => {
            const sellerId = parseInt(card.dataset.sellerId);
            const sellerName = card.dataset.sellerName;
            
            if (sellerId) {
                foundSellers.add(sellerId);
                const knownSeller = knownSellers.find(s => s.id === sellerId);
                if (knownSeller) {
                    console.log(`✅ Found product for seller ${knownSeller.username} (ID: ${sellerId})`);
                    console.log(`   Product: ${card.dataset.productName}`);
                    console.log(`   Seller name in HTML: ${sellerName}`);
                }
            }
        });
        
        console.log('Seller IDs found in products:', Array.from(foundSellers));
        
        knownSellers.forEach(seller => {
            if (!foundSellers.has(seller.id)) {
                console.log(`⚠️ No products found for seller ${seller.username} (ID: ${seller.id})`);
            }
        });
        
        console.log('=== END KNOWN SELLERS TEST ===');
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
    // window.openProductModal = openProductModal;
    // window.fillModalData = fillModalData;
    
    // Test functions
    // window.quickSellerTest = quickSellerTest;
    // window.testSellerDataIntegration = testSellerDataIntegration;
    // window.testKnownSellers = testKnownSellers;
    
    // console.log('Complete seller information system loaded successfully');
    
    // Auto-run quick test when page loads
    // document.addEventListener('DOMContentLoaded', function() {
    //     setTimeout(() => {
    //         console.log('🔍 Running automatic seller data check...');
    //         quickSellerTest();
    //         console.log('💡 Available test functions:');
    //         console.log('  - quickSellerTest()');
    //         console.log('  - testSellerDataIntegration()');
    //         console.log('  - testKnownSellers()');
    //     }, 2000);
    // });
    
})();