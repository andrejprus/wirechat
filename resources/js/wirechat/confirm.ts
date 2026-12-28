import { askConfirm, type Asked } from './ask';
import { component } from './alpine';
import { closeOnBackdrop, dialogLayer } from './dialog-layer';

/** Livewire's hook for wire:confirm, which it would answer with the browser's confirm(). */
type Confirmable = HTMLElement & { __livewire_confirm?: (action: () => void, instead: () => void) => void };

function askFor(element: Confirmable) {
    const message = () => (element.getAttribute('wire:confirm') ?? '').replaceAll('\\n', '\n');

    element.__livewire_confirm = action => {
        const asked = message();
        const label = element.dataset.wcConfirmLabel
            ?? (element.textContent?.replace(/\s+/g, ' ').trim() || element.getAttribute('aria-label') || '');
        void askConfirm({
            message: asked,
            label,
            danger: element.dataset.wcDanger !== undefined,
            icon: element.querySelector('svg'),
            owner: element,
        }).then(confirmed => {
            // A page that changed under the question may have handed the button to something else.
            if (confirmed && element.isConnected && message() === asked) action();
        });
    };
}

/** Takes wire:confirm over at the click, before Livewire's own listener on the button reads it. */
export function styleConfirms() {
    if (typeof document === 'undefined' || typeof document.addEventListener !== 'function') return;
    document.addEventListener('click', event => {
        const element = (event.target as Element | null)?.closest?.<Confirmable>('[wire\\:confirm]');
        if (element?.__livewire_confirm) askFor(element);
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
            const icon = question.icon?.cloneNode(true) as Element | undefined;
            this.$refs.icon!.replaceChildren(...(icon ? [icon] : []));
            this.plain = !icon;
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
            const controls = [...this.dialog().querySelectorAll<HTMLElement>('input, button')]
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
        close() {
            this.settle(false);
            if (this.dialog().open) this.dialog().close();
        },
        closed() {
            if (this.dialog().open) return;
            layer.release();
            this.settle(false);
        },
        closeOnBackdrop,
    });
}
