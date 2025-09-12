// Global variables
let selectedColors = [];
let selectedSizes = [];
// let currentDeleteId = null;
let currentModalImages = [];
let currentImageIndex = 0;
let currentModalItemId = null;
let existingImagesToKeep = [];

// Initialize the page when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    initializeEventListeners();
    initializeSearch();
    initializeEditFormSubmission();
    initializeAlerts();
});

/**
 * Initialize all event listeners
 */
function initializeEventListeners() {
    initializeColorSelection();
    initializeSizeSelection();
    initializeImageUpload();
    initializeFormSubmission();
    initializeModalEvents();
    initializeSearch();
}

/**
 * Item Details Modal Functions
 */
function openItemDetailsModal(itemId) {
    fetch(`get_item.php?shoe_id=${itemId}`)
        .then(res => {
            if (!res.ok) {
                throw new Error(`HTTP error! Status: ${res.status}`);
            }
            return res.json();
        })
        .then(data => {
            populateItemDetailsModal(data);
            const modal = document.getElementById('itemDetailsModal');
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            currentModalItemId = itemId;
        })
        .catch(err => {
            console.error('Error fetching item details:', err);
            showNotification('Failed to load item details. Please try again.', 'error');
        });
}

function populateItemDetailsModal(item) {
    // Set basic info
    document.getElementById('modalItemTitle').textContent = item.shoe_name;
    document.getElementById('modalItemName').textContent = item.shoe_name;
    document.getElementById('modalDescription').textContent = item.shoe_description || 'No description available';
    document.getElementById('modalMaterials').textContent = item.shoe_material || 'No materials specified';
    
    // Set status badge
    const statusBadge = document.getElementById('modalItemStatus');
    statusBadge.textContent = item.shoe_status;
    statusBadge.className = `item-status-badge status-${item.shoe_status.toLowerCase()}`;
    
    // Set price info
    const originalPrice = parseFloat(item.shoe_price);
    const salePercentage = parseFloat(item.shoe_sale) || 0;

    if (salePercentage > 0) {
        // Calculate discount amount and final price
        const discountAmount = originalPrice * (salePercentage / 100);
        const finalPrice = originalPrice - discountAmount;
    
        document.getElementById('modalItemPrice').textContent = `₱${Math.round(finalPrice).toLocaleString()}`;
        document.getElementById('modalOriginalPrice').textContent = `₱${originalPrice.toLocaleString()}`;
        document.getElementById('modalSalePercentage').textContent = `${salePercentage}% OFF`;
        document.getElementById('modalSaleInfo').style.display = 'flex';
    } else {
        document.getElementById('modalItemPrice').textContent = `₱${originalPrice.toLocaleString()}`;
        document.getElementById('modalSaleInfo').style.display = 'none';
    }

    // Set details
    document.getElementById('modalCategory').textContent = item.shoe_category?.toUpperCase() || 'Not specified';
    document.getElementById('modalType').textContent = item.shoe_type || 'Not specified';
    document.getElementById('modalStock').textContent = `${item.shoe_stock} pieces`;
    document.getElementById('modalShipping').textContent = `₱${parseFloat(item.shipping_fee || 0).toLocaleString()}`;
    document.getElementById('modalWholesale').textContent = `₱${parseFloat(item.wholesale_price || 0).toLocaleString()}`;
    
    // Handle images
    try {
        const images = JSON.parse(item.shoe_image) || [];
        currentModalImages = images;
        currentImageIndex = 0;
        
        if (images.length > 0) {
            updateModalImages();
        } else {
            document.getElementById('modalMainImage').src = 'images/placeholder.jpg';
            document.getElementById('modalImageThumbnails').innerHTML = '<p>No images available</p>';
        }
    } catch (e) {
        console.error('Error parsing images:', e);
        document.getElementById('modalMainImage').src = 'images/placeholder.jpg';
        document.getElementById('modalImageThumbnails').innerHTML = '<p>Error loading images</p>';
    }
    
    // Handle colors
    try {
        const colors = JSON.parse(item.shoe_color) || [];
        const colorsContainer = document.getElementById('modalColors');
        
        if (colors.length > 0) {
            colorsContainer.innerHTML = colors.map(color => 
                `<div class="color-display-item" style="background-color: ${color}" title="${color}"></div>`
            ).join('');
        } else {
            colorsContainer.innerHTML = '<p>No colors specified</p>';
        }
    } catch (e) {
        console.error('Error parsing colors:', e);
        document.getElementById('modalColors').innerHTML = '<p>Error loading colors</p>';
    }
    
    // Handle sizes
    try {
        const sizes = JSON.parse(item.shoe_size) || [];
        const sizesContainer = document.getElementById('modalSizes');
        
        if (sizes.length > 0) {
            sizesContainer.innerHTML = sizes.map(size => 
                `<span class="size-display-item">${size}</span>`
            ).join('');
        } else {
            sizesContainer.innerHTML = '<p>No sizes specified</p>';
        }
    } catch (e) {
        console.error('Error parsing sizes:', e);
        document.getElementById('modalSizes').innerHTML = '<p>Error loading sizes</p>';
    }
}

