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

/**
 * `<wc-admin-reveal data-record="…">`: a form that opens above the list comes into view when the
 * row that asked for it is far down. It looks each time the record named there changes.
 */
function defineAdminReveal() {
    customElements.define('wc-admin-reveal', class extends HTMLElement {
        static readonly observedAttributes = ['data-record'];

        attributeChangedCallback(_name: string, _before: string | null, record: string | null) {
            if (!record) return;
            requestAnimationFrame(() => {
                const { top } = this.getBoundingClientRect();
                if (this.isConnected && (top < 0 || top > window.innerHeight - 160)) this.scrollIntoView({ block: 'start' });
            });
        }
    });
}

// The view checks read this module without a document.
if (typeof customElements !== 'undefined') {
    defineAdminChart();
    defineAdminReveal();
}
