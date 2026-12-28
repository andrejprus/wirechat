// The window of one's own status: back to its top after a status was kept, where the list of them is.
import { component } from './alpine';

export function wirechatStatusWindow() {
    return component()({
        toTop() {
            const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            this.$root.scrollTo({ top: 0, behavior: calm ? 'instant' : 'smooth' });
        },
    });
}
