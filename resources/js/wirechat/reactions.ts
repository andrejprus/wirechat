import { component, type Stop } from './alpine';
import { addLayer } from './layers';

interface Reactor {
    name: string;
    avatar: string | null;
    emoji: string;
}

interface Wire {
    $el: HTMLElement;
    reactToMessage(token: string, emoji: string): Promise<void>;
    setQuickReaction(emoji: string): Promise<void>;
    reactionDetails(token: string): Promise<Reactor[]>;
}

// The full set of reactions and the list of who reacted stand outside the message rows.
export function wirechatReactions() {
    let release: Stop | undefined;
    let token = '';
    let request = 0;

    return component<Wire>()({
        choosingQuick: false,
        reactors: [] as Reactor[],
        loading: false,

        destroy() {
            release?.();
        },
        more(event: CustomEvent<{ token: string }>) {
            token = event.detail.token;
            this.choosingQuick = false;
            this.show('picker');
        },
        who(event: CustomEvent<{ token: string }>) {
            const current = ++request;
            this.reactors = [];
            this.loading = true;
            this.show('reactors');
            void this.$wire.reactionDetails(event.detail.token).then((reactors) => {
                if (current === request) this.reactors = reactors;
            }).finally(() => {
                if (current === request) this.loading = false;
            });
        },
        pick(button: HTMLElement) {
            const emoji = button.dataset.wcEmoji ?? '';
            if (this.choosingQuick) {
                this.choosingQuick = false;
                void this.$wire.setQuickReaction(emoji);
                return;
            }
            this.close();
            void this.$wire.reactToMessage(token, emoji);
        },
        pop(event: CustomEvent<{ id: number; emoji: string }>) {
            const { id, emoji } = event.detail;
            requestAnimationFrame(() => {
                const chip = this.$wire.$el.querySelector(`[data-message-id="${Number(id)}"] [data-wc-reaction="${CSS.escape(emoji)}"]`);
                if (!chip) return;
                chip.classList.remove('wc-pop');
                void (chip as HTMLElement).offsetWidth;
                chip.classList.add('wc-pop');
            });
        },
        show(name: string) {
            // After a message menu closed itself, so focus comes back to its button.
            setTimeout(() => {
                const dialog = this.$refs[name] as HTMLDialogElement;
                if (!dialog.isConnected || dialog.open) return;
                dialog.showModal();
                release = addLayer(this.$root, () => this.close());
            });
        },
        close() {
            this.$root.querySelectorAll('dialog').forEach((dialog) => dialog.close());
        },
        closed() {
            request++;
            release?.();
            release = undefined;
        },
        closeOnBackdrop(event: MouseEvent) {
            if (event.target instanceof HTMLDialogElement) this.close();
        },
    });
}
