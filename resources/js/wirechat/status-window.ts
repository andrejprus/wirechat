// The window of one's own status: back to its top after a status was kept, where the list of them is,
// and on to the form after one was picked, where the form is below the lists.
import { component } from './alpine';

const calm = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

export function wirechatStatusWindow() {
    return component()({
        toTop() {
            this.$root.scrollTo({ top: 0, behavior: calm() ? 'instant' : 'smooth' });
        },
        showForm() {
            this.$refs.form?.scrollIntoView({ block: 'nearest', behavior: calm() ? 'instant' : 'smooth' });
        },
    });
}
