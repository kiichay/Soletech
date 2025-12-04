// Inventory Management JavaScript
let currentPage = 1;
let itemsPerPage = 15; //page size
let allInventoryItems = [];
let filteredInventoryItems = [];
let stockInCurrentPage = 1;
let stockInItemsPerPage = 15; 
let allStockInItems = [];
let stockOutCurrentPage = 1;
let stockOutItemsPerPage = 15;
let allStockOutItems = [];

document.addEventListener('DOMContentLoaded', function() {
    initializeInventory();
    initializeInventoryPagination();
    initializeStockInPagination();
    initializeStockOutPagination();
    initializeStockTableFilters();
});

function initializeStockTableFilters() {
    // Stock In Month Filter
    const monthPicker = document.getElementById('monthPicker');
    if (monthPicker) {
        monthPicker.addEventListener('change', function(e) {
            e.preventDefault();
            const selectedMonth = this.value;
            
            // Update URL without reload
            const url = new URL(window.location);
            url.searchParams.set('month', selectedMonth);
            window.history.pushState({}, '', url);
            
            // Scroll to stock in section smoothly
            const stockInSection = document.querySelector('.stock-in');
            if (stockInSection) {
                stockInSection.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
            setTimeout(() => {
                window.location.href = url.toString();
            }, 300);
        });
    }

    // Stock Out Date Filter
    const datePicker = document.getElementById('datePicker');
    if (datePicker) {
        datePicker.addEventListener('change', function(e) {
            e.preventDefault();
            const selectedDate = this.value;
            
            // Update URL without full page scroll
            const url = new URL(window.location);
            url.searchParams.set('date', selectedDate);
            window.history.pushState({}, '', url);
            
            // Scroll to stock out section smoothly
            const stockOutSection = document.querySelector('.stock-out');
            if (stockOutSection) {
                stockOutSection.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
            setTimeout(() => {
                window.location.href = url.toString();
            }, 300);
        });
    }
    
    // After page loads, scroll to the appropriate section if filter was changed
    const urlParams = new URLSearchParams(window.location.search);
    const hasMonthParam = urlParams.has('month');
    const hasDateParam = urlParams.has('date');
    
    if (hasMonthParam || hasDateParam) {
        setTimeout(() => {
            if (hasMonthParam) {
                const stockInSection = document.querySelector('.stock-in');
                if (stockInSection) {
                    stockInSection.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
            }
            if (hasDateParam) {
                const stockOutSection = document.querySelector('.stock-out');
                if (stockOutSection) {
                    stockOutSection.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
            }
        }, 100);
    }
}

function initializeInventory() {
    const searchInput = document.getElementById('searchInventory');
    if (searchInput) {
        searchInput.addEventListener('input', filterInventoryTable);
    }

    const statusFilter = document.getElementById('statusFilter');
    if (statusFilter) {
        statusFilter.addEventListener('change', filterInventoryTable);
    }

    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            setTimeout(() => { alert.remove(); }, 300);
        }, 5000);
    });

    // Add click handlers for alert close buttons
    alerts.forEach(alert => {
        alert.addEventListener('click', () => {
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            setTimeout(() => { alert.remove(); }, 300);
        });
    });
}
// Initialize pagination
function initializeInventoryPagination() {
    allInventoryItems = Array.from(document.querySelectorAll('#inventoryTableBody .inventory-row'));
    
    // Initially filter to show only active items
    filteredInventoryItems = allInventoryItems.filter(row => {
        const status = row.dataset.status;
        return status === 'in-stock' || status === 'out-of-stock';
    });
    
    if (allInventoryItems.length > 0) {
        updateInventoryPagination();
        displayCurrentInventoryPage();
    } else {
        hideInventoryPagination();
    }
}

