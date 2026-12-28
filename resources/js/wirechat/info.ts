import { containingWidget } from './dom';
import { component } from './alpine';
import { headerOf } from './chat-menu';

/** "Message" and "Search" of an info panel: both go back to the chat it describes. */
export function wirechatInfoActions() {
    return component<{ dispatch(name: string): void }>()({
        message() {
            this.back((header) => {
                const chat = header.closest('[wire\\:id]');
                chat?.dispatchEvent(new CustomEvent('focus-input-field', { bubbles: true }));
            });
        },
        search() {
            this.back((header) => {
                header.querySelector<HTMLElement>('[data-wc-header-search]')?.click();
                // A widget's search bar can appear a frame too late for its own focus call.
                window.setTimeout(() => header.closest('[wire\\:id]')?.querySelector<HTMLElement>('input[type=search]')?.focus(), 100);
            });
        },
        back(then: (header: HTMLElement) => void) {
            const header = headerOf(this.$root.dataset.conversation!, containingWidget(this.$root) ?? document);
            if (header) {
                // The closing panel first returns focus to what opened it: act after that,
                let fallback = 0;
                const after = () => {
                    clearTimeout(fallback);
                    document.removeEventListener('focusin', after);
                    // and after the panel's leave transition, while which the chat cannot take focus.
                    window.setTimeout(() => then(header), 300);
                };
                document.addEventListener('focusin', after);
                fallback = window.setTimeout(after, 1500);
            }
            this.$wire.dispatch('closeChatDrawer');
        },
    });
}
