import axios from 'axios';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;
window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

const csrf = document.querySelector('meta[name="csrf-token"]');
if (csrf) {
    window.axios.defaults.headers.common['X-CSRF-TOKEN'] = csrf.getAttribute('content');
}

const root = document.getElementById('support-ticket-realtime');
const list = document.getElementById('support-ticket-messages');

if (root && list) {
    const ticketId = root.dataset.ticketId;
    const rt = typeof window !== 'undefined' && window.__reverbClient ? window.__reverbClient : null;
    const wsScheme =
        root.dataset.wsScheme || (typeof rt?.scheme === 'string' ? rt.scheme : null) || import.meta.env.VITE_REVERB_SCHEME || 'https';
    const portFallback = wsScheme === 'https' ? 443 : 80;
    const key = root.dataset.broadcastKey || rt?.key || import.meta.env.VITE_REVERB_APP_KEY;
    const wsHost = root.dataset.wsHost || rt?.wsHost || import.meta.env.VITE_REVERB_HOST;
    const wsPort = Number(root.dataset.wsPort || rt?.wsPort || import.meta.env.VITE_REVERB_PORT || portFallback);

    const echo = new Echo({
        broadcaster: 'reverb',
        key,
        wsHost,
        wsPort,
        wssPort: wsPort,
        forceTLS: wsScheme === 'https',
        enabledTransports: ['ws', 'wss'],
        authEndpoint: `${window.location.origin}/broadcasting/auth`,
        auth: {
            headers: {
                'X-CSRF-TOKEN': csrf?.getAttribute('content') ?? '',
            },
        },
    });

    echo.private(`support-ticket.${ticketId}`).listen('.support.ticket.message', (payload) => {
        const data = payload.message;
        if (!data || !data.id) {
            return;
        }

        if (list.querySelector(`[data-message-id="${data.id}"]`)) {
            return;
        }

        const user = data.user;
        const wrap = document.createElement('div');
        wrap.className = 'support-ticket-message border rounded p-3 bg-body-secondary bg-opacity-25';
        wrap.dataset.messageId = String(data.id);

        const header = document.createElement('div');
        header.className = 'd-flex justify-content-between align-items-start gap-2';
        const nameEl = document.createElement('div');
        nameEl.className = 'fw-medium';
        nameEl.textContent = user?.name ?? '';
        const timeEl = document.createElement('small');
        timeEl.className = 'text-muted text-nowrap';
        timeEl.textContent = data.created_at ? String(data.created_at).replace('T', ' ').slice(0, 16) : '';
        header.appendChild(nameEl);
        header.appendChild(timeEl);

        const roleEl = document.createElement('div');
        roleEl.className = 'small text-muted mb-1 text-capitalize';
        roleEl.textContent = user?.role ?? '';

        const bodyEl = document.createElement('div');
        bodyEl.className = 'mb-0';
        bodyEl.style.whiteSpace = 'pre-wrap';
        bodyEl.textContent = data.body ?? '';

        wrap.appendChild(header);
        wrap.appendChild(roleEl);
        wrap.appendChild(bodyEl);
        list.appendChild(wrap);
        list.scrollTop = list.scrollHeight;
    });
}