// Update pagination display
function updateInventoryPagination() {
    const totalPages = Math.ceil(filteredInventoryItems.length / itemsPerPage);
    const paginationContainer = document.getElementById('inventoryPaginationControls');
    const paginationNumbers = document.getElementById('inventoryPaginationNumbers');
    const prevBtn = document.getElementById('inventoryPrevPageBtn');
    const nextBtn = document.getElementById('inventoryNextPageBtn');
    
    if (!paginationContainer) return;
    
    if (totalPages <= 1) {
        paginationContainer.classList.add('hidden');
        return;
    } else {
        paginationContainer.classList.remove('hidden');
    }
    
    prevBtn.disabled = currentPage === 1;
    nextBtn.disabled = currentPage === totalPages;
    
    paginationNumbers.innerHTML = '';
    generateInventoryPageNumbers(totalPages);
}

// Generate page number buttons
function generateInventoryPageNumbers(totalPages) {
    const paginationNumbers = document.getElementById('inventoryPaginationNumbers');
    const maxVisiblePages = 3;
    
    let startPage = Math.max(1, currentPage - Math.floor(maxVisiblePages / 2));
    let endPage = Math.min(totalPages, startPage + maxVisiblePages - 1);
    
    if (endPage - startPage < maxVisiblePages - 1) {
        startPage = Math.max(1, endPage - maxVisiblePages + 1);
    }
    
    for (let i = startPage; i <= endPage; i++) {
        addInventoryPageButton(i);
    }
}

// Add page button
function addInventoryPageButton(pageNum) {
    const paginationNumbers = document.getElementById('inventoryPaginationNumbers');
    const button = document.createElement('button');
    button.className = `page-number ${pageNum === currentPage ? 'active' : ''}`;
    button.textContent = pageNum;
    button.onclick = () => changeInventoryPage(pageNum);
    paginationNumbers.appendChild(button);
}

