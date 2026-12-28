import { component, type Stop } from './alpine';
import { purgeOtherViewers, purgePrivate } from './private-storage';

export interface AccessWire {
    $el: HTMLElement;
    panel: string;
    wirechatViewer: string;
    $refresh(): Promise<void>;
    $interceptAction?(callback: (hooks: { onFinish(handler: Stop): void }) => void): Stop;
    interceptMessage(callback: (hooks: {
        message: { actions: ReadonlySet<{ name: string; params: readonly unknown[] }> };
        cancel(): void;
        onSend(handler: (request: { payload: { updates: Record<string, unknown> } }) => void): void;
        onSuccess(handler: (response: {
            payload: { effects: { html?: string; islandFragments?: string[] } };
            onMorphed(handler: Stop): void;
        }) => void): void;
        onFinish(handler: Stop): void;
        onError(handler: (error: { response: Response; preventDefault: Stop }) => void): void;
    }) => void): Stop;
}

export function panelAccess() {
    return component<Pick<AccessWire, 'panel' | 'wirechatViewer' | '$el'>>()({
        accessDenied: false,
        onPanelDenied(event: CustomEvent<{ panel: string; viewer: string; signedOut?: boolean }>) {
            if (event.detail?.panel === this.$wire.panel && event.detail?.viewer === this.$wire.wirechatViewer) {
                this.accessDenied = true;
                // A denied refresh cannot supply replacement HTML. Retire the
                // complete owner so Alpine and Livewire also release its children.
                const root = this.$wire.$el;
                if (!root?.isConnected) return;
                // A widget says why in its own place. The pane is static and holds nothing private.
                const pane = root.querySelector?.<HTMLTemplateElement>(
                    `:scope > template[data-wc-denied="${event.detail.signedOut ? 'expired' : 'denied'}"]`);
                if (pane) root.replaceWith(pane.content.cloneNode(true));
                else root.remove();
            }
        },
    });
}

// A sign-out form clears at once, also where no chat listens and also when
// the logout leads to a page without this package.
if (typeof document !== 'undefined' && typeof document.addEventListener === 'function') {
    document.addEventListener('submit', event => {
        if (!event.defaultPrevented && event.target instanceof HTMLFormElement
            && event.target.hasAttribute('data-wc-sign-out')) purgePrivate();
    });
}

// Both current roots and published templates include the same access partial.
export function wirechatAccess() {
    let stop: Stop | undefined;
    let disconnect: Stop | undefined;
    return component<AccessWire>()({
        init() {
            stop = recheckAccess(this.$wire);
            disconnect = watchViewer(this.$wire);
        },
        destroy() {
            stop?.();
            disconnect?.();
        },
    });
}

// Livewire can restore a page from memory without a request to HasPanel.
// After a denial the next history hit must go through the route again.
let requireFreshHistory = false;

export function invalidateHistory() {
    requireFreshHistory = true;
    document.addEventListener('livewire:navigate', checkCachedVisit);
}

function checkCachedVisit(event: Event) {
    const visit = (event as CustomEvent).detail;
    if (!visit?.history || !visit.cached || event.defaultPrevented) return;
    if (!requireFreshHistory) {
        const panels = window.history.state?.wirechatPanels;
        if (!Array.isArray(panels) || !panels.some(panel => originalViewers.has(panel)
            && viewers.get(panel)?.viewer !== originalViewers.get(panel))) return;
    }

    event.preventDefault();
    window.location.reload();
}

// A host page with no chat has no subscription to hear a logout. Keep the
// original viewer in this document only. History needs just the panel ids.
const originalViewers = new Map<string, string>();

function markPrivateVisit(panel: string, viewer: string) {
    const history = window.history;
    if (!history || requireFreshHistory) return;
    const state = history.state;
    // A widget can land on a host route whose state is a scalar, Map or Date.
    // Spreading one of those into an object would discard the host's data.
    if (state != null && Object.prototype.toString.call(state) !== '[object Object]') return invalidateHistory();
    const panels = state?.wirechatPanels ?? [];
    if (!Array.isArray(panels)) return invalidateHistory();

    if (!originalViewers.has(panel)) originalViewers.set(panel, viewer);
    document.addEventListener('livewire:navigate', checkCachedVisit);
    if (panels.includes(panel)) return;
    try {
        history.replaceState({ ...state, wirechatPanels: [...panels, panel] }, '');
    } catch (error) {
        if (!['SecurityError', 'DataCloneError'].includes((error as Error).name)) throw error;
        invalidateHistory();
    }
}

