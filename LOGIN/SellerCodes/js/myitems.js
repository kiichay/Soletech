// Global variables
let selectedColors = [];
let selectedSizes = [];
let currentModalImages = [];
let currentImageIndex = 0;
let currentModalItemId = null;
let existingImagesToKeep = [];

// Color mapping object for JavaScript
const colorMapping = {
    '#000000': 'Black',
    '#DCDCDC': 'Grey',
    '#FFFFFF': 'White',
    '#10B981': 'Green',
    '#f1e421ff': 'Yellow',
    '#ee9b1eff': 'Orange',
    '#c4b388': 'Khaki',
    '#EBCB90': 'Beige',
    '#654320': 'Brown',
    '#592309': 'Mahogany',
    '#8B5CF6': 'Purple',
    '#EC4899': 'Pink',
    '#3B82F6': 'Blue',
    '#123458': 'Navy',
    '#E62727': 'Red',
    '#660B05': 'Maroon'
};

// Reverse mapping for converting names back to hex
const nameToHexMapping = Object.fromEntries(
    Object.entries(colorMapping).map(([hex, name]) => [name, hex])
);

// Pagination variables
let currentPage = 1;
let itemsPerPage = 5;
let allItems = [];
let filteredItems = [];

// Initialize the page when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    initializeEventListeners();
    initializeSearch();
    initializeEditFormSubmission();
    initializeAlerts();
    initializeWholesaleTiers();
    initializePagination();
    initializeCustomColors();
    enhanceEditFunction();
});

let customColors = [];

// Initialize custom colors functionality
function initializeCustomColors() {
    // Set up event listeners for color pickers
    const colorPicker = document.getElementById('customColorPicker');
    const editColorPicker = document.getElementById('editCustomColorPicker');
    
    if (colorPicker) {
        colorPicker.addEventListener('input', function() {
            document.getElementById('customColorName').focus();
        });
    }
    
    if (editColorPicker) {
        editColorPicker.addEventListener('input', function() {
            document.getElementById('editCustomColorName').focus();
        });
    }
}

// Add a custom color in the Add Item modal
function addCustomColor() {
    const colorPicker = document.getElementById('customColorPicker');
    const colorName = document.getElementById('customColorName');
    const customColorsGrid = document.getElementById('customColorsGrid');
    
    if (!colorPicker || !colorName || !customColorsGrid) return;
    
    const hexColor = colorPicker.value;
    const name = colorName.value.trim();
    
    if (!name) {
        showNotification('Please enter a color name', 'error');
        colorName.focus();
        return;
    }
    
    // Check if color already exists
    if (selectedColors.includes(hexColor)) {
        showNotification('This color is already selected', 'warning');
        return;
    }
    
    // Add to custom colors array
    customColors.push({
        hex: hexColor,
        name: name
    });
    
    // Add to selected colors
    selectedColors.push(hexColor);
    
    // Create color element
    const colorElement = createCustomColorElement(hexColor, name, true);
    customColorsGrid.appendChild(colorElement);
    
    // Reset inputs
    colorName.value = '';
    colorPicker.value = '#ffffff';
    
    showNotification(`Custom color "${name}" added`, 'success');
}

// Add a custom color in the Edit Item modal
function addCustomColorEdit() {
    const colorPicker = document.getElementById('editCustomColorPicker');
    const colorName = document.getElementById('editCustomColorName');
    const customColorsGrid = document.getElementById('editCustomColorsGrid');
    
    if (!colorPicker || !colorName || !customColorsGrid) return;
    
    const hexColor = colorPicker.value;
    const name = colorName.value.trim();
    
    if (!name) {
        showNotification('Please enter a color name', 'error');
        colorName.focus();
        return;
    }
    
    // Check if color already exists
    if (selectedColors.includes(hexColor)) {
        showNotification('This color is already selected', 'warning');
        return;
    }
    
    // Add to custom colors array
    customColors.push({
        hex: hexColor,
        name: name
    });
    
    // Add to selected colors
    selectedColors.push(hexColor);
    
    // Create color element
    const colorElement = createCustomColorElement(hexColor, name, true);
    customColorsGrid.appendChild(colorElement);
    
    // Reset inputs
    colorName.value = '';
    colorPicker.value = '#ffffff';
    
    showNotification(`Custom color "${name}" added`, 'success');
}

