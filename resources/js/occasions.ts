// The reminder card of birthdays and anniversaries, and its browser notification.
import { notify, type Notice } from './occasion-notices';
import { openChat } from './wirechat/alerts';
import { component, register } from './wirechat/alpine';

interface Wire {
    claimNotifications: () => Promise<Notice[]>;
}

/** `announces` is on for one card of the page: the one above the list. */
export function occasionReminders(announces: boolean) {
    let timer: number | undefined;

    return component<Wire>()({
        init() {
            if (!announces) return;
            const wire = this.$wire;
            const check = () => void notify(() => wire.claimNotifications()).catch(() => console.warn('Reminder notification unavailable'));
            check();
            timer = window.setInterval(check, 15 * 60_000);
        },
        destroy() {
            window.clearInterval(timer);
        },
        open() {
            const { url, conversation, panel } = this.$el.dataset;
            if (!url || !conversation || !panel) return;
            openChat({ url, conversation, panel, tab: panel + '-wirechat-tab' });
            // An opening chat focuses its field by itself; one already open is asked to.
            this.$dispatch('focus-input-field', {});
        },
    });
}

register({ occasionReminders });
