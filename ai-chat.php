<?php
// AI Assistant Chat Page
$pageTitle = "AI Assistant";
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">AI Assistant</h1>
        <p class="page-subtitle">Ask questions about parking lot statuses, occupancy rates, earnings, or rates</p>
    </div>
</div>

<div class="chat-layout">
    <div class="chat-box" id="chat-interface">
        
        <!-- Chat message thread container -->
        <div class="chat-messages" id="chat-messages">
            <!-- Welcome Bot message -->
            <div class="chat-message bot">
                <p>Welcome back! I am your <strong>ParkFlow AI Assistant</strong>.</p>
                <p>I have access to live database logs, rates, and parking slot states. Ask me anything about the parking lot. For example:</p>
                <ul style="margin-left: 20px; margin-top: 6px; list-style-type: square;">
                    <li><em>"How many slots are currently empty?"</em></li>
                    <li><em>"What is the total revenue earned so far?"</em></li>
                    <li><em>"What are the pricing rates configured?"</em></li>
                </ul>
            </div>
        </div>

        <!-- Chat Input Form -->
        <form id="chat-form" class="chat-input-area">
            <input 
                type="text" 
                id="user-input" 
                class="chat-input" 
                placeholder="Ask me about slot occupancy or earnings..." 
                required 
                autocomplete="off"
            >
            <button type="submit" class="chat-send-btn" title="Send Query">
                <i class="fa-solid fa-paper-plane"></i>
            </button>
        </form>

    </div>
</div>

<!-- Chat Controller JS (Inline & Encapsulated) -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const chatForm = document.getElementById('chat-form');
    const userInput = document.getElementById('user-input');
    const chatMessages = document.getElementById('chat-messages');

    // 1. Submit form handler
    chatForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const promptText = userInput.value.trim();
        if (!promptText) return;

        // Append user message
        appendMessage('user', promptText);
        userInput.value = '';

        // Append loading message
        const loadingId = appendLoadingIndicator();

        // Scroll chat to bottom
        scrollToBottom();

        // Call backend API
        fetch('api/chat-handler.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ prompt: promptText })
        })
        .then(response => {
            if (!response.ok) {
                throw new Error("Server error: " + response.statusText);
            }
            return response.json();
        })
        .then(data => {
            removeLoadingIndicator(loadingId);
            if (data.success) {
                appendMessage('bot', data.response);
            } else {
                appendMessage('bot', "Sorry, I had trouble processing your query: " + data.response);
            }
            scrollToBottom();
        })
        .catch(err => {
            removeLoadingIndicator(loadingId);
            appendMessage('bot', "Error communicating with AI core: " + err.message);
            scrollToBottom();
        });
    });

    // 2. Append message element helper
    function appendMessage(sender, text) {
        const msgDiv = document.createElement('div');
        msgDiv.className = `chat-message ${sender}`;
        
        if (sender === 'bot') {
            msgDiv.innerHTML = parseMarkdown(text);
        } else {
            msgDiv.textContent = text;
        }
        
        chatMessages.appendChild(msgDiv);
    }

    // 3. Loading animation indicator helpers
    function appendLoadingIndicator() {
        const loadingId = 'loading-' + Date.now();
        const msgDiv = document.createElement('div');
        msgDiv.className = 'chat-message bot';
        msgDiv.id = loadingId;
        msgDiv.innerHTML = `
            <div style="display: flex; align-items: center; gap: 8px; color: var(--text-muted);">
                <i class="fa-solid fa-spinner fa-spin"></i>
                <span>Thinking...</span>
            </div>
        `;
        chatMessages.appendChild(msgDiv);
        return loadingId;
    }

    function removeLoadingIndicator(id) {
        const loadingDiv = document.getElementById(id);
        if (loadingDiv) loadingDiv.remove();
    }

    // 4. Scroll position locking
    function scrollToBottom() {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    // 5. Basic markdown to HTML parsing filter
    function parseMarkdown(text) {
        // Convert headers ### Header
        text = text.replace(/^### (.*?)$/gm, '<h3 style="margin-top: 12px; margin-bottom: 6px; color: var(--color-primary); font-size: 15px; font-weight: 600;">$1</h3>');
        text = text.replace(/^## (.*?)$/gm, '<h2 style="margin-top: 16px; margin-bottom: 8px; color: var(--color-primary); font-size: 17px; font-weight: 700;">$1</h2>');
        
        // Convert bold character formats
        text = text.replace(/\*\*(.*?)\*\*/g, '<strong style="color: var(--text-primary); font-weight: 600;">$1</strong>');
        text = text.replace(/\*(.*?)\*/g, '<em>$1</em>');
        
        // Convert code tags
        text = text.replace(/`(.*?)`/g, '<code style="font-family: \'Fira Code\', monospace; background: rgba(255,255,255,0.06); padding: 2px 6px; border-radius: 4px; color: var(--color-primary); font-size: 13px;">$1</code>');

        // Convert lists bullet formatting
        let lines = text.split('\n');
        let inList = false;
        let output = [];
        
        lines.forEach(line => {
            let trimmed = line.trim();
            if (trimmed.startsWith('* ') || trimmed.startsWith('- ')) {
                if (!inList) {
                    output.push('<ul style="margin-left: 20px; margin-bottom: 8px; list-style-type: disc;">');
                    inList = true;
                }
                output.push(`<li style="margin-bottom: 4px;">${trimmed.substring(2)}</li>`);
            } else {
                if (inList) {
                    output.push('</ul>');
                    inList = false;
                }
                output.push(line);
            }
        });
        
        if (inList) {
            output.push('</ul>');
        }

        let processed = output.join('\n');
        
        // Convert double breaks to paragraph closures, single breaks to line splits
        processed = processed.replace(/\n\n/g, '</p><p>').replace(/\n/g, '<br>');
        return `<p>${processed}</p>`;
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
