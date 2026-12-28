import { component, onWire, type Stop } from './alpine';
import { closeOnBackdrop, dialogLayer } from './dialog-layer';

interface Wire {
    readonly $el: HTMLElement;
    $on(name: string, callback: (detail: { ids?: number[] }) => void): unknown;
    deleteForMe(token: string): Promise<void>;
    deleteForEveryone(token: string): Promise<void>;
    deleteMessages(tokens: string[], forEveryone: boolean): Promise<void>;
}

interface Asked {
    /** One message, from its menu. */
    id?: number;
    token?: string;
    /** Several, picked in the history. */
    picked?: { id: number; token: string }[];
    /** Whether "delete for me" exists for them: groups have none. */
    mine?: boolean;
    everyone: boolean;
}

// One confirmation per chat: "delete for me", or also for the other person.
export function wirechatDeleteMessage() {
    let stopListening: Stop | undefined;
    const layer = dialogLayer();
    let messages: { id: number; token: string }[] = [];
    let picked = false;
    let mine = true;
    let everyone = false;

    return component<Wire>()({
        many: false,
        offersChoice: false,
        forEveryone: false,

        init() {
            // Deleted by the other person while the question is open.
            stopListening = onWire<{ ids?: number[] }>(this.$wire, 'wc-messages-removed', ({ ids }) => {
                messages = messages.filter((message) => !ids?.includes(message.id));
                this.many = messages.length > 1;
                if (!messages.length) this.close();
            });
        },
        destroy() {
            stopListening?.();
            layer.release();
        },
        dialog() {
            return this.$refs.dialog as HTMLDialogElement;
        },
        ask(event: CustomEvent<Asked>) {
            const { id, token } = event.detail;
            picked = event.detail.picked !== undefined;
            messages = event.detail.picked ?? (id !== undefined && token ? [{ id, token }] : []);
            if (!messages.length) return;
            mine = event.detail.mine ?? true;
            everyone = event.detail.everyone;
            this.many = messages.length > 1;
            this.offersChoice = mine && everyone;
            this.forEveryone = false;
            layer.open(() => this.dialog(), this.$el, () => this.close());
        },
        close() {
            if (this.dialog().open) this.dialog().close();
        },
        closed() {
            layer.release();
        },
        closeOnBackdrop,
        confirm() {
            const forBoth = everyone && (!mine || this.forEveryone);
            const tokens = messages.map((message) => message.token);
            this.close();
            if (!picked) {
                void this.$wire[forBoth ? 'deleteForEveryone' : 'deleteForMe'](tokens[0]!);
                return;
            }
            const bar = this.$wire.$el.querySelector('[data-wc-forward]');
            void this.$wire.deleteMessages(tokens, forBoth).then(() => bar?.dispatchEvent(new CustomEvent('wc-picked-deleted')));
        },
    });
}
