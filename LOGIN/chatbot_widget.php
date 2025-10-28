<?php
$userRole = isset($_SESSION['role']) ? strtolower($_SESSION['role']) : 'buyer';
?>

<button class="chatbot-btn" id="openChat" title="Open SoleTech Assistant">
    <i class="fas fa-robot"></i>
    <span class="tooltiptext">SoleTech Assistant</span>
</button>

<div class="chat-modal" id="chatModal">
    <!-- Header with branding and close button -->
    <div class="chat-header">
        <div class="header-content">
            <h2>SoleTech Assistant</h2>
            <p class="header-subtitle">Your Shop Helper</p>
        </div>
        <button id="closeChat" class="close-btn"><i class="fas fa-times"></i></button>
    </div>

    <!-- Removed role selector buttons - role now comes from session -->

    <div class="quick-actions" id="quickActions">
        <!-- Dynamically populated based on user's session role -->
    </div>

    <!-- Chat messages area -->
    <div class="chat-box" id="chatBox">
        <div class="welcome-message">
            <p><strong>Welcome to SoleTech Assistant!</strong></p>
            <p id="roleGreeting"></p>
        </div>
    </div>

    <!-- Message input form -->
    <form id="chatForm" class="chat-input-form">
        <input type="text" name="message" id="messageInput" placeholder="Ask me anything..." required>
        <button class="send-btn" type="submit" title="Send message">
            <i class="fas fa-paper-plane"></i>
        </button>
    </form>
