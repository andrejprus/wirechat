import type { Stop } from './alpine';
import { addLayer } from './layers';

/** A click that lands on a <dialog> itself, not on what it holds, is on the backdrop. */
export function closeOnBackdrop(this: { close(): void }, event: MouseEvent) {
    if (event.target instanceof HTMLDialogElement) this.close();
}

/** A native <dialog> that the phone's Back closes too. */
export function dialogLayer() {
    let release: Stop | undefined;

    return {
        /** Opens after a message menu closed itself, so focus comes back to its button. */
        open(dialog: () => HTMLDialogElement, owner: Element, close: Stop, prepare?: (dialog: HTMLDialogElement) => void) {
            setTimeout(() => {
                const element = dialog();
                if (!owner.isConnected || !element.isConnected || element.open) return;
                prepare?.(element);
                element.showModal();
                release = addLayer(owner, close);
            });
        },
        /** The dialog closed, or its component leaves the page. */
        release() {
            release?.();
            release = undefined;
        },
    };
}
