// notification.js - Enhanced Notification Management

document.addEventListener('DOMContentLoaded', function() {
    initializeNotifications();
    checkForNewNotifications();
});

function initializeNotifications() {
    // Add click animation to notification cards
    const notifCards = document.querySelectorAll('.notif-card');
    notifCards.forEach(card => {
        card.addEventListener('click', function(e) {
            // Don't trigger if clicking on buttons or forms
            if (!e.target.closest('button') && !e.target.closest('form')) {
                this.classList.add('notif-clicked');
                setTimeout(() => {
                    this.classList.remove('notif-clicked');
                }, 300);
            }
        });
    });

    // Add smooth scroll to sections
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

    // Handle mark as read buttons
    const markReadBtns = document.querySelectorAll('.mark-read-btn');
    markReadBtns.forEach(btn => {
        const form = btn.closest('form');
        if (form) {
            form.addEventListener('submit', function(e) {
                const card = this.closest('.notif-card');
                if (card) {
                    card.classList.add('marking-read');
                    // Form will submit normally via POST
                }
            });
        }
    });

    // Handle mark all as read button
    const markAllBtn = document.querySelector('button[name="mark_all_read"]');
    if (markAllBtn) {
        const form = markAllBtn.closest('form');
        if (form) {
            form.addEventListener('submit', function(e) {
                const unreadCards = document.querySelectorAll('.notif-card.unread');
                unreadCards.forEach((card, index) => {
                    setTimeout(() => {
                        card.classList.add('marking-read');
                    }, index * 50);
                });
                // Form will submit normally via POST
            });
        }
    }

    // Add filter animation
    const filterBtns = document.querySelectorAll('.filter-btns button');
    filterBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            filterBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
        });
    });
}

// Check for new notifications periodically
function checkForNewNotifications() {

    checkNotifications();
    
    // Check every 1 minutes
    setInterval(() => {
        checkNotifications();
    }, 60000); // 1 minutes
}

// Function to check both inventory and order notifications
function checkNotifications() {
    fetch('checkInventory_notif.php')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.notifications_created > 0) {
                showNewNotificationAlert(data.notifications_created);
                updateNotificationBadge(data.notifications_created);
            }
        })
        .catch(error => {
            console.log('Error checking notifications:', error);
        });
}

// Show alert for new notifications
function showNewNotificationAlert(count) {
    const alert = document.createElement('div');
    alert.className = 'notification-alert';
    alert.innerHTML = `
        <i class="fas fa-bell"></i>
        <span>Refresh ${count} new notification${count > 1 ? 's' : ''}</span>
        <button onclick="this.parentElement.remove()">
            <i class="fas fa-times"></i>
        </button>
    `;
    
    document.body.appendChild(alert);
    
    // Animate in
    setTimeout(() => {
        alert.classList.add('show');
    }, 100);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        alert.classList.remove('show');
        setTimeout(() => {
            alert.remove();
        }, 300);
    }, 5000);
    
    // Click to reload
    alert.addEventListener('click', function(e) {
        if (!e.target.closest('button')) {
            location.reload();
        }
    });
}

// Update notification badge count
function updateNotificationBadge(change) {
    const badge = document.querySelector('.notification-badge');
    if (badge) {
        let currentCount = parseInt(badge.textContent) || 0;
        let newCount = Math.max(0, currentCount + change);
        
        if (newCount > 0) {
            badge.textContent = newCount;
            badge.style.display = 'inline-block';
            
            // Pulse animation
            badge.classList.add('pulse');
            setTimeout(() => {
                badge.classList.remove('pulse');
            }, 500);
        } else {
            badge.style.display = 'none';
        }
    }
}

// Format notification time (for dynamic updates)
function formatNotificationTime(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const diffMs = now - date;
    const diffMins = Math.floor(diffMs / 60000);
    const diffHours = Math.floor(diffMs / 3600000);
    const diffDays = Math.floor(diffMs / 86400000);
    
    if (diffMins < 1) {
        return 'Just now';
    } else if (diffMins < 60) {
        return `${diffMins} minute${diffMins > 1 ? 's' : ''} ago`;
    } else if (diffHours < 24) {
        return `${diffHours} hour${diffHours > 1 ? 's' : ''} ago`;
    } else if (diffDays < 7) {
        return `${diffDays} day${diffDays > 1 ? 's' : ''} ago`;
    } else {
        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    }
}

// Add notification sound effect (optional)
function playNotificationSound() {
    // You can add an audio element if you want sound notifications
    const audio = new Audio('data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdJivrJBhNjVgodDbq2EcBj+a2/LDciUFLIHO8tiJNwgZaLvt559NEAxQp+PwtmMcBjiR1/LMeSwFJHfH8N2QQAoUXrTp66hVFApGn+DyvmwhBjiNz/HPhS4FKHzN8t2UPwgVYrjr8KFZEw1Po+Lzt2ceBy+Oyv');
    audio.volume = 0.3;
    audio.play().catch(e => console.log('Audio play failed:', e));
}

// Handle keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Ctrl/Cmd + R to mark all as read
    if ((e.ctrlKey || e.metaKey) && e.key === 'r') {
        e.preventDefault();
        const markAllBtn = document.querySelector('button[name="mark_all_read"]');
        if (markAllBtn) {
            markAllBtn.click();
        }
    }
    
    // Escape to clear filters
    if (e.key === 'Escape') {
        const allFilterBtn = document.querySelector('.filter-btns a[href*="filter=all"] button');
        if (allFilterBtn && !allFilterBtn.classList.contains('active')) {
            window.location.href = 'notification.php?filter=all';
        }
    }
});

// Add smooth fade-in for notifications on load
window.addEventListener('load', function() {
    const notifCards = document.querySelectorAll('.notif-card');
    notifCards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            card.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 50);
    });
});

// Auto-refresh notifications every 5 minutes
setInterval(() => {
    const currentFilter = new URLSearchParams(window.location.search).get('filter') || 'all';
    fetch(`notification.php?filter=${currentFilter}`)
        .then(response => response.text())
        .then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const newNotifications = doc.querySelector('.notifications');
            const currentNotifications = document.querySelector('.notifications');
            
            if (newNotifications && currentNotifications) {
                const oldCount = currentNotifications.querySelectorAll('.notif-card').length;
                const newCount = newNotifications.querySelectorAll('.notif-card').length;
                
                if (newCount > oldCount) {
                    showNewNotificationAlert(newCount - oldCount);
                }
            }
        })
        .catch(error => console.log('Auto-refresh error:', error));
}, 5000); // 5 minutes

// Export functions for global access
window.updateNotificationBadge = updateNotificationBadge;
window.playNotificationSound = playNotificationSound;