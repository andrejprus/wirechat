// Alpine ships with Livewire. The application registers its own chat preferences.
import './panel-rename';
import './admin';
import './chat-appearance';
import './language-picker';
import './zone-cookie';
import './navigation';
import './occasions';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

// Read from .env when the assets are built. Without a key there is no realtime server.
const key = import.meta.env.VITE_REVERB_APP_KEY;

if (key) {
    window.Pusher = Pusher;

    // Set synchronously: Livewire looks for window.Echo while it starts.
    window.Echo = new Echo({
        broadcaster: 'reverb',
        key,
        wsHost: window.location.hostname,
        wsPort: 443,
        wssPort: 443,
        forceTLS: true,
        enabledTransports: ['ws', 'wss'],
    });
}
