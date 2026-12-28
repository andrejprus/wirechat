import { widgetOwner } from './actions';
import { component } from './alpine';
import { dateTimeFormat } from './date-format';
import { showMessage } from './search';

// The list of important messages: a press shows the message in the chat under it.
export function wirechatImportant() {
    return component()({
        init() {
            const format = dateTimeFormat({ dateStyle: 'medium', timeStyle: 'short' });
            for (const time of this.$root.querySelectorAll('time')) {
                const at = new Date(time.dateTime);
                if (!Number.isNaN(at.getTime())) time.textContent = format(at);
            }
        },
        show(event: Event) {
            const id = Number((event.currentTarget as HTMLElement).dataset.message);
            const conversation = this.$root.dataset.conversation!;
            // The whole stack closes: the message is in the chat under it.
            window.Livewire.dispatch('closeChatDrawer', { force: true, widgetId: widgetOwner(this.$el) });
            showMessage(conversation, id);
        },
    });
}
