<div id="hotel-ai-chat-root" style="position:fixed;bottom:24px;right:24px;z-index:9999;font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;">
    <button id="hotel-ai-chat-toggle" aria-label="Open chat"
        style="background:#b8860b;color:#fff;border:0;border-radius:9999px;width:56px;height:56px;box-shadow:0 6px 20px rgba(0,0,0,.25);cursor:pointer;font-size:24px;">
        💬
    </button>

    <div id="hotel-ai-chat-panel" style="display:none;position:fixed;bottom:96px;right:24px;width:360px;max-width:calc(100vw - 32px);height:520px;max-height:calc(100vh - 120px);background:#1f2937;color:#f3f4f6;border-radius:14px;box-shadow:0 12px 40px rgba(0,0,0,.35);overflow:hidden;flex-direction:column;">
        <div style="background:#111827;padding:12px 14px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid #374151;">
            <strong style="font-size:14px;">Hotel Concierge AI</strong>
            <button id="hotel-ai-chat-close" aria-label="Close chat"
                style="background:transparent;border:0;color:#9ca3af;font-size:20px;cursor:pointer;">×</button>
        </div>
        <div id="hotel-ai-chat-messages" style="flex:1 1 auto;overflow-y:auto;padding:12px;display:flex;flex-direction:column;gap:8px;font-size:13.5px;line-height:1.4;"></div>
        <form id="hotel-ai-chat-form" style="display:flex;gap:6px;padding:10px;border-top:1px solid #374151;background:#111827;">
            <input id="hotel-ai-chat-input" type="text" placeholder="Ask about rooms, prices, availability..." autocomplete="off"
                style="flex:1;padding:8px 10px;border-radius:8px;border:1px solid #374151;background:#1f2937;color:#f3f4f6;font-size:13.5px;" />
            <button type="submit"
                style="background:#b8860b;color:#fff;border:0;border-radius:8px;padding:0 14px;cursor:pointer;font-weight:600;">Send</button>
        </form>
    </div>
</div>

<script>
(function () {
    const root      = document.getElementById('hotel-ai-chat-root');
    const toggle    = document.getElementById('hotel-ai-chat-toggle');
    const panel     = document.getElementById('hotel-ai-chat-panel');
    const closeBtn  = document.getElementById('hotel-ai-chat-close');
    const messages  = document.getElementById('hotel-ai-chat-messages');
    const form      = document.getElementById('hotel-ai-chat-form');
    const input     = document.getElementById('hotel-ai-chat-input');
    const STORAGE   = 'hotel_ai_chat_session_v1';

    let sessionId = localStorage.getItem(STORAGE) || null;
    let busy = false;

    function open()  { panel.style.display = 'flex'; input.focus(); if (!messages.children.length) bubble('assistant', "Hi! I'm your hotel concierge. Ask me about rooms, availability, or to make a booking."); }
    function closeP(){ panel.style.display = 'none'; }
    toggle.addEventListener('click', () => panel.style.display === 'flex' ? closeP() : open());
    closeBtn.addEventListener('click', closeP);

    function bubble(role, text) {
        const div = document.createElement('div');
        const isUser = role === 'user';
        div.style.alignSelf = isUser ? 'flex-end' : 'flex-start';
        div.style.background = isUser ? '#b8860b' : '#374151';
        div.style.color = '#fff';
        div.style.padding = '8px 10px';
        div.style.borderRadius = '10px';
        div.style.maxWidth = '85%';
        div.style.whiteSpace = 'pre-wrap';
        div.textContent = text;
        messages.appendChild(div);
        messages.scrollTop = messages.scrollHeight;
        return div;
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (busy) return;
        const text = input.value.trim();
        if (!text) return;
        input.value = '';
        bubble('user', text);
        const pending = bubble('assistant', '…');
        busy = true;
        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch('/api/chat', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                body: JSON.stringify({ message: text, session_id: sessionId })
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                pending.textContent = data.error || ('Error ' + res.status);
            } else {
                sessionId = data.session_id || sessionId;
                if (sessionId) localStorage.setItem(STORAGE, sessionId);
                pending.textContent = data.reply || '(no response)';
            }
        } catch (err) {
            pending.textContent = 'Network error. Please try again.';
        } finally {
            busy = false;
        }
    });
})();
</script>
