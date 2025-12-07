// Global variables
let selectedColors = [];
let selectedSizes = [];
let currentModalImages = [];
let currentImageIndex = 0;
let currentModalItemId = null;
let existingImagesToKeep = [];
let uploadedFiles = [];
let originalModalImages = [];

// Color mapping
const colorMapping = {
    '#000000': 'Black',
    '#DCDCDC': 'Grey',
    '#FFFFFF': 'White',
    '#10B981': 'Green',
    '#F1E421': 'Yellow',  
    '#EE9B1E': 'Orange',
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

// Converting names back to hex
const nameToHexMapping = Object.fromEntries(
    Object.entries(colorMapping).map(([hex, name]) => [name, hex])
);

// Pagination variables
let currentPage = 1;
let itemsPerPage = 10; // Number of items per page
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
    initializeSizeSystems();
});

let customColors = [];

// Initialize custom colors functionality
function initializeCustomColors() {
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

// Add a custom color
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
    selectedColors.push(hexColor);

    const colorElement = createCustomColorElement(hexColor, name, true);
    customColorsGrid.appendChild(colorElement);
    
    // Reset inputs
    colorName.value = '';
    colorPicker.value = '#ffffff';
    
    showNotification(`Custom color "${name}" added`, 'success');
}

// Add a custom color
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
    customColors.push({
        hex: hexColor,
        name: name
    });
    
    // Add to selected colors
    selectedColors.push(hexColor);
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

