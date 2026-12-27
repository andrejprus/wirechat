import { component, onWire, type Stop } from './alpine';
import { addLayer } from './layers';
import { characters } from './quote-selection';

interface Wire {
    $on(name: string, callback: (detail: { ids?: number[] }) => void): unknown;
    setQuotedReply(token: string, quote: string, offset: number): Promise<void>;
}

// Where nothing was selected in the chat, touch screens above all, the text is
// shown once more to select the part to quote in.
export function wirechatQuote() {
    let stopListening: Stop | undefined;
    let release: Stop | undefined;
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
            release?.();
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
            // After the menu closed itself, so focus comes back to its button.
            setTimeout(() => {
                if (!this.$el.isConnected || this.dialog().open) return;
                this.field().value = text;
                this.field().setSelectionRange(0, 0);
                this.dialog().showModal();
                release = addLayer(this.$el, () => this.close());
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
            release?.();
            release = undefined;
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
