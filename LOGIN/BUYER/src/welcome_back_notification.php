<?php
// Check if account was just reactivated
if (isset($_SESSION['account_reactivated']) && $_SESSION['account_reactivated'] === true) {
    // Clear the flag so it doesn't show again
    unset($_SESSION['account_reactivated']);
?>
    <!-- Welcome Back Notification -->
    <div id="welcomeBackNotification" style="
        position: fixed;
        top: 80px;
        right: 20px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 20px 30px;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        z-index: 10000;
        display: flex;
        align-items: center;
        gap: 15px;
        animation: slideInRight 0.5s ease-out;
        max-width: 400px;
    ">
        <div style="font-size: 32px;">🎉</div>
        <div>
            <div style="font-size: 18px; font-weight: 600; margin-bottom: 5px;">Welcome Back!</div>
            <div style="font-size: 14px; opacity: 0.95;">Your account has been successfully reactivated.</div>
        </div>
        <button onclick="this.parentElement.remove()" style="
            background: rgba(255,255,255,0.2);
            border: none;
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-left: auto;
            transition: background 0.3s;
        " onmouseover="this.style.background='rgba(255,255,255,0.3)'" 
           onmouseout="this.style.background='rgba(255,255,255,0.2)'">
            ×
        </button>
    </div>

    <style>
    @keyframes slideInRight {
        from {
            transform: translateX(400px);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    </style>

    <script>
    // Auto-hide the notification after 5 seconds
    setTimeout(function() {
        const notification = document.getElementById('welcomeBackNotification');
        if (notification) {
            notification.style.transition = 'opacity 0.5s, transform 0.5s';
            notification.style.opacity = '0';
            notification.style.transform = 'translateX(400px)';
            setTimeout(() => notification.remove(), 500);
        }
    }, 5000);
    </script>
<?php
}
?>