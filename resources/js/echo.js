import Echo from 'laravel-echo';

import Pusher from 'pusher-js';
window.Pusher = Pusher;

window.Echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST,
    wsPort: import.meta.env.VITE_REVERB_PORT ?? 80,
    wssPort: import.meta.env.VITE_REVERB_PORT ?? 443,
    forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
    enabledTransports: ['ws', 'wss'],
});

window.Echo.private('inventory.updates')
    .listen('.inventory.updated', function () {
        window.dispatchEvent(new CustomEvent('inventory:updated'));
    });

window.Echo.connector.pusher.connection.bind('state_change', function (states) {
    var status = document.querySelector('[data-live-status]');
    if (!status) return;

    status.dataset.liveStatus = states.current;
    status.textContent = states.current === 'connected' ? 'En vivo' : 'Reconectando';
    status.title = states.current === 'connected'
        ? 'Actualizaciones en tiempo real activas'
        : 'Conexión en tiempo real interrumpida';
});
