import { widgetOwner } from './actions';
import { component, onWire, type Stop } from './alpine';
import { disposer } from './disposer';
import { addLayer } from './layers';

interface Wire {
    readonly $el: HTMLElement;
    $on(name: string, callback: (detail: { ids?: number[] }) => void): unknown;
}

/** What may be done with a message, as its row says. The server asks again. */
interface Grants {
    forward?: boolean;
    mine?: boolean;
    everyone?: boolean;
}

interface Picked extends Grants {
    id: string;
    token: string;
}

export const grantsOf = (row: Element): Grants => ({
    forward: row.hasAttribute('data-wc-may-forward'),
    mine: row.hasAttribute('data-wc-may-delete-mine'),
    everyone: row.hasAttribute('data-wc-may-delete-all'),
});

/** The server takes no more in one forward or deletion. */
const LIMIT = 100;

// Forwarding from one chat, one message at once, and what is done with several picked in the history.
export function wirechatForward() {
    // By message id: tokens are encrypted anew on every render, and rows come and go.
    const picked = new Map<string, Picked>();
    let release: Stop | undefined;
    let observer: MutationObserver | undefined;
    const stops = disposer();

    return component<Wire>()({
        selecting: false,
        count: 0,
        canForward: false,
        canDelete: false,

        init() {
            const chat = this.$wire.$el;
            // While picking, a press on a message picks it and does nothing else.
            stops.on(chat, 'click', (event) => {
                if (!this.selecting || !(event.target instanceof Element)) return;
                const row = event.target.closest<HTMLElement>('[data-message-id]');
                if (!row) return;
                event.preventDefault();
                event.stopImmediatePropagation();
                const { messageId: id, messageToken: token } = row.dataset;
                if (id && token) this.toggle({ id, token, ...grantsOf(row) });
            }, { capture: true });
            stops.add(onWire<{ ids?: number[] }>(this.$wire, 'wc-messages-removed', ({ ids }) => {
                ids?.forEach((id) => picked.delete(String(id)));
                if (this.selecting) this.mark();
            }));
            stops.on(window, 'wc-forwarded', () => this.cancel());
            // The page can be kept for Back: nothing may return marked as picked.
            stops.add(() => {
                chat.removeAttribute('data-wc-selecting');
                chat.querySelectorAll('[data-wc-picked]').forEach((row) => row.removeAttribute('data-wc-picked'));
            });
        },
        destroy() {
            observer?.disconnect();
            release?.();
            stops.dispose();
        },

        forward(event: CustomEvent<Picked>) {
            this.open([event.detail.token]);
        },
        select(event: CustomEvent<Picked>) {
            if (this.selecting) return;
            this.selecting = true;
            const chat = this.$wire.$el;
            chat.setAttribute('data-wc-selecting', '');
            // A morph or a new row must not lose the marks.
            observer = new MutationObserver(() => this.mark());
            observer.observe(chat, { childList: true, subtree: true, attributes: true, attributeFilter: ['data-message-id'] });
            release = addLayer(this.$root, () => this.cancel());
            this.toggle(event.detail);
        },
        toggle(message: Picked) {
            const { id, forward, mine, everyone } = message;
            if (picked.has(id)) picked.delete(id);
            else if (picked.size < LIMIT && (forward || mine || everyone)) picked.set(id, message);
            this.mark();
        },
        mark() {
            const all = [...picked.values()];
            this.count = all.length;
            this.canForward = all.length > 0 && all.every((message) => message.forward);
            // Everything picked can be deleted one way: for me, or for everyone.
            this.canDelete = all.length > 0 && (all.every((message) => message.mine) || all.every((message) => message.everyone));
            this.$wire.$el.querySelectorAll<HTMLElement>('[data-message-id]').forEach((row) => {
                const chosen = this.selecting && picked.has(row.dataset.messageId ?? '');
                if (chosen !== row.hasAttribute('data-wc-picked')) row.toggleAttribute('data-wc-picked', chosen);
            });
        },
        forwardPicked() {
            if (this.canForward) this.open([...picked.values()].map((message) => message.token));
        },
        deletePicked() {
            if (!this.canDelete) return;
            const all = [...picked.values()];
            this.$wire.$el.querySelector('[data-wc-delete-dialog]')?.dispatchEvent(new CustomEvent('wc-ask-delete', {
                detail: {
                    picked: all.map(({ id, token }) => ({ id: Number(id), token })),
                    mine: all.every((message) => message.mine),
                    everyone: all.every((message) => message.everyone),
                },
            }));
        },
        cancel() {
            if (!this.selecting) return;
            this.selecting = false;
            picked.clear();
            observer?.disconnect();
            this.$wire.$el.removeAttribute('data-wc-selecting');
            release?.();
            release = undefined;
            this.mark();
        },
        open(messages: string[]) {
            const { conversation, panel, widget } = this.$root.dataset;
            window.Livewire.dispatch('openWirechatModal', {
                component: 'wirechat.chat.forward',
                arguments: { conversation, panel, widget: widget === '1', messages },
                modalAttributes: { widgetId: widgetOwner(this.$root) },
            });
        },
    });
}
