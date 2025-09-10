let currentProduct = null;
let currentImageIndex = 0;
let currentImageArray = [];  // Array to store all the images

// Function to open the product modal and populate it with product data
function openProductModal(element) {
    console.log('Opening modal for element:', element);

    // Extract product data from the clicked element's data attributes
    const productData = {
        id: element.dataset.productId || '',
        name: element.dataset.productName || 'Unknown Product',
        image: element.dataset.productImage || '',
        images: element.dataset.productImage ? element.dataset.productImage.split(',') : [], // All images
        price: parseFloat(element.dataset.productPrice) || 0,
        sale: element.dataset.productSale ? parseFloat(element.dataset.productSale) : null,
        rating: parseFloat(element.dataset.productRating) || 0,
        sales: parseInt(element.dataset.productSales) || 0,
        description: element.dataset.productDescription || '',
        sizes: element.dataset.productSize ? element.dataset.productSize.split(',') : [],  // Sizes as an array
        color: element.dataset.productColor ? element.dataset.productColor.split(',') : [], // Colors as an array
        material: element.dataset.productMaterial || '' // Extract shoe_material
    };

    // Filter out invalid images (e.g., empty strings or non-existent images)
    currentImageArray = productData.images.filter(image => image.trim() !== "");

    currentProduct = productData;
    const modal = document.getElementById('productModal');

    if (!modal) {
        console.error('Modal element not found!');
        return;
    }

    // Update modal content with actual product data
    updateModalContent(productData);

    // Show modal with animation
    modal.style.display = 'flex';  // Set display to flex when opening modal
    document.body.style.overflow = 'hidden'; // Prevent body scroll when modal is open

    requestAnimationFrame(() => {
        modal.classList.add('show');  // Add the 'show' class to animate
    });
}

// Function to update the modal content with product data
function updateModalContent(productData) {
    console.log('Updating modal content with:', productData);

    // Update product name
    const nameElement = document.getElementById('modalProductName');
    if (nameElement) {
        nameElement.textContent = productData.name;
    }

    // Update main product image
    const imageElement = document.getElementById('mainProductImage');
    if (imageElement) {
        imageElement.src = currentImageArray[currentImageIndex] || ''; // Default to the first image in the array
        imageElement.alt = productData.name;
    }

    // Update product description
    updateModalDescription(productData);

    // Update rating and sales information
    updateModalRating(productData.rating, productData.sales);

    // Update pricing
    updateModalPricing(productData.price, productData.sale);

    // Update sizes dynamically
    updateSizeOptions(productData.sizes);

    // Update material
    const materialElement = document.getElementById('modalMaterial');
    if (materialElement) {
        materialElement.textContent = productData.material; // Display shoe_material
    }

    // Handle images
    updateThumbnails(currentImageArray);
    handleImageNavigation(currentImageArray);

    // Update quantity selector
    updateQuantitySelector();

    // Update color options dynamically
    updateColorOptions(productData.color);
}

// Function to update the product description in the modal
function updateModalDescription(productData) {
    const descriptionElement = document.getElementById('modalProductDescription');
    if (descriptionElement && productData.description) {
        descriptionElement.innerHTML = `<p>${productData.description}</p>`;
    }
}

// Function to update rating and sales information
function updateModalRating(rating, sales) {
    console.log('Updating rating:', rating, 'sales:', sales);

    const starsContainer = document.getElementById('modalStars');
    if (starsContainer) {
        let starsHtml = '';
        const fullStars = Math.floor(rating);
        const hasHalfStar = rating % 1 >= 0.5;

        for (let i = 0; i < 5; i++) {
            if (i < fullStars) {
                starsHtml += '★';
            } else if (i === fullStars && hasHalfStar) {
                starsHtml += '★'; // Half-star logic if needed
            } else {
                starsHtml += '☆';
            }
        }

        starsContainer.innerHTML = starsHtml;
    }

    const ratingInfoElement = document.getElementById('modalRatingText');
    if (ratingInfoElement) {
        ratingInfoElement.textContent = `${sales} Reviews | ${sales} Sold`;
    }
}

// Function to update pricing in the modal
function updateModalPricing(price, salePrice) {
    const currentPriceElement = document.getElementById('modalCurrentPrice');
    const originalPriceElement = document.getElementById('originalPrice');

    if (!currentPriceElement) {
        console.error('modalCurrentPrice element not found!');
        return;
    }

    if (salePrice && salePrice < price && salePrice > 0) {
        const discountedPrice = price - (price * salePrice); // Applying the discount
        currentPriceElement.textContent = `₱ ${discountedPrice.toFixed(2)}`;

        if (originalPriceElement) {
            originalPriceElement.textContent = `₱ ${price.toFixed(2)}`;
            originalPriceElement.style.display = 'inline';
        }
    } else {
        currentPriceElement.textContent = `₱ ${price.toFixed(2)}`;
        if (originalPriceElement) {
            originalPriceElement.style.display = 'none';
        }
    }
}

// Function to update size options dynamically in the modal
function updateSizeOptions(sizes) {
    const sizeOptionsContainer = document.getElementById('sizeOptions');

    if (sizes && sizes.length > 0) {
        sizeOptionsContainer.innerHTML = sizes.map(size => 
            `<div class="size-option" onclick="selectSize(this)"><span>${size}</span></div>`
        ).join('');
    }
}

// Function to update the thumbnails in the modal based on the product images
function updateThumbnails(images) {
    const thumbnailsContainer = document.querySelector('.thumbnail-images');

    // Clear existing thumbnails and add new ones
    thumbnailsContainer.innerHTML = ''; // Clear all existing thumbnails

    images.forEach((image, index) => {
        const thumbnail = document.createElement('div');
        thumbnail.classList.add('thumbnail');
        thumbnail.style.backgroundImage = `url(${image})`;
        thumbnail.style.backgroundSize = 'cover';
        thumbnail.style.backgroundPosition = 'center';
        thumbnail.onclick = () => setActiveImage(index);
        thumbnailsContainer.appendChild(thumbnail);
    });
}

// Function to enable/disable image navigation depending on the number of images
function handleImageNavigation(images) {
    const prevButton = document.querySelector('.nav-btn.prev');
    const nextButton = document.querySelector('.nav-btn.next');
    const thumbnailsContainer = document.querySelector('.thumbnail-images');

    // If there's only one image, disable navigation buttons and hide thumbnails
    if (images.length <= 1) {
        prevButton.style.display = 'none';
        nextButton.style.display = 'none';
        thumbnailsContainer.style.display = 'none'; // Hide thumbnails
    } else {
        prevButton.style.display = 'block';
        nextButton.style.display = 'block';
        thumbnailsContainer.style.display = 'flex'; // Show thumbnails
    }
}

// Update the image on thumbnail click
function updateImageIndicators() {
    document.querySelectorAll('.thumbnail').forEach((indicator, index) => {
        indicator.classList.toggle('active', index === currentImageIndex);
    });

    const imageElement = document.getElementById('mainProductImage');
    if (imageElement && currentImageArray.length > 0) {
        imageElement.src = currentImageArray[currentImageIndex]; // Update the main image
    }
}

// Function to handle image navigation
function previousImage() {
    currentImageIndex = (currentImageIndex - 1 + currentImageArray.length) % currentImageArray.length;
    updateImageIndicators();
}

function nextImage() {
    currentImageIndex = (currentImageIndex + 1) % currentImageArray.length;
    updateImageIndicators();
}

function setActiveImage(index) {
    currentImageIndex = index;
    updateImageIndicators();
}

// Function to handle quantity change (Shopee-like input)
function validateQuantity(input) {
    let value = parseInt(input.value);

    // Ensure value is within range (1 to 99)
    if (value < 1) {
        input.value = 1;
    } else if (value > 99) {
        input.value = 99;
    }
}

function increaseQuantity() {
    const qtyInput = document.getElementById('quantity');
    let currentValue = parseInt(qtyInput.value) || 1;
    if (currentValue < 99) {
        qtyInput.value = currentValue + 1;
    }
}

function decreaseQuantity() {
    const qtyInput = document.getElementById('quantity');
    let currentValue = parseInt(qtyInput.value) || 1;
    if (currentValue > 1) {
        qtyInput.value = currentValue - 1;
    }
}

// Function to update the quantity selector in the modal
function updateQuantitySelector() {
    const quantityInput = document.getElementById('quantity');
    quantityInput.value = 1;  // Default to 1
}

// Function to update color options dynamically
function updateColorOptions(colors) {
    const colorOptionsContainer = document.getElementById('colorOptions');
    if (colorOptionsContainer && colors && colors.length > 0) {
        // Clear existing colors and add new ones
        colorOptionsContainer.innerHTML = '';

        colors.forEach(color => {
            const colorOption = document.createElement('div');
            colorOption.classList.add('color-option');
            colorOption.style.backgroundColor = color;  // Set color as background
            colorOption.onclick = () => selectColor(colorOption);  // Set color on click
            colorOptionsContainer.appendChild(colorOption);
        });
    }
}

// Function to select color
function selectColor(element) {
    const colorOptions = document.querySelectorAll('.color-option');
    colorOptions.forEach(option => {
        option.classList.remove('selected');
    });
    element.classList.add('selected');
}

// Function to close the product modal
function closeProductModal() {
    const modal = document.getElementById('productModal');
    modal.classList.remove('show');

    setTimeout(() => {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
        currentProduct = null;
        currentImageIndex = 0;
        currentImageArray = [];
    }, 300);
}
