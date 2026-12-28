import { focusInPlace } from './dom';
import { component } from './alpine';
import { submitsOnEnter } from './composer-keys';
import { watchDraft, type DraftEvents } from './composer-retry';
import { disposer } from './disposer';

/** Published composers that predate the bar still submit immediately. */
export interface SendWindow {
    waitBeforeSend?: (valid: () => boolean) => Promise<boolean> | undefined;
    undoSecondsLeft?: number;
}

interface Sender extends DraftEvents {
    selected: Record<string, unknown>;
    send(): Promise<void>;
}

/** Hold the original action locally. No message, broadcast or notification needs to be recalled. */
export function wirechatUndoSend(seconds: number) {
    let owner: HTMLElement;
    let pattern = '';
    let finish: ((send: boolean, restoreFocus?: boolean) => void) | undefined;
    let disposed = false;

    return component<Sender>()({
        undoSecondsLeft: 0,
        undoDuration: { '--wc-undo-duration': seconds + 's' },
        undoAnnouncement: '',
        forwarding: false,
        init() {
            owner = this.$el;
        },
        destroy() {
            disposed = true;
            finish?.(false);
        },
        undoLabel() {
            return pattern.replace(':seconds', String(this.undoSecondsLeft));
        },
        undoSend() {
            finish?.(false, true);
        },
        sendNow() {
            finish?.(true, true);
        },
        waitBeforeSend(valid: () => boolean) {
            if (!seconds) return undefined;
            if (disposed || finish || !owner.isConnected) return Promise.resolve(false);
            const bar = owner.querySelector<HTMLElement>('[data-wc-undo-send]');
            if (!bar) return Promise.resolve(false);
            const stops = disposer();
            const focus = document.activeElement;
            const deadline = performance.now() + seconds * 1000;
            let timer: ReturnType<typeof setTimeout>;
            return new Promise<boolean>(resolve => {
                const settle = (send: boolean, restoreFocus = false) => {
                    if (finish !== settle) return;
                    finish = undefined;
                    clearTimeout(timer);
                    stops.dispose();
                    const present = !disposed && owner.isConnected && bar.isConnected;
                    const accepted = send && present && owner.getClientRects().length > 0 && valid();
                    this.undoSecondsLeft = 0;
                    this.undoAnnouncement = accepted ? '' : bar.dataset.cancelled ?? '';
                    resolve(accepted);
                    if (present && (restoreFocus || bar.contains(document.activeElement)) && focus instanceof HTMLElement) {
                        this.$nextTick(() => { if (focus.isConnected) focusInPlace(focus); });
                    }
                };
                const cancel = () => settle(false);
                finish = settle;
                // Changing the draft or its destination withdraws this particular send.
                // A textarea also fires "change" on blur, even if it has not changed since Enter.
                for (const name of ['input', 'wc-drop']) stops.on(owner, name, cancel, { capture: true });
                stops.on(owner, 'click', event => {
                    const target = event.target;
                    if (target instanceof Element && !bar.contains(target) && target.closest('button, label')) cancel();
                }, { capture: true });
                stops.on<KeyboardEvent>(owner, 'keydown', event => {
                    if (event.key !== 'Escape' || event.isComposing || event.keyCode === 229) return;
                    event.preventDefault();
                    event.stopPropagation();
                    settle(false, true);
                }, { capture: true });
                stops.on(window, 'pagehide', cancel);
                // Posting may be revoked and restored without remounting the footer.
                watchDraft(this.$wire, stops, cancel, () => {
                    if (!bar.isConnected || !valid()) cancel();
                });

                // A background tab may deliver ticks late. Count from one deadline.
                const tick = () => {
                    if (finish !== settle) return;
                    const ms = deadline - performance.now();
                    if (ms <= 0) return settle(true);
                    this.undoSecondsLeft = Math.ceil(ms / 1000);
                    timer = setTimeout(tick, Math.ceil(ms - (this.undoSecondsLeft - 1) * 1000));
                };
                pattern = bar.dataset.pending ?? '';
                tick();
                this.undoAnnouncement = this.undoLabel();
                if (focus instanceof HTMLElement && focus.tagName === 'BUTTON') {
                    this.$nextTick(() => {
                        if (finish === settle) focusInPlace(bar.querySelector('button'));
                    });
                }
            });
        },
        canSendForward() {
            return !this.forwarding && !this.undoSecondsLeft && Object.keys(this.$wire.selected).length > 0;
        },
        async sendForward(event?: KeyboardEvent) {
            if ((event && !submitsOnEnter(event)) || !this.canSendForward()) return;
            const targets = () => JSON.stringify(Object.keys(this.$wire.selected));
            const selected = targets();
            const wait = this.waitBeforeSend(() => targets() === selected);
            if (wait && !await wait) return;
            this.forwarding = true;
            try {
                await this.$wire.send();
            } finally {
                this.forwarding = false;
            }
        },
    });
}