function updateModalImages() {
    if (currentModalImages.length === 0) return;
    
    // Update main image
    document.getElementById('modalMainImage').src = currentModalImages[currentImageIndex];
    
    // Update thumbnails
    const thumbnailsContainer = document.getElementById('modalImageThumbnails');
    thumbnailsContainer.innerHTML = currentModalImages.map((image, index) => 
        `<div class="thumbnail ${index === currentImageIndex ? 'active' : ''}" onclick="selectImage(${index})">
            <img src="${image}" alt="Thumbnail ${index + 1}">
        </div>`
    ).join('');
    
    // Show/hide navigation buttons
    const prevBtn = document.querySelector('.prev-btn');
    const nextBtn = document.querySelector('.next-btn');
    
    if (currentModalImages.length <= 1) {
        prevBtn.style.display = 'none';
        nextBtn.style.display = 'none';
    } else {
        prevBtn.style.display = 'flex';
        nextBtn.style.display = 'flex';
        prevBtn.disabled = currentImageIndex === 0;
        nextBtn.disabled = currentImageIndex === currentModalImages.length - 1;
    }
}

function selectImage(index) {
    currentImageIndex = index;
    updateModalImages();
}

function previousImage() {
    if (currentImageIndex > 0) {
        currentImageIndex--;
        updateModalImages();
    }
}

function nextImage() {
    if (currentImageIndex < currentModalImages.length - 1) {
        currentImageIndex++;
        updateModalImages();
    }
}

function closeItemDetailsModal() {
    const modal = document.getElementById('itemDetailsModal');
    modal.classList.add('hidden');
    document.body.style.overflow = '';
    currentModalItemId = null;
    currentModalImages = [];
    currentImageIndex = 0;
}

function editItemFromModal() {
    if (currentModalItemId) {
        closeItemDetailsModal();
        editItem(currentModalItemId);
    }
}

/**
 * Color selection functionality
 */
function initializeColorSelection() {
    const colorOptions = document.querySelectorAll('.color-option');
    colorOptions.forEach(option => {
        option.addEventListener('click', function() {
            const color = this.dataset.color;
            
            if (this.classList.contains('selected')) {
                // Deselect color
                this.classList.remove('selected');
                selectedColors = selectedColors.filter(c => c !== color);
            } else {
                // Select color
                this.classList.add('selected');
                selectedColors.push(color);
            }
            
            console.log('Selected colors:', selectedColors);
        });
    });
}

/**
 * Size selection functionality
 */
function initializeSizeSelection() {
    const sizeOptions = document.querySelectorAll('.size-option');
    sizeOptions.forEach(option => {
        option.addEventListener('click', function() {
            const size = this.dataset.size;
            
            if (this.classList.contains('selected')) {
                // Deselect size
                this.classList.remove('selected');
                selectedSizes = selectedSizes.filter(s => s !== size);
            } else {
                // Select size
                this.classList.add('selected');
                selectedSizes.push(size);
            }
            
            console.log('Selected sizes:', selectedSizes);
        });
    });
}

/**
 * Image upload functionality
 */
function initializeImageUpload() {
    const imageInput = document.getElementById('imageInput');
    if (!imageInput) return;
    
    imageInput.addEventListener('change', function(e) {
        handleImageUpload(e, 'imagePreview', 'imageInput');
    });
    
    // Initialize edit form image upload
    const editImageInput = document.getElementById('editImageInput');
    if (editImageInput) {
        editImageInput.addEventListener('change', function(e) {
            handleImageUpload(e, 'editImagePreview', 'editImageInput', true);
        });
    }
}