// Create a custom color element
function createCustomColorElement(hexColor, name, selected = false) {
    const colorDiv = document.createElement('div');
    colorDiv.className = `custom-color-option${selected ? ' selected' : ''}`;
    colorDiv.style.backgroundColor = hexColor;
    colorDiv.dataset.color = hexColor;
    colorDiv.dataset.name = name;
    
    // Add tooltip with name
    const tooltip = document.createElement('div');
    tooltip.className = 'color-name-tooltip';
    tooltip.textContent = name;
    colorDiv.appendChild(tooltip);
    
    // Add remove button
    const removeBtn = document.createElement('button');
    removeBtn.className = 'remove-custom-color';
    removeBtn.innerHTML = '<i class="fas fa-times"></i>';
    removeBtn.onclick = function(e) {
        e.stopPropagation();
        removeCustomColor(hexColor, colorDiv);
    };
    colorDiv.appendChild(removeBtn);
    
    // Add click event to toggle selection
    colorDiv.addEventListener('click', function() {
        toggleCustomColorSelection(this);
    });
    
    return colorDiv;
}

// Remove a custom color
function removeCustomColor(hexColor, element) {
    // Remove from selectedColors array
    selectedColors = selectedColors.filter(c => c !== hexColor);
    
    // Remove from customColors array
    customColors = customColors.filter(c => c.hex !== hexColor);
    
    // Remove element from DOM with animation
    element.style.transform = 'scale(0.5)';
    element.style.opacity = '0';
    
    setTimeout(() => {
        element.remove();
    }, 300);
    
    showNotification('Custom color removed', 'info');
}

// Toggle custom color selection
function toggleCustomColorSelection(element) {
    const hexColor = element.dataset.color;
    
    if (element.classList.contains('selected')) {
        // Deselect
        element.classList.remove('selected');
        selectedColors = selectedColors.filter(c => c !== hexColor);
    } else {
        // Select
        element.classList.add('selected');
        selectedColors.push(hexColor);
    }
}

// Function to restore custom colors in edit mode
function restoreCustomColors(colorArray) {
    const editCustomColorsGrid = document.getElementById('editCustomColorsGrid');
    if (!editCustomColorsGrid) return;
    
    // Clear existing custom colors
    editCustomColorsGrid.innerHTML = '';
    customColors = [];
    
    // Add each custom color
    colorArray.forEach(color => {
        // Add to custom colors array
        customColors.push({
            hex: color.hex,
            name: color.name
        });
        
        // Create color element
        const colorElement = createCustomColorElement(color.hex, color.name, selectedColors.includes(color.hex));
        editCustomColorsGrid.appendChild(colorElement);
    });
}

// Update the color mapping to include custom colors
function updateColorMappingWithCustom() {
    const customMapping = {};
    
    customColors.forEach(color => {
        customMapping[color.hex] = color.name;
    });
    
    return {...colorMapping, ...customMapping};
}

function enhanceEditFunction() {
    const originalEditItem = window.editItem;
    
    window.editItem = function(itemId) {
        originalEditItem(itemId);
        
        setTimeout(() => {
            fetch(`get_item.php?shoe_id=${itemId}&include_colors=1`)
                .then(res => res.json())
                .then(data => {
                    try {
                        const colorNames = JSON.parse(data.shoe_color) || [];
                        console.log("Retrieved color names:", colorNames);
                        
                        const customColorArray = [];
                        const standardColors = [];
                        
                        colorNames.forEach(colorName => {
                            // Check if custom color with embedded hex
                            if (colorName.includes('|#')) {
                                const parts = colorName.split('|');
                                const name = parts[0];
                                const hex = parts[1];
                                
                                customColorArray.push({
                                    hex: hex,
                                    name: name
                                });
                                
                                if (!selectedColors.includes(hex)) {
                                    selectedColors.push(hex);
                                }
                            }
                            // Standard color
                            else {
                                const standardHex = nameToHexMapping[colorName];
                                if (standardHex && !selectedColors.includes(standardHex)) {
                                    selectedColors.push(standardHex);
                                }
                            }
                        });
                        
                        console.log("Custom colors to restore:", customColorArray);
                        restoreCustomColors(customColorArray);
                    } catch (err) {
                        console.error("Error processing colors for edit:", err);
                    }
                })
                .catch(err => {
                    console.error("Error fetching color data:", err);
                });
        }, 500);
    };
}

