import { component, onWire, type Stop } from './alpine';
import { dialogLayer } from './dialog-layer';
import { characters } from './quote-selection';

interface Wire {
    $on(name: string, callback: (detail: { ids?: number[] }) => void): unknown;
    setQuotedReply(token: string, quote: string, offset: number): Promise<void>;
}

// Where nothing was selected in the chat, touch screens above all, the text is
// shown once more to select the part to quote in.
export function wirechatQuote() {
    let stopListening: Stop | undefined;
    const layer = dialogLayer();
    let message = { id: 0, token: '' };

    return component<Wire>()({
        selected: false,

        init() {
            stopListening = onWire<{ ids?: number[] }>(this.$wire, 'wc-messages-removed', ({ ids }) => {
                if (ids?.includes(message.id)) this.close();
            });
        },
        destroy() {
            stopListening?.();
            layer.release();
        },
        dialog() {
            return this.$refs.dialog as HTMLDialogElement;
        },
        field() {
            return this.$refs.field as HTMLTextAreaElement;
        },
        ask(event: CustomEvent<{ id: number; token: string; text: string }>) {
            const { id, token, text } = event.detail;
            message = { id, token };
            this.selected = false;
            layer.open(() => this.dialog(), this.$el, () => this.close(), () => {
                this.field().value = text;
                this.field().setSelectionRange(0, 0);
            });
        },
        readSelection() {
            const { selectionStart, selectionEnd, value } = this.field();
            this.selected = value.slice(selectionStart, selectionEnd).trim() !== '';
        },
        close() {
            if (this.dialog().open) this.dialog().close();
        },
        closed() {
            layer.release();
        },
        closeOnBackdrop(event: MouseEvent) {
            if (event.target === this.dialog()) this.close();
        },
        confirm() {
            const { selectionStart, selectionEnd, value } = this.field();
            const part = value.slice(selectionStart, selectionEnd);
            if (!part.trim()) return;
            this.close();
            void this.$wire.setQuotedReply(message.token, part, characters(value.slice(0, selectionStart)));
        },
    });
}
