import { component } from './alpine';
import { dialogLayer } from './dialog-layer';

interface Wire {
    pinMessage(token: string, forAll: boolean): Promise<void>;
    unpinAllMessages(): Promise<void>;
    jumpToMessage(id: number): Promise<void>;
}

// The pinned bar under the header: the newest pin first, each tap shows an older one.
export function wirechatPins() {
    const layer = dialogLayer();
    let token = '';

    return component<Wire>()({
        forBoth: true,

        destroy() {
            layer.release();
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
            layer.open(() => this.$refs[name] as HTMLDialogElement, this.$root, () => this.close());
        },
        close() {
            this.$root.querySelectorAll('dialog').forEach((dialog) => dialog.close());
        },
        closed() {
            layer.release();
        },
        closeOnBackdrop(event: MouseEvent) {
            if (event.target instanceof HTMLDialogElement) this.close();
        },
    });
}
