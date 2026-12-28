const chatClients = new Map();

self.addEventListener('message', event => {
    if (event.data?.type === 'REGISTER_CHAT' && event.source?.id && event.data.tag) {
        chatClients.set(event.source.id, event.data.tag);
        event.source.postMessage?.({ type: 'WIRECHAT_CLIENT', id: event.source.id });
    }

    if (event.data?.type === 'SHOW_NOTIFICATION') {
        event.waitUntil(
            self.registration.showNotification(event.data.title, event.data.options)
                .catch(error => console.error('Wirechat Show Notification failed:', error))
        );
    }

    if (event.data?.type === 'CLOSE_NOTIFICATION') {
        event.waitUntil(
            self.registration.getNotifications({ tag: event.data.tag })
                .then(notifications => notifications.forEach(n => n.close()))
                .catch(error => console.error('Wirechat Close notifications failed:', error))
        );
    }
});


self.addEventListener('notificationclick', event => {
    event.notification.close();

    if (event.notification.data?.url && event.notification.data?.tab) {
        const targetUrl = new URL(event.notification.data.url, self.location.origin).href;
        const targetTab = event.notification.data.tab;

        event.waitUntil(
            clients.matchAll({ type: 'window', includeUncontrolled: true }).then(async windows => {
                const active = new Set(windows.map(client => client.id));
                for (const id of chatClients.keys()) {
                    if (!active.has(id)) chatClients.delete(id);
                }

                // A restarted worker loses the registrations. Only reuse an
                // unregistered window when it is already on this exact URL.
                const announcer = event.notification.data.client;
                const panel = windows.filter(client => client.id === announcer || chatClients.get(client.id) === targetTab);
                const exact = client => client.url === targetUrl && 'focus' in client;
                const open = panel.find(exact) ?? windows.find(client => !chatClients.has(client.id) && exact(client));
                if (open) return open.focus();

                // The page opens the chat itself: a widget stays on its host page
                // and the tab keeps its permission to play sound.
                const other = panel.find(client => 'postMessage' in client || 'navigate' in client);
                if (other) {
                    try {
                        if ('postMessage' in other) {
                            const client = await other.focus();
                            client.postMessage({ ...event.notification.data, url: targetUrl, type: 'WIRECHAT_OPEN_CHAT' });
                            return client;
                        }

                        const destination = await other.navigate(targetUrl);
                        return destination?.focus();
                    } catch (error) {
                        console.error('Wirechat could not reuse the chat window:', error);
                    }
                }

                return clients.openWindow?.(targetUrl);
            })
        );
    }
});
