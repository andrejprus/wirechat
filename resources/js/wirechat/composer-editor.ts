import { component, type Stop } from './alpine';
import { fitField, submitsOnEnter } from './composer-keys';
import type { Composer } from './composer-wire';

/** The field of the message being edited. */
export function wirechatEditor(focus = true) {
    let stopMorph: Stop | undefined;
    return component<Composer, { $el: HTMLTextAreaElement }>()({
        init() {
            const input = this.$el;
            // A morph drops the height set here.
            stopMorph = this.$wire?.$hook?.('morphed', () => { if (input.isConnected) this.fit(); });
            this.$nextTick(() => {
                if (!input.isConnected) return;
                this.fit();
                if (!focus) return;
                input.focus();
                input.setSelectionRange(input.value.length, input.value.length);
            });
        },
        destroy() {
            stopMorph?.();
        },
        fit() {
            if (this.$el.style) fitField(this.$el);
        },
        saveOnEnter(event: KeyboardEvent) {
            if (submitsOnEnter(event) && !this.$el.readOnly) this.$el.form?.requestSubmit();
        },
    });
}