function deny(panel: string, viewer: string, signedOut = false) {
    invalidateHistory();
    window.dispatchEvent(new CustomEvent('wc-panel-denied', { detail: { panel, viewer, signedOut } }));
}

// One subscription per panel, shared by lists, open chats and nested widgets.
// A peer may retire an old viewer. It cannot grant access or supply state.
const viewers = new Map<string, { disconnect: Stop; owners: number; viewer: string }>();

function viewerChannel(panel: string) {
    if (typeof window.BroadcastChannel !== 'function') return;
    try {
        return new window.BroadcastChannel(`wirechat:viewer:${panel}`);
    } catch (error) {
        // Sandboxed hosts can deny access to cross-document messaging.
        if ((error as Error).name !== 'SecurityError') throw error;
        return;
    }
}

export function signalLogout(panel: string) {
    purgePrivate(panel);
    const channel = viewerChannel(panel);
    if (channel) {
        channel.postMessage('signed-out');
        channel.close();
        return;
    }

    // Older browsers can signal logout without storing an account identifier.
    const key = `wirechat:logout:${panel}`;
    try {
        window.localStorage.setItem(key, '1');
        window.localStorage.removeItem(key);
    } catch (error) {
        if (!['SecurityError', 'QuotaExceededError'].includes((error as Error).name)) throw error;
    }
}

function subscribe(panel: string, viewer: string): Stop {
    const channel = viewerChannel(panel);
    if (channel) {
        channel.onmessage = ({ data }) => {
            if (typeof data !== 'string' || !data || data === viewer) return;
            if (data === 'signed-out') purgePrivate(panel);
            deny(panel, viewer, true);
        };
        channel.postMessage(viewer);
        return () => channel.close();
    }

    // Storage can be blocked too. Require a server check on a cached visit.
    invalidateHistory();
    const logout = (event: StorageEvent) => {
        if (event.key !== `wirechat:logout:${panel}` || event.newValue !== '1') return;
        purgePrivate(panel);
        deny(panel, viewer, true);
    };
    window.addEventListener('storage', logout);
    return () => window.removeEventListener('storage', logout);
}

function watchViewer({ panel, wirechatViewer: viewer }: AccessWire) {
    if (!panel || !viewer) return;

    markPrivateVisit(panel, viewer);
    purgeOtherViewers(panel, viewer);
    let entry = viewers.get(panel);
    if (!entry) {
        entry = { disconnect: subscribe(panel, viewer), owners: 0, viewer };
        viewers.set(panel, entry);
    }

    entry.owners++;
    return () => {
        if (--entry.owners > 0) return;
        entry.disconnect();
        viewers.delete(panel);
    };
}

// A peer can remove a message or revoke access before a click arrives.
// Check the current access once, without retrying the rejected mutation.
function recheckAccess(wire: AccessWire) {
    let checking = false;
    const root = wire.$el;
    // An event can queue a refresh just before Back. Livewire attaches
    // message interceptors later, when the request bundle is built.
    let active = 0;
    let retired = false;
    const stopQueue = wire.$interceptAction?.(({ onFinish }) => {
        active++;
        onFinish(() => {
            if (--active === 0 && retired) stop();
        });
    });
    const stop = wire.interceptMessage(({ message, cancel, onSuccess, onError }) => {
        onSuccess(({ payload }) => {
            if (root.isConnected) return;
            // A visit can end during paging or a write. Keep the results and events,
            // but never morph the retired owner's root or islands.
            delete payload.effects.html;
            delete payload.effects.islandFragments;

            // Discard passive syncs entirely, including any follow-up refresh.
            if (message.actions.size === 0) return;
            for (const action of message.actions) {
                if (action.name === '__dispatch' && action.params[0] === 'refresh') continue;
                if (action.name !== 'resyncConversation' && action.name !== 'syncLiveState') return;
            }
            cancel();
        });

        onError(({ response, preventDefault }) => {
            const signedOut = response.status === 401 || response.status === 419;
            if ((!signedOut && ![403, 404].includes(response.status)) || !root.isConnected) return;

            if (checking || signedOut) {
                if (checking) preventDefault();
                if (response.status === 404) return;
                deny(wire.panel, wire.wirechatViewer, signedOut);
                return;
            }

            checking = true;
            const finish = () => { checking = false; };
            wire.$refresh().then(finish, finish);
        });
    });

    return () => {
        retired = true;
        stopQueue?.();
        if (active === 0) stop();
    };
}
