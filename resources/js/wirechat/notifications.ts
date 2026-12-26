import type { Id, Stop } from './alpine';

interface Settings {
    channel: string;
    panelId: string;
    serviceWorkerPath: string;
    user: string;
    group: string;
    privateTitle: string;
    privateBody: string;
    groupBody: string;
}

interface ParticipantEvent {
    is_request?: boolean;
    redirect_url?: string;
    notification?: {
        enabled?: boolean;
        show_preview?: boolean;
        sound?: boolean;
        conversation_name?: string;
        conversation_avatar_url?: string;
    };
    message?: {
        body?: string;
        conversation_id: Id;
        sendable?: { wirechat_name?: string; wirechat_avatar_url?: string };
        conversation?: { type: string; group?: { name?: string; cover_url?: string } };
    };
}

type Receiver = (event: ParticipantEvent) => Promise<void>;
const subscriptions = new Map<string, { owners: Set<Receiver>; stop: Stop }>();
const eventName = '.Wirechat\\Wirechat\\Events\\NotifyParticipant';

export function wirechatNotifications(settings: Settings) {
    const { channel: key, panelId, serviceWorkerPath } = settings;
    let unsubscribe: Stop | undefined;
    let disposed = false;

    function start() {
        if (disposed || unsubscribe || !window.Echo?.private) return;

        let subscription = subscriptions.get(key);
        if (!subscription) {
            const channel = window.Echo.private(key);
            const owners = new Set<Receiver>();
            // Dispatch once, through the first owner that is still mounted.
            const deliver = (event: ParticipantEvent) => owners.values().next().value?.(event);
            channel.listen(eventName, deliver);
            subscription = { owners, stop: () => channel.stopListening(eventName, deliver) };
            subscriptions.set(key, subscription);

            navigator.serviceWorker?.register(serviceWorkerPath)
                .catch(() => console.warn('Wirechat Service Worker registration failed'));
        }

        const { owners, stop } = subscription;
        owners.add(receive);
        unsubscribe = () => {
            owners.delete(receive);
            if (owners.size) return;
            subscriptions.delete(key);
            stop();
        };
    }

    function stop() {
        disposed = true;
        document.removeEventListener('DOMContentLoaded', start);
        document.removeEventListener('livewire:navigating', stop);
        unsubscribe?.();
        unsubscribe = undefined;
    }

    async function receive(event: ParticipantEvent) {
        if (disposed) return;
        window.Livewire?.dispatch(event.is_request ? 'refresh-requests' : 'refresh-chats');

        const { message, redirect_url: url, notification } = event;
        if (!window.Notification || !url || event.is_request || notification?.enabled === false
            || url === window.location.href || !message?.conversation) return;

        try {
            let permission = Notification.permission;
            if (permission === 'default') permission = await Notification.requestPermission();
            if (disposed || permission !== 'granted') return;

            const sender = message.sendable?.wirechat_name || settings.user;
            const preview = notification?.show_preview !== false;
            const tag = 'wirechat-notification-' + key + '-' + message.conversation_id;
            const group = message.conversation.group;
            let title = preview ? sender : settings.privateTitle;
            let body = preview ? (message.body || '') : settings.privateBody.replace(':sender', () => sender);
            let icon = message.sendable?.wirechat_avatar_url;

            if (message.conversation.type === 'group') {
                title = notification?.conversation_name || group?.name || settings.group;
                body = preview ? sender + ': ' + (message.body || '') : settings.groupBody.replace(':sender', () => sender);
                icon = notification?.conversation_avatar_url || group?.cover_url;
            }

            const options = {
                body, tag, renotify: true,
                ...(icon ? { icon } : {}),
                data: { url, type: 'SHOW_NOTIFICATION', tab: panelId + '-wirechat-tab', tag },
                ...(notification?.sound === false ? { silent: true } : { vibrate: [200, 100, 200] }),
            };
            const worker = navigator.serviceWorker?.controller;
            if (worker) worker.postMessage({ type: 'SHOW_NOTIFICATION', title, options });
            else new Notification(title, options);
        } catch {
            // Some browsers support notifications only through a service worker.
            console.warn('Wirechat notification unavailable');
        }
    }

    return {
        init() {
            document.addEventListener('livewire:navigating', stop, { once: true });
            if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, { once: true });
            else start();
        },
        destroy: stop,
    };
}
