import { component } from './alpine';

type ResultTab = 'people' | 'groups';

/** Under this many pixels the header leaves no room for a list of its own: 30rem, as in the styles. */
const SHORT = 480;

/**
 * The tabs over the results of one search. Both lists are on the page, so switching sends no request.
 *
 * It also follows the visible part of the screen: a phone's keyboard may cover the page without
 * making it any lower, and the window must end above it.
 */
export function wirechatResultTabs() {
    let measure: (() => void) | undefined;

    return component()({
        tab: 'people' as ResultTab,
        visible: 0,
        init() {
            const view = window.visualViewport;
            if (!view) return;
            // Times the scale: zooming in shows less, but covers nothing.
            measure = () => { this.visible = Math.round(view.height * view.scale); };
            view.addEventListener('resize', measure);
            measure();
        },
        destroy() {
            if (measure) window.visualViewport?.removeEventListener('resize', measure);
        },
        room() {
            return this.visible ? { '--wc-visible-height': this.visible + 'px' } : {};
        },
        short() {
            return this.visible > 0 && this.visible < SHORT;
        },
        show(tab: ResultTab) {
            this.tab = tab;
        },
        move(tab: ResultTab) {
            this.show(tab);
            this.$refs[tab + 'Tab']?.focus();
        },
        selected(tab: ResultTab) {
            return String(this.tab === tab);
        },
    });
}
