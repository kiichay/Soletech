// Orders page JavaScript functionality

// Calendar variables
let currentDate = new Date();
let selectedDate = null;

// Wait for DOM to be fully loaded
document.addEventListener('DOMContentLoaded', function() {
    initializeTabs();
    initializeTooltips();
    generateCalendar();
});

// Generate mini calendar
function generateCalendar() {
    const calendarEl = document.getElementById('miniCalendar');
    const monthEl = document.getElementById('currentMonth');
    
    if (!calendarEl || !monthEl) return;
    
    // Clear calendar
    calendarEl.innerHTML = '';
    
    // Update month display
    const months = ['January', 'February', 'March', 'April', 'May', 'June', 
                    'July', 'August', 'September', 'October', 'November', 'December'];
    monthEl.textContent = `${months[currentDate.getMonth()]} ${currentDate.getFullYear()}`;
    
    // Add day headers
    const dayHeaders = ['S', 'M', 'T', 'W', 'T', 'F', 'S'];
    dayHeaders.forEach(day => {
        const dayHeader = document.createElement('div');
        dayHeader.className = 'calendar-day-header';
        dayHeader.textContent = day;
        calendarEl.appendChild(dayHeader);
    });
    
    // Get first day of month and number of days
    const firstDay = new Date(currentDate.getFullYear(), currentDate.getMonth(), 1).getDay();
    const daysInMonth = new Date(currentDate.getFullYear(), currentDate.getMonth() + 1, 0).getDate();
    const daysInPrevMonth = new Date(currentDate.getFullYear(), currentDate.getMonth(), 0).getDate();
    
    // Add previous month's trailing days
    for (let i = firstDay - 1; i >= 0; i--) {
        const dayEl = document.createElement('div');
        dayEl.className = 'calendar-day other-month';
        dayEl.textContent = daysInPrevMonth - i;
        calendarEl.appendChild(dayEl);
    }
    
    // Add current month's days
    const today = new Date();
    for (let day = 1; day <= daysInMonth; day++) {
        const dayEl = document.createElement('div');
        dayEl.className = 'calendar-day';
        dayEl.textContent = day;
        
        // Check if it's today
        if (currentDate.getFullYear() === today.getFullYear() && 
            currentDate.getMonth() === today.getMonth() && 
            day === today.getDate()) {
            dayEl.classList.add('today');
        }
        
        // Add click event
        dayEl.addEventListener('click', function() {
            selectDate(currentDate.getFullYear(), currentDate.getMonth(), day);
        });
        
        // Check if this date has orders (mock data for demonstration)
        const dateStr = `${currentDate.getFullYear()}-${String(currentDate.getMonth() + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
        if (hasOrdersOnDate(dateStr)) {
            dayEl.classList.add('has-orders');
        }
        
        calendarEl.appendChild(dayEl);
    }
    
    // Add next month's leading days
    const totalCells = calendarEl.children.length - 7; // Subtract day headers
    const remainingCells = 42 - totalCells - 7; // 6 weeks * 7 days - existing cells - headers
    for (let day = 1; day <= remainingCells; day++) {
        const dayEl = document.createElement('div');
        dayEl.className = 'calendar-day other-month';
        dayEl.textContent = day;
        calendarEl.appendChild(dayEl);
    }
}

// Check if date has orders (you can implement actual database check here)
function hasOrdersOnDate(dateStr) {
    // Mock data - replace with actual order checking logic
    const orderDates = ['2025-08-25', '2025-08-26', '2025-08-24', '2025-08-23', '2025-08-22', '2025-08-21', '2025-08-20', '2025-08-19', '2025-08-18', '2025-08-17'];
    return orderDates.includes(dateStr);
}

// Change calendar month
function changeMonth(direction) {
    currentDate.setMonth(currentDate.getMonth() + direction);
    generateCalendar();
}

// Select a date
function selectDate(year, month, day) {
    // Remove previous selection
    document.querySelectorAll('.calendar-day.selected').forEach(el => {
        el.classList.remove('selected');
    });
    
    // Add selection to clicked day
    event.target.classList.add('selected');
    
    // Set selected date
    selectedDate = new Date(year, month, day);
    
    // Filter orders by selected date (you can implement this)
    const dateStr = selectedDate.toISOString().split('T')[0];
    filterOrdersByDate(dateStr);
}

// Filter orders by date
function filterOrdersByDate(dateStr) {
    // Update the date filter form and submit
    const form = document.querySelector('.date-filter');
    const dateFilterSelect = form.querySelector('select[name="date_filter"]');
    const startDateInput = form.querySelector('input[name="start_date"]');
    const endDateInput = form.querySelector('input[name="end_date"]');
    
    dateFilterSelect.value = 'custom';
    startDateInput.value = dateStr;
    endDateInput.value = dateStr;
    
    // Show custom date inputs
    document.getElementById('customDateRange').style.display = 'flex';
    document.getElementById('customDateRange').style.gap = '10px';
    
    // Submit form
    form.submit();
}

// Toggle custom date range visibility
function toggleCustomDate(select) {
    const customRange = document.getElementById('customDateRange');
    if (select.value === 'custom') {
        customRange.style.display = 'flex';
        customRange.style.gap = '10px';
    } else {
        customRange.style.display = 'none';
    }
}

// Tab functionality
function initializeTabs() {
    const tabButtons = document.querySelectorAll('.tab-btn');
    const tabContents = document.querySelectorAll('.tab-content');

    tabButtons.forEach(button => {
        button.addEventListener('click', function() {
            const targetTab = this.getAttribute('data-tab');
            
            // Remove active class from all buttons and contents
            tabButtons.forEach(btn => btn.classList.remove('active'));
            tabContents.forEach(content => content.classList.remove('active'));

            // Add active class to clicked button and corresponding content
            this.classList.add('active');
            document.getElementById(targetTab).classList.add('active');
            
            // Add animation effect
            const activeContent = document.getElementById(targetTab);
            activeContent.style.opacity = '0';
            activeContent.style.transform = 'translateY(10px)';
            
            setTimeout(() => {
                activeContent.style.opacity = '1';
                activeContent.style.transform = 'translateY(0)';
            }, 100);
        });
    });
}

// Initialize tooltips for action buttons
function initializeTooltips() {
    const acceptBtns = document.querySelectorAll('.accept-btn');
    const declineBtns = document.querySelectorAll('.decline-btn');
    const viewBtns = document.querySelectorAll('.view-btn');
    
    acceptBtns.forEach(btn => {
        btn.setAttribute('title', 'Accept Order');
    });
    
    declineBtns.forEach(btn => {
        btn.setAttribute('title', 'Decline Order');
    });
    
    viewBtns.forEach(btn => {
        btn.setAttribute('title', 'Move to Pickup');
    });
}

// Update order status function
async function updateOrderStatus(orderId, action) {
    // Show loading state
    const button = event.target.closest('.action-btn');
    const originalContent = button.innerHTML;
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    button.disabled = true;
    
    try {
        const formData = new FormData();
        formData.append('order_id', orderId);
        formData.append('action', action);

        const response = await fetch('orders.php', {
            method: 'POST',
            body: formData
        });

        if (!response.ok) {
            throw new Error('Network response was not ok');
        }

        const result = await response.json();
        
        if (result.success) {
            // Show success message with animation
            showNotification(result.message, 'success');
            
            // Wait a bit before reloading to show the notification
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            showNotification('Error updating order status', 'error');
            // Restore button state
            button.innerHTML = originalContent;
            button.disabled = false;
        }
    } catch (error) {
        console.error('Error:', error);
        showNotification('Error updating order status', 'error');
        // Restore button state
        button.innerHTML = originalContent;
        button.disabled = false;
    }
}

// Show notification function
function showNotification(message, type = 'info') {
    // Remove existing notifications
    const existingNotification = document.querySelector('.notification');
    if (existingNotification) {
        existingNotification.remove();
    }
    
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
            <span>${message}</span>
        </div>
        <button class="notification-close" onclick="closeNotification(this)">
            <i class="fas fa-times"></i>
        </button>
    `;
    
    // Add notification styles
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${type === 'success' ? '#d4edda' : type === 'error' ? '#f8d7da' : '#d1ecf1'};
        color: ${type === 'success' ? '#155724' : type === 'error' ? '#721c24' : '#0c5460'};
        padding: 15px 20px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        z-index: 1000;
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 300px;
        animation: slideIn 0.3s ease-out;
        font-family: 'Poppins', sans-serif;
        border: 1px solid ${type === 'success' ? '#c3e6cb' : type === 'error' ? '#f5c6cb' : '#bee5eb'};
    `;
    
    // Add to document
    document.body.appendChild(notification);
    
    // Auto remove after 3 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.style.animation = 'slideOut 0.3s ease-out';
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.remove();
                }
            }, 300);
        }
    }, 3000);
}

// Close notification function
function closeNotification(button) {
    const notification = button.parentNode;
    notification.style.animation = 'slideOut 0.3s ease-out';
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, 300);
}

// Add CSS animations for notifications
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
    
    .notification-content {
        display: flex;
        align-items: center;
        gap: 10px;
        flex: 1;
    }
    
    .notification-close {
        background: none;
        border: none;
        cursor: pointer;
        padding: 4px;
        border-radius: 4px;
        opacity: 0.7;
        transition: opacity 0.2s;
    }
    
    .notification-close:hover {
        opacity: 1;
    }
    
    .tab-content {
        transition: opacity 0.3s ease, transform 0.3s ease;
    }
`;
document.head.appendChild(style);

// Search functionality (optional enhancement)
function initializeSearch() {
    const searchInput = document.createElement('input');
    searchInput.type = 'text';
    searchInput.placeholder = 'Search orders...';
    searchInput.className = 'orders-search';
    searchInput.style.cssText = `
        padding: 10px 15px;
        border: 1px solid #ddd;
        border-radius: 8px;
        font-family: 'Poppins', sans-serif;
        width: 250px;
        margin-bottom: 20px;
    `;
    
    searchInput.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase();
        const activeTable = document.querySelector('.tab-content.active .orders-table tbody');
        const rows = activeTable.querySelectorAll('tr');
        
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            if (text.includes(searchTerm) || searchTerm === '') {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    });
    
    // Add search input to the page (uncomment to enable)
    // const ordersContainer = document.querySelector('.orders-container');
    // ordersContainer.insertBefore(searchInput, ordersContainer.firstChild);
}

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Alt + 1-4 for tab switching
    if (e.altKey && e.key >= '1' && e.key <= '4') {
        e.preventDefault();
        const tabIndex = parseInt(e.key) - 1;
        const tabs = document.querySelectorAll('.tab-btn');
        if (tabs[tabIndex]) {
            tabs[tabIndex].click();
        }
    }
    
    // Escape to close notifications
    if (e.key === 'Escape') {
        const notification = document.querySelector('.notification');
        if (notification) {
            closeNotification(notification.querySelector('.notification-close'));
        }
    }
});

// Add hover effects for table rows
document.addEventListener('DOMContentLoaded', function() {
    const tables = document.querySelectorAll('.orders-table tbody tr');
    tables.forEach(row => {
        if (!row.querySelector('.empty-state')) {
            row.addEventListener('mouseenter', function() {
                this.style.transform = 'scale(1.02)';
                this.style.transition = 'transform 0.2s ease';
            });
            
            row.addEventListener('mouseleave', function() {
                this.style.transform = 'scale(1)';
            });
        }
    });
});

// Auto-refresh functionality (optional)
function startAutoRefresh() {
    setInterval(() => {
        // Only refresh if no notifications are showing
        if (!document.querySelector('.notification')) {
            location.reload();
        }
    }, 30000); // Refresh every 30 seconds
}

// Uncomment to enable auto-refresh
// startAutoRefresh();