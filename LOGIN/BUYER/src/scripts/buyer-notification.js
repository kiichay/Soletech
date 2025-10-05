// Buyer Notification JavaScript
let lastNotificationCount = 0;
let checkInterval = null;

// Wait for DOM to be fully loaded
document.addEventListener('DOMContentLoaded', function() {
    initializeNotifications();
    startNotificationPolling();
});

// Initialize notifications
function initializeNotifications() {
    // Add click handlers for notification cards
    const notifCards = document.querySelectorAll('.notif-card');
    notifCards.forEach(card => {
        card.addEventListener('click', function(e) {
            // Don't trigger if clicking on buttons
            if (!e.target.closest('button') && !e.target.closest('a')) {
                handleNotificationClick(this);
            }
        });
    });
    
    // Store initial notification count
    const badge = document.querySelector('.notification-badge');
    if (badge) {
        lastNotificationCount = parseInt(badge.textContent) || 0;
    }
}

// Handle notification card click
function handleNotificationClick(card) {
    // Add clicked animation
    card.classList.add('notif-clicked');
    setTimeout(() => {
        card.classList.remove('notif-clicked');
    }, 200);
    
    // If unread, mark as read
    if (card.classList.contains('unread')) {
        const markReadBtn = card.querySelector('.mark-read-btn');
        if (markReadBtn) {
            markReadBtn.click();
        }
    }
}

// Start polling for new notifications
function startNotificationPolling() {
    // Check every 30 seconds for new notifications
    checkInterval = setInterval(checkForNewNotifications, 30000);
}

// Check for new notifications
async function checkForNewNotifications() {
    try {
        const response = await fetch('check-buyer-notifications.php');
        const data = await response.json();
        
        if (data.success) {
            const newCount = data.unread_count;
            
            // If there are new notifications
            if (newCount > lastNotificationCount) {
                showNewNotificationAlert(newCount - lastNotificationCount);
                updateNotificationBadge(newCount);
                lastNotificationCount = newCount;
                
                // Optionally reload notifications section
                if (data.latest_notification) {
                    prependNewNotification(data.latest_notification);
                }
            }
        }
    } catch (error) {
        console.error('Error checking notifications:', error);
    }
}

// Show new notification alert popup
function showNewNotificationAlert(count) {
    // Remove existing alert if any
    const existingAlert = document.querySelector('.notification-alert');
    if (existingAlert) {
        existingAlert.remove();
    }
    
    // Create new alert
    const alert = document.createElement('div');
    alert.className = 'notification-alert';
    alert.innerHTML = `
        <i class="fas fa-bell"></i>
        <span>You have ${count} new notification${count > 1 ? 's' : ''}!</span>
        <button onclick="dismissAlert(this)">
            <i class="fas fa-times"></i>
        </button>
    `;
    
    document.body.appendChild(alert);
    
    // Show alert with animation
    setTimeout(() => alert.classList.add('show'), 100);
    
    // Auto dismiss after 5 seconds
    setTimeout(() => {
        dismissAlert(alert);
    }, 5000);
    
    // Click to view notifications
    alert.addEventListener('click', function(e) {
        if (!e.target.closest('button')) {
            window.location.href = 'buyer-notification.php?filter=unread';
        }
    });
}

// Dismiss notification alert
function dismissAlert(element) {
    const alert = element.closest ? element.closest('.notification-alert') : element;
    if (alert) {
        alert.classList.remove('show');
        setTimeout(() => alert.remove(), 300);
    }
}

// Update notification badge
function updateNotificationBadge(count) {
    const badge = document.querySelector('.notification-badge');
    if (badge) {
        badge.textContent = count;
        // Add pulse animation
        badge.classList.add('pulse');
        setTimeout(() => badge.classList.remove('pulse'), 500);
    }
}

