/**
 * Public Smart Assistant widget (homepage only).
 *
 * Talks to the existing Laravel assistant endpoint; the API key never reaches
 * the browser. Everything the server returns is rendered with textContent, so
 * a model answer cannot inject markup.
 */

const ready = (callback) => {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', callback, { once: true });
    } else {
        callback();
    }
};

ready(() => {
    const root = document.getElementById('ak-assistant');

    if (root) {
        initAssistant(root);
    }
});

function initAssistant(root) {
    const toggle = document.getElementById('ak-assistant-toggle');
    const panel = document.getElementById('ak-assistant-panel');
    const messagesEl = document.getElementById('ak-assistant-messages');
    const form = document.getElementById('ak-assistant-form');
    const input = document.getElementById('ak-assistant-input');
    const sendButton = document.getElementById('ak-assistant-send');
    const clearButton = document.getElementById('ak-assistant-clear');
    const closeButton = document.getElementById('ak-assistant-close');
    const errorBox = document.getElementById('ak-assistant-error');
    const errorText = document.getElementById('ak-assistant-error-text');
    const retryButton = document.getElementById('ak-assistant-retry');

    if (!toggle || !panel || !messagesEl || !form || !input || !sendButton) {
        return;
    }

    const endpoints = {
        history: root.dataset.historyUrl,
        chat: root.dataset.chatUrl,
        clear: root.dataset.clearUrl,
    };
    const welcome = root.dataset.welcome || 'سلام! چطور می‌توانم کمک کنم؟';
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    let opened = false;
    let loading = false;
    let historyLoaded = false;
    let lastFailedMessage = null;

    const setError = (message, retryable = false) => {
        if (!errorBox || !errorText) {
            return;
        }

        errorText.textContent = message;
        errorBox.hidden = false;

        if (retryButton) {
            retryButton.hidden = !retryable;
        }

        lastFailedMessage = retryable ? lastFailedMessage : null;
    };

    const clearError = () => {
        if (errorBox) {
            errorBox.hidden = true;
        }

        if (retryButton) {
            retryButton.hidden = true;
        }
    };

    const scrollToLatest = () => {
        messagesEl.scrollTop = messagesEl.scrollHeight;
    };

    const bubble = (role, text) => {
        const node = document.createElement('div');
        node.className = role === 'user' ? 'ak-msg ak-msg--user' : 'ak-msg ak-msg--assistant';
        node.textContent = text;

        return node;
    };

    const appendMessage = (role, text) => {
        messagesEl.appendChild(bubble(role, text));
        scrollToLatest();
    };

    const renderWelcome = () => {
        messagesEl.innerHTML = '';
        appendMessage('assistant', welcome);
    };

    const renderHistory = (messages) => {
        messagesEl.innerHTML = '';

        if (!Array.isArray(messages) || messages.length === 0) {
            renderWelcome();

            return;
        }

        messages.forEach((message) => {
            const role = message.role === 'user' ? 'user' : 'assistant';
            const text = typeof message.body === 'string' ? message.body : '';

            if (text !== '') {
                messagesEl.appendChild(bubble(role, text));
            }
        });

        scrollToLatest();
    };

    let typing = null;

    const showTyping = () => {
        if (typing) {
            return;
        }

        typing = document.createElement('div');
        typing.className = 'ak-msg ak-msg--assistant ak-msg--typing';
        typing.setAttribute('aria-label', 'دستیار در حال نوشتن است');

        for (let index = 0; index < 3; index += 1) {
            typing.appendChild(document.createElement('span'));
        }

        messagesEl.appendChild(typing);
        scrollToLatest();
    };

    const hideTyping = () => {
        if (typing) {
            typing.remove();
            typing = null;
        }
    };

    const setLoading = (value) => {
        loading = value;
        input.disabled = value;
        sendButton.disabled = value;
        messagesEl.setAttribute('aria-busy', value ? 'true' : 'false');

        if (value) {
            showTyping();
        } else {
            hideTyping();
        }
    };

    const request = async (url, options = {}) => {
        const response = await fetch(url, {
            credentials: 'same-origin',
            ...options,
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...(options.body ? { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf } : {}),
                ...(options.headers || {}),
            },
        });

        let payload = {};

        try {
            payload = await response.json();
        } catch (error) {
            payload = {};
        }

        return { response, payload };
    };

    const send = async (text, { appendUser = true } = {}) => {
        const message = String(text || '').trim();

        if (loading || message.length < 2) {
            return;
        }

        clearError();

        if (appendUser) {
            appendMessage('user', message);
        }

        lastFailedMessage = message;
        setLoading(true);

        try {
            const { response, payload } = await request(endpoints.chat, {
                method: 'POST',
                body: JSON.stringify({ message }),
            });

            if (response.status === 419) {
                setError('نشست شما منقضی شده است. صفحه را تازه کنید و دوباره تلاش کنید.');
                return;
            }

            if (response.status === 429) {
                setError('تعداد پیام‌ها زیاد است. چند لحظه بعد دوباره تلاش کنید.', true);
                return;
            }

            if (!response.ok || payload.ok !== true) {
                setError(payload.error || 'ارسال پیام ناموفق بود. دوباره تلاش کنید.', payload.retry === true);
                return;
            }

            appendMessage('assistant', String(payload.reply || ''));
            lastFailedMessage = null;
        } catch (error) {
            setError('ارتباط با سرور برقرار نشد. اتصال اینترنت را بررسی کنید.', true);
        } finally {
            setLoading(false);
            input.focus();
        }
    };

    const loadHistory = async () => {
        if (historyLoaded) {
            return;
        }

        historyLoaded = true;

        try {
            const { response, payload } = await request(endpoints.history, { method: 'GET' });

            if (response.ok && payload.ok === true) {
                renderHistory(payload.messages);
            } else {
                renderWelcome();
            }
        } catch (error) {
            renderWelcome();
        }
    };

    const open = () => {
        if (opened) {
            return;
        }

        opened = true;
        panel.hidden = false;
        requestAnimationFrame(() => panel.classList.add('is-open'));
        toggle.setAttribute('aria-expanded', 'true');
        clearError();
        loadHistory();
        window.setTimeout(() => input.focus(), 180);
    };

    const close = () => {
        if (!opened) {
            return;
        }

        opened = false;
        panel.classList.remove('is-open');
        toggle.setAttribute('aria-expanded', 'false');
        window.setTimeout(() => {
            if (!opened) {
                panel.hidden = true;
            }
        }, 220);
        toggle.focus();
    };

    toggle.addEventListener('click', () => (opened ? close() : open()));
    closeButton?.addEventListener('click', close);

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && opened) {
            close();
        }
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        const text = input.value;
        input.value = '';
        send(text);
    });

    retryButton?.addEventListener('click', () => {
        if (lastFailedMessage !== null) {
            send(lastFailedMessage, { appendUser: false });
        }
    });

    clearButton?.addEventListener('click', async () => {
        if (loading) {
            return;
        }

        clearButton.disabled = true;

        try {
            const { response } = await request(endpoints.clear, { method: 'DELETE' });

            if (response.ok) {
                clearError();
                renderWelcome();
                historyLoaded = true;
                lastFailedMessage = null;
            } else {
                setError('پاک کردن گفتگو ناموفق بود.', false);
            }
        } catch (error) {
            setError('ارتباط با سرور برقرار نشد.', false);
        } finally {
            clearButton.disabled = false;
        }
    });

    // The welcome bubble is visible as soon as the panel opens.
    renderWelcome();
}