</div>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<style>
    /* ========== FLOATING BUTTON ========== */
    .chatbot-btn {
        position: fixed;
        bottom: 30px;
        right: 30px;
        background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
        color: white;
        border: none;
        border-radius: 50%;
        width: 60px;
        height: 60px;
        font-size: 28px;
        cursor: pointer;
        box-shadow: 0 4px 15px rgba(37, 99, 235, 0.4);
        z-index: 999;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .chatbot-btn:hover {
        transform: scale(1.1);
        box-shadow: 0 6px 20px rgba(37, 99, 235, 0.6);
    }

    .chatbot-btn:active {
        transform: scale(0.95);
    }

    .tooltiptext {
        visibility: hidden;
        width: max-content;
        background-color: #1f2937;
        color: #fff;
        text-align: center;
        padding: 6px 12px;
        border-radius: 6px;
        position: absolute;
        bottom: 110%;
        right: 0;
        white-space: nowrap;
        z-index: 1;
        font-size: 13px;
        font-weight: 500;
        opacity: 0;
        transition: opacity 0.3s ease;
    }

    .chatbot-btn:hover .tooltiptext {
        visibility: visible;
        opacity: 1;
    }

    /* ========== CHAT MODAL ========== */
    .chat-modal {
        position: fixed;
        bottom: 100px;
        right: 30px;
        width: 420px;
        max-height: 700px;
        background: white;
        border-radius: 16px;
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
        display: none;
        flex-direction: column;
        overflow: hidden;
        z-index: 1001;
        animation: slideUp 0.3s ease;
    }

    @keyframes slideUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* ========== HEADER ========== */
    .chat-header {
        background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
        color: white;
        padding: 16px;
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
    }

    .header-content h2 {
        margin: 0;
        font-size: 18px;
        font-weight: 600;
    }

    .header-subtitle {
        margin: 4px 0 0 0;
        font-size: 12px;
        opacity: 0.9;
    }

    .close-btn {
        background: rgba(255, 255, 255, 0.2);
        border: none;
        color: white;
        width: 32px;
        height: 32px;
        border-radius: 8px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        transition: all 0.2s ease;
        flex-shrink: 0;
    }

    .close-btn:hover {
        background: rgba(255, 255, 255, 0.3);
    }

    /* ========== QUICK ACTIONS ========== */
    .quick-actions {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 8px;
        padding: 12px;
        background: #f9fafb;
        border-bottom: 1px solid #e5e7eb;
    }

    .quick-btn {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 4px;
        padding: 10px 8px;
        background: white;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        cursor: pointer;
        font-size: 11px;
        font-weight: 500;
        color: #374151;
        transition: all 0.2s ease;
        text-align: center;
    }

    .quick-btn i {
        font-size: 16px;
        color: #2563eb;
    }

    .quick-btn:hover {
        background: #eff6ff;
        border-color: #2563eb;
        color: #2563eb;
    }

    .quick-btn:active {
        transform: scale(0.95);
    }

    /* ========== CHAT BOX ========== */
    .chat-box {
        flex: 1;
        height: 320px;
        overflow-y: auto;
        padding: 16px;
        background: #ffffff;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .welcome-message {
        text-align: center;
        color: #6b7280;
        padding: 20px 0;
    }

    .welcome-message p {
        margin: 8px 0;
        font-size: 14px;
    }

    .welcome-message strong {
        color: #2563eb;
    }

    .msg {
        display: flex;
        margin-bottom: 8px;
        animation: fadeIn 0.3s ease;
        white-space: pre-wrap;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .msg.user {
        justify-content: flex-end;
    }

    .msg.user .msg-content {
        background: #2563eb;
        color: white;
        border-radius: 12px 12px 4px 12px;
    }

    .msg.bot {
        justify-content: flex-start;
    }

    .msg.bot .msg-content {
        background: #f3f4f6;
        color: #1f2937;
        border-radius: 12px 12px 12px 4px;
    }

    .msg-content {
        max-width: 75%;
        padding: 10px 12px;
        font-size: 14px;
        line-height: 1.4;
        word-wrap: break-word;
    }

    .msg-label {
        font-weight: 600;
        font-size: 12px;
        margin-bottom: 4px;
        opacity: 0.7;
    }

    .loading {
        display: flex;
        gap: 4px;
        align-items: center;
    }

    .loading span {
        width: 8px;
        height: 8px;
        background: #9ca3af;
        border-radius: 50%;
        animation: bounce 1.4s infinite;
    }

    .loading span:nth-child(2) {
        animation-delay: 0.2s;
    }

    .loading span:nth-child(3) {
        animation-delay: 0.4s;
    }

    @keyframes bounce {

        0%,
        80%,
        100% {
            opacity: 0.5;
            transform: translateY(0);
        }

        40% {
            opacity: 1;
            transform: translateY(-8px);
        }
    }

    /* ========== INPUT FORM ========== */
    .chat-input-form {
        display: flex;
        gap: 8px;
        border-top: 1px solid #e5e7eb;
        padding: 12px;
        background: #ffffff;
    }

    #messageInput {
        flex: 1;
        padding: 10px 12px;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        font-size: 14px;
        font-family: inherit;
        transition: all 0.2s ease;
    }

    #messageInput:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
    }

    .send-btn {
        background: #2563eb;
        color: white;
        border: none;
        width: 40px;
        height: 40px;
        border-radius: 8px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        transition: all 0.2s ease;
        flex-shrink: 0;
    }

    .send-btn:hover {
        background: #1d4ed8;
        transform: translateY(-2px);
    }

    .send-btn:active {
        transform: translateY(0);
    }

    /* ========== SCROLLBAR ========== */
    .chat-box::-webkit-scrollbar {
        width: 6px;
    }

    .chat-box::-webkit-scrollbar-track {
        background: #f3f4f6;
    }

    .chat-box::-webkit-scrollbar-thumb {
        background: #d1d5db;
        border-radius: 3px;
    }

    .chat-box::-webkit-scrollbar-thumb:hover {
        background: #9ca3af;
    }

    /* ========== RESPONSIVE ========== */
    @media (max-width: 480px) {
        .chat-modal {
            width: calc(100vw - 20px);
            max-height: 80vh;
            bottom: 80px;
            right: 10px;
        }

        .quick-actions {
            grid-template-columns: repeat(3, 1fr);
        }

        .msg-content {
            max-width: 85%;
        }
    }
</style>

