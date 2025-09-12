// Global variables for modal functionality
let currentProductData = null;
let currentImageIndex = 0;
let productImages = [];

document.addEventListener('DOMContentLoaded', () => {
    // Modal Elements
    const profileModal = document.getElementById("profileModal");
    const updateAccountModal = document.getElementById("updateAccountModal");
    const productModal = document.getElementById("productModal");

    // Button Elements
    const editButton = document.getElementById("editButton");
    const saveButton = document.getElementById("saveButton");
    const closeModal = document.getElementById("closeModal");
    const closeUpdateModal = document.getElementById("closeUpdateModal");
    const backButton = document.getElementById("backButton");

    // Event listener for opening the Profile Modal
    if (editButton) {
        editButton.addEventListener('click', () => {
            updateAccountModal.style.display = "block";
        });
    }

    // Event listener for closing the Profile Modal
    if (closeModal) {
        closeModal.addEventListener('click', () => {
            profileModal.style.display = "none";
        });
    }

    // Event listener for closing the Update Account Modal
    if (closeUpdateModal) {
        closeUpdateModal.addEventListener('click', () => {
            updateAccountModal.style.display = "none";
        });
    }

    // Event listener for the Back button inside the Update Account Modal
    if (backButton) {
        backButton.addEventListener('click', () => {
            updateAccountModal.style.display = "none";
            profileModal.style.display = "block";
        });
    }

    // Event listener for saving the updated details
    if (saveButton) {
        saveButton.addEventListener('click', () => {
            const firstName = document.getElementById("firstName").value;
            const lastName = document.getElementById("lastName").value;
            const address = document.getElementById("address").value;
            const contactNumber = document.getElementById("contactNumber").value;
            const email = document.getElementById("email").value;

            // You can add more validation or send the data to the server here (using AJAX)
            console.log({
                firstName,
                lastName,
                address,
                contactNumber,
                email
            });

            // Close the update modal and return to the profile modal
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
        if (productModal && event.target === productModal) {
            closeProductModal();
        }
    });

    // Close modal with ESC key
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            if (productModal && productModal.style.display === 'block') {
                closeProductModal();
            }
        }
    });
});

// ====== PRODUCT MODAL FUNCTIONS ======

