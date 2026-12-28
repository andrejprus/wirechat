// The emoji picker of a window's field: in the top layer, fitted beside the button that opens it.
import type { Stop } from './alpine';
import { emojiPicker } from './emoji';
import { addLayer } from './layers';
import { followViewport, makeRoom, placePanel } from './place';

/** The picker's own full height, the 20rem of the stylesheet's h-80. */
const HEIGHT = 320;

export function emojiPopover() {
    let release: Stop | undefined;
    let layer: Stop | undefined;
    const picker = emojiPicker();
    const dispose = picker.disposeEmojiPicker;

    return {
        ...picker,
        /**
         * Bound with x-effect, so that every way of closing hides the panel.
         * "span" is the element whose width the picker takes, else it has its own.
         */
        showPanel(this: { $refs: Record<string, HTMLElement | undefined> }, open: boolean) {
            const { panel, trigger, span } = this.$refs;
            release?.();
            release = undefined;
            if (!panel || !trigger) return;
            if (!open) {
                layer?.();
                layer = undefined;
                if (panel.matches(':popover-open')) panel.hidePopover();
                return;
            }
            const place = () => {
                const width = Math.min(span?.offsetWidth ?? 352, window.innerWidth - 16);
                panel.style.height = HEIGHT + 'px';
                placePanel(panel, trigger, width, HEIGHT);
            };
            makeRoom(trigger, HEIGHT);
            if (!panel.matches(':popover-open')) panel.showPopover();
            // Back closes the picker before the window around it, by the component's own way of closing.
            layer ??= addLayer(panel, () => {
                layer = undefined;
                const owner = this as { closeEmoji?(): void; closeIcons?(): void };
                (owner.closeEmoji ?? owner.closeIcons)?.call(owner);
            });
            place();
            // The picker's own list scrolls without moving anything.
            release = followViewport(event => {
                if (!(event.target instanceof Node && panel.contains(event.target))) place();
            }, trigger, HEIGHT);
        },
        disposeEmojiPicker() {
            release?.();
            layer?.();
            dispose.call(this);
        },
    };
}
