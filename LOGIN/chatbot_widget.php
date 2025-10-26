<!-- chatbot_widget.php -->
<button class="chatbot-btn" id="openChat"><i class="fas fa-robot"></i><span class="tooltiptext">Chatbot</span></button>

<div class="chat-modal" id="chatModal">
    <div class="chat-header">
        <h2>SoleTech Assistant</h2>
        <button id="closeChat"><i class="fas fa-times"></i></button>
    </div>
    <div class="chat-box" id="chatBox">
        <p style="color:gray;">Ask about trends, orders, or products...</p>
    </div>

    <form id="chatForm">
        <input type="text" name="message" id="messageInput" placeholder="Type your question..." required>
        <button class="send-btn" type="submit">Send</button>
    </form>
</div>

<script>
    const modals = document.getElementById('chatModal');
    const openBtns = document.getElementById('openChat');
    const closeBtn = document.getElementById('closeChat');
    const form = document.getElementById('chatForm');
    const chatBox = document.getElementById('chatBox');
    const input = document.getElementById('messageInput');

    openBtns.onclick = () => modals.style.display = 'flex';
    closeBtn.onclick = () => modals.style.display = 'none';

    form.onsubmit = async (e) => {
        e.preventDefault();
        const msg = input.value.trim();
        if (!msg) return;

        chatBox.innerHTML += `<div class="msg user"><strong>You:</strong> ${msg}</div>`;
        chatBox.scrollTop = chatBox.scrollHeight;
        input.value = "";

        const response = await fetch("/LOGIN/chatbot.php", { // use absolute path
            method: "POST",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded"
            },
            body: new URLSearchParams({
                message: msg
            })
        });

        const data = await response.json();
        chatBox.innerHTML += `<div class="msg bot"><strong>SoleTech:</strong> ${data.reply}</div>`;
        chatBox.scrollTop = chatBox.scrollHeight;
    };
</script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
    /* Floating robot button */
    .chatbot-btn {
        position: fixed;
        bottom: 30px;
        right: 30px;
        background: #2563eb;
        color: white;
        border: none;
        border-radius: 50%;
        width: 60px;
        height: 60px;
        font-size: 28px;
        cursor: pointer;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
        z-index: 1;
    }

    .tooltiptext {
        visibility: hidden;
        width: max-content;
        background-color: #000;
        color: #fff;
        text-align: center;
        padding: 4px 8px;
        border-radius: 5px;
        position: absolute;
        bottom: 110%;
        right: 0;
        white-space: nowrap;
        z-index: 1;
        font-size: 14px;
    }

    .chatbot-btn:hover {
        background: #c7a432ff;
    }

    .chatbot-btn:hover .tooltiptext {
        visibility: visible;
    }

    .fa-times {
        padding: 5px 10px 5px 10px;
        border-radius: 20px;
        color: white;
        background-color: #ac1414ff;
        font-size: 15px;
    }

    .fa-times:hover {
        background-color: #d48427ff;
    }

    #closeChat {
        background-color: #2563eb;
        border: none;
    }

    /* Chat modal */
    .chat-modal {
        position: fixed;
        bottom: 100px;
        right: 30px;
        width: 400px;
        background: white;
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
        display: none;
        flex-direction: column;
        overflow: hidden;
        z-index: 1001;
    }

    .chat-header {
        background: #2563eb;
        color: white;
        padding: 12px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .chat-box {
        height: 350px;
        overflow-y: auto;
        padding: 15px;
        background: #fafafa;
    }

    .msg {
        margin-bottom: 8px;
    }

    .msg.user {
        text-align: right;
        color: #2563eb;
    }

    .msg.bot {
        text-align: left;
        color: #111827;
    }

    form {
        display: flex;
        border-top: 1px solid #ddd;
        padding: 10px;
    }

    #messageInput[type="text"] {
        flex: 1;
        padding: 8px;
        border-radius: 8px;
        border: 1px solid #ccc;
        margin-right: 8px;
    }

    button.send-btn {
        background: #2563eb;
        color: white;
        border: none;
        padding: 8px 12px;
        border-radius: 8px;
        cursor: pointer;
    }

    button.send-btn:hover {
        background: #1d4ed8;
    }
</style>