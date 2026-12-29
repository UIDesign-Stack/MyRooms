import axios from 'axios';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;
window.Echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST,
    wsPort: import.meta.env.VITE_REVERB_PORT ?? 8080,
    wssPort: import.meta.env.VITE_REVERB_PORT ?? 443,
    forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
    enabledTransports: ['ws', 'wss'],
    // Izin channel pribadi dikirim lewat axios agar token CSRF ikut terbawa
    authorizer: (channel) => ({
        authorize: (socketId, callback) => {
            axios
                .post('/broadcasting/auth', { socket_id: socketId, channel_name: channel.name })
                .then((r) => callback(null, r.data))
                .catch((e) => callback(e, null));
        },
    }),
});