/**
 * Handle image upload for both add and edit forms
 */
function handleImageUpload(event, previewId, inputId, isEdit = false) {
    const input = document.getElementById(inputId);
    const preview = document.getElementById(previewId);
    
    if (!input || !preview) return;
    
    // Get current files
    let files = Array.from(event.target.files);
    
    // Get existing images count if in edit mode
    let existingCount = 0;
    if (isEdit) {
        existingCount = existingImagesToKeep.length;

        // Clear only new image previews, keep existing ones
        const newImagePreviews = preview.querySelectorAll('.new-image');
        newImagePreviews.forEach(el => el.remove());
    } else {
        // If not in edit mode, clear preview completely
        preview.innerHTML = '';
    }
    
    // Calculate total images (existing + new)
    const totalImages = existingCount + files.length;
    
    // Check if exceeding limit
    if (totalImages > 9) {
        showNotification(`You can upload a maximum of 9 images. You have ${existingCount} existing images.`, 'warning');
        // Trim file list to fit limit
        const allowedNew = 9 - existingCount;
        files = files.slice(0, allowedNew);
    }
    
    // If there are no new files after checking limits, return
    if (files.length === 0) {
        return;
    }
    
    // Process files
    files.forEach((file, index) => {
        // Validate file type
        if (!file.type.match('image.*')) {
            showNotification('Please select only image files', 'error');
            return;
        }
        
        // Validate file size (5MB max)
        if (file.size > 5 * 1024 * 1024) {
            showNotification('Image size should be less than 5MB', 'error');
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(e) {
            const div = document.createElement('div');
            div.className = isEdit ? 'image-preview-item new-image' : 'image-preview-item';
            
            const actualIndex = isEdit ? existingCount + index + 1 : index + 1;
            
            div.innerHTML = `
                <img src="${e.target.result}" alt="Image ${actualIndex}">
                <div class="image-index">#${actualIndex}</div>
                ${isEdit ? '<span class="image-label">New</span>' : ''}
                <button type="button" onclick="${isEdit ? 'removeNewEditImage' : 'removeImage'}(${index})" title="Remove image">
                    <i class="fas fa-times"></i>
                </button>
            `;
            preview.appendChild(div);
        };
        reader.readAsDataURL(file);
    });
    
    // Update slots and counter
    updateImageCounter(isEdit ? 'editImageCount' : null, isEdit ? 'editUploadSlots' : null, existingCount + files.length);
}

/**
 * Update the image counter and slots display
 */
function updateImageCounter(counterId = null, slotsId = null, count = 0) {
    // Update count text
    const counterElem = document.querySelector(counterId ? `#${counterId}` : '.image-count');
    if (counterElem) {
        counterElem.textContent = `(${count}/9)`;
    }
    
    // Update slots
    const slotsContainer = document.querySelector(slotsId ? `#${slotsId}` : '.upload-slots');
    if (slotsContainer) {
        const slots = slotsContainer.querySelectorAll('.slot');
        slots.forEach((slot, i) => {
            if (i < count) {
                slot.classList.add('filled');
            } else {
                slot.classList.remove('filled');
            }
        });
    }
    
    // Update class on upload area
    const uploadArea = document.querySelector(counterId ? 
        `#${counterId}`.replace('Count', '') : '#uploadArea');
    
    if (uploadArea) {
        if (count >= 9) {
            uploadArea.classList.add('limit-reached');
        } else {
            uploadArea.classList.remove('limit-reached');
        }
    }
}

/**
 * Remove image from preview and file input
 */
function removeImage(index) {
    const input = document.getElementById('imageInput');
    if (!input) return;
    
    const dt = new DataTransfer();
    const files = Array.from(input.files);
    
    // Remove the file at the specified index
    files.splice(index, 1);
    
    // Re-add remaining files to input
    files.forEach(file => dt.items.add(file));
    input.files = dt.files;
    
    // Update preview
    const preview = document.getElementById('imagePreview');
    if (preview) {
        // Remove all previews
        preview.innerHTML = '';
        
        // Regenerate previews for remaining files
        files.forEach((file, i) => {
            const reader = new FileReader();
            reader.onload = function(e) {
                const div = document.createElement('div');
                div.className = 'image-preview-item';
                div.innerHTML = `
                    <img src="${e.target.result}" alt="Image ${i+1}">
                    <div class="image-index">#${i+1}</div>
                    <button type="button" onclick="removeImage(${i})" title="Remove image">
                        <i class="fas fa-times"></i>
                    </button>
                `;
                preview.appendChild(div);
            };
            reader.readAsDataURL(file);
        });
    }
    
    // Update counter and slots
    updateImageCounter(null, null, files.length);
}

/**
 * Remove image from edit form preview and file input
 */
function removeEditImage(index) {
    const input = document.getElementById('editImageInput');
    if (!input) return;
    
    const dt = new DataTransfer();
    const files = Array.from(input.files);
    
    // Remove the file
    files.splice(index, 1);
    
    // Re-add remaining files
    files.forEach(file => dt.items.add(file));
    input.files = dt.files;
    
    // Get existing images count
    const preview = document.getElementById('editImagePreview');
    if (!preview) return;
    
    const existingImagesCount = preview.querySelectorAll('.existing-image').length;
    
    // Remove all new image previews
    const newImages = preview.querySelectorAll('.new-image');
    newImages.forEach(img => img.remove());
    
    // Regenerate previews for remaining new files
    files.forEach((file, i) => {
        const reader = new FileReader();
        reader.onload = function(e) {
            const div = document.createElement('div');
            div.className = 'image-preview-item new-image';
            div.innerHTML = `
                <img src="${e.target.result}" alt="New Image ${i+1}">
                <div class="image-index">#${existingImagesCount + i + 1}</div>
                <span class="image-label">New</span>
                <button type="button" onclick="removeEditImage(${i})" title="Remove image">
                    <i class="fas fa-times"></i>
                </button>
            `;
            preview.appendChild(div);
        };
        reader.readAsDataURL(file);
    });
    
    // Update counter and slots
    updateImageCounter('editImageCount', 'editUploadSlots', existingImagesCount + files.length);
}

/**
 * Form submission handling
 */
function initializeFormSubmission() {
    const addItemForm = document.getElementById('addItemForm');
    if (!addItemForm) return;
    
    addItemForm.addEventListener('submit', function(e) {
        // Validate form
        if (!validateForm()) {
            e.preventDefault();
            return;
        }
        
        // Add selected colors and sizes to form
        addHiddenInputs();
        
        // Show loading state
        const submitButton = this.querySelector('button[type="submit"]');
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating...';
        }
        
        console.log('Form submitted with:', {
            colors: selectedColors,
            sizes: selectedSizes
        });
    });
}