function changeInventoryPage(pageNum) {
    const totalPages = Math.ceil(filteredInventoryItems.length / itemsPerPage);
    
    if (pageNum < 1 || pageNum > totalPages || pageNum === currentPage) {
        return;
    }   
    currentPage = pageNum;
    displayCurrentInventoryPage();
    updateInventoryPagination();
    
    const tableSection = document.querySelector('.inventory-table-section');
    if (tableSection) {
        tableSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

function displayCurrentInventoryPage() {
    allInventoryItems.forEach(item => {
        item.style.display = 'none';
    });   
    const startIndex = (currentPage - 1) * itemsPerPage;
    const endIndex = startIndex + itemsPerPage;
    
    const itemsToShow = filteredInventoryItems.slice(startIndex, endIndex);
    itemsToShow.forEach(item => {
        item.style.display = '';
    }); 
    updateInventoryItemsCountDisplay();
}

// Update items count display
function updateInventoryItemsCountDisplay() {
    const totalItemsCount = document.getElementById('inventoryTotalItemsCount');
    const startIndex = (currentPage - 1) * itemsPerPage + 1;
    const endIndex = Math.min(currentPage * itemsPerPage, filteredInventoryItems.length);
    
    if (totalItemsCount) {
        if (filteredInventoryItems.length === 0) {
            totalItemsCount.textContent = '0 items';
        } else {
            totalItemsCount.textContent = `${startIndex}-${endIndex} of ${filteredInventoryItems.length}`;
        }
    }
}
function hideInventoryPagination() {
    const paginationContainer = document.getElementById('inventoryPaginationControls');
    if (paginationContainer) {
        paginationContainer.classList.add('hidden');
    }
}

function filterInventoryTable() {
    const searchTerm = document.getElementById('searchInventory').value.toLowerCase();
    const statusFilter = document.getElementById('statusFilter').value;

    filteredInventoryItems = allInventoryItems.filter(row => {
        const itemName = row.dataset.name || '';
        const itemStatus = row.dataset.status;
        
        const matchesSearch = itemName.includes(searchTerm);
        // const matchesStatus = statusFilter === 'all' || itemStatus === statusFilter;
        
        let matchesStatus = false;
        if (searchTerm.trim() !== '') {
            matchesStatus = true;
        } else {
            if (statusFilter === 'all') {
                matchesStatus = itemStatus === 'in-stock' || itemStatus === 'out-of-stock';
            } else if (statusFilter === 'inactive') {
                matchesStatus = itemStatus === 'inactive';
            } else {
                matchesStatus = itemStatus === statusFilter;
            }
        }
        
        return matchesSearch && matchesStatus;
    });
    
    currentPage = 1;
    updateInventoryPagination();
    displayCurrentInventoryPage();
    updateEmptyState();
}
// // OLD-Filter inventory table based on search and status
// function filterInventoryTable() {
//     const searchTerm = document.getElementById('searchInventory').value.toLowerCase();
//     const statusFilter = document.getElementById('statusFilter').value;
//     const tableRows = document.querySelectorAll('#inventoryTableBody .inventory-row');

//     tableRows.forEach(row => {
//         const itemName = row.dataset.name;
//         const itemStatus = row.dataset.status;
        
//         const matchesSearch = itemName.includes(searchTerm);
//         // const matchesStatus = statusFilter === 'all' || itemStatus === statusFilter;

//         // -----new added
//         let matchesStatus = false;
//         if (searchTerm.trim() !== '') {
//             matchesStatus = true;
//         } else {
//             if (statusFilter === 'all') {
//                 matchesStatus = itemStatus === 'in-stock' || itemStatus === 'out-of-stock';
//             } else if (statusFilter === 'inactive') {
//                 matchesStatus = itemStatus === 'inactive';
//             } else {
//                 matchesStatus = itemStatus === statusFilter;
//             }
//         }

//         if (matchesSearch && matchesStatus) {
//             row.style.display = '';
//             // Add fade in animation
//             row.style.opacity = '0';
//             setTimeout(() => {
//                 row.style.transition = 'opacity 0.3s ease';
//                 row.style.opacity = '1';
//             }, 50);
//         } else {
//             row.style.display = 'none';
//         }
//     });

//     // Update empty state
//     updateEmptyState();
// }

// Update empty state when no items match filters
function updateEmptyState() {
    const tableBody = document.getElementById('inventoryTableBody');
    const visibleRows = Array.from(tableBody.querySelectorAll('.inventory-row')).filter(row => 
        row.style.display !== 'none'
    );

    const existingEmptyRow = tableBody.querySelector('.empty-inventory-row');
    
    if (visibleRows.length === 0) {
        if (!existingEmptyRow) {
            const emptyRow = document.createElement('tr');
            emptyRow.className = 'empty-inventory-row';
            emptyRow.innerHTML = `
                <td colspan="10" style="text-align: center; padding: 40px; color: #6c757d;">
                    <i class="fas fa-search" style="font-size: 2em; margin-bottom: 10px; display: block;"></i>
                    <strong>No items found</strong>
                    <br>Try adjusting your search or filter criteria
                </td>
            `;
            tableBody.appendChild(emptyRow);
        }
    } else {
        if (existingEmptyRow) {
            existingEmptyRow.remove();
        }
    }
}
// ==========================================
// STOCK IN PAGINATION
// ==========================================
function initializeStockInPagination() {
    allStockInItems = Array.from(document.querySelectorAll('#stockInTableBody tr'));
    if (allStockInItems.length > 0) {
        updateStockInPagination();
        displayCurrentStockInPage();
    } else {
        hideStockInPagination();
    }
}

function updateStockInPagination() {
    const totalPages = Math.ceil(allStockInItems.length / stockInItemsPerPage);
    const container = document.getElementById('stockInPaginationControls');
    const numbers = document.getElementById('stockInPaginationNumbers');
    const prevBtn = document.getElementById('stockInPrevBtn');
    const nextBtn = document.getElementById('stockInNextBtn');
    
    if (!container) return;
    
    if (totalPages <= 1) {
        container.classList.add('hidden');
        return;
    }
    container.classList.remove('hidden');
    
    prevBtn.disabled = stockInCurrentPage === 1;
    nextBtn.disabled = stockInCurrentPage === totalPages;
    
    numbers.innerHTML = '';
    const maxVisible = 3;
    let start = Math.max(1, stockInCurrentPage - Math.floor(maxVisible / 2));
    let end = Math.min(totalPages, start + maxVisible - 1);
    if (end - start < maxVisible - 1) start = Math.max(1, end - maxVisible + 1);
    
    for (let i = start; i <= end; i++) {
        const btn = document.createElement('button');
        btn.className = `page-number ${i === stockInCurrentPage ? 'active' : ''}`;
        btn.textContent = i;
        btn.onclick = () => changeStockInPage(i);
        numbers.appendChild(btn);
    }
}

function changeStockInPage(pageNum) {
    const totalPages = Math.ceil(allStockInItems.length / stockInItemsPerPage);
    if (pageNum < 1 || pageNum > totalPages || pageNum === stockInCurrentPage) return;
    stockInCurrentPage = pageNum;
    displayCurrentStockInPage();
    updateStockInPagination();
}

function displayCurrentStockInPage() {
    allStockInItems.forEach(item => item.style.display = 'none');
    const start = (stockInCurrentPage - 1) * stockInItemsPerPage;
    const end = start + stockInItemsPerPage;
    allStockInItems.slice(start, end).forEach(item => item.style.display = '');
    
    const countEl = document.getElementById('stockInItemsCount');
    if (countEl) {
        const s = (stockInCurrentPage - 1) * stockInItemsPerPage + 1;
        const e = Math.min(stockInCurrentPage * stockInItemsPerPage, allStockInItems.length);
        // countEl.textContent = allStockInItems.length === 0 ? '0' : `${s}-${e} of ${allStockInItems.length}`;
    }
}

function hideStockInPagination() {
    const container = document.getElementById('stockInPaginationControls');
    if (container) container.classList.add('hidden');
}

// ==========================================
// STOCK OUT PAGINATION
// ==========================================
function initializeStockOutPagination() {
    allStockOutItems = Array.from(document.querySelectorAll('#stockOutTableBody tr'));
    if (allStockOutItems.length > 0) {
        updateStockOutPagination();
        displayCurrentStockOutPage();
    } else {
        hideStockOutPagination();
    }
}

function updateStockOutPagination() {
    const totalPages = Math.ceil(allStockOutItems.length / stockOutItemsPerPage);
    const container = document.getElementById('stockOutPaginationControls');
    const numbers = document.getElementById('stockOutPaginationNumbers');
    const prevBtn = document.getElementById('stockOutPrevBtn');
    const nextBtn = document.getElementById('stockOutNextBtn');
    
    if (!container) return;
    
    if (totalPages <= 1) {
        container.classList.add('hidden');
        return;
    }
    container.classList.remove('hidden');
    
    prevBtn.disabled = stockOutCurrentPage === 1;
    nextBtn.disabled = stockOutCurrentPage === totalPages;
    
    numbers.innerHTML = '';
    const maxVisible = 3;
    let start = Math.max(1, stockOutCurrentPage - Math.floor(maxVisible / 2));
    let end = Math.min(totalPages, start + maxVisible - 1);
    if (end - start < maxVisible - 1) start = Math.max(1, end - maxVisible + 1);
    
    for (let i = start; i <= end; i++) {
        const btn = document.createElement('button');
        btn.className = `page-number ${i === stockOutCurrentPage ? 'active' : ''}`;
        btn.textContent = i;
        btn.onclick = () => changeStockOutPage(i);
        numbers.appendChild(btn);
    }
}

function changeStockOutPage(pageNum) {
    const totalPages = Math.ceil(allStockOutItems.length / stockOutItemsPerPage);
    if (pageNum < 1 || pageNum > totalPages || pageNum === stockOutCurrentPage) return;
    stockOutCurrentPage = pageNum;
    displayCurrentStockOutPage();
    updateStockOutPagination();
}

function displayCurrentStockOutPage() {
    allStockOutItems.forEach(item => item.style.display = 'none');
    const start = (stockOutCurrentPage - 1) * stockOutItemsPerPage;
    const end = start + stockOutItemsPerPage;
    allStockOutItems.slice(start, end).forEach(item => item.style.display = '');
    
    const countEl = document.getElementById('stockOutItemsCount');
    if (countEl) {
        const s = (stockOutCurrentPage - 1) * stockOutItemsPerPage + 1;
        const e = Math.min(stockOutCurrentPage * stockOutItemsPerPage, allStockOutItems.length);
        // countEl.textContent = allStockOutItems.length === 0 ? '0' : `${s}-${e} of ${allStockOutItems.length}`;
    }
}

function hideStockOutPagination() {
    const container = document.getElementById('stockOutPaginationControls');
    if (container) container.classList.add('hidden');
}

// DOWNLOAD REPORT DROPDOWN FUNCTIONALITY
// ==========================================
function toggleReportDropdown() {
    const dropdown = document.getElementById('reportDropdown');
    const button = document.querySelector('.btn-download');
    
    if (dropdown && button) {
        const isOpen = dropdown.classList.contains('show');
        
        if (isOpen) {
            // Close dropdown
            dropdown.classList.remove('show');
            button.classList.remove('active');
        } else {
            // Open dropdown
            dropdown.classList.add('show');
            button.classList.add('active');
        }
    }
}

// Close dropdown when clicking outside
document.addEventListener('click', function(e) {
    const dropdown = document.getElementById('reportDropdown');
    const button = document.querySelector('.btn-download');
    
    // Check if click is outside the report dropdown
    if (dropdown && button && !e.target.closest('.report-dropdown')) {
        if (dropdown.classList.contains('show')) {
            dropdown.classList.remove('show');
            button.classList.remove('active');
        }
    }
});

// Close dropdown with Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const dropdown = document.getElementById('reportDropdown');
        const button = document.querySelector('.btn-download');
        
        if (dropdown && button && dropdown.classList.contains('show')) {
            dropdown.classList.remove('show');
            button.classList.remove('active');
        }
    }
});

