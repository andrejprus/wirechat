import { component, type Id } from './alpine';
import { grantsOf } from './forward';
import { selectedQuote, type Selected } from './quote-selection';

export interface MessageWire {
    $el: HTMLElement;
    reactToMessage(token: string, emoji: string): Promise<void>;
    setQuotedReply(token: string, quote: string, offset: number): Promise<void>;
    jumpToMessage(id: Id): Promise<void>;
}

const closest = (event: Event, selector: string) =>
    event.target instanceof Element ? event.target.closest<HTMLElement>(selector) : null;

const rowOf = (event: Event) => closest(event, '[data-message-id]');

/**
 * What the menu and the bubble of a message do. The dialogs and bars stand
 * outside the rows, which come and go, and get what they need by value.
 */
export function messageActions(list: HTMLElement) {
    const tell = (wire: MessageWire, host: string, name: string, detail: object) => {
        wire.$el.querySelector<HTMLElement>(`[${host}]`)?.dispatchEvent(new CustomEvent(name, { detail }));
    };

    return component<MessageWire>()({
        messageToken(event: Event) {
            return rowOf(event)?.dataset.messageToken;
        },

        // A selection is gone by the time a menu item is pressed, so it is kept from the press before.
        keepSelection(event: Event) {
            this.touched = (event as PointerEvent).pointerType === 'touch';
            const selected = selectedQuote(list);
            if (selected) this.selected = selected;
            else if (!closest(event, '[data-wc-message-menu]')) this.selected = undefined;
        },
        selected: undefined as Selected | undefined,
        touched: false,

        pinMessage(event: Event) {
            const token = rowOf(event)?.dataset.messageToken;
            if (token) tell(this.$wire, 'data-wc-pins', 'wc-pin', { token });
        },

        moreReactions(event: Event) {
            this.tellReactions(event, 'wc-react-more');
        },
        showReactors(event: Event) {
            this.tellReactions(event, 'wc-reactors');
        },
        tellReactions(event: Event, name: string) {
            const token = rowOf(event)?.dataset.messageToken;
            if (token) tell(this.$wire, 'data-wc-reactions', name, { token });
        },

        // A double tap or double click on a bubble leaves the quick reaction. A
        // double click on the text itself keeps selecting the word.
        quickReact(event: MouseEvent) {
            const target = event.target instanceof Element ? event.target : null;
            const bubble = target?.closest('[data-wc-message-content]');
            const row = bubble?.closest<HTMLElement>('[data-message-id]');
            if (!target || !bubble || !row?.dataset.messageToken || !row.querySelector('[dusk=message_reaction_picker]')) return;
            if (target.closest('a, button, input, textarea, select, form, video, audio, img, [data-wc-view]')) return;
            const emoji = this.$wire.$el.querySelector<HTMLElement>('[data-wc-reactions]')?.dataset.quick;
            if (!emoji) return;
            const selection = window.getSelection();
            if (!this.touched && selection && !selection.isCollapsed && selection.rangeCount
                && [...selection.getRangeAt(0).getClientRects()].some(box => event.clientX >= box.left && event.clientX <= box.right
                    && event.clientY >= box.top && event.clientY <= box.bottom)) return;
            selection?.removeAllRanges();
            void this.$wire.reactToMessage(row.dataset.messageToken, emoji);
        },

        // The bar outside the rows opens the dialog and keeps what is selected.
        forwardMessage(event: Event) {
            this.tellSelection(event, 'wc-forward');
        },
        selectMessage(event: Event) {
            this.tellSelection(event, 'wc-select');
        },
        tellSelection(event: Event, name: string) {
            const row = rowOf(event);
            if (!row?.dataset.messageToken) return;
            tell(this.$wire, 'data-wc-forward', name, { id: row.dataset.messageId, token: row.dataset.messageToken, ...grantsOf(row) });
        },

        // Quotes what is selected in this message, or asks for the part to quote.
        quoteMessage(event: Event) {
            const row = rowOf(event);
            const text = row?.querySelector('[data-wc-text]')?.textContent;
            const token = row?.dataset.messageToken;
            if (!row || !text || !token) return;
            const selected = selectedQuote(list) ?? this.selected;
            this.selected = undefined;
            if (selected && selected.id === row.dataset.messageId) {
                window.getSelection()?.removeAllRanges();
                void this.$wire.setQuotedReply(token, selected.text, selected.offset);
                return;
            }
            tell(this.$wire, 'data-wc-quote-dialog', 'wc-ask-quote', { id: Number(row.dataset.messageId), token, text });
        },

        quoteTarget: undefined as Selected | undefined,
        jumpToQuote(event: Event) {
            const quote = closest(event, '[data-wc-quote-id]');
            const id = quote?.dataset.wcQuoteId;
            if (!quote || !id) return;
            this.quoteTarget = { id, text: quote.dataset.wcQuoteText ?? '', offset: Number(quote.dataset.wcQuoteOffset) };
            void this.$wire.jumpToMessage(Number(id));
        },

        askToDelete(event: Event) {
            const item = closest(event, '[data-wc-delete-everyone]');
            const row = item?.closest<HTMLElement>('[data-message-id]');
            if (!item || !row) return;
            tell(this.$wire, 'data-wc-delete-dialog', 'wc-ask-delete',
                { id: Number(row.dataset.messageId), token: row.dataset.messageToken, everyone: item.dataset.wcDeleteEveryone === '1' });
        },
    });
}