/**
 * Validate form fields
 */
function validateForm() {
    const form = document.getElementById('addItemForm');
    if (!form) return false;
    
    const required = form.querySelectorAll('[required]');
    let isValid = true;
    
    required.forEach(field => {
        if (!field.value.trim()) {
            showFieldError(field, 'This field is required');
            isValid = false;
        } else {
            clearFieldError(field);
        }
    });
    
    // Validate at least one color is selected
    if (selectedColors.length === 0) {
        showNotification('Please select at least one color', 'error');
        isValid = false;
    }
    
    // Validate at least one size is selected
    if (selectedSizes.length === 0) {
        showNotification('Please select at least one size', 'error');
        isValid = false;
    }
    
    return isValid;
}

/**
 * Add hidden inputs for colors and sizes
 */
function addHiddenInputs() {
    const form = document.getElementById('addItemForm');
    if (!form) return;
    
    // Remove existing hidden inputs
    const existingInputs = form.querySelectorAll('input[name="colors[]"], input[name="sizes[]"]');
    existingInputs.forEach(input => input.remove());
    
    // Add color inputs
    selectedColors.forEach(color => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'colors[]';
        input.value = color;
        form.appendChild(input);
    });
    
    // Add size inputs
    selectedSizes.forEach(size => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'sizes[]';
        input.value = size;
        form.appendChild(input);
    });
}

/**
 * Show field error
 */
