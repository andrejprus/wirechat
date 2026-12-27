import { component, type Stop } from './alpine';
import { addLayer } from './layers';

interface Wire {
    pinMessage(token: string, forAll: boolean): Promise<void>;
    unpinAllMessages(): Promise<void>;
    jumpToMessage(id: number): Promise<void>;
}

// The pinned bar under the header: the newest pin first, each tap shows an older one.
export function wirechatPins() {
    let release: Stop | undefined;
    let token = '';

    return component<Wire>()({
        forBoth: true,

        destroy() {
            release?.();
        },
        open(button: HTMLElement) {
            this.close();
            void this.$wire.jumpToMessage(Number(button.dataset.wcPinned));
        },
        ask(event: CustomEvent<{ token: string }>) {
            token = event.detail.token;
            if (this.$root.dataset.ask !== '1') {
                void this.$wire.pinMessage(token, this.$root.dataset.forAll === '1');
                return;
            }
            this.forBoth = true;
            this.show('question');
        },
        confirm() {
            this.close();
            void this.$wire.pinMessage(token, this.forBoth);
        },
        showList() {
            this.show('list');
        },
        unpinAll() {
            this.close();
            void this.$wire.unpinAllMessages();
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
            release?.();
            release = undefined;
        },
        closeOnBackdrop(event: MouseEvent) {
            if (event.target instanceof HTMLDialogElement) this.close();
        },
    });
}
