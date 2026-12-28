import { askConfirm } from './ask';
import { containingWidget } from './dom';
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
    while (owner) {
        if (owner.name?.startsWith('wirechat')) return true;
        // Livewire throws here when a component has no parent.
        try {
            owner = owner.parent;
        } catch {
            return false;
        }
    }
    return false;
}

// A dialog stands outside its widget and names it instead.
function widgetOf(element: Element): Element | null {
    const owner = element.closest('[data-wc-widget-owner]')?.getAttribute('data-wc-widget-owner');
    return containingWidget(element) ?? (owner ? window.Livewire.find(owner)?.$el ?? null : null);
}

/** Components whose lost connection goes unannounced for now. */
export const quietFailures = new WeakSet<Element>();

/** Returns whether a notice took the failure over. */
export function reportFailure(status: number, owner: Owner): boolean {
    const detail: Failure = { status, widget: widgetOf(owner.el), component: owner.name ?? '' };
    return !window.dispatchEvent(new CustomEvent('wc-failure', { detail, cancelable: true }));
}

/*
 * An expired page or an empty answer, which Livewire asks about with confirm().
 * Only the package's own pages: a host's page keeps Livewire's prompt.
 */
let expiryAsked = false;

function offerReload(status: number): boolean {
    const text = document.querySelector<HTMLElement>('[data-wc-reload]')?.dataset;
    if (!text || !document.documentElement.hasAttribute('data-wirechat-appearance') || (status !== 419 && status !== 200)) return false;
    // Once is enough for an expired page: a poll would ask again and again.
    if (status === 419 && expiryAsked) return true;
    expiryAsked ||= status === 419;
    void askConfirm({ message: (status === 419 ? text.wcExpired : text.wcUnexpected) ?? '', label: text.wcReload })
        .then(confirmed => { if (confirmed) window.location.reload(); });
    return true;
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
                if (own && reportFailure(response.status, own[0]!)) preventDefault();
                else if (offerReload(response.status)) preventDefault();
            });
            // No answer at all: the connection is gone.
            onFailure(() => {
                const own = owners();
                if (own && !quietFailures.has(own[0]!.el)) reportFailure(0, own[0]!);
            });
        });
    };
    if (window.Livewire) install();
    else if (typeof document.addEventListener === 'function') document.addEventListener('livewire:init', install, { once: true });
}

// One per widget, and one beside the toast for the rest of the page.
export function wirechatFailure() {
    return component()({
        kind: '',
        offline: false,

        init() {
            this.offline = !containingWidget(this.$root) && window.navigator?.onLine === false;
        },

        fail(event: CustomEvent<Failure>) {
            const { status, widget, component: name } = event.detail;
            if (widget !== containingWidget(this.$root)) return;
            const expired = status === 401 || status === 419;
            // A page of the host keeps Livewire's own prompt rather than have its content covered.
            if (expired && !widget && !document.documentElement.hasAttribute('data-wirechat-appearance')) return;
            event.preventDefault();

            if (expired) this.kind = 'expired';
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
                    || document.querySelector('[data-wc-widget], [data-wc-presence-scope], .wc-error-widget')) return;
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