// Helper function to generate a hex color from a name (fallback)
function generateHexFromName(name) {
    let hash = 0;
    for (let i = 0; i < name.length; i++) {
        hash = name.charCodeAt(i) + ((hash << 5) - hash);
    }
    let color = '#';
    for (let i = 0; i < 3; i++) {
        let value = (hash >> (i * 8)) & 0xFF;
        color += ('00' + value.toString(16)).substr(-2);
    }
    return color;
}

/**
 * Initialize pagination
 */
function initializePagination() {
    // Get all item cards
    allItems = Array.from(document.querySelectorAll('.item-card'));
    filteredItems = [...allItems];
    
    // Initialize pagination if there are items
    if (allItems.length > 0) {
        updatePagination();
        displayCurrentPage();
    } else {
        hidePagination();
    }
}

/**
 * Update pagination display
 */
function updatePagination() {
    const totalPages = Math.ceil(filteredItems.length / itemsPerPage);
    const paginationContainer = document.getElementById('paginationControls');
    const paginationNumbers = document.getElementById('paginationNumbers');
    const prevBtn = document.getElementById('prevPageBtn');
    const nextBtn = document.getElementById('nextPageBtn');
    
    // Hide pagination if only one page or no items
    if (totalPages <= 1) {
        paginationContainer.classList.add('hidden');
        return;
    } else {
        paginationContainer.classList.remove('hidden');
    }
    
    // Update previous/next buttons
    prevBtn.disabled = currentPage === 1;
    nextBtn.disabled = currentPage === totalPages;
    
    // Clear existing page numbers
    paginationNumbers.innerHTML = '';
    
    // Generate page numbers
    generatePageNumbers(totalPages);
}

/**
 * Generate page number buttons
 */
function generatePageNumbers(totalPages) {
    const paginationNumbers = document.getElementById('paginationNumbers');
    const maxVisiblePages = 5;
    
    let startPage = Math.max(1, currentPage - Math.floor(maxVisiblePages / 2));
    let endPage = Math.min(totalPages, startPage + maxVisiblePages - 1);
    
    // Adjust start page if we're near the end
    if (endPage - startPage < maxVisiblePages - 1) {
        startPage = Math.max(1, endPage - maxVisiblePages + 1);
    }
    
    // Add first page and ellipsis if needed
    if (startPage > 1) {
        addPageButton(1);
        if (startPage > 2) {
            addEllipsis();
        }
    }
    
    // Add visible page numbers
    for (let i = startPage; i <= endPage; i++) {
        addPageButton(i);
    }
    
    // Add ellipsis and last page if needed
    if (endPage < totalPages) {
        if (endPage < totalPages - 1) {
            addEllipsis();
        }
        addPageButton(totalPages);
    }
}

/**
 * Add page button
 */
function addPageButton(pageNum) {
    const paginationNumbers = document.getElementById('paginationNumbers');
    const button = document.createElement('button');
    button.className = `page-number ${pageNum === currentPage ? 'active' : ''}`;
    button.textContent = pageNum;
    button.onclick = () => changePage(pageNum);
    paginationNumbers.appendChild(button);
}

/**
 * Add ellipsis
 */
function addEllipsis() {
    const paginationNumbers = document.getElementById('paginationNumbers');
    const ellipsis = document.createElement('span');
    ellipsis.className = 'pagination-ellipsis';
    ellipsis.textContent = '...';
    paginationNumbers.appendChild(ellipsis);
}

/**
 * Change to specific page
 */