// Prepend new notification to the list
function prependNewNotification(notification) {
    const notificationsSection = document.querySelector('.notifications');
    if (!notificationsSection) return;
    
    // Check if "Today" section exists
    let todaySection = null;
    const sections = notificationsSection.querySelectorAll('.notif-section-header');
    sections.forEach(section => {
        if (section.textContent.includes('Today')) {
            todaySection = section;
        }
    });
    
    // Determine icon based on notification type
    let icon = 'fa-shopping-bag';
    if (notification.notif_type === 'order_accepted') {
        icon = 'fa-check-circle';
    } else if (notification.notif_type === 'order_declined') {
        icon = 'fa-times-circle';
    }
    
    // Create notification card HTML
    const notifCard = document.createElement('div');
    notifCard.className = `notif-card notif-${notification.notif_type} unread new-notification`;
    notifCard.innerHTML = `
        <div class="notif-content">
            <div class="notif-icon">
                <i class="fas ${icon}"></i>
            </div>
            <div class="notif-text">
                <p>${notification.notif_message}</p>
                <span class="notif-time">Just now</span>
            </div>
        </div>
        <div class="notif-actions-btn">
            <form method="POST" style="display: inline;">
                <input type="hidden" name="notif_id" value="${notification.notif_id}">
                <button type="submit" name="mark_read" class="mark-read-btn" title="Mark as read">
                    <i class="fas fa-check"></i>
                </button>
            </form>
            ${notification.checkout_id ? `
                <a href="buyer-orders.php?order_id=${notification.checkout_id}" class="view-item-btn" title="View order">
                    <i class="fas fa-eye"></i>
                </a>
            ` : ''}
        </div>
    `;
    
    // If no "Today" section exists, create it
    if (!todaySection) {
        const headerDiv = document.createElement('div');
        headerDiv.className = 'notif-section-header';
        headerDiv.innerHTML = '<i class="fas fa-calendar-day"></i><span>Today</span>';
        
        // Insert after the notif-header
        const notifHeader = notificationsSection.querySelector('.notif-header');
        if (notifHeader) {
            notifHeader.after(headerDiv);
            todaySection = headerDiv;
        }
    }
    
    // Insert notification after "Today" header
    if (todaySection) {
        todaySection.after(notifCard);
        
        // Add entrance animation
        setTimeout(() => {
            notifCard.style.animation = 'slideInNotif 0.5s ease';
        }, 50);
    }
    
    // Initialize click handler for new card
    notifCard.addEventListener('click', function(e) {
        if (!e.target.closest('button') && !e.target.closest('a')) {
            handleNotificationClick(this);
        }
    });
}

// Mark notification as read with animation
function markAsRead(notifId, cardElement) {
    if (cardElement.classList.contains('unread')) {
        cardElement.classList.add('marking-read');
        
        setTimeout(() => {
            cardElement.classList.remove('unread', 'marking-read');
            cardElement.classList.add('just-read');
            
            setTimeout(() => {
                cardElement.classList.remove('just-read');
            }, 500);
        }, 300);
    }
}

// Close notification on escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const alert = document.querySelector('.notification-alert');
        if (alert) {
            dismissAlert(alert);
        }
    }
});

// Stop polling when page is hidden (save resources)
document.addEventListener('visibilitychange', function() {
    if (document.hidden) {
        if (checkInterval) {
            clearInterval(checkInterval);
            checkInterval = null;
        }
    } else {
        if (!checkInterval) {
            startNotificationPolling();
            checkForNewNotifications(); // Check immediately when returning
        }
    }
});

// Add CSS animation for new notification
const style = document.createElement('style');
style.textContent = `
    @keyframes slideInNotif {
        from {
            transform: translateX(-100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    .new-notification {
        animation: slideInNotif 0.5s ease;
    }
    
    /* Additional styles for order-specific notifications */
    .notif-card.notif-order_accepted {
        border-left-color: #28a745;
    }
    
    .notif-card.notif-order_accepted .notif-icon {
        background: #d4edda;
        color: #28a745;
    }
    
    .notif-card.notif-order_declined {
        border-left-color: #dc3545;
    }
    
    .notif-card.notif-order_declined .notif-icon {
        background: #f8d7da;
        color: #dc3545;
    }
`;
document.head.appendChild(style);