// Restore custom colors in edit mode
function restoreCustomColors(colorArray) {
    const editCustomColorsGrid = document.getElementById('editCustomColorsGrid');
    if (!editCustomColorsGrid) return;
    
    // Clear existing custom colors
    editCustomColorsGrid.innerHTML = '';
    customColors = [];
    
    // Add each custom color
    colorArray.forEach(color => {
        customColors.push({
            hex: color.hex,
            name: color.name
        });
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

// Generate a hex color from a name (fallback)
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

// Size data (EU,US,UK,JP)
const sizeSystems = {
    EU: Array.from({length: 35}, (_, i) => i + 16), // 16-50
    US: [
        '1', '1.5', '2', '2.5', '3', '3.5', '4', '4.5', '5', '5.5', '6', '6.5', '7', '7.5', 
        '8', '8.5', '9', '9.5', '10', '10.5', '11', '11.5', '12', '12.5', '13', '13.5', '14', 
        '14.5', '15', '15.5', '16', '16.5', '17', '17.5', '18'
    ],
    UK: [
        '0.5', '1', '1.5', '2', '2.5', '3', '3.5', '4', '4.5', '5', '5.5', '6', '6.5', '7', 
        '7.5', '8', '8.5', '9', '9.5', '10', '10.5', '11', '11.5', '12', '12.5', '13', '13.5', 
        '14', '14.5', '15', '15.5', '16', '16.5', '17'
    ],
    JP: [
        '14', '14.5', '15', '15.5', '16', '16.5', '17', '17.5', '18', '18.5', '19', '19.5', '20', 
        '20.5', '21', '21.5', '22', '22.5', '23', '23.5', '24', '24.5', '25', '25.5', '26', '26.5', 
        '27', '27.5', '28', '28.5', '29', '29.5', '30', '30.5', '31', '31.5', '32'
    ]
};
let currentSizeSystem = 'EU';

function initializeSizeSystems() {
    const sizeTabs = document.querySelectorAll('.size-tab');   
    sizeTabs.forEach(tab => {
        tab.addEventListener('click', function() {
            const system = this.dataset.system;
            switchSizeSystem(system, this.closest('.form-group'));
        });
    });
}

function switchSizeSystem(system, formGroup) {
    currentSizeSystem = system;
    
    const tabs = formGroup.querySelectorAll('.size-tab');
    tabs.forEach(tab => {
        tab.classList.toggle('active', tab.dataset.system === system);
    });   
    const sizeGrid = formGroup.querySelector('.size-grid');
    if (!sizeGrid) return;    
    const selectedSizes = Array.from(sizeGrid.querySelectorAll('.size-option.selected'))
        .map(el => el.dataset.size);
    
    sizeGrid.innerHTML = '';
    
    sizeSystems[system].forEach(size => {
        const div = document.createElement('div');
        div.className = 'size-option';
        div.dataset.size = size;
        div.textContent = size;
        
        if (selectedSizes.includes(String(size))) {
            div.classList.add('selected');
        }      
        sizeGrid.appendChild(div);
    });    
    initializeSizeSelection();
}

/**
 * Initialize pagination
 */
function initializePagination() {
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
    
    // Hide pagination if only one page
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
    const maxVisiblePages = 3;
    
    let startPage = Math.max(1, currentPage - Math.floor(maxVisiblePages / 2));
    let endPage = Math.min(totalPages, startPage + maxVisiblePages - 1);
    
    // Adjust start page if we're near the end
    if (endPage - startPage < maxVisiblePages - 1) {
        startPage = Math.max(1, endPage - maxVisiblePages + 1);
    }
    
    // Add only the visible page numbers (no first/last page or ellipsis)
    for (let i = startPage; i <= endPage; i++) {
        addPageButton(i);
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
// function addEllipsis() {
//     const paginationNumbers = document.getElementById('paginationNumbers');
//     const ellipsis = document.createElement('span');
//     ellipsis.className = 'pagination-ellipsis';
//     ellipsis.textContent = '...';
//     paginationNumbers.appendChild(ellipsis);
// }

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
    
    // If not the first tier, auto-populate minimum from previous tier's maximum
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
    
    // If not the first tier, auto-populate minimum from previous tier's maximum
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
    // document.getElementById('modalItemTitle').textContent = item.shoe_name;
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
        originalModalImages = [...images];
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
    
    // Convert color names back to hex for display
    const colorsContainer = document.getElementById('modalColors');
try {
    let colorNames = [];
    if (typeof item.shoe_color === 'string' && item.shoe_color) {
        colorNames = JSON.parse(item.shoe_color);
    } else if (Array.isArray(item.shoe_color)) {
        colorNames = item.shoe_color;
    }
    
    if (colorNames && colorNames.length > 0) {
        colorsContainer.innerHTML = colorNames.map((colorName, index) => {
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
            
            return `<div class="color-display-item ${index === 0 ? 'selected' : ''}" style="background-color: ${hexColor}; cursor: pointer;" title="${displayName}" onclick="handleModalColorClick('${hexColor}')"></div>`;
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

/**
 * Open image zoom viewer for item details modal
 */
function openImageZoomViewer(startIndex = 0) {
    let currentZoomIndex = startIndex;
    
    // Hide the item details modal temporarily
    const itemDetailsModal = document.getElementById('itemDetailsModal');
    if (itemDetailsModal) {
        itemDetailsModal.style.visibility = 'hidden';
    }
    
    // Create zoom modal with highest z-index
    const zoomModal = document.createElement('div');
    zoomModal.id = 'imageZoomModal';
    zoomModal.style.cssText = `
        position: fixed !important; top: 0 !important; left: 0 !important;
        width: 100vw !important; height: 100vh !important; background: rgba(0,0,0,0.95);
        z-index: 999999 !important; display: flex; align-items: center;
        justify-content: center; animation: fadeIn 0.3s; margin: 0 !important; padding: 0 !important;
    `;
    
    function renderZoomImage() {
        const img = currentModalImages[currentZoomIndex];
        const hasPrev = currentZoomIndex > 0;
        const hasNext = currentZoomIndex < currentModalImages.length - 1;
        const showNav = currentModalImages.length > 1;
        
        zoomModal.innerHTML = `
            <!-- Close Button -->
            <button onclick="window.closeImageZoomViewer()" 
                    style="position: absolute; top: 20px; right: 20px; 
                           background: rgba(255,255,255,0.95); border: none;
                           width: 48px; height: 48px; border-radius: 50%;
                           cursor: pointer; font-size: 20px; color: #333;
                           z-index: 1000000; display: flex; align-items: center;
                           justify-content: center; box-shadow: 0 4px 12px rgba(0,0,0,0.3);
                           transition: all 0.2s;">
                <i class="fas fa-times"></i>
            </button>
            
            <!-- Main Image -->
            <img src="${img}" alt="Product Image"
                 style="max-width: 90vw; max-height: 90vh; object-fit: contain;
                        border-radius: 8px; box-shadow: 0 8px 32px rgba(0,0,0,0.5);"
                 onerror="this.src='images/placeholder.jpg'">
            
            <!-- Navigation -->
            ${showNav && hasPrev ? `
                <button onclick="window.changeZoomImage(-1)" 
                        style="position: absolute; left: 20px; top: 50%; 
                               transform: translateY(-50%); background: rgba(255,255,255,0.95);
                               border: none; width: 48px; height: 48px; border-radius: 50%;
                               cursor: pointer; font-size: 20px; color: #333;
                               box-shadow: 0 4px 12px rgba(0,0,0,0.3); display: flex;
                               align-items: center; justify-content: center; transition: all 0.2s;">
                    <i class="fas fa-chevron-left"></i>
                </button>
            ` : ''}
            
            ${showNav && hasNext ? `
                <button onclick="window.changeZoomImage(1)" 
                        style="position: absolute; right: 20px; top: 50%; 
                               transform: translateY(-50%); background: rgba(255,255,255,0.95);
                               border: none; width: 48px; height: 48px; border-radius: 50%;
                               cursor: pointer; font-size: 20px; color: #333;
                               box-shadow: 0 4px 12px rgba(0,0,0,0.3); display: flex;
                               align-items: center; justify-content: center; transition: all 0.2s;">
                    <i class="fas fa-chevron-right"></i>
                </button>
            ` : ''}
            
            <!-- Counter -->
            ${showNav ? `
                <div style="position: absolute; bottom: 20px; left: 50%; 
                           transform: translateX(-50%); color: white;
                           background: rgba(0,0,0,0.7); padding: 8px 16px;
                           border-radius: 20px; font-size: 14px; font-weight: 500;
                           box-shadow: 0 2px 8px rgba(0,0,0,0.3);">
                    ${currentZoomIndex + 1} / ${currentModalImages.length}
                </div>
            ` : ''}
        `;
    }    
    // Navigation
    window.changeZoomImage = function(direction) {
        currentZoomIndex = Math.max(0, Math.min(currentModalImages.length - 1, currentZoomIndex + direction));
        renderZoomImage();
    };
    window.closeImageZoomViewer = function() {
        zoomModal.style.animation = 'fadeOut 0.3s';
        setTimeout(() => {
            zoomModal.remove();         
            // Restore item details modal
            if (itemDetailsModal) {
                itemDetailsModal.style.visibility = 'visible';
            }
            
            delete window.changeZoomImage;
            delete window.closeImageZoomViewer;
        }, 300);
    };
    
    renderZoomImage();
    document.body.appendChild(zoomModal);
    zoomModal.addEventListener('click', e => {
        if (e.target === zoomModal) window.closeImageZoomViewer();
    });
    // Keyboard controls
    const handleKeys = e => {
        if (e.key === 'Escape') {
            window.closeImageZoomViewer();
            document.removeEventListener('keydown', handleKeys);
        }
        if (e.key === 'ArrowLeft' && currentZoomIndex > 0) window.changeZoomImage(-1);
        if (e.key === 'ArrowRight' && currentZoomIndex < currentModalImages.length - 1) window.changeZoomImage(1);
    };
    document.addEventListener('keydown', handleKeys);
}

function updateModalImages() {
    if (currentModalImages.length === 0) return;    
    // Update main image
    document.getElementById('modalMainImage').src = currentModalImages[currentImageIndex];
    
    // main image with zoom functionality
    const mainImage = document.getElementById('modalMainImage');
    if (mainImage) {
        mainImage.src = currentModalImages[currentImageIndex];
        mainImage.style.cursor = 'zoom-in';
        mainImage.title = 'Click to zoom';
        mainImage.onclick = () => openImageZoomViewer(currentImageIndex);
    }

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
window.openImageZoomViewer = openImageZoomViewer;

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
 * Handle color selection in item details modal
 */
function handleModalColorClick(colorHex) {
    console.log('Modal color clicked:', colorHex);
    
    if (!currentModalItemId) {
        console.error('No current item ID');
        return;
    }

    // Visual feedback - highlight selected color
    const colorItems = document.querySelectorAll('#modalColors .color-display-item');
    colorItems.forEach(item => {
        item.classList.remove('selected');
        if (item.style.backgroundColor === colorHex || rgbToHex(item.style.backgroundColor) === colorHex) {
            item.classList.add('selected');
        }
    });
    
    // Fetch color-specific images
    fetch(`get_color_images.php?shoe_id=${currentModalItemId}&color=${encodeURIComponent(colorHex)}`)
        .then(response => response.json())
        .then(data => {
            console.log('Color images response:', data);
            
            if (data.success && data.images && data.images.length > 0) {
                const colorImages = data.images;
                const remainingOriginals = originalModalImages.filter(img => !colorImages.includes(img));
                
                currentModalImages = [...colorImages, ...remainingOriginals];
                currentImageIndex = 0;
                updateModalImages();
                // showNotification(`Showing images for selected color`, 'info');
            } else {
                console.log('No color-specific images, keeping original images');
                currentModalImages = [...originalModalImages];
                updateModalImages();
            }
        })
        .catch(error => {
            console.error('Error fetching color images:', error);
            currentModalImages = [...originalModalImages];
            updateModalImages();
            // showNotification('Failed to load color-specific images', 'error');
        });
}

/**
 * Convert RGB color to hex
 */
function rgbToHex(rgb) {
    if (rgb.startsWith('#')) return rgb;
    
    const rgbMatch = rgb.match(/^rgb\((\d+),\s*(\d+),\s*(\d+)\)$/);
    if (!rgbMatch) return rgb;
    
    const r = parseInt(rgbMatch[1]);
    const g = parseInt(rgbMatch[2]);
    const b = parseInt(rgbMatch[3]);
    
    return "#" + ((1 << 24) + (r << 16) + (g << 8) + b).toString(16).slice(1).toUpperCase();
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
    if (imageInput) {
        imageInput.addEventListener('change', function(e) {
            addImagesToPreview('imageInput', 'imagePreview', false);
        });
    }    
    const editImageInput = document.getElementById('editImageInput');
    if (editImageInput) {
        editImageInput.addEventListener('change', function(e) {
            addImagesToPreview('editImageInput', 'editImagePreview', true);
        });
    }
}

/**
 * Add images to preview
 */
function addImagesToPreview(inputId, previewId, isEdit = false) {
    const input = document.getElementById(inputId);
    const preview = document.getElementById(previewId);
    
    if (!input || !preview || !input.files || input.files.length === 0) {
        return;
    }
    
    const newlySelectedFiles = Array.from(input.files);
    
    // Count existing previews differently for edit mode
    let currentCount = 0;
    let existingKeptCount = 0;
    
    if (isEdit) {
        // In edit mode, count existing images that are kept
        existingKeptCount = existingImagesToKeep.length;

        const newPreviews = preview.querySelectorAll('.new-image');
        currentCount = newPreviews.length;
    } else {
        // In add mode, count all previews
        const allPreviews = preview.querySelectorAll('.image-preview-item');
        currentCount = allPreviews.length;
    }
    
    // Calculate upload image limit 15
    const totalExisting = existingKeptCount + currentCount;
    const remainingSlots = 15 - totalExisting;
    
    console.log(`Edit mode: ${isEdit}, Existing kept: ${existingKeptCount}, Current new: ${currentCount}, Total: ${totalExisting}, Remaining: ${remainingSlots}`);
    
    if (remainingSlots <= 0) {
        showNotification('Maximum 15 images reached', 'warning');
        input.value = ''; // Clear the input
        return;
    }
    
    // Limit new files to remaining slots
    let filesToAdd = newlySelectedFiles.slice(0, remainingSlots);
    
    if (filesToAdd.length < newlySelectedFiles.length) {
        showNotification(`Only ${remainingSlots} more image(s) can be added`, 'warning');
    }
    
    // Validate and filter files
    let validFiles = [];
    for (let file of filesToAdd) {
        // Validate file type
        if (!file.type.match('image.*')) {
            showNotification('Only image files are allowed', 'error');
            continue;
        }
        
        // Validate file size (5MB max)
        if (file.size > 5 * 1024 * 1024) {
            showNotification('Image size should be less than 5MB', 'error');
            continue;
        }
        
        validFiles.push(file);
    }
    
    if (validFiles.length === 0) {
        input.value = ''; // Clear the input
        return;
    }
    
    // Store files globally
    if (!window.uploadedFilesList) {
        window.uploadedFilesList = [];
    }
    if (!window.uploadedFilesListEdit) {
        window.uploadedFilesListEdit = [];
    }
    
    const fileList = isEdit ? window.uploadedFilesListEdit : window.uploadedFilesList;
    
    // Add valid files to our storage
    const startStorageIndex = fileList.length;
    validFiles.forEach(file => {
        fileList.push(file);
    });

    // NEW: Create color selector options from selected colors
    const colorMapping = updateColorMappingWithCustom();
    const colorOptions = selectedColors.map((color, colorIdx) => {
        const colorName = colorMapping[color] || 'Custom';
        return `<option value="${colorIdx}">${colorName}</option>`;
    }).join('');
    
    // Create previews for ONLY the newly added files
    validFiles.forEach((file, idx) => {
        const storageIndex = startStorageIndex + idx;
        const displayIndex = totalExisting + idx + 1; // Display position (1-based)
        
        const reader = new FileReader();
        
        reader.onload = function(e) {
            const div = document.createElement('div');
            div.className = isEdit ? 'image-preview-item new-image' : 'image-preview-item';
            div.dataset.fileIndex = storageIndex;
            
            div.innerHTML = `
                <img src="${e.target.result}" alt="Image ${displayIndex}">
                <div class="image-index">${displayIndex}</div>
                ${isEdit ? '<span class="image-label"></span>' : ''}
                ${selectedColors.length > 0 ? `
                    <select name="  image_color_${storageIndex}" class="image-color-selector" title="Select color for this image">
                        <option value="">No specific color</option>
                        ${colorOptions}
                    </select>
                ` : ''}
                <button type="button" onclick="${isEdit ? 'removeEditImageNew' : 'removeImageNew'}(${storageIndex})" title="Remove image">
                    <i class="fas fa-times"></i>
                </button>
            `;
            preview.appendChild(div);
            
            console.log(`Created preview for image #${displayIndex} at storage index ${storageIndex}`);
        };
        
        reader.readAsDataURL(file);
    });
    
    // Update the file input with ALL accumulated files
    updateFileInput(inputId, fileList);
    
    // Update counter
    const newTotal = totalExisting + validFiles.length;
    updateImageCounter(
        isEdit ? 'editImageCount' : null, 
        isEdit ? 'editUploadSlots' : null, 
        newTotal
    );
    
    console.log(`Added ${validFiles.length} new images. New total: ${newTotal}`);
    
    // Clear the input value (but we've stored the files)
    input.value = '';
}

/**
 * Update file input with accumulated files
 */
function updateFileInput(inputId, fileList) {
    const input = document.getElementById(inputId);
    if (!input) return;
    
    const dt = new DataTransfer();
    fileList.forEach(file => {
        dt.items.add(file);
    });
    
    input.files = dt.files;
}

/**
 * Remove image
 */
function removeImageNew(fileIndex) {
    const preview = document.getElementById('imagePreview');
    if (!preview || !window.uploadedFilesList) return;
    
    // Remove from file list
    window.uploadedFilesList.splice(fileIndex, 1);
    
    // Clear and rebuild preview
    preview.innerHTML = '';
    
    window.uploadedFilesList.forEach((file, idx) => {
        const reader = new FileReader();
        reader.onload = function(e) {
            const div = document.createElement('div');
            div.className = 'image-preview-item';
            div.dataset.fileIndex = idx;
            
            div.innerHTML = `
                <img src="${e.target.result}" alt="Image ${idx + 1}">
                <div class="image-index">#${idx + 1}</div>
                <button type="button" onclick="removeImageNew(${idx})" title="Remove image">
                    <i class="fas fa-times"></i>
                </button>
            `;
            preview.appendChild(div);
        };
        reader.readAsDataURL(file);
    });
    
    // Update file input
    updateFileInput('imageInput', window.uploadedFilesList);
    
    // Update counter
    updateImageCounter(null, null, window.uploadedFilesList.length);
}

/**
 * Remove image in edit mode
 */
function removeEditImageNew(fileIndex) {
    const preview = document.getElementById('editImagePreview');
    if (!preview || !window.uploadedFilesListEdit) return;
    
    console.log(`Removing image at index ${fileIndex}`);
    
    const existingKeptCount = existingImagesToKeep.length;

    window.uploadedFilesListEdit.splice(fileIndex, 1);
    
    // Clear all new images
    const newImages = preview.querySelectorAll('.new-image');
    newImages.forEach(img => img.remove());
    
    // Rebuild all new image previews
    window.uploadedFilesListEdit.forEach((file, idx) => {
        const reader = new FileReader();
        reader.onload = function(e) {
            const div = document.createElement('div');
            div.className = 'image-preview-item new-image';
            div.dataset.fileIndex = idx;
            
            const displayIndex = existingKeptCount + idx + 1;
            
            div.innerHTML = `
                <img src="${e.target.result}" alt="New Image ${displayIndex}">
                <div class="image-index">#${displayIndex}</div>
                <span class="image-label">New</span>
                <button type="button" onclick="removeEditImageNew(${idx})" title="Remove image">
                    <i class="fas fa-times"></i>
                </button>
            `;
            preview.appendChild(div);
        };
        reader.readAsDataURL(file);
    });
    
    // Update file input
    updateFileInput('editImageInput', window.uploadedFilesListEdit);
    
    // Update counter
    const newTotal = existingKeptCount + window.uploadedFilesListEdit.length;
    updateImageCounter('editImageCount', 'editUploadSlots', newTotal);
    
    console.log(`After removal, ${window.uploadedFilesListEdit.length} new images remain. Total: ${newTotal}`);
}
/**
 * Update upload area text to show accumulated count
 */
function updateUploadAreaText(inputId, isEdit = false) {
    const input = document.getElementById(inputId);
    if (!input) return;
    
    const fileCount = input.files.length;
    const uploadArea = input.closest('.upload-area') || document.querySelector('.upload-area');
    
    if (uploadArea && fileCount > 0) {
        const textElement = uploadArea.querySelector('p');
        if (textElement) {
            textElement.textContent = `${fileCount} image(s) selected - Click to add more`;
        }
    }
}

/**
 * Handle image upload for both add and edit forms
 */
function handleImageUpload(event, previewId, inputId, isEdit = false) {
    const input = document.getElementById(inputId);
    const preview = document.getElementById(previewId);
    
    if (!input || !preview) return;
    
    // Get currently accumulated files (if any)
    const currentFiles = Array.from(input.files || []);
    
    // Get new files from this selection
    let newFiles = Array.from(event.target.files);
    
    // Get existing images count if in edit mode
    let existingCount = 0;
    if (isEdit) {
        existingCount = existingImagesToKeep.length;
    }
    
    // Calculate total: existing kept images + current accumulated + new files
    const currentAccumulatedCount = isEdit ? currentFiles.length : currentFiles.length;
    const totalImages = existingCount + currentAccumulatedCount + newFiles.length;
    
    // Check if exceeding limit 15
    if (totalImages > 15) {
        const maxNew = 15 - existingCount - currentAccumulatedCount;
        showNotification(`You can upload a maximum of 15 images. You already have ${existingCount + currentAccumulatedCount} image(s). Adding only ${maxNew} more.`, 'warning');
        newFiles = newFiles.slice(0, maxNew);
    }
    // If there are no new files after checking limits, return
    if (newFiles.length === 0 && currentAccumulatedCount === 0) {
        return;
    }  
    // Merge current files + new using DataTransfer
    const dt = new DataTransfer();
    currentFiles.forEach(file => dt.items.add(file));
    
    // Add all new files
    newFiles.forEach(file => {
        if (!file.type.match('image.*')) {
            showNotification('Please select only image files', 'error');
            return;
        }       
        // Validate file size (5MB max)
        if (file.size > 5 * 1024 * 1024) {
            showNotification('Image size should be less than 5MB', 'error');
            return;
        }       
        dt.items.add(file);
    });
    
    // Update input with merged files and Get all files to display
    input.files = dt.files;
    const allFiles = Array.from(dt.files);
    
    if (isEdit) {
        // In edit mode, clear only new image previews
        const newImagePreviews = preview.querySelectorAll('.new-image');
        newImagePreviews.forEach(el => el.remove());
    } else {
        preview.innerHTML = '';
    }
    
    // Display all files
    allFiles.forEach((file, index) => {
        const reader = new FileReader();
        reader.onload = function(e) {
            const div = document.createElement('div');
            div.className = isEdit ? 'image-preview-item new-image' : 'image-preview-item';
            
            const actualIndex = isEdit ? existingCount + index + 1 : index + 1;
            
            div.innerHTML = `
                <img src="${e.target.result}" alt="Image ${actualIndex}">
                <div class="image-index">#${actualIndex}</div>
                ${isEdit ? '<span class="image-label">New</span>' : ''}
                <button type="button" onclick="${isEdit ? 'removeEditImage' : 'removeImage'}(${index})" title="Remove image">
                    <i class="fas fa-times"></i>
                </button>
            `;
            preview.appendChild(div);
        };
        reader.readAsDataURL(file);
    });
    
    // Update slots and counter
    updateImageCounter(isEdit ? 'editImageCount' : null, isEdit ? 'editUploadSlots' : null, existingCount + allFiles.length);
}

/**
 * Update the image counter and slots display limit 15
 */
function updateImageCounter(counterId = null, slotsId = null, count = 0) {
    const counterElem = document.querySelector(counterId ? `#${counterId}` : '.image-count');
    if (counterElem) {
        counterElem.textContent = `(${count}/15)`;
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
        if (count >= 15) {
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
    
    // Remove the file at the specified index and Re-add remaining files to input
    files.splice(index, 1);
    files.forEach(file => dt.items.add(file));
    input.files = dt.files;
    
    // Update preview - regenerate all
    const preview = document.getElementById('imagePreview');
    if (preview) {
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
    
    // Update upload area text
    const uploadArea = document.querySelector('.upload-area');
    if (uploadArea) {
        const textElement = uploadArea.querySelector('p');
        if (textElement) {
            if (files.length === 0) {
                textElement.textContent = 'Click to upload images';
            } else {
                textElement.textContent = `${files.length} image(s) selected - Click to add more`;
            }
        }
    }
}

/**
 * Remove image from edit form preview and file input
 */
function removeEditImage(index) {
    const input = document.getElementById('editImageInput');
    if (!input) return;
    
    const dt = new DataTransfer();
    const files = Array.from(input.files);
    
    // Remove the file and Re-add remaining files to input
    files.splice(index, 1);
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
        // Ensure file input has all accumulated files
        const imageInput = document.getElementById('imageInput');
        if (imageInput && window.uploadedFilesList && window.uploadedFilesList.length > 0) {
            const dt = new DataTransfer();
            window.uploadedFilesList.forEach(file => {
                dt.items.add(file);
            });
            imageInput.files = dt.files;
            
            console.log(`Add form submission: ${imageInput.files.length} files attached`);
        } else {
            console.log('Add form submission: No files to upload');
        }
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
        this.submit();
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
        
        // Ensure file input has all accumulated files
        const editImageInput = document.getElementById('editImageInput');
        if (editImageInput && window.uploadedFilesListEdit && window.uploadedFilesListEdit.length > 0) {
            const dt = new DataTransfer();
            window.uploadedFilesListEdit.forEach(file => {
                dt.items.add(file);
            });
            editImageInput.files = dt.files;
        } else {
            console.log('Form submission: No new files to upload');
        }
        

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
    
    window.uploadedFilesList = [];
    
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
    
    // Clear file storage
    window.uploadedFilesList = [];
    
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
    
    // Reset file input
    const imageInput = document.getElementById('imageInput');
    if (imageInput) {
        imageInput.value = '';
    } 
    // Reset counter
    updateImageCounter(null, null, 0);
    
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
    window.uploadedFilesListEdit = [];
    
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
                                <div class="image-index">${index + 1}</div>
                                <span class="image-label">Current</span>
                                <button type="button" class="remove-existing-btn" onclick="removeExistingImage('${imagePath}', this)" title="Remove image">
                                    <i class="fas fa-times"></i>
                                </button>
                            `;
                            imagePreview.appendChild(div);
                        });

                        updateImageCounter('editImageCount', 'editUploadSlots', images.length);
                    } else {
                        imagePreview.innerHTML = '<p class="no-images">No images available</p>';
                        updateImageCounter('editImageCount', 'editUploadSlots', 0);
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
            // Update counter
            const newImageCount = window.uploadedFilesListEdit ? window.uploadedFilesListEdit.length : 0;
            const totalCount = existingImagesToKeep.length + newImageCount;
            updateImageCounter('editImageCount', 'editUploadSlots', totalCount);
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
function showNotification(message, type = 'info', duration = 5000) {
    // Remove existing notifications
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
