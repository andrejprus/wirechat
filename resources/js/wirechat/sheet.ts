import { component, type Stop } from './alpine';
import { addLayer } from './layers';

/** A side window that the server renders: focus moves into it and back, Escape and Back close it. */
export function wirechatSheet() {
    let opener: HTMLElement | null = null;
    let release: Stop | undefined;

    return component<{ close(): void }>()({
        init() {
            opener = document.activeElement instanceof HTMLElement ? document.activeElement : null;
            release = addLayer(this.$root, () => this.close());
            this.$nextTick(() => this.$refs.close?.focus());
        },
        destroy() {
            release?.();
            if (opener?.isConnected) opener.focus();
        },
        /** The server removes the window, so it slides away first. */
        close() {
            const panel = this.$root;
            panel.dataset.wcClosing = '';
            void Promise.allSettled(panel.getAnimations().map(animation => animation.finished))
                .then(() => this.$wire.close());
        },
    });
}

/**
 * A step a window takes inside itself, which the server renders: Back leaves the step first,
 * by the component's method of this name. Steps over one another are rendered in that order.
 */
export function wirechatBackStep(method = 'back') {
    let release: Stop | undefined;

    return component<Record<string, () => unknown>>()({
        init() {
            release = addLayer(this.$root, () => this.$wire[method]?.());
        },
        destroy() {
            release?.();
        },
    });
}
