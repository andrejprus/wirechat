import { component, type Stop } from './alpine';

export interface AccessWire {
    $el: HTMLElement;
    panel: string;
    wirechatViewer: string;
    $refresh(): Promise<void>;
    interceptMessage(callback: (hooks: {
        onError(handler: (error: { response: Response; preventDefault: Stop }) => void): void;
    }) => void): Stop;
}

export function panelAccess() {
    return component<Pick<AccessWire, 'panel' | 'wirechatViewer' | '$el'>>()({
        accessDenied: false,
        onPanelDenied(event: CustomEvent<{ panel: string; viewer: string }>) {
            if (event.detail?.panel === this.$wire.panel && event.detail?.viewer === this.$wire.wirechatViewer) {
                this.accessDenied = true;
                // A denied refresh cannot supply replacement HTML. Retire the
                // complete owner so Alpine and Livewire also release its children.
                const root = this.$wire.$el;
                if (root?.isConnected) root.remove();
            }
        },
    });
}

// Both current roots and published templates include the same access partial.
export function wirechatAccess() {
    let stop: Stop | undefined;
    return component<AccessWire>()({
        init() {
            stop = recheckAccess(this.$wire);
        },
        destroy() {
            stop?.();
        },
    });
}

// A peer can remove a message or revoke access before a click arrives.
// Check the current access once, without retrying the rejected mutation.
function recheckAccess(wire: AccessWire) {
    let checking = false;
    return wire.interceptMessage(({ onError }) => {
        onError(({ response, preventDefault }) => {
            if (![401, 403, 404].includes(response.status) || !wire.$el.isConnected) return;

            if (checking || response.status === 401) {
                if (checking) preventDefault();
                if (response.status === 404) return;
                window.dispatchEvent(new CustomEvent('wc-panel-denied', {
                    detail: { panel: wire.panel, viewer: wire.wirechatViewer },
                }));
                return;
            }

            checking = true;
            const finish = () => { checking = false; };
            wire.$refresh().then(finish, finish);
        });
    });
}
