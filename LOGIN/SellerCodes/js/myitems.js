// Global variables
let selectedColors = [];
let selectedSizes = [];
let currentDeleteId = null;

// Initialize the page when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    initializeEventListeners();
    initializeSearch();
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
        const files = Array.from(e.target.files).slice(0, 9); // Limit to 9 images
        const preview = document.getElementById('imagePreview');
        
        if (!preview) return;
        
        preview.innerHTML = '';
        
        files.forEach((file, index) => {
            // Validate file type
            if (!file.type.startsWith('image/')) {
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
                div.className = 'image-preview-item';
                div.innerHTML = `
                    <img src="${e.target.result}" alt="Preview ${index + 1}">
                    <button type="button" onclick="removeImage(${index})" title="Remove image">
                        <i class="fas fa-times"></i>
                    </button>
                `;
                preview.appendChild(div);
            };
            reader.readAsDataURL(file);
        });
        
        console.log(`${files.length} images selected`);
    });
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
    
    // Trigger change event to update preview
    input.dispatchEvent(new Event('change'));
    
    console.log(`Image ${index + 1} removed`);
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

function openDeleteModal(itemId) {
    const modal = document.getElementById('deleteModal');
    const deleteIdInput = document.getElementById('deleteItemId');
    
    if (!modal || !deleteIdInput) return;
    
    currentDeleteId = itemId;
    deleteIdInput.value = itemId;
    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    
    console.log(`Delete modal opened for item ${itemId}`);
}

function closeDeleteModal() {
    const modal = document.getElementById('deleteModal');
    if (!modal) return;
    
    modal.classList.add('hidden');
    document.body.style.overflow = '';
    currentDeleteId = null;
    
    console.log('Delete modal closed');
}

function closeAllModals() {
    closeAddItemModal();
    closeDeleteModal();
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
 * Item management functions
 */
function editItem(itemId) {
    // TODO: Implement edit functionality
    console.log(`Edit item ${itemId}`);
    showNotification('Edit functionality coming soon!', 'info');
}

function deleteItem(itemId) {
    openDeleteModal(itemId);
}

/**
 * Show notification to user
 */
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <i class="fas fa-${getNotificationIcon(type)}"></i>
        <span>${message}</span>
        <button onclick="this.parentElement.remove()">
            <i class="fas fa-times"></i>
        </button>
    `;
    
    // Add to page
    document.body.appendChild(notification);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (notification.parentElement) {
            notification.remove();
        }
    }, 5000);
    
    console.log(`Notification: ${type} - ${message}`);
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

// Add some CSS for notifications and field errors
const additionalStyles = `
<style>
.field-error {
    color: #d32f2f;
    font-size: 12px;
    margin-top: 5px;
}

.form-input.error,
.form-select.error {
    border-color: #d32f2f;
}

.notification {
    position: fixed;
    top: 20px;
    right: 20px;
    background: white;
    padding: 15px 20px;
    border-radius: 8px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.15);
    display: flex;
    align-items: center;
    gap: 10px;
    z-index: 1001;
    min-width: 300px;
    animation: slideInRight 0.3s ease-out;
}

.notification-success { border-left: 4px solid #4caf50; }
.notification-error { border-left: 4px solid #f44336; }
.notification-warning { border-left: 4px solid #ff9800; }
.notification-info { border-left: 4px solid #2196f3; }

.notification button {
    background: none;
    border: none;
    cursor: pointer;
    color: #999;
    margin-left: auto;
}

@keyframes slideInRight {
    from {
        opacity: 0;
        transform: translateX(100%);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}
</style>
`;

// Inject additional styles
document.head.insertAdjacentHTML('beforeend', additionalStyles);

// Export functions for global access (if needed)
window.MyItemsApp = {
    openAddItemModal,
    closeAddItemModal,
    editItem,
    deleteItem,
    removeImage,
    closeDeleteModal
};