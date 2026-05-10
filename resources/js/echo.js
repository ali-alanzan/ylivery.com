import Echo from 'laravel-echo';

import Pusher from 'pusher-js';

window.Pusher = Pusher;

const csrf = document.querySelector('meta[name="csrf-token"]');
const csrfToken = csrf?.getAttribute('content') ?? '';

/**
 * Production uses window.__reverbClient from Laravel so host/port/key match .env without rebuilding Vite.
 * VITE_* remains the fallback for local dev (vite / npm run dev).
 */
function reverbRuntime() {
    const w = typeof window !== 'undefined' ? window : undefined;
    const rt = w && w.__reverbClient && typeof w.__reverbClient.key === 'string' ? w.__reverbClient : null;

    return rt;
}

const rt = reverbRuntime();
const viteScheme = import.meta.env.VITE_REVERB_SCHEME ?? 'https';
const scheme = typeof rt?.scheme === 'string' ? rt.scheme : viteScheme;
const portFallback = scheme === 'https' ? 443 : 80;
const port = Number(rt?.wsPort ?? import.meta.env.VITE_REVERB_PORT ?? portFallback);

window.Echo = new Echo({
    broadcaster: 'reverb',
    key: rt?.key ?? import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: rt?.wsHost ?? import.meta.env.VITE_REVERB_HOST,
    wsPort: port,
    wssPort: Number(rt?.wssPort ?? rt?.wsPort ?? import.meta.env.VITE_REVERB_PORT ?? port),
    forceTLS: scheme === 'https',
    enabledTransports: ['ws', 'wss'],
    authEndpoint: `${window.location.origin}/broadcasting/auth`,
    auth: {
        headers: {
            'X-CSRF-TOKEN': csrfToken,
        },
    },
});
