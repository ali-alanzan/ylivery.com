import './echo';

function metaContent(name) {
    const el = document.querySelector(`meta[name="${name}"]`);

    return el?.getAttribute('content')?.trim() ?? '';
}

function showOsNotification(payload) {
    if (!('Notification' in window) || Notification.permission !== 'granted') {
        return;
    }

    const title = payload.title || metaContent('app-name') || 'Notification';
    const body = payload.body || '';
    const icon = metaContent('notification-icon-url') || undefined;

    try {
        const notification = new Notification(title, {
            body: body || undefined,
            icon,
            tag: 'app-system-notification',
            data: payload.data ?? {},
        });

        notification.onclick = () => {
            window.focus();
            const url = payload.data?.url;

            if (typeof url === 'string' && url.length > 0) {
                window.location.href = url;
            }

            notification.close();
        };
    } catch {
        //
    }
}

function initDashboardSystemNotifications() {
    const userId = metaContent('app-user-id');

    if (!userId || !window.Echo) {
        return;
    }

    window.Echo.private(`App.Models.User.${userId}`).listen('.system.notification', (payload) => {
        showOsNotification(payload);
        window.dispatchEvent(new CustomEvent('app:notifications:received', { detail: payload }));
    });
}

function syncNotificationPermissionPrompt() {
    const el = document.querySelector('[data-request-notification-permission]');

    if (!el || !('Notification' in window)) {
        return;
    }

    if (Notification.permission === 'default') {
        el.classList.remove('d-none');
    } else {
        el.classList.add('d-none');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    initDashboardSystemNotifications();
    syncNotificationPermissionPrompt();

    document.body.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-request-notification-permission]');

        if (!trigger || !('Notification' in window)) {
            return;
        }

        event.preventDefault();
        Notification.requestPermission().finally(() => syncNotificationPermissionPrompt());
    });
});
