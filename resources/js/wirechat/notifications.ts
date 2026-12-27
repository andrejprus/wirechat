import { component, type Id, type Stop } from './alpine';

interface Settings {
    channel: string;
    panelId: string;
    serviceWorkerPath: string;
    user: string;
    group: string;
    privateTitle: string;
    privateBody: string;
    groupBody: string;
    voiceMessage: string;
    videoMessage: string;
}

interface ParticipantEvent {
    is_request?: boolean;
    redirect_url?: string | null;
    notification?: {
        enabled?: boolean;
        show_preview?: boolean;
        sound?: boolean;
        conversation_name?: string | null;
        conversation_avatar_url?: string | null;
    };
    message?: {
        body?: string | null;
        attachment?: { recording?: 'voice' | 'video_message' };
        conversation_id: Id;
        sendable?: { wirechat_name?: string | null; wirechat_avatar_url?: string | null };
        conversation?: { type: string; group?: { name?: string | null; cover_url?: string | null } | null };
    };
}

type Receiver = (event: ParticipantEvent) => void;
const subscriptions = new Map<string, { owners: Set<Receiver>; stop: Stop }>();
const eventName = '.Wirechat\\Wirechat\\Events\\NotifyParticipant';

// Browser permission belongs to this origin, independently of saved account preferences.
export function wirechatNotificationPermission() {
    return component()({
        available: false,
        pending: false,
        init() { this.refresh(); },
        refresh() {
            if (this.pending) return;
            this.available = Boolean(window.isSecureContext && window.Echo?.private
                && window.Notification?.permission === 'default'
                && typeof Notification.requestPermission === 'function');
        },
        async request() {
            this.refresh();
            if (!this.available || this.pending) return;

            const button = this.$root;
            this.pending = true;
            try {
                await Notification.requestPermission();
            } catch {
                console.warn('Wirechat notification permission unavailable');
            } finally {
                this.pending = false;
                this.refresh();
                if (!this.available && button?.isConnected && document.activeElement === button) {
                    button.closest('.wc-settings-page')?.querySelector<HTMLElement>('[data-wc-setting="enabled"] button')?.focus();
                }
            }
        },
    });
}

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
            const deliver = (event?: ParticipantEvent | null) => {
                if (!event || typeof event !== 'object' || Array.isArray(event)) return;
                return owners.values().next().value?.(event);
            };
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

    function receive(event: ParticipantEvent) {
        if (disposed) return;
        window.Livewire?.dispatch(event.is_request ? 'refresh-requests' : 'refresh-chats');

        const { message, redirect_url: url, notification } = event;
        if (window.Notification?.permission !== 'granted' || !url || event.is_request || notification?.enabled === false
            || url === window.location.href || !message?.conversation) return;

        try {
            const sender = message.sendable?.wirechat_name || settings.user;
            const preview = notification?.show_preview !== false;
            const tag = 'wirechat-notification-' + key + '-' + message.conversation_id;
            const group = message.conversation.group;
            let title = preview ? sender : settings.privateTitle;
            const recording = message.attachment?.recording;
            const text = message.body || (recording === 'voice' ? settings.voiceMessage
                : recording === 'video_message' ? settings.videoMessage : '');
            let body = preview ? text : settings.privateBody.replace(':sender', () => sender);
            let icon = message.sendable?.wirechat_avatar_url;

            if (message.conversation.type === 'group') {
                title = notification?.conversation_name || group?.name || settings.group;
                body = preview ? sender + ': ' + text : settings.groupBody.replace(':sender', () => sender);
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
