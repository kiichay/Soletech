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
    const notifCards = document.querySelectorAll('.notif-card');
    notifCards.forEach(card => {
        card.addEventListener('click', function(e) {
            // Don't trigger if clicking on buttons
            if (!e.target.closest('button') && !e.target.closest('a')) {
                handleNotificationClick(this);
            }
        });
    });
    // Add collapsible section headers
    const sectionHeaders = document.querySelectorAll('.notif-section-header');
    sectionHeaders.forEach(header => {
        header.style.cursor = 'pointer';
        header.addEventListener('click', function() {
            this.classList.toggle('collapsed');
            const cards = [];
            let sibling = this.nextElementSibling;
            
            while (sibling && !sibling.classList.contains('notif-section-header')) {
                if (sibling.classList.contains('notif-card')) {
                    cards.push(sibling);
                }
                sibling = sibling.nextElementSibling;
            }
            
            cards.forEach(card => {
                if (card.style.display === 'none') {
                    card.style.display = 'flex';
                    setTimeout(() => {
                        card.style.opacity = '1';
                    }, 10);
                } else {
                    card.style.opacity = '0';
                    setTimeout(() => {
                        card.style.display = 'none';
                    }, 300);
                }
            });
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
    // Check every 1 minute for new notifications
    checkInterval = setInterval(checkForNewNotifications, 60000);
    
    // Also check immediately when page loads
    checkForNewNotifications();
}

// Check for new notifications
async function checkForNewNotifications() {
    try {
        const response = await fetch('./Backend/check-buyer-notifications.php');
        const data = await response.json();
        
        if (data.success) {
            const newCount = data.unread_count;
            
            // If there are new notifications
            if (newCount > lastNotificationCount) {
                showNewNotificationAlert(newCount - lastNotificationCount);
                updateNotificationBadge(newCount);
                
                // Optionally reload notifications section
                if (data.latest_notification) {
                    prependNewNotification(data.latest_notification);
                }
            }
            
            // Update last count
            lastNotificationCount = newCount;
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
    let iconClass = '';
    
    switch (notification.notif_type) {
        case 'order_accepted':
            icon = 'fa-check-circle';
            iconClass = 'icon-success';
            break;
        case 'order_declined':
            icon = 'fa-times-circle';
            iconClass = 'icon-danger';
            break;
        case 'order_in_transit':
            icon = 'fa-truck';
            iconClass = 'icon-info';
            break;
        case 'order_ready_pickup':
            icon = 'fa-store';
            iconClass = 'icon-warning';
            break;
        case 'order_received':
            icon = 'fa-star';
            iconClass = 'icon-primary';
            break;
        default:
            icon = 'fa-bell';
    }
    
    // Create notification card HTML
    const notifCard = document.createElement('div');
    notifCard.className = `notif-card notif-${notification.notif_type} unread new-notification`;
    notifCard.innerHTML = `
        <div class="notif-content">
            <div class="notif-icon ${iconClass}">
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
                <a href="buyer-checkout.php?order_id=${notification.checkout_id}" class="view-item-btn" title="View order">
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
    
    .notif-clicked {
        transform: scale(0.98);
        transition: transform 0.2s ease;
    }
    
    .marking-read {
        opacity: 0.6;
        transition: opacity 0.3s ease;
    }
    
    .just-read {
        background-color: #f0f9ff;
        transition: background-color 0.5s ease;
    }
    
    /* Alert styles */
    .notification-alert {
        position: fixed;
        top: -100px;
        right: 20px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 16px 24px;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        display: flex;
        align-items: center;
        gap: 12px;
        z-index: 10000;
        cursor: pointer;
        transition: all 0.3s cubic-bezier(0.68, -0.55, 0.265, 1.55);
        max-width: 400px;
    }
    
    .notification-alert.show {
        top: 20px;
    }
    
    .notification-alert:hover {
        transform: translateY(-2px);
        box-shadow: 0 15px 40px rgba(0, 0, 0, 0.4);
    }
    
    .notification-alert i.fa-bell {
        font-size: 24px;
        animation: ringBell 0.5s ease-in-out infinite alternate;
    }
    
    @keyframes ringBell {
        0% { transform: rotate(-15deg); }
        100% { transform: rotate(15deg); }
    }
    
    .notification-alert span {
        flex: 1;
        font-weight: 500;
        font-size: 14px;
    }
    
    .notification-alert button {
        background: rgba(255, 255, 255, 0.2);
        border: none;
        color: white;
        width: 28px;
        height: 28px;
        border-radius: 50%;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: background 0.2s ease;
    }
    
    .notification-alert button:hover {
        background: rgba(255, 255, 255, 0.3);
    }
    
    /* Pulse animation for badge */
    .notification-badge.pulse {
        animation: pulseBadge 0.5s ease;
    }
    
    @keyframes pulseBadge {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.2); }
    }
    
    /* Additional notification type styles */
    .notif-card.notif-order_accepted {
        border-left: 4px solid #28a745;
    }
    
    .notif-card.notif-order_declined {
        border-left: 4px solid #dc3545;
    }
    
    .notif-card.notif-order_in_transit {
        border-left: 4px solid #17a2b8;
    }
    
    .notif-card.notif-order_ready_pickup {
        border-left: 4px solid #ffc107;
    }
    
    .notif-card.notif-order_received {
        border-left: 4px solid #6f42c1;
    }
`;
document.head.appendChild(style);