function changePage(pageNum) {
    const totalPages = Math.ceil(filteredItems.length / itemsPerPage);
    
    if (pageNum < 1 || pageNum > totalPages || pageNum === currentPage) {
        return;
    }
    
    currentPage = pageNum;
    displayCurrentPage();
    updatePagination();
    
    // Scroll to top of items section smoothly
    const itemsSection = document.querySelector('.items-section');
    if (itemsSection) {
        itemsSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

/**
 * Display items for current page
 */
function displayCurrentPage() {
    // Hide all items first
    allItems.forEach(item => {
        item.style.display = 'none';
    });
    
    // Calculate start and end indexes for current page
    const startIndex = (currentPage - 1) * itemsPerPage;
    const endIndex = startIndex + itemsPerPage;
    
    // Show items for current page
    const itemsToShow = filteredItems.slice(startIndex, endIndex);
    itemsToShow.forEach(item => {
        item.style.display = 'flex';
    });
    
    // Update items count display
    updateItemsCountDisplay();
}

/**
 * Update items count display
 */
function updateItemsCountDisplay() {
    const totalItemsCount = document.getElementById('totalItemsCount');
    const startIndex = (currentPage - 1) * itemsPerPage + 1;
    const endIndex = Math.min(currentPage * itemsPerPage, filteredItems.length);
    
    if (totalItemsCount) {
        if (filteredItems.length === 0) {
            totalItemsCount.textContent = '0';
        } else {
            totalItemsCount.textContent = `${startIndex}-${endIndex} of ${filteredItems.length}`;
        }
    }
}

/**
 * Hide pagination
 */
function hidePagination() {
    const paginationContainer = document.getElementById('paginationControls');
    if (paginationContainer) {
        paginationContainer.classList.add('hidden');
    }
}

/**
 * Search functionality with pagination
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
 * Perform search filtering with pagination reset
 */
function performSearch(searchTerm) {
    const normalizedSearch = searchTerm.toLowerCase().trim();
    
    if (!normalizedSearch) {
        // Show all items
        filteredItems = [...allItems];
    } else {
        // Filter items based on search term
        filteredItems = allItems.filter(item => {
            const itemName = item.dataset.name || '';
            const itemText = item.textContent.toLowerCase();
            
            return itemName.includes(normalizedSearch) || 
                   itemText.includes(normalizedSearch);
        });
    }
    
    // Reset to first page
    currentPage = 1;
    
    // Update pagination and display
    updatePagination();
    displayCurrentPage();
    
    console.log(`Search: "${searchTerm}" - ${filteredItems.length} items found`);
}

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
 * Wholesale Tier Management Functions
 */
function initializeWholesaleTiers() {
    // Show/hide remove buttons based on tier count
    updateTierRemoveButtons();
    
    // Add event listeners to existing max quantity inputs
    addMaxQuantityListeners('wholesaleTiersContainer');
    addMaxQuantityListeners('editWholesaleTiersContainer');
}

function addMaxQuantityListeners(containerId) {
    const container = document.getElementById(containerId);
    if (!container) return;
    
    const maxInputs = container.querySelectorAll('input[name="max_quantity[]"]');
    maxInputs.forEach(input => {
        input.addEventListener('blur', function() {
            updateNextTierMinimum(containerId);
        });
        input.addEventListener('input', function() {
            updateNextTierMinimum(containerId);
        });
    });
}

function updateNextTierMinimum(containerId) {
    const container = document.getElementById(containerId);
    if (!container) return;
    
    const tiers = container.querySelectorAll('.wholesale-tier');
    
    tiers.forEach((tier, index) => {
        if (index > 0) { // Skip the first tier
            const currentMaxInput = tiers[index - 1].querySelector('input[name="max_quantity[]"]');
            const nextMinInput = tier.querySelector('input[name="min_quantity[]"]');
            
            if (currentMaxInput && nextMinInput && currentMaxInput.value) {
                const nextMin = parseInt(currentMaxInput.value) + 1;
                nextMinInput.value = nextMin;
                nextMinInput.setAttribute('readonly', true);
                nextMinInput.style.backgroundColor = '#f5f5f5';
                nextMinInput.title = 'Automatically set based on previous tier maximum + 1';
            }
        }
    });
}

function addTier() {
    const container = document.getElementById('wholesaleTiersContainer');
    const existingTiers = container.querySelectorAll('.wholesale-tier');
    const tierCount = existingTiers.length;
    
    const tierDiv = document.createElement('div');
    tierDiv.className = 'wholesale-tier';
    
    let minQuantityValue = '';
    let minQuantityAttributes = 'min="1" class="tier-input"';
    
    // If this is not the first tier, auto-populate minimum from previous tier's maximum
    if (tierCount > 0) {
        const lastTier = existingTiers[tierCount - 1];
        const lastMaxInput = lastTier.querySelector('input[name="max_quantity[]"]');
        
        if (lastMaxInput && lastMaxInput.value) {
            minQuantityValue = parseInt(lastMaxInput.value) + 1;
            minQuantityAttributes = 'min="1" class="tier-input" readonly style="background-color: #f5f5f5;" title="Automatically set based on previous tier maximum + 1"';
        }
    }
    
    tierDiv.innerHTML = `
        <input type="number" name="min_quantity[]" value="${minQuantityValue}" placeholder="0" ${minQuantityAttributes}>
        <input type="number" name="max_quantity[]" placeholder="0" min="1" class="tier-input">
        <input type="number" name="wholesale_discount[]" placeholder="0" min="0" max="100" step="0.01" class="tier-input">
        <button type="button" class="remove-tier-btn" onclick="removeTier(this)">
            <i class="fas fa-times"></i>
        </button>
    `;
    container.appendChild(tierDiv);
    
    // Add event listener to the new max quantity input
    const newMaxInput = tierDiv.querySelector('input[name="max_quantity[]"]');
    if (newMaxInput) {
        newMaxInput.addEventListener('blur', function() {
            updateNextTierMinimum('wholesaleTiersContainer');
        });
        newMaxInput.addEventListener('input', function() {
            updateNextTierMinimum('wholesaleTiersContainer');
        });
    }
    
    updateTierRemoveButtons();
}

function addEditTier() {
    const container = document.getElementById('editWholesaleTiersContainer');
    const existingTiers = container.querySelectorAll('.wholesale-tier');
    const tierCount = existingTiers.length;
    
    const tierDiv = document.createElement('div');
    tierDiv.className = 'wholesale-tier';
    
    let minQuantityValue = '';
    let minQuantityAttributes = 'min="1" class="tier-input"';
    
    // If this is not the first tier, auto-populate minimum from previous tier's maximum
    if (tierCount > 0) {
        const lastTier = existingTiers[tierCount - 1];
        const lastMaxInput = lastTier.querySelector('input[name="max_quantity[]"]');
        
        if (lastMaxInput && lastMaxInput.value) {
            minQuantityValue = parseInt(lastMaxInput.value) + 1;
            minQuantityAttributes = 'min="1" class="tier-input" readonly style="background-color: #f5f5f5;" title="Automatically set based on previous tier maximum + 1"';
        }
    }
    
    tierDiv.innerHTML = `
        <input type="number" name="min_quantity[]" value="${minQuantityValue}" placeholder="0" ${minQuantityAttributes}>
        <input type="number" name="max_quantity[]" placeholder="0" min="1" class="tier-input">
        <input type="number" name="wholesale_discount[]" placeholder="0" min="0" max="100" step="0.01" class="tier-input">
        <button type="button" class="remove-tier-btn" onclick="removeEditTier(this)">
            <i class="fas fa-times"></i>
        </button>
    `;
    container.appendChild(tierDiv);
    
    // Add event listener to the new max quantity input
    const newMaxInput = tierDiv.querySelector('input[name="max_quantity[]"]');
    if (newMaxInput) {
        newMaxInput.addEventListener('blur', function() {
            updateNextTierMinimum('editWholesaleTiersContainer');
        });
        newMaxInput.addEventListener('input', function() {
            updateNextTierMinimum('editWholesaleTiersContainer');
        });
    }
    
    updateEditTierRemoveButtons();
}

function removeTier(button) {
    const tier = button.closest('.wholesale-tier');
    tier.remove();
    updateTierRemoveButtons();
    // Update subsequent tiers after removal
    updateNextTierMinimum('wholesaleTiersContainer');
}

function removeEditTier(button) {
    const tier = button.closest('.wholesale-tier');
    tier.remove();
    updateEditTierRemoveButtons();
    // Update subsequent tiers after removal
    updateNextTierMinimum('editWholesaleTiersContainer');
}

function updateTierRemoveButtons() {
    const container = document.getElementById('wholesaleTiersContainer');
    const tiers = container.querySelectorAll('.wholesale-tier');
    
    tiers.forEach((tier, index) => {
        const removeBtn = tier.querySelector('.remove-tier-btn');
        const minInput = tier.querySelector('input[name="min_quantity[]"]');
        
        if (tiers.length <= 1) {
            removeBtn.style.display = 'none';
        } else {
            removeBtn.style.display = 'flex';
        }
        
        // Reset first tier minimum input to be editable
        if (index === 0 && minInput) {
            minInput.removeAttribute('readonly');
            minInput.style.backgroundColor = '';
            minInput.removeAttribute('title');
        }
    });
}

function updateEditTierRemoveButtons() {
    const container = document.getElementById('editWholesaleTiersContainer');
    const tiers = container.querySelectorAll('.wholesale-tier');
    
    tiers.forEach((tier, index) => {
        const removeBtn = tier.querySelector('.remove-tier-btn');
        const minInput = tier.querySelector('input[name="min_quantity[]"]');
        
        if (tiers.length <= 1) {
            removeBtn.style.display = 'none';
        } else {
            removeBtn.style.display = 'flex';
        }
        
        // Reset first tier minimum input to be editable
        if (index === 0 && minInput) {
            minInput.removeAttribute('readonly');
            minInput.style.backgroundColor = '';
            minInput.removeAttribute('title');
        }
    });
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
    
    // Calculation for sale price
    if (salePercentage > 0) {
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
    
    // Handle wholesale tiers
    const wholesaleTiersContainer = document.getElementById('modalWholesaleTiers');
    if (item.wholesale_tiers && item.wholesale_tiers.length > 0) {
        wholesaleTiersContainer.innerHTML = item.wholesale_tiers.map(tier => `
            <div class="wholesale-tier-display">
                <div class="tier-info">
                    <span class="tier-range">${tier.min_quantity} - ${tier.max_quantity} items</span>
                    <span class="tier-discount">${Math.round(parseFloat(tier.wholesale_discount))}% discount</span>
                </div>
            </div>
        `).join('');
    } else {
        wholesaleTiersContainer.innerHTML = '<p>No wholesale tier set</p>';
    }
    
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
    
    // Handle colors - convert color names back to hex for display
    const colorsContainer = document.getElementById('modalColors');
try {
    let colorNames = [];
    if (typeof item.shoe_color === 'string' && item.shoe_color) {
        colorNames = JSON.parse(item.shoe_color);
    } else if (Array.isArray(item.shoe_color)) {
        colorNames = item.shoe_color;
    }
    
    if (colorNames && colorNames.length > 0) {
        colorsContainer.innerHTML = colorNames.map(colorName => {
            let hexColor;
            let displayName = colorName;
            
            // Check if this is a custom color with embedded hex (format: "Name|#hex")
            if (colorName.includes('|#')) {
                const parts = colorName.split('|');
                displayName = parts[0];
                hexColor = parts[1];
            }
            // Handle standard colors from our mapping
            else if (nameToHexMapping[colorName]) {
                hexColor = nameToHexMapping[colorName];
            }
            // Fallback
            else {
                hexColor = '#CCCCCC';
            }
            
            return `<div class="color-display-item" style="background-color: ${hexColor}" title="${displayName}"></div>`;
        }).join('');
    } else {
        colorsContainer.innerHTML = '<p>No colors specified</p>';
    }
} catch (e) {
    console.error('Error handling colors:', e);
    colorsContainer.innerHTML = '<p>Error loading colors</p>';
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
 * Color selection functionality - Updated to handle color names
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
    
    const updatedMapping = updateColorMappingWithCustom();

    // Add color inputs
    selectedColors.forEach(color => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'colors[]';
        input.value = color;
        form.appendChild(input);

        // Add color name input if available
        const colorName = updatedMapping[color];
        if (colorName) {
            const nameInput = document.createElement('input');
            nameInput.type = 'hidden';
            nameInput.name = 'color_names[]';
            nameInput.value = colorName;
            form.appendChild(nameInput);
        }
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

    const updatedMapping = updateColorMappingWithCustom();
    
    // Add color inputs
    selectedColors.forEach(color => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'colors[]';
        input.value = color;
        form.appendChild(input);

        const colorName = updatedMapping[color];
        if (colorName) {
            const nameInput = document.createElement('input');
            nameInput.type = 'hidden';
            nameInput.name = 'color_names[]';
            nameInput.value = colorName;
            form.appendChild(nameInput);
        }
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

    // Reset custom colors
    customColors = [];
    const customColorsGrid = document.getElementById('customColorsGrid');
    if (customColorsGrid) {
        customColorsGrid.innerHTML = '';
    }
    
    console.log('Form reset');
}

/**
 * Item management functions EDIT - STATUS
 */
function editItem(itemId) {
    const itemCard = document.querySelector(`.item-card[data-id="${itemId}"]`);
    if (!itemCard) return;

    // Fetch item data including wholesale tiers
    fetch(`get_item.php?shoe_id=${itemId}&include_tiers=1`)
        .then(res => {
            if (!res.ok) {
                throw new Error(`HTTP error! Status: ${res.status}`);
            }
            return res.json();
        })
        .then(data => {
            console.log("Item data:", data);
            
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

            // Colors and Sizes (now using color names instead of hex)
            let colorNames = [];
            try { 
                colorNames = JSON.parse(data.shoe_color); 
            } catch(e) {
                console.error("Error parsing colors:", e);
            }
            
            let sizes = [];
            try { 
                sizes = JSON.parse(data.shoe_size); 
            } catch(e) {
                console.error("Error parsing sizes:", e);
            }

            // Convert color names back to hex for selection
            selectedColors = [];
            if (Array.isArray(colorNames)) {
                selectedColors = colorNames.map(colorName => nameToHexMapping[colorName]).filter(Boolean);
            }
            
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

            // Load wholesale tiers
            const tierContainer = document.getElementById('editWholesaleTiersContainer');
            // Clear existing tiers except headers
            const existingTiers = tierContainer.querySelectorAll('.wholesale-tier');
            existingTiers.forEach(tier => tier.remove());
            
            if (data.wholesale_tiers && data.wholesale_tiers.length > 0) {
                data.wholesale_tiers.forEach((tier, index) => {
                    const tierDiv = document.createElement('div');
                    tierDiv.className = 'wholesale-tier';
                    
                    let minQuantityAttributes = 'min="1" class="tier-input"';
                    // Make first tier minimum editable, others readonly
                    if (index > 0) {
                        minQuantityAttributes = 'min="1" class="tier-input" readonly style="background-color: #f5f5f5;" title="Automatically set based on previous tier maximum + 1"';
                    }
                    
                    tierDiv.innerHTML = `
                        <input type="number" name="min_quantity[]" value="${tier.min_quantity}" ${minQuantityAttributes}>
                        <input type="number" name="max_quantity[]" value="${tier.max_quantity}" min="1" class="tier-input">
                        <input type="number" name="wholesale_discount[]" value="${tier.wholesale_discount}" min="0" max="100" step="0.01" class="tier-input">
                        <button type="button" class="remove-tier-btn" onclick="removeEditTier(this)">
                            <i class="fas fa-times"></i>
                        </button>
                    `;
                    tierContainer.appendChild(tierDiv);
                    
                    // Add event listener to max quantity input
                    const maxInput = tierDiv.querySelector('input[name="max_quantity[]"]');
                    if (maxInput) {
                        maxInput.addEventListener('blur', function() {
                            updateNextTierMinimum('editWholesaleTiersContainer');
                        });
                        maxInput.addEventListener('input', function() {
                            updateNextTierMinimum('editWholesaleTiersContainer');
                        });
                    }
                });
            } else {
                // Add one empty tier if no tiers exist
                const tierDiv = document.createElement('div');
                tierDiv.className = 'wholesale-tier';
                tierDiv.innerHTML = `
                    <input type="number" name="min_quantity[]" placeholder="0" min="1" class="tier-input">
                    <input type="number" name="max_quantity[]" placeholder="0" min="1" class="tier-input">
                    <input type="number" name="wholesale_discount[]" placeholder="0" min="0" max="100" step="0.01" class="tier-input">
                    <button type="button" class="remove-tier-btn" onclick="removeEditTier(this)" style="display: none;">
                        <i class="fas fa-times"></i>
                    </button>
                `;
                tierContainer.appendChild(tierDiv);
                
                // Add event listener to max quantity input
                const maxInput = tierDiv.querySelector('input[name="max_quantity[]"]');
                if (maxInput) {
                    maxInput.addEventListener('blur', function() {
                        updateNextTierMinimum('editWholesaleTiersContainer');
                    });
                    maxInput.addEventListener('input', function() {
                        updateNextTierMinimum('editWholesaleTiersContainer');
                    });
                }
            }
            
            updateEditTierRemoveButtons();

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
    closeItemDetailsModal,
    changePage,
    initializePagination
};
