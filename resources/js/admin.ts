import type { Stop } from './wirechat/alpine';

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

// The view checks read this module without a document.
if (typeof customElements !== 'undefined') defineAdminChart();
