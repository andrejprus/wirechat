// Alpine ships with Livewire. The demo only adds the Echo client for Laravel Reverb.
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

// Set synchronously: Livewire looks for window.Echo while it starts.
window.Echo = new Echo({
    broadcaster: 'reverb',
    key: 'wirechat-demo-key', // REVERB_APP_KEY in workbench/demo-env.php
    wsHost: window.location.hostname,
    wsPort: 443,
    wssPort: 443,
    forceTLS: true,
    enabledTransports: ['ws', 'wss'],
});
