import { askConfirm, type Asked, type Link } from './ask';
import { component } from './alpine';
import { wirechatCopy } from './copy';
import { closeOnBackdrop, dialogLayer } from './dialog-layer';

/** Livewire's hook for wire:confirm, which it would answer with the browser's confirm(). */
type Confirmable = HTMLElement & { __livewire_confirm?: (action: () => void, instead: () => void) => void };

function askFor(element: Confirmable) {
    const message = () => (element.getAttribute('wire:confirm') ?? '').replaceAll('\\n', '\n');

    // What the answer would act on. A live update can hand the button to another row under the question.
    const target = () => [message(), element.getAttribute('wire:click'),
        element.closest<HTMLElement>('[data-message-id]')?.dataset.messageId].join('\n');

    element.__livewire_confirm = action => {
        const asked = target();
        const label = element.dataset.wcConfirmLabel
            ?? (element.textContent?.replace(/\s+/g, ' ').trim() || element.getAttribute('aria-label') || '');
        void askConfirm({
            message: message(),
            label,
            danger: element.dataset.wcDanger !== undefined,
            icon: element.querySelector('svg'),
            owner: element,
        }).then(confirmed => {
            if (confirmed && element.isConnected && target() === asked) action();
        });
    };
}

/** The package's own pages and parts. A host's buttons elsewhere keep Livewire's prompt. */
export const own = 'html[data-wirechat-appearance], [data-wc-widget], [data-wc-widget-owner], [data-wc-dialog], '
    + '[data-wc-presence-scope], [data-wc-chat-root], [data-wc-pane], [data-wc-message-menu], [data-wc-chat-menu]';

/** Takes wire:confirm over at the click, before Livewire's own listener on the button reads it. */
export function styleConfirms() {
    if (typeof document === 'undefined' || typeof document.addEventListener !== 'function') return;
    document.addEventListener('click', event => {
        const element = (event.target as Element | null)?.closest?.<Confirmable>('[wire\\:confirm]');
        // Without the dialog on the page a taken-over button would do nothing.
        if (element?.__livewire_confirm && element.closest(own) && document.querySelector('[data-wc-question]')) askFor(element);
    }, true);
}

export function wirechatConfirm() {
    const layer = dialogLayer();
    let answer: ((confirmed: boolean) => void) | undefined;
    let keys: AbortController | undefined;
    let covered: Element[] = [];

    return component()({
        message: '',
        label: '',
        danger: false,
        value: '',
        /** Nothing asked with a picture of its own. */
        plain: false,
        link: null as Link | null,

        destroy() {
            this.settle(false);
            layer.release();
        },
        dialog() {
            return this.$refs.dialog as HTMLDialogElement;
        },
        ask(event: Asked) {
            if (event.defaultPrevented) return;
            event.preventDefault();
            const question = event.detail;
            // One question at a time: a second click asks nothing and runs nothing.
            if (answer) return question.answer(false);
            answer = question.answer;
            this.message = question.message;
            this.label = question.label ?? '';
            this.danger = question.danger === true;
            this.value = question.value ?? '';
            this.link = question.link ?? null;
            const icon = question.icon?.cloneNode(true) as Element | undefined;
            this.$refs.icon!.replaceChildren(...(icon ? [icon] : []));
            this.plain = !icon;
            // Every button of the administration has a picture, so the answer keeps that of the one pressed.
            const again = question.owner?.closest('.wc-console') ? icon?.cloneNode(true) as Element | undefined : undefined;
            again?.classList.remove('wc-glyph-flush');
            this.$refs.again?.replaceChildren(...(again ? [again] : []));
            const owner = question.owner?.isConnected ? question.owner : this.$root;
            layer.open(() => this.dialog(), owner, () => this.close(), () => this.cover());
        },
        /** A focus trap beneath must neither hide the question nor move its focus. */
        cover() {
            covered = [this.$root, this.dialog()].filter(element => element.matches('[inert], [aria-hidden]'));
            for (const element of covered) {
                element.removeAttribute('inert');
                element.removeAttribute('aria-hidden');
            }
            keys = new AbortController();
            // Capturing on the window comes before the traps and Escape handlers of what is beneath.
            window.addEventListener('keydown', event => this.key(event), { capture: true, signal: keys.signal });
        },
        key(event: KeyboardEvent) {
            if (event.key !== 'Escape' && event.key !== 'Tab') return;
            event.preventDefault();
            event.stopImmediatePropagation();
            if (event.key === 'Escape') return this.close();
            const controls = [...this.dialog().querySelectorAll<HTMLElement>('input, button, a[href]')]
                .filter(control => control.getClientRects().length);
            const step = event.shiftKey ? -1 : 1;
            const at = controls.indexOf(document.activeElement as HTMLElement);
            controls[(at + step + controls.length) % controls.length]?.focus();
        },
        settle(confirmed: boolean) {
            const done = answer;
            answer = undefined;
            keys?.abort();
            keys = undefined;
            done?.(confirmed);
        },
        confirm(event: MouseEvent) {
            // The second click of a double click lands where the dialog has just appeared.
            if (event.detail > 1) return;
            this.settle(true);
            this.close();
        },
        openLink(event: MouseEvent) {
            if (event.detail > 1) return event.preventDefault();
            // Closing takes the phone's history entry back, which would abort the navigation just begun.
            setTimeout(() => this.close(), 300);
        },
        copyLink(event: MouseEvent) {
            const { url } = this.link!;
            const { copied, prompt } = (event.currentTarget as HTMLElement).dataset;
            // Closed first: under an open dialog there is no toast to see and no second question.
            this.close();
            void wirechatCopy().copy(url, copied!, prompt!);
        },
        close() {
            this.settle(false);
            if (this.dialog().open) this.dialog().close();
        },
        closed() {
            if (this.dialog().open) return;
            layer.release();
            this.settle(false);
        },
        // The second click of a double click on the trigger lands on the backdrop.
        closeOnBackdrop(event: MouseEvent) {
            if (event.detail <= 1) closeOnBackdrop.call(this, event);
        },
    });
}