// ==========================================
// EXPORT FUNCTIONS FOR GLOBAL ACCESS
// ==========================================
window.openRestockModal = openRestockModal;
window.closeRestockModal = closeRestockModal;
window.toggleReportDropdown = toggleReportDropdown;
window.changeInventoryPage = changeInventoryPage;
window.changeStockInPage = changeStockInPage;
window.changeStockOutPage = changeStockOutPage;

console.log('Inventory.js loaded - toggleReportDropdown function ready');

// Open restock modal
function openRestockModal(itemId, itemName) {
    const modal = document.getElementById('restockModal');
    const itemIdInput = document.getElementById('restockItemId');
    const itemNameSpan = document.getElementById('restockItemName');
    const form = document.getElementById('restockForm');

    if (modal && itemIdInput && itemNameSpan && form) {
        itemIdInput.value = itemId;
        itemNameSpan.textContent = itemName;

        form.reset();
        itemIdInput.value = itemId;
        
        // Show modal with animation
        modal.classList.remove('hidden');
        modal.style.opacity = '0';
        setTimeout(() => {
            modal.style.transition = 'opacity 0.3s ease';
            modal.style.opacity = '1';
        }, 50);

        // Focus on quantity input
        const quantityInput = form.querySelector('input[name="restock_amount"]');
        if (quantityInput) {
            setTimeout(() => quantityInput.focus(), 100);
        }
    }
}

