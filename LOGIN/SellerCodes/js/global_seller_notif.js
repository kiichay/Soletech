// connected sa notifications.php

(function() {
    'use strict';
    
    // Configuration
    const CHECK_INTERVAL = 30000; // 30 seconds
    const ALERT_DURATION = 6000; // 6 seconds
    
    // Track last notification count to detect new ones
    let lastNotificationCount = 0;
    let isInitialized = false;
    
    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        initializeGlobalNotifications();
    });
    
    function initializeGlobalNotifications() {
        if (isInitialized) return;
        isInitialized = true;

        getInitialNotificationCount();
        setInterval(checkForNewNotifications, CHECK_INTERVAL);
        document.addEventListener('visibilitychange', function() {
            if (!document.hidden) {
                checkForNewNotifications();
            }
        });
    }
    
    // Get initial notification count
    function getInitialNotificationCount() {
        fetch('checkInventory_notif.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const badge = document.querySelector('.notification-badge');
                    if (badge) {
                        lastNotificationCount = parseInt(badge.textContent) || 0;
                    }
                }
            })
            .catch(error => {
                console.log('Error getting initial count:', error);
            });
    }
    
    // Check for new notifications
    function checkForNewNotifications() {
        fetch('checkInventory_notif.php')
            .then(response => response.json())
            .then(data => {
                if (data.success && data.notifications_created > 0) {
                    handleNewNotifications(data);
                }
            })
            .catch(error => {
                console.log('Error checking notifications:', error);
            });
    }
    
    // Handle new notifications
    function handleNewNotifications(data) {
        const newCount = data.notifications_created;
        
        // Update badge count
        updateNotificationBadges(newCount);
        showNotificationPopup(newCount);
        playNotificationSound();
        showBrowserNotification(newCount);
        lastNotificationCount += newCount;
    }
    
    // Update all notification badges on page
    function updateNotificationBadges(increment) {
        const badges = document.querySelectorAll('.notification-badge');
        
        badges.forEach(badge => {
            let currentCount = parseInt(badge.textContent) || 0;
            let newCount = currentCount + increment;
            
            badge.textContent = newCount;
            badge.style.display = 'inline-block';
            
            // Pulse animation
            badge.classList.remove('pulse');
            void badge.offsetWidth; // Trigger reflow
            badge.classList.add('pulse');
            
            setTimeout(() => {
                badge.classList.remove('pulse');
            }, 500);
        });
    }
    
    // Show notification popup
    function showNotificationPopup(count) {
        // Remove existing popup if any
        const existingPopup = document.querySelector('.global-notification-popup');
        if (existingPopup) {
            existingPopup.remove();
        }
        
        // Create new popup
        const popup = document.createElement('div');
        popup.className = 'global-notification-popup';
        popup.innerHTML = `
            <div class="popup-icon">
                <i class="fas fa-bell"></i>
            </div>
            <div class="popup-content">
                <div class="popup-title">New Notification${count > 1 ? 's' : ''}</div>
                <div class="popup-message">You have ${count} new notification${count > 1 ? 's' : ''}</div>
            </div>
            <button class="popup-close" aria-label="Close">
                <i class="fas fa-times"></i>
            </button>
        `;
        
        document.body.appendChild(popup);
        
        // Animate in
        setTimeout(() => {
            popup.classList.add('show');
        }, 100);
        
        // Click to view notifications
        popup.addEventListener('click', function(e) {
            if (!e.target.closest('.popup-close')) {
                window.location.href = 'notification.php';
            }
        });     
        popup.querySelector('.popup-close').addEventListener('click', function(e) {
            e.stopPropagation();
            closePopup(popup);
        });
      
        // Auto close after duration
        setTimeout(() => {
            closePopup(popup);
        }, ALERT_DURATION);
    }
    
    // Close popup with animation
    function closePopup(popup) {
        if (!popup) return;
        
        popup.classList.remove('show');
        setTimeout(() => {
            if (popup.parentElement) {
                popup.remove();
            }
        }, 300);
    }

    function playNotificationSound() {
        try {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();
            
            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);
            
            oscillator.frequency.value = 800;
            oscillator.type = 'sine';
            
            gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.3);
            
            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + 0.3);
        } catch (e) {
            console.log('Audio notification failed:', e);
        }
    }
    function showBrowserNotification(count) {
        if (!("Notification" in window)) {
            return;
        }
        
        if (Notification.permission === "granted") {
            new Notification("SoleTech", {
                body: `You have ${count} new notification${count > 1 ? 's' : ''}`,
                icon: 'images/logo.png',
                badge: 'images/logo.png',
                tag: 'soletech-notification',
                renotify: true
            });
        } else if (Notification.permission !== "denied") {
            Notification.requestPermission().then(function(permission) {
                if (permission === "granted") {
                    new Notification("SoleTech", {
                        body: `You have ${count} new notification${count > 1 ? 's' : ''}`,
                        icon: 'images/logo.png',
                        badge: 'images/logo.png'
                    });
                }
            });
        }
    }
    
    // Expose functions globally if needed
    window.GlobalNotifications = {
        checkNow: checkForNewNotifications,
        updateBadges: updateNotificationBadges
    };
    
    const css = `
.global-notification-popup {
    position: fixed;
    top: 20px;
    right: 20px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.15);
    padding: 16px 20px;
    display: flex;
    align-items: center;
    gap: 15px;
    z-index: 10000;
    min-width: 320px;
    max-width: 400px;
    transform: translateX(450px);
    opacity: 0;
    transition: all 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55);
    cursor: pointer;
    border-left: 4px solid #b88c58;
}

.global-notification-popup.show {
    transform: translateX(0);
    opacity: 1;
}

.global-notification-popup:hover {
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
    transform: translateX(0) scale(1.02);
}

.popup-icon {
    flex-shrink: 0;
    width: 45px;
    height: 45px;
    background: linear-gradient(135deg, #b88c58 0%, #d4a574 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    animation: ringBell 0.8s ease;
}

.popup-icon i {
    color: white;
    font-size: 20px;
}

@keyframes ringBell {
    0%, 100% { transform: rotate(0deg); }
    10%, 30%, 50%, 70%, 90% { transform: rotate(-15deg); }
    20%, 40%, 60%, 80% { transform: rotate(15deg); }
}

.popup-content {
    flex: 1;
    min-width: 0;
}

.popup-title {
    font-family: 'Poppins', sans-serif;
    font-size: 15px;
    font-weight: 600;
    color: #2c2c2c;
    margin-bottom: 3px;
}

.popup-message {
    font-family: 'Poppins', sans-serif;
    font-size: 13px;
    color: #666;
    line-height: 1.4;
}

.popup-close {
    flex-shrink: 0;
    background: none;
    border: none;
    color: #999;
    cursor: pointer;
    width: 28px;
    height: 28px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 6px;
    transition: all 0.2s;
    padding: 0;
}

.popup-close:hover {
    background: #f5f5f5;
    color: #666;
}

@keyframes pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.3); }
}

.notification-badge.pulse {
    animation: pulse 0.6s ease;
    background: #ff4444 !important;
}

.global-notification-popup::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    height: 3px;
    background: linear-gradient(90deg, #b88c58 0%, #d4a574 100%);
    border-radius: 0 0 0 12px;
    animation: progressBar 6s linear;
}

@keyframes progressBar {
    from { width: 100%; }
    to { width: 0%; }
}

@media (max-width: 768px) {
    .global-notification-popup {
        right: 10px;
        left: 10px;
        max-width: none;
        min-width: 0;
        top: 10px;
        padding: 14px 16px;
    }
    .popup-icon { width: 40px; height: 40px; }
    .popup-icon i { font-size: 18px; }
    .popup-title { font-size: 14px; }
    .popup-message { font-size: 12px; }
}

@media (max-width: 1024px) {
    .global-notification-popup {
        right: 15px;
        max-width: 350px;
    }
}

@media (prefers-color-scheme: dark) {
    .global-notification-popup {
        background: #2c2c2c;
        border-left-color: #d4a574;
    }
    .popup-title { color: #f0f0f0; }
    .popup-message { color: #b0b0b0; }
    .popup-close { color: #808080; }
    .popup-close:hover {
        background: #3a3a3a;
        color: #b0b0b0;
    }
}

.global-notification-popup:focus-within {
    outline: 2px solid #b88c58;
    outline-offset: 2px;
}

@media print {
    .global-notification-popup {
        display: none !important;
    }
}
`;
// Inject CSS
    const styleTag = document.createElement('style');
    styleTag.textContent = css;
    document.head.appendChild(styleTag);

})();