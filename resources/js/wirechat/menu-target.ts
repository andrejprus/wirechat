import type { Stop } from './alpine';

/*
 * Highlights what an open context menu was opened on. A Livewire update may drop
 * the attribute or draw the row anew, so the target is looked up again after
 * every change for as long as the menu is open.
 */

type Find = () => Element | null | undefined;

const attribute = 'data-wc-menu-target';
const wanted = new Set<{ find: Find }>();
let marked = new Set<Element>();
let observer: MutationObserver | undefined;

function sync() {
    const found = new Set<Element>();
    for (const { find } of wanted) {
        const element = find();
        if (element) found.add(element);
    }
    for (const element of marked) {
        if (!found.has(element)) element.removeAttribute(attribute);
    }
    for (const element of found) {
        if (!element.hasAttribute(attribute)) element.setAttribute(attribute, '');
    }
    marked = found;
}

/** The returned function takes this mark away again, and no other. */
export function markMenuTarget(find: Find): Stop {
    const mark = { find };
    wanted.add(mark);
    if (!observer) {
        observer = new MutationObserver(sync);
        observer.observe(document.body, { subtree: true, childList: true, attributes: true, attributeFilter: [attribute] });
    }
    sync();

    return () => {
        if (!wanted.delete(mark)) return;
        sync();
        if (wanted.size) return;
        observer?.disconnect();
        observer = undefined;
    };
}