// Close restock modal
function closeRestockModal() {
    const modal = document.getElementById('restockModal');
    if (modal) {
        modal.style.opacity = '0';
        setTimeout(() => {
            modal.classList.add('hidden');
            modal.style.transition = '';
        }, 300);
    }
}

// Handle form submission with validation
document.addEventListener('submit', function(e) {
    if (e.target.id === 'restockForm') {
        const quantityInput = e.target.querySelector('input[name="restock_amount"]');
        const quantity = parseInt(quantityInput.value);

        if (quantity <= 0) {
            e.preventDefault();
            showNotification('Please enter a valid quantity greater than 0', 'error');
            quantityInput.focus();
            return;
        }

        if (quantity > 1000) {
            e.preventDefault();
            showNotification('Quantity cannot exceed 1000 items', 'error');
            quantityInput.focus();
            return;
        }
        // Show loading state
        const submitBtn = e.target.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding Stock...';
        }
    }
});

// Close modal when clicking outside
document.addEventListener('click', function(e) {
    const modal = document.getElementById('restockModal');
    if (modal && e.target === modal) {
        closeRestockModal();
    }
});

// Close modal with Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeRestockModal();
    }
});

// Show notification
function showNotification(message, type = 'info', duration = 5000) {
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
            notification.remove();} }, 300);
}