// Function to open product modal - ENHANCED VERSION
function openProductModal(productData) {
    console.log('Opening modal with data:', productData); // Debug log
    
    const productModal = document.getElementById('productModal');
    if (!productModal) {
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
    
    // If no images, use placeholder
    if (productImages.length === 0) {
        productImages = ['./images/placeholder.jpg'];
    }
    
    console.log('Processed images:', productImages); // Debug log
    
    populateModalData(productData);
    
    // Show modal with animation
    productModal.style.display = 'block';
    productModal.classList.add('show');
    document.body.style.overflow = 'hidden'; // Prevent body scroll when modal is open
    
    console.log('Modal should be visible now'); // Debug log
}

// Function to close product modal
function closeProductModal() {
    const productModal = document.getElementById('productModal');
    if (!productModal) return;
    
    productModal.classList.remove('show');
    
    // Wait for animation to complete before hiding
    setTimeout(() => {
        productModal.style.display = 'none';
        document.body.style.overflow = 'auto'; // Restore body scroll
    }, 300);
    
    currentProductData = null;
    currentImageIndex = 0;
    productImages = [];
}

// Function to populate modal with product data - ENHANCED VERSION
function populateModalData(product) {
    console.log('Populating modal with product:', product); // Debug log
    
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
    const modalSoldQuantity = document.getElementById('modalSoldQuantity');
    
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
        console.log('Material set to:', modalMaterial.textContent); // Debug log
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
    
    // Update rating (placeholder for now)
    if (modalRatingValue) modalRatingValue.textContent = product.average_rating ? parseFloat(product.average_rating).toFixed(1) : '0.0';
    if (modalRatingText) modalRatingText.textContent = `${product.total_sales_quantity || 0} Sold`;
    // UPDATE: Add stock and sold quantity display
    if (modalStockQuantity) {
        const stockQuantity = parseInt(product.shoe_stock) || 0;
        modalStockQuantity.textContent = stockQuantity;
        
        // Update quantity input max value based on stock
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
        
        // Add visual indicator for low stock
        const stockElement = modalStockQuantity.parentElement;
        if (stockElement) {
            stockElement.classList.remove('low-stock', 'out-of-stock');
            if (stockQuantity === 0) {
                stockElement.classList.add('out-of-stock');
            } else if (stockQuantity <= 5) {
                stockElement.classList.add('low-stock');
            }
        }
    }
    
    if (modalSoldQuantity) {
        modalSoldQuantity.textContent = parseInt(product.shoe_sold) || 0;
    }
    
    // Update images
    updateModalImages();
    
    // Update colors - ENHANCED
    updateColorOptions(product.shoe_color);
    
    // Update sizes - ENHANCED
    updateSizeOptions(product.shoe_size);
}

// Function to update modal images
function updateModalImages() {
    const mainImage = document.getElementById('mainProductImage');
    const thumbnailContainer = document.getElementById('thumbnailContainer');
    
    if (!mainImage) {
        console.error('Main image element not found');
        return;
    }
    
    // Update main image
    mainImage.src = productImages[currentImageIndex];
    mainImage.onerror = function() {
        this.src = './images/placeholder.jpg';
    };
    
    if (!thumbnailContainer) {
        console.error('Thumbnail container not found');
        return;
    }
    
    // Update thumbnails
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
    
    // Show/hide navigation buttons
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

// Function to update color options - ENHANCED VERSION
function updateColorOptions(colorJson) {
    const colorContainer = document.getElementById('colorOptions');
    if (!colorContainer) {
        console.error('Color container not found');
        return;
    }
    
    colorContainer.innerHTML = '';
    
    console.log('Processing colors:', colorJson); // Debug log
    
    // Check if colorJson is valid and not undefined/null
    if (!colorJson || colorJson === 'undefined' || colorJson === 'null' || colorJson === undefined || colorJson === null) {
        colorContainer.innerHTML = '<span style="color: #666; font-style: italic;">No colors available</span>';
        return;
    }
    
    try {
        let colors = [];
        
        // Handle if it's already an array or needs to be parsed
        if (typeof colorJson === 'string') {
            colors = JSON.parse(colorJson);
        } else if (Array.isArray(colorJson)) {
            colors = colorJson;
        } else {
            colors = [];
        }
        
        console.log('Parsed colors:', colors); // Debug log
        
        if (!Array.isArray(colors) || colors.length === 0) {
            colorContainer.innerHTML = '<span style="color: #666; font-style: italic;">No colors specified</span>';
            return;
        }
        
        colors.forEach((color, index) => {
            const colorOption = document.createElement('div');
            colorOption.className = 'color-option';
            colorOption.style.backgroundColor = color;
            colorOption.title = color;
            colorOption.onclick = function() {
                // Remove active class from all color options
                document.querySelectorAll('.color-option').forEach(opt => opt.classList.remove('active'));
                // Add active class to clicked option
                this.classList.add('active');
            };
            colorContainer.appendChild(colorOption);
        });
        
        // Select first color by default
        if (colors.length > 0) {
            const firstColor = colorContainer.firstChild;
            if (firstColor) {
                firstColor.classList.add('active');
            }
        }
    } catch (e) {
        console.error('Error parsing colors:', e);
        colorContainer.innerHTML = '<span style="color: #ff6b6b;">Error loading colors</span>';
    }
}

// Function to update size options - ENHANCED VERSION
function updateSizeOptions(sizeJson) {
    const sizeContainer = document.getElementById('sizeOptions');
    if (!sizeContainer) {
        console.error('Size container not found');
        return;
    }
    
    sizeContainer.innerHTML = '';
    
    console.log('Processing sizes:', sizeJson); // Debug log
    
    // Check if sizeJson is valid and not undefined/null
    if (!sizeJson || sizeJson === 'undefined' || sizeJson === 'null' || sizeJson === undefined || sizeJson === null) {
        sizeContainer.innerHTML = '<span style="color: #666; font-style: italic;">No sizes available</span>';
        return;
    }
    
    try {
        let sizes = [];
        
        // Handle if it's already an array or needs to be parsed
        if (typeof sizeJson === 'string') {
            sizes = JSON.parse(sizeJson);
        } else if (Array.isArray(sizeJson)) {
            sizes = sizeJson;
        } else {
            sizes = [];
        }
        
        console.log('Parsed sizes:', sizes); // Debug log
        
        if (!Array.isArray(sizes) || sizes.length === 0) {
            sizeContainer.innerHTML = '<span style="color: #666; font-style: italic;">No sizes specified</span>';
            return;
        }
        
        // Sort sizes numerically
        sizes.sort((a, b) => parseFloat(a) - parseFloat(b));
        
        sizes.forEach(size => {
            const sizeOption = document.createElement('div');
            sizeOption.className = 'size-option';
            sizeOption.textContent = size;
            sizeOption.onclick = function() {
                // Remove active class from all size options
                document.querySelectorAll('.size-option').forEach(opt => {
                    opt.classList.remove('active');
                });
                // Add active class to clicked option
                this.classList.add('active');
            };
            sizeContainer.appendChild(sizeOption);
        });
    } catch (e) {
        console.error('Error parsing sizes:', e);
        sizeContainer.innerHTML = '<span style="color: #ff6b6b;">Error loading sizes</span>';
    }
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

// Enhanced quantity validation function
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
    
    // Show stock warning if user tries to exceed available stock
    if (value >= availableStock && availableStock > 0) {
        showStockWarning(`Only ${availableStock} items available in stock.`);
    }
}

// Enhanced quantity increase function
function increaseQuantity() {
    const qtyInput = document.getElementById('quantity');
    if (!qtyInput || !currentProductData) return;
    
    const currentValue = parseInt(qtyInput.value) || 1;
    const availableStock = parseInt(currentProductData.shoe_stock) || 0;
    const maxQuantity = Math.min(99, availableStock);
    
    if (availableStock === 0) {
        showStockWarning('This item is out of stock.');
        return;
    }
    
    if (currentValue < maxQuantity) {
        qtyInput.value = currentValue + 1;
    } else {
        showStockWarning(`Only ${availableStock} items available in stock.`);
    }
}

// Enhanced quantity decrease function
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

// Helper function to show stock warnings
function showStockWarning(message) {
    // Remove existing warning if any
    const existingWarning = document.querySelector('.stock-warning');
    if (existingWarning) {
        existingWarning.remove();
    }
    
    // Create and show new warning
    const warning = document.createElement('div');
    warning.className = 'stock-warning';
    warning.textContent = message;
    warning.style.cssText = `
        color: #ff6b6b;
        font-size: 12px;
        margin-top: 5px;
        padding: 5px;
        background: #ffe6e6;
        border-radius: 4px;
        border: 1px solid #ffcccc;
    `;
    
    const qtyGroup = document.querySelector('.quantity-controls');
    if (qtyGroup && qtyGroup.parentElement) {
        qtyGroup.parentElement.appendChild(warning);
        
        // Auto-remove warning after 3 seconds
        setTimeout(() => {
            if (warning.parentElement) {
                warning.remove();
            }
        }, 3000);
    }
}

// Cart and purchase functions - ENHANCED VERSION
function addToCart() {
    if (!currentProductData) return;
    
    const selectedColor = document.querySelector('.color-option.active');
    const selectedSize = document.querySelector('.size-option.active');
    const quantity = document.getElementById('quantity').value;
    const specialRequests = document.querySelector('.customization-input').value;
    
    if (!selectedColor) {
        alert('Please select a color');
        return;
    }
    
    if (!selectedSize) {
        alert('Please select a size');
        return;
    }
    
    // Check stock availability
    const requestedQuantity = parseInt(quantity);
    const availableStock = parseInt(currentProductData.shoe_stock);
    
    if (requestedQuantity > availableStock) {
        alert(`Sorry, only ${availableStock} items available in stock.`);
        return;
    }
    
    // Prepare cart data
    const cartData = {
        product_id: currentProductData.shoe_id,
        product_name: currentProductData.shoe_name,
        seller_id: currentProductData.seller_id,
        color: selectedColor.style.backgroundColor,
        size: selectedSize.textContent,
        quantity: requestedQuantity,
        price: calculateFinalPrice(currentProductData),
        special_requests: specialRequests,
        user: 'krisha2203', // This should come from session
        shipping_fee: currentProductData.shipping_fee || 0
    };
    
    console.log('Adding to cart:', cartData);

    alert('Product added to cart!');
    closeProductModal();
}

function buyNow() {
    if (!currentProductData) return;
    
    const selectedColor = document.querySelector('.color-option.active');
    const selectedSize = document.querySelector('.size-option.active');
    const quantity = document.getElementById('quantity').value;
    const specialRequests = document.querySelector('.customization-input').value;
    
    if (!selectedColor) {
        alert('Please select a color');
        return;
    }
    
    if (!selectedSize) {
        alert('Please select a size');
        return;
    }
    
    // Check stock availability
    const requestedQuantity = parseInt(quantity);
    const availableStock = parseInt(currentProductData.shoe_stock);
    
    if (requestedQuantity > availableStock) {
        alert(`Sorry, only ${availableStock} items available in stock.`);
        return;
    }
    
    // Prepare order data
    const orderData = {
        product_id: currentProductData.shoe_id,
        product_name: currentProductData.shoe_name,
        seller_id: currentProductData.seller_id,
        color: selectedColor.style.backgroundColor,
        size: selectedSize.textContent,
        quantity: requestedQuantity,
        price: calculateFinalPrice(currentProductData),
        special_requests: specialRequests,
        user: 'krisha2203', // This should come from session
        shipping_fee: currentProductData.shipping_fee || 0,
        total: (calculateFinalPrice(currentProductData) * requestedQuantity) + parseFloat(currentProductData.shipping_fee || 0)
    };
    
    console.log('Buy now clicked for:', orderData);
    
    // Here you would typically redirect to checkout page with order data
    // For now, just show message
    alert('Redirecting to checkout...');
    
    // Example of how to redirect to checkout:
    // window.location.href = 'checkout.php?data=' + encodeURIComponent(JSON.stringify(orderData));
}

// Helper function to calculate final price with sale discount
function calculateFinalPrice(product) {
    const originalPrice = parseFloat(product.shoe_price) || 0;
    const salePercentage = parseFloat(product.shoe_sale) || 0;
    
    if (salePercentage > 0) {
        const discountAmount = originalPrice * (salePercentage / 100);
        return Math.round(originalPrice - discountAmount);
    }
    
    return originalPrice;
}

// Make functions globally available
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