function showFieldError(field, message) {
    clearFieldError(field);
    
    field.classList.add('error');
    const errorDiv = document.createElement('div');
    errorDiv.className = 'field-error';
    errorDiv.textContent = message;
    field.parentNode.appendChild(errorDiv);
}

/**
 * Clear field error
 */
function clearFieldError(field) {
    field.classList.remove('error');
    const existingError = field.parentNode.querySelector('.field-error');
    if (existingError) {
        existingError.remove();
    }
}

/**
 * Form edit submission handling
 */
function initializeEditFormSubmission() {
    const editItemForm = document.getElementById('editItemForm');
    if (!editItemForm) return;
    
    editItemForm.addEventListener('submit', function(e) {
        let keepExistingImagesInput = this.querySelector('input[name="keep_existing_images"]');
        if (!keepExistingImagesInput) {
            keepExistingImagesInput = document.createElement('input');
            keepExistingImagesInput.type = 'hidden';
            keepExistingImagesInput.name = 'keep_existing_images';
            this.appendChild(keepExistingImagesInput);
        }
        keepExistingImagesInput.value = JSON.stringify(existingImagesToKeep);
        
        // Validate form
        if (!validateEditForm()) {
            e.preventDefault();
            return;
        }
        
        // Add selected colors and sizes to form
        addEditHiddenInputs();
        
        // Show loading state
        const submitButton = this.querySelector('button[type="submit"]');
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
        }
        console.log('Updating item with existing images to keep:', existingImagesToKeep);
    });
    
    // PUT THE ENHANCED EDIT FORM IMAGE UPLOAD CODE HERE:
    const editImageInput = document.getElementById('editImageInput');
    if (editImageInput) {
        editImageInput.addEventListener('change', function(e) {
            const files = Array.from(e.target.files);
            const existingCount = existingImagesToKeep.length;
            const maxNew = 9 - existingCount;
            
            if (files.length > maxNew) {
                showNotification(`You can only upload ${maxNew} more images (${existingCount} existing images)`, 'warning');
                // Trim files to allowed amount
                const dt = new DataTransfer();
                files.slice(0, maxNew).forEach(file => dt.items.add(file));
                this.files = dt.files;
                return;
            }
            
            handleImageUpload(e, 'editImagePreview', 'editImageInput', true);
        });
    }
}

function validateEditForm() {
    const form = document.getElementById('editItemForm');
    if (!form) return false;
    
    const required = form.querySelectorAll('[required]');
    let isValid = true;
    
    required.forEach(field => {
        if (!field.value.trim()) {
            showFieldError(field, 'This field is required');
            isValid = false;
        } else {
            clearFieldError(field);
        }
    });
    
    // Validate at least one color is selected
    if (selectedColors.length === 0) {
        showNotification('Please select at least one color', 'error');
        isValid = false;
    }
    
    // Validate at least one size is selected
    if (selectedSizes.length === 0) {
        showNotification('Please select at least one size', 'error');
        isValid = false;
    }
    
    return isValid;
}

function addEditHiddenInputs() {
    const form = document.getElementById('editItemForm');
    if (!form) return;
    
    // Remove existing hidden inputs
    const existingInputs = form.querySelectorAll('input[name="colors[]"], input[name="sizes[]"]');
    existingInputs.forEach(input => input.remove());
    
    // Add color inputs
    selectedColors.forEach(color => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'colors[]';
        input.value = color;
        form.appendChild(input);
    });
    
    // Add size inputs
    selectedSizes.forEach(size => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'sizes[]';
        input.value = size;
        form.appendChild(input);
    });
}

/**
 * Modal event handlers
 */
function initializeModalEvents() {
    // Close modal when clicking outside
    const modals = document.querySelectorAll('.modal-overlay');
    modals.forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                closeAllModals();
            }
        });
    });
    
    // Close modal with escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeAllModals();
        }
    });
}

/**
 * Search functionality
 */
function initializeSearch() {
    const searchInput = document.getElementById('searchInput');
    if (!searchInput) return;
    
    let searchTimeout;
    
    searchInput.addEventListener('input', function(e) {
        clearTimeout(searchTimeout);
        
        // Debounce search
        searchTimeout = setTimeout(() => {
            performSearch(e.target.value);
        }, 300);
    });
}

/**
 * Perform search filtering
 */
function performSearch(searchTerm) {
    const items = document.querySelectorAll('.item-card');
    const normalizedSearch = searchTerm.toLowerCase().trim();
    
    let visibleCount = 0;
    
    items.forEach(item => {
        const itemName = item.dataset.name || '';
        const itemText = item.textContent.toLowerCase();
        
        const isVisible = !normalizedSearch || 
                         itemName.includes(normalizedSearch) || 
                         itemText.includes(normalizedSearch);
        
        item.style.display = isVisible ? 'flex' : 'none';
        if (isVisible) visibleCount++;
    });
    
    // Update items count
    updateItemsCount(visibleCount, searchTerm);
    
    console.log(`Search: "${searchTerm}" - ${visibleCount} items found`);
}

/**
 * Update items count display
 */
function updateItemsCount(count, searchTerm = '') {
    const countElement = document.querySelector('.items-count');
    if (!countElement) return;
    
    const baseText = searchTerm ? `Search Results (${count})` : `My Items (${count})`;
    countElement.textContent = baseText;
}

/**
 * Modal management functions
 */
function openAddItemModal() {
    const modal = document.getElementById('addItemModal');
    if (!modal) return;
    
    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    
    // Focus on first input
    const firstInput = modal.querySelector('input[type="text"]');
    if (firstInput) {
        setTimeout(() => firstInput.focus(), 100);
    }
    
    console.log('Add item modal opened');
}

function closeAddItemModal() {
    const modal = document.getElementById('addItemModal');
    if (!modal) return;
    
    modal.classList.add('hidden');
    document.body.style.overflow = '';
    
    resetForm();
    console.log('Add item modal closed');
}

/**
 * Toggle item status
 */
function toggleItemStatus(itemId, currentStatus) {
    const modal = document.getElementById('statusModal');
    const statusItemId = document.getElementById('statusItemId');
    const statusMessage = document.getElementById('statusModalMessage');
    const currentStatusBadge = document.getElementById('currentStatusBadge');
    const confirmButton = document.getElementById('confirmStatusButton');
    
    if (!modal || !statusItemId || !statusMessage || !currentStatusBadge || !confirmButton) {
        console.error('Required elements not found');
        return;
    }
    
    // Set the item ID in the form
    statusItemId.value = itemId;
    
    // Update modal content based on current status
    const newStatus = currentStatus === 'Active' ? 'Inactive' : 'Active';
    statusMessage.textContent = `Are you sure you want to ${currentStatus === 'Active' ? 'deactivate' : 'activate'} this item?`;
    
    // Update status badge in modal
    currentStatusBadge.textContent = currentStatus;
    currentStatusBadge.className = `status-badge status-${currentStatus.toLowerCase()}`;
    
    // Update confirm button text
    confirmButton.textContent = currentStatus === 'Active' ? 'Deactivate' : 'Activate';
    confirmButton.className = `btn ${currentStatus === 'Active' ? 'btn-warning' : 'btn-success'}`;
    
    // Show the modal
    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    
    console.log(`Status toggle modal opened for item ${itemId}, current status: ${currentStatus}`);
}

/**
 * Close status modal
 */
function closeStatusModal() {
    const modal = document.getElementById('statusModal');
    if (!modal) return;
    
    modal.classList.add('hidden');
    document.body.style.overflow = '';
    
    console.log('Status modal closed');
}

function closeAllModals() {
    closeAddItemModal();
    closeStatusModal();
    closeItemDetailsModal();
    closeEditItemModal();
}

/**
 * Reset form to initial state
 */
function resetForm() {
    const form = document.getElementById('addItemForm');
    if (!form) return;
    
    // Reset form fields
    form.reset();
    
    // Clear selections
    selectedColors = [];
    selectedSizes = [];
    
    // Remove selected classes
    document.querySelectorAll('.color-option.selected').forEach(el => {
        el.classList.remove('selected');
    });
    
    document.querySelectorAll('.size-option.selected').forEach(el => {
        el.classList.remove('selected');
    });
    
    // Clear image preview
    const preview = document.getElementById('imagePreview');
    if (preview) {
        preview.innerHTML = '';
    }
    
    // Clear field errors
    form.querySelectorAll('.error').forEach(field => {
        clearFieldError(field);
    });
    
    // Reset submit button
    const submitButton = form.querySelector('button[type="submit"]');
    if (submitButton) {
        submitButton.disabled = false;
        submitButton.innerHTML = '<i class="fas fa-plus"></i> Create Item';
    }
    
    console.log('Form reset');
}

/**
 * Item management functions EDIT - STATUS
 */
function editItem(itemId) {
    const itemCard = document.querySelector(`.item-card[data-id="${itemId}"]`);
    if (!itemCard) return;

    // Use correct path - in the same directory
    fetch(`get_item.php?shoe_id=${itemId}`)
        .then(res => {
            if (!res.ok) {
                throw new Error(`HTTP error! Status: ${res.status}`);
            }
            return res.json();
        })
        .then(data => {
            console.log("Item data:", data); // Debug: Log the data
            
            // Basic fields
            document.getElementById('editShoeId').value = data.shoe_id;
            document.getElementById('editName').value = data.shoe_name;
            document.getElementById('editDescription').value = data.shoe_description;
            document.getElementById('editMaterial').value = data.shoe_material;
            document.querySelector('#editItemForm select[name="category"]').value = data.shoe_category;
            document.querySelector('#editItemForm select[name="type"]').value = data.shoe_type;
            document.querySelector('#editItemForm input[name="price"]').value = data.shoe_price;
            document.querySelector('#editItemForm input[name="stock"]').value = data.shoe_stock;
            document.querySelector('#editItemForm input[name="sale"]').value = data.shoe_sale;
            document.querySelector('#editItemForm input[name="shipping_fee"]').value = data.shipping_fee;
            document.querySelector('#editItemForm input[name="wholesale_price"]').value = data.wholesale_price;

            // Colors and Sizes (JSON format)
            let colors = [];
            try { 
                colors = JSON.parse(data.shoe_color); 
            } catch(e) {
                console.error("Error parsing colors:", e);
            }
            
            let sizes = [];
            try { 
                sizes = JSON.parse(data.shoe_size); 
            } catch(e) {
                console.error("Error parsing sizes:", e);
            }

            selectedColors = Array.isArray(colors) ? colors : [];
            selectedSizes = Array.isArray(sizes) ? sizes.map(String) : [];
            
            // Update color options in the UI
            document.querySelectorAll('#editItemModal .color-option').forEach(option => {
                const color = option.getAttribute('data-color');
                if (selectedColors.includes(color)) {
                    option.classList.add('selected');
                } else {
                    option.classList.remove('selected');
                }
            });
            
            // Update size options in the UI
            document.querySelectorAll('#editItemModal .size-option').forEach(option => {
                const size = option.getAttribute('data-size');
                if (selectedSizes.includes(size)) {
                    option.classList.add('selected');
                } else {
                    option.classList.remove('selected');
                }
            });

            // ENHANCED IMAGE HANDLING
            const imagePreview = document.querySelector('#editItemModal #editImagePreview');
            if (imagePreview) {
                imagePreview.innerHTML = '';
                
                try {
                    const images = JSON.parse(data.shoe_image) || [];
                    existingImagesToKeep = [...images]; // Initialize with all existing images
                    
                    if (images.length > 0) {
                        images.forEach((imagePath, index) => {
                            const div = document.createElement('div');
                            div.className = 'image-preview-item existing-image';
                            div.setAttribute('data-image-path', imagePath);
                            div.innerHTML = `
                                <img src="${imagePath}" alt="Existing Image ${index + 1}">
                                <div class="image-index">#${index + 1}</div>
                                <span class="image-label">Current</span>
                                <button type="button" class="remove-existing-btn" onclick="removeExistingImage('${imagePath}', this)" title="Remove image">
                                    <i class="fas fa-times"></i>
                                </button>
                            `;
                            imagePreview.appendChild(div);
                        });
                    } else {
                        imagePreview.innerHTML = '<p class="no-images">No images available</p>';
                    }
                } catch (e) {
                    console.error("Error parsing image data:", e);
                    imagePreview.innerHTML = '<p class="error-message">Error loading images</p>';
                }
            }

            openEditItemModal();
        })
        .catch(err => {
            console.error('Error fetching item data:', err);
            showNotification('Failed to load item data. Please try again.', 'error');
        });
}

// Function to remove existing images
function removeExistingImage(imagePath, buttonElement) {
    // Remove from keep list
    existingImagesToKeep = existingImagesToKeep.filter(path => path !== imagePath);
    
    // Remove from UI with animation
    const imageItem = buttonElement.closest('.image-preview-item');
    if (imageItem) {
        imageItem.style.opacity = '0';
        imageItem.style.transform = 'scale(0.8)';
        
        setTimeout(() => {
            imageItem.remove();
            updateExistingImagesDisplay();
        }, 300);
    }
    
    console.log('Removed existing image:', imagePath);
    showNotification('Image marked for removal', 'info');
}

// Update existing images display after removal
function updateExistingImagesDisplay() {
    const container = document.getElementById('editImagePreview');
    if (!container) return;
    
    const remainingImages = container.querySelectorAll('.existing-image');
    
    if (remainingImages.length === 0 && container.querySelectorAll('.new-image').length === 0) {
        container.innerHTML = '<p class="no-images">No images</p>';
    } else {
        // Re-index remaining images
        remainingImages.forEach((imageItem, index) => {
            const indexElement = imageItem.querySelector('.image-index');
            if (indexElement) {
                indexElement.textContent = `#${index + 1}`;
            }
        });
    }
}

// Remove new images in edit mode (enhanced version)
function removeNewEditImage(index) {
    const input = document.getElementById('editImageInput');
    if (!input) return;
    
    const dt = new DataTransfer();
    const files = Array.from(input.files);
    
    files.splice(index, 1);
    files.forEach(file => dt.items.add(file));
    input.files = dt.files;
    
    // Refresh preview
    const event = new Event('change', { bubbles: true });
    input.dispatchEvent(event);
}

// =====
function openEditItemModal() {
    const modal = document.getElementById('editItemModal');
    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function closeEditItemModal() {
    const modal = document.getElementById('editItemModal');
    modal.classList.add('hidden');
    document.body.style.overflow = '';
}


// Alert management functions
function initializeAlerts() {
    // Auto-hide alerts after 3 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            if (alert && alert.parentElement) {
                closeAlert(alert.id);
            }
        }, 3000);
    });
}

function closeAlert(alertId) {
    const alert = document.getElementById(alertId);
    if (!alert) return;
    
    alert.classList.add('alert-closing');
    
    setTimeout(() => {
        if (alert && alert.parentElement) {
            alert.remove();
        }
    }, 300);
}

/**
 * Show notification to user
 */
function showNotification(message, type = 'info', duration = 3000) {
    // Remove existing notifications of the same type to prevent stacking
    const existingNotifications = document.querySelectorAll(`.notification-${type}`);
    existingNotifications.forEach(notification => {
        if (notification.parentElement) {
            notification.remove();
        }
    });

    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <i class="fas fa-${getNotificationIcon(type)}"></i>
            <span>${message}</span>
        </div>
        <button class="notification-close" onclick="closeNotification(this.parentElement)">
            <i class="fas fa-times"></i>
        </button>
    `;
    
    // Add progress bar
    const progressBar = document.createElement('div');
    progressBar.className = 'notification-progress';
    notification.appendChild(progressBar);
    
    // Add to page
    document.body.appendChild(notification);

    // Animate in
    setTimeout(() => {
        notification.classList.add('show');
    }, 100);

    // Auto remove after specified duration
    setTimeout(() => {
        closeNotification(notification);
    }, duration);
    
    console.log(`Notification: ${type} - ${message}`);
    return notification;
}

function closeNotification(notification) {
    if (!notification || !notification.parentElement) return;
    
    notification.classList.add('hiding');
    
    setTimeout(() => {
        if (notification.parentElement) {
            notification.remove();
        }
    }, 300);
}

/**
 * Get icon for notification type
 */
function getNotificationIcon(type) {
    const icons = {
        success: 'check-circle',
        error: 'exclamation-circle',
        warning: 'exclamation-triangle',
        info: 'info-circle'
    };
    return icons[type] || 'info-circle';
}

/**
 * Utility functions
 */
function formatPrice(price) {
    return new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP'
    }).format(price);
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Export functions for global access (if needed)
window.MyItemsApp = {
    openAddItemModal,
    closeAddItemModal,
    editItem,
    removeImage,
    openItemDetailsModal,
    closeItemDetailsModal
};