function getNotificationIcon(type) {
    const icons = {
        success: 'check-circle',
        error: 'exclamation-circle',
        warning: 'exclamation-triangle',
        info: 'info-circle'
    };
    return icons[type] || 'info-circle';
}

// Add sorting functionality to table headers
function initializeTableSorting() {
    const headers = document.querySelectorAll('.inventory-table th');
    
    headers.forEach((header, index) => {
        if (index > 0 && index < headers.length - 1) { // Skip image and action columns
            header.style.cursor = 'pointer';
            header.style.userSelect = 'none';
            
            header.addEventListener('click', () => {
                sortTable(index);
                
                // Update visual indicators
                headers.forEach(h => {
                    h.classList.remove('sort-asc', 'sort-desc');
                });
                
                const currentSort = header.dataset.sort || 'asc';
                const newSort = currentSort === 'asc' ? 'desc' : 'asc';
                header.dataset.sort = newSort;
                header.classList.add(`sort-${newSort}`);
            });
        }
    });
}

// Sort table by column
function sortTable(columnIndex) {
    const table = document.querySelector('.inventory-table');
    const tbody = table.querySelector('tbody');
    const rows = Array.from(tbody.querySelectorAll('.inventory-row'));
    const header = table.querySelectorAll('th')[columnIndex];
    const currentSort = header.dataset.sort || 'asc';
    const newSort = currentSort === 'asc' ? 'desc' : 'asc';
    
    rows.sort((a, b) => {
        const aValue = a.cells[columnIndex].textContent.trim();
        const bValue = b.cells[columnIndex].textContent.trim();
        
        // Handle numeric columns (Price, Stock, Units Sold)
        if (columnIndex === 4 || columnIndex === 5 || columnIndex === 6) {
            const aNum = parseFloat(aValue.replace(/[₱,]/g, ''));
            const bNum = parseFloat(bValue.replace(/[₱,]/g, ''));
            return newSort === 'asc' ? aNum - bNum : bNum - aNum;
        }
        
        // Handle text columns
        if (newSort === 'asc') {
            return aValue.localeCompare(bValue);
        } else {
            return bValue.localeCompare(aValue);
        }
    });
    
    // Reorder rows in DOM
    rows.forEach(row => tbody.appendChild(row));
}

// Initialize additional features when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    initializeTableSorting();
    
    // Add hover effects to overview cards
    const overviewCards = document.querySelectorAll('.overview-card');
    overviewCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px) scale(1.02)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });
    
    // Add loading states to action buttons
    const actionButtons = document.querySelectorAll('.btn-restock');
    actionButtons.forEach(button => {
        button.addEventListener('click', function() {
            const originalText = this.innerHTML;
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            
            setTimeout(() => {
                this.innerHTML = originalText;
            }, 500);
        });
    });
});

// Export functions for global access
window.openRestockModal = openRestockModal;
window.closeRestockModal = closeRestockModal;