import { component } from './alpine';

interface Failure {
    status: number;
    widget: Element | null;
    component: string;
}

interface Owner {
    name?: string;
    el: Element;
    parent?: Owner;
}

// Only requests of chat components are taken over. A host's own components keep
// Livewire's usual dialog, also when one request carries both.
function chatOwns(owner: Owner | undefined): boolean {
    for (; owner; owner = owner.parent) {
        if (owner.name?.startsWith('wirechat')) return true;
    }
    return false;
}

/** Returns whether a notice took the failure over. */
function report(status: number, owner: Owner): boolean {
    const detail: Failure = { status, widget: owner.el.closest('[data-wc-widget]'), component: owner.name ?? '' };
    return !window.dispatchEvent(new CustomEvent('wc-failure', { detail, cancelable: true }));
}

export function showFailedRequests() {
    if (typeof document === 'undefined' || typeof document.addEventListener !== 'function') return;
    const install = () => {
        const livewire = window.Livewire as unknown as {
            interceptRequest?(callback: (hooks: {
                request: { messages: Iterable<{ component: Owner }> };
                onError(handler: (error: { response: { status: number }; preventDefault(): void }) => void): void;
                onFailure(handler: () => void): void;
            }) => void): void;
        };
        livewire.interceptRequest?.(({ request, onError, onFailure }) => {
            const owners = () => {
                const all = Array.from(request.messages, message => message.component);
                return all.length && all.every(chatOwns) ? all : null;
            };
            onError(({ response, preventDefault }) => {
                const own = owners();
                if (own && report(response.status, own[0]!)) preventDefault();
            });
            // No answer at all: the connection is gone.
            onFailure(() => {
                const own = owners();
                if (own) report(0, own[0]!);
            });
        });
    };
    if (window.Livewire) install();
    else document.addEventListener('livewire:init', install, { once: true });
}

// One per widget, and one beside the toast for the rest of the page.
export function wirechatFailure() {
    return component()({
        kind: '',
        offline: false,

        init() {
            this.offline = !this.$root.closest('[data-wc-widget]') && window.navigator?.onLine === false;
        },

        fail(event: CustomEvent<Failure>) {
            const { status, widget, component: name } = event.detail;
            if (widget !== this.$root.closest('[data-wc-widget]')) return;
            event.preventDefault();

            if (status === 401 || status === 419) this.kind = 'expired';
            // The widget itself could not open what was asked for.
            else if (name === 'wirechat' && [403, 404, 410].includes(status)) this.kind = 'unavailable';
            else this.warn(status);
        },

        warn(status: number) {
            const key = ({ 0: 'offline', 403: 'forbidden', 404: 'gone', 410: 'gone', 422: 'incomplete', 429: 'busy' } as Record<number, string>)[status];
            this.$dispatch('wirechat-toast', { type: 'error', message: this.$root.dataset[key ?? 'unexpected'] });
        },

        // A chat of a full page that lost access takes its content away. Say why.
        denied(event: CustomEvent<{ signedOut?: boolean }>) {
            const signedOut = event.detail?.signedOut;
            setTimeout(() => {
                if (!document.documentElement.hasAttribute('data-wirechat-appearance')
                    || document.querySelector('[data-wc-widget], [data-wc-presence-scope]')) return;
                this.kind = signedOut ? 'expired' : 'denied';
            });
        },

        setOnline(online: boolean) {
            this.offline = !online;
        },

        close() {
            this.kind = '';
        },

        reload() {
            window.location.reload();
        },
    });
}
