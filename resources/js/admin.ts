import { component, register, type Stop } from './wirechat/alpine';

/** The side card of an administration list: focus moves into it and back to what opened it. */
function adminPeek() {
    let opener: HTMLElement | null = null;

    return component<{ close(): void }>()({
        init() {
            opener = document.activeElement instanceof HTMLElement ? document.activeElement : null;
            this.$nextTick(() => this.$refs.close?.focus());
        },
        destroy() {
            if (opener?.isConnected) opener.focus();
        },
        /** The server removes the panel, so it slides away first. */
        close() {
            const panel = this.$root;
            panel.dataset.wcClosing = '';
            void Promise.allSettled(panel.getAnimations().map(animation => animation.finished))
                .then(() => this.$wire.close());
        },
    });
}

/**
 * `<wc-admin-chart>`: its code and Google's are fetched only where one is shown. A chart that
 * cannot be drawn gets the state "failed", which shows its table; Livewire's morphing keeps it.
 * An element and not an Alpine provider: the package's bundle check knows only its own.
 */
function defineAdminChart() {
    customElements.define('wc-admin-chart', class extends HTMLElement {
        private readonly internals = this.attachInternals();
        private stop: Stop | undefined;

        connectedCallback() {
            const fail = () => { this.internals.states.add('failed'); };
            import('./admin-chart').then(({ mountChart }) => {
                const canvas = this.querySelector<HTMLElement>('[data-canvas]');
                if (this.isConnected && canvas) this.stop ??= mountChart(this, canvas, fail);
            }, fail);
        }

        disconnectedCallback() {
            this.stop?.();
            this.stop = undefined;
        }
    });
}

register({ adminPeek });
// The view checks read this module without a document.
if (typeof customElements !== 'undefined') defineAdminChart();