<script>
    const modal = document.getElementById('chatModal');
    const openBtn = document.getElementById('openChat');
    const closeBtn = document.getElementById('closeChat');
    const form = document.getElementById('chatForm');
    const chatBox = document.getElementById('chatBox');
    const input = document.getElementById('messageInput');
    const quickActionsContainer = document.getElementById('quickActions');
    const roleGreeting = document.getElementById('roleGreeting');

    const userRole = '<?php echo $userRole; ?>';

    const roleQuickActions = {
        seller: [{
                label: 'Sold Items',
                icon: 'fas fa-chart-line',
                query: 'sold items?'
            },
            {
                label: 'Low Stock',
                icon: 'fas fa-exclamation-triangle',
                query: 'Show me low stock items'
            },
            {
                label: 'Recent Orders',
                icon: 'fas fa-shopping-bag',
                query: 'What are my recent orders?'
            },
            {
                label: 'Revenue',
                icon: 'fas fa-dollar-sign',
                query: 'What is my revenue this month?'
            },
            {
                label: 'Help',
                icon: 'fas fa-question-circle',
                query: 'How can I get help?'
            }
        ],
        buyer: [{
                label: 'My Orders',
                icon: 'fas fa-shopping-bag',
                query: 'Show me my orders'
            },
            {
                label: 'Pending Orders',
                icon: 'fas fa-clock',
                query: 'What are my pending orders?'
            },
            {
                label: 'Order Status',
                icon: 'fas fa-info-circle',
                query: 'What is my order status?'
            },
            {
                label: 'Track Order',
                icon: 'fas fa-map-marker-alt',
                query: 'Track my order'
            },
            {
                label: 'Help',
                icon: 'fas fa-question-circle',
                query: 'How can I get help?'
            }
        ],
        admin: [{
                label: 'Total Users',
                icon: 'fas fa-users',
                query: 'How many total users do we have?'
            },
            {
                label: 'Top Products',
                icon: 'fas fa-star',
                query: 'What are the most sold products?'
            },
            {
                label: 'Revenue',
                icon: 'fas fa-chart-bar',
                query: 'What is the total revenue?'
            },
            {
                label: 'Analytics',
                icon: 'fas fa-chart-pie',
                query: 'Show me analytics'
            },
            {
                label: 'Help',
                icon: 'fas fa-question-circle',
                query: 'How can I get help?'
            }
        ]
    };

    function initializeRole() {
        const actions = roleQuickActions[userRole] || roleQuickActions.buyer;

        quickActionsContainer.innerHTML = '';
        actions.forEach(action => {
            const btn = document.createElement('button');
            btn.className = 'quick-btn';
            btn.setAttribute('data-query', action.query);
            btn.innerHTML = `
                <i class="${action.icon}"></i>
                <span>${action.label}</span>
            `;
            btn.onclick = () => {
                input.value = action.query;
                sendMessage(action.query);
            };
            quickActionsContainer.appendChild(btn);
        });

        const roleNames = {
            seller: 'Seller',
            buyer: 'Buyer',
            admin: 'Administrator'
        };
        roleGreeting.textContent = `Click a quick action button above or type your question below.`;
    }

    openBtn.onclick = () => {
        modal.style.display = 'flex';
        input.focus();
    };

    closeBtn.onclick = () => {
        modal.style.display = 'none';
    };

    form.onsubmit = (e) => {
        e.preventDefault();
        const msg = input.value.trim();
        if (!msg) return;
        sendMessage(msg);
    };

    function sendMessage(msg) {
        // Add user message to chat
        const userMsg = document.createElement('div');
        userMsg.className = 'msg user';
        userMsg.innerHTML = `<div class="msg-content"><div class="msg-label">You</div>${escapeHtml(msg)}</div>`;
        chatBox.appendChild(userMsg);
        chatBox.scrollTop = chatBox.scrollHeight;
        input.value = '';

        // Show loading indicator
        const loadingMsg = document.createElement('div');
        loadingMsg.className = 'msg bot';
        loadingMsg.innerHTML = `<div class="msg-content"><div class="loading"><span></span><span></span><span></span></div></div>`;
        chatBox.appendChild(loadingMsg);
        chatBox.scrollTop = chatBox.scrollHeight;

        fetch('/LOGIN/chatbot.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: new URLSearchParams({
                    message: msg,
                    role: userRole
                })
            })
            .then(res => res.json())
            .then(data => {
                // Remove loading message
                loadingMsg.remove();

                // Add bot response
                const botMsg = document.createElement('div');
                botMsg.className = 'msg bot';
                botMsg.innerHTML = `<div class="msg-content"><div class="msg-label">SoleTech</div>${escapeHtml(data.reply)}</div>`;
                chatBox.appendChild(botMsg);
                chatBox.scrollTop = chatBox.scrollHeight;
            })
            .catch(err => {
                loadingMsg.remove();
                const errorMsg = document.createElement('div');
                errorMsg.className = 'msg bot';
                errorMsg.innerHTML = `<div class="msg-content"><div class="msg-label">Error</div>Sorry, something went wrong. Please try again.</div>`;
                chatBox.appendChild(errorMsg);
                chatBox.scrollTop = chatBox.scrollHeight;
            });
    }

    function escapeHtml(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, m => map[m]);
    }

    initializeRole();
</script>