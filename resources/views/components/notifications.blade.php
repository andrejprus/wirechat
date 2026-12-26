<script>
    (() => {
        let channel;
        let disposed = false;
        const listenerKey = @json($channel);
        const eventName = '.Wirechat\\Wirechat\\Events\\NotifyParticipant';

        function start() {
            if (disposed || !window.Echo?.private) return;
            window.wirechatNotificationListeners ??= {};
            if (window.wirechatNotificationListeners[listenerKey]) return;

            channel = window.Echo.private(listenerKey);
            channel.listen(eventName, receive);
            window.wirechatNotificationListeners[listenerKey] = true;

            // Registering the same worker updates it without interrupting other tabs.
            if (navigator.serviceWorker) {
                navigator.serviceWorker.register(@json($serviceWorkerPath, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES))
                    .then(() => console.log('Wirechat Service Worker registered/updated'))
                    .catch(() => console.warn('Wirechat Service Worker registration failed'));
            }
        }

        function stop() {
            disposed = true;
            document.removeEventListener('DOMContentLoaded', start);
            if (!channel) return;

            // Chats and Requests share this channel.
            channel.stopListening(eventName, receive);
            delete window.wirechatNotificationListeners[listenerKey];
        }

        async function receive(e) {
            if (disposed) return;
            window.Livewire?.dispatch(e.is_request ? 'refresh-requests' : 'refresh-chats');

            if (!window.Notification || !e.redirect_url || e.is_request || e.notification?.enabled === false
                || e.redirect_url === window.location.href || !e.message?.conversation) return;

            try {
                let permission = Notification.permission;
                if (permission === 'default') permission = await Notification.requestPermission();
                if (!disposed && permission === 'granted') showNotification(e);
            } catch {
                // Some browsers support notifications only through a service worker.
                console.warn('Wirechat notification unavailable');
            }
        }

        function showNotification(e) {
            const sender = e.message.sendable?.wirechat_name || @json(__('wirechat::chat.labels.user'));
            const preview = e.notification?.show_preview !== false;
            const privateBody = @json(__('wirechat::chats.settings.notifications.preview_disabled.private_body'));
            const groupBody = @json(__('wirechat::chats.settings.notifications.preview_disabled.group_body'));
            const tag = 'wirechat-notification-' + listenerKey + '-' + e.message.conversation_id;

            let title = sender;
            let body = preview ? (e.message.body || '') : privateBody.replace(':sender', () => sender);
            let icon = e.message.sendable?.wirechat_avatar_url;

            if (e.message.conversation.type === 'group') {
                title = e.notification?.conversation_name || e.message.conversation.group?.name
                    || @json(__('wirechat::chat.group.invite_link.page.labels.group_fallback'));
                body = preview ? sender + ': ' + (e.message.body || '') : groupBody.replace(':sender', () => sender);
                icon = e.notification?.conversation_avatar_url || e.message.conversation.group?.cover_url;
            } else if (!preview) {
                title = @json(__('wirechat::chats.settings.notifications.preview_disabled.private_title'));
            }

            const options = {
                body, icon, tag, renotify: true,
                data: { url: e.redirect_url, type: 'SHOW_NOTIFICATION', tab: @json($panelId) + '-wirechat-tab', tag }
            };
            if (e.notification?.sound === false) options.silent = true;
            else options.vibrate = [200, 100, 200];

            if (navigator.serviceWorker?.controller) {
                navigator.serviceWorker.controller.postMessage({ type: 'SHOW_NOTIFICATION', title, options });
            } else {
                new Notification(title, options);
            }
        }

        document.addEventListener('livewire:navigating', stop, { once: true });
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, { once: true });
        else start();
    })();
</script>
