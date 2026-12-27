import { component, onWire, type Stop } from './alpine';
import { addLayer } from './layers';

interface Wire {
    $on(name: string, callback: (detail: { ids?: number[] }) => void): unknown;
    deleteForMe(token: string): Promise<void>;
    deleteForEveryone(token: string): Promise<void>;
}

// One confirmation per chat: "delete for me", or also for the other person.
export function wirechatDeleteMessage() {
    let stopListening: Stop | undefined;
    let release: Stop | undefined;
    let message = { id: 0, token: '' };

    return component<Wire>()({
        canDeleteForEveryone: false,
        forEveryone: false,

        init() {
            // Deleted by the other person while the question is open.
            stopListening = onWire<{ ids?: number[] }>(this.$wire, 'wc-messages-removed', ({ ids }) => {
                if (ids?.includes(message.id)) this.close();
            });
        },
        destroy() {
            stopListening?.();
            release?.();
        },
        dialog() {
            return this.$refs.dialog as HTMLDialogElement;
        },
        ask(event: CustomEvent<{ id: number; token?: string; everyone: boolean }>) {
            const { id, token, everyone } = event.detail;
            if (!token) return;
            message = { id, token };
            this.canDeleteForEveryone = everyone;
            this.forEveryone = false;
            // After the menu closed itself, so focus comes back to its button.
            setTimeout(() => {
                if (!this.$el.isConnected || this.dialog().open) return;
                this.dialog().showModal();
                release = addLayer(this.$el, () => this.close());
            });
        },
        close() {
            if (this.dialog().open) this.dialog().close();
        },
        closed() {
            release?.();
            release = undefined;
        },
        closeOnBackdrop(event: MouseEvent) {
            if (event.target === this.dialog()) this.close();
        },
        confirm() {
            const everyone = this.canDeleteForEveryone && this.forEveryone;
            this.close();
            void this.$wire[everyone ? 'deleteForEveryone' : 'deleteForMe'](message.token);
        },
    });
}
