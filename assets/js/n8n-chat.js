(function () {
    'use strict';

    var toggle, chatWindow, messagesContainer, input, sendBtn, closeBtn, container;
    var sessionId = sessionStorage.getItem('n8n_chat_session_id') || '';
    var isOpen = false;
    var isSending = false;

    function init() {
        toggle            = document.getElementById('n8n-chat-toggle');
        chatWindow        = document.getElementById('n8n-chat-window');
        messagesContainer = document.getElementById('n8n-chat-messages');
        input             = document.getElementById('n8n-chat-input');
        sendBtn           = document.getElementById('n8n-chat-send');
        closeBtn          = chatWindow ? chatWindow.querySelector('.n8n-chat-close') : null;
        container         = document.getElementById('n8n-chat-container');

        if (!toggle || !chatWindow) return;

        toggle.addEventListener('click', toggleChat);
        if (closeBtn) closeBtn.addEventListener('click', closeChat);
        if (sendBtn) sendBtn.addEventListener('click', sendMessage);
        if (input) {
            input.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    sendMessage();
                }
            });
            input.addEventListener('input', updateSendButtonState);
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && isOpen) {
                closeChat();
            }
        });

        // Show welcome message after delay (only once per session).
        if (typeof n8nChat !== 'undefined' && n8nChat.welcomeEnabled && !sessionStorage.getItem('n8n_chat_welcome_shown')) {
            setTimeout(function () {
                addMessage(n8nChat.welcomeText, 'ai');
                sessionStorage.setItem('n8n_chat_welcome_shown', '1');
            }, n8nChat.welcomeDelay || 500);
        }

        updateSendButtonState();
    }

    function toggleChat() {
        if (isOpen) {
            closeChat();
        } else {
            openChat();
        }
    }

    function openChat() {
        isOpen = true;
        chatWindow.classList.add('n8n-chat-open');
        toggle.style.display = 'none';
        // Focus the input after a tiny delay so the animation starts first.
        setTimeout(function () {
            if (input) input.focus();
        }, 50);
        scrollToBottom();
    }

    function closeChat() {
        isOpen = false;
        // Move focus out BEFORE hiding, to avoid aria-hidden focus trap.
        toggle.style.display = 'flex';
        toggle.focus();
        chatWindow.classList.remove('n8n-chat-open');
    }

    /**
     * Lightweight Markdown parser for AI responses.
     */
    function parseMarkdown(text) {
        if (!text) return '';

        var html = text
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');

        // Fenced code blocks.
        html = html.replace(/```(\w*)\n([\s\S]*?)```/g, function (_, lang, code) {
            return '<pre class="n8n-md-pre"><code class="n8n-md-code' +
                (lang ? ' n8n-md-lang-' + lang : '') + '">' + code.trimEnd() + '</code></pre>';
        });

        var lines = html.split('\n');
        var output = [];
        var inList = false;
        var listType = '';
        var i = 0;

        while (i < lines.length) {
            var line = lines[i];

            if (line.indexOf('<pre') !== -1) {
                var preLine = line;
                while (preLine.indexOf('</pre>') === -1 && i < lines.length - 1) {
                    i++;
                    preLine += '\n' + lines[i];
                }
                if (inList) { output.push('</' + listType + '>'); inList = false; }
                output.push(preLine);
                i++;
                continue;
            }

            if (/^(\*{3,}|-{3,}|_{3,})\s*$/.test(line)) {
                if (inList) { output.push('</' + listType + '>'); inList = false; }
                output.push('<hr class="n8n-md-hr">');
                i++;
                continue;
            }

            var headingMatch = line.match(/^(#{1,6})\s+(.+)$/);
            if (headingMatch) {
                if (inList) { output.push('</' + listType + '>'); inList = false; }
                var level = headingMatch[1].length;
                output.push('<h' + level + ' class="n8n-md-h">' + parseInline(headingMatch[2]) + '</h' + level + '>');
                i++;
                continue;
            }

            if (/^&gt;\s?/.test(line)) {
                if (inList) { output.push('</' + listType + '>'); inList = false; }
                var quoteLines = [];
                while (i < lines.length && /^&gt;\s?/.test(lines[i])) {
                    quoteLines.push(lines[i].replace(/^&gt;\s?/, ''));
                    i++;
                }
                output.push('<blockquote class="n8n-md-blockquote">' + parseInline(quoteLines.join('<br>')) + '</blockquote>');
                continue;
            }

            var ulMatch = line.match(/^[\s]*[-*+]\s+(.+)$/);
            if (ulMatch) {
                if (inList && listType !== 'ul') { output.push('</' + listType + '>'); inList = false; }
                if (!inList) { output.push('<ul class="n8n-md-ul">'); inList = true; listType = 'ul'; }
                output.push('<li>' + parseInline(ulMatch[1]) + '</li>');
                i++;
                continue;
            }

            var olMatch = line.match(/^[\s]*\d+[.)]\s+(.+)$/);
            if (olMatch) {
                if (inList && listType !== 'ol') { output.push('</' + listType + '>'); inList = false; }
                if (!inList) { output.push('<ol class="n8n-md-ol">'); inList = true; listType = 'ol'; }
                output.push('<li>' + parseInline(olMatch[1]) + '</li>');
                i++;
                continue;
            }

            if (inList) { output.push('</' + listType + '>'); inList = false; }

            if (line.trim() === '') {
                output.push('');
                i++;
                continue;
            }

            output.push('<p class="n8n-md-p">' + parseInline(line) + '</p>');
            i++;
        }

        if (inList) { output.push('</' + listType + '>'); }

        return output.join('\n');
    }

    function parseInline(text) {
        text = text.replace(/`([^`]+)`/g, '<code class="n8n-md-inline-code">$1</code>');
        text = text.replace(/!\[([^\]]*)\]\(([^)]+)\)/g, '<img src="$2" alt="$1" class="n8n-md-img">');
        text = text.replace(/\[([^\]]+)\]\(([^)]+)\)/g, '<a href="$2" target="_blank" rel="noopener noreferrer" class="n8n-md-link">$1</a>');
        text = text.replace(/\*\*\*(.+?)\*\*\*/g, '<strong><em>$1</em></strong>');
        text = text.replace(/___(.+?)___/g, '<strong><em>$1</em></strong>');
        text = text.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
        text = text.replace(/__(.+?)__/g, '<strong>$1</strong>');
        text = text.replace(/\*(.+?)\*/g, '<em>$1</em>');
        text = text.replace(/_(.+?)_/g, '<em>$1</em>');
        text = text.replace(/~~(.+?)~~/g, '<del>$1</del>');
        return text;
    }

    function addMessage(text, type) {
        var wrapper = document.createElement('div');
        wrapper.className = 'n8n-chat-message n8n-chat-message-' + type;

        var bubble = document.createElement('div');
        bubble.className = 'n8n-chat-bubble';

        if (type === 'ai') {
            bubble.classList.add('n8n-md');
            bubble.innerHTML = parseMarkdown(text);
        } else {
            bubble.textContent = text;
        }

        wrapper.appendChild(bubble);
        messagesContainer.appendChild(wrapper);
        scrollToBottom();
    }

    function addTypingIndicator() {
        var wrapper = document.createElement('div');
        wrapper.className = 'n8n-chat-message n8n-chat-message-ai';
        wrapper.id = 'n8n-typing-indicator';

        var typing = document.createElement('div');
        typing.className = 'n8n-chat-typing';

        for (var i = 0; i < 3; i++) {
            var dot = document.createElement('span');
            dot.className = 'n8n-chat-typing-dot';
            typing.appendChild(dot);
        }

        wrapper.appendChild(typing);
        messagesContainer.appendChild(wrapper);
        scrollToBottom();
    }

    function removeTypingIndicator() {
        var indicator = document.getElementById('n8n-typing-indicator');
        if (indicator) indicator.remove();
    }

    function addErrorMessage(text) {
        var wrapper = document.createElement('div');
        wrapper.className = 'n8n-chat-message n8n-chat-message-ai n8n-chat-error';

        var bubble = document.createElement('div');
        bubble.className = 'n8n-chat-bubble';
        bubble.innerHTML = '<span class="n8n-error-icon">!</span> ' +
            text.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');

        wrapper.appendChild(bubble);
        messagesContainer.appendChild(wrapper);
        scrollToBottom();
    }

    function scrollToBottom() {
        if (messagesContainer) {
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
        }
    }

    function updateSendButtonState() {
        if (!sendBtn || !input) return;
        var hasText = input.value.trim().length > 0;
        sendBtn.disabled = isSending || !hasText;
    }

    function sendMessage() {
        if (isSending) return;
        if (!input) return;

        var message = input.value.trim();
        if (!message) {
            updateSendButtonState();
            return;
        }

        addMessage(message, 'user');
        input.value = '';

        isSending = true;
        updateSendButtonState();
        addTypingIndicator();

        var formData = new FormData();
        formData.append('action', 'n8n_chat_send_message');
        formData.append('nonce', n8nChat.nonce);
        formData.append('message', message);
        formData.append('session_id', sessionId);

        var xhr = new XMLHttpRequest();
        xhr.open('POST', n8nChat.ajaxUrl, true);

        xhr.onload = function () {
            removeTypingIndicator();
            isSending = false;
            updateSendButtonState();

            if (xhr.status >= 200 && xhr.status < 300) {
                try {
                    var response = JSON.parse(xhr.responseText);
                    if (response.success && response.data) {
                        addMessage(response.data.message, 'ai');
                        if (response.data.session_id) {
                            sessionId = response.data.session_id;
                            sessionStorage.setItem('n8n_chat_session_id', sessionId);
                        }
                        if (response.data.nonce) {
                            n8nChat.nonce = response.data.nonce;
                        }
                    } else {
                        var errorMsg = (response.data && response.data.message)
                            ? response.data.message
                            : 'Something went wrong. Please try again.';
                        addErrorMessage(errorMsg);
                    }
                } catch (e) {
                    addErrorMessage('Failed to parse response.');
                }
            } else {
                addErrorMessage('Connection error (HTTP ' + xhr.status + '). Please try again.');
            }

            if (input) input.focus();
        };

        xhr.onerror = function () {
            removeTypingIndicator();
            isSending = false;
            updateSendButtonState();
            addErrorMessage('Network error. Please check your connection.');
            if (input) input.focus();
        };

        xhr.send(formData);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
