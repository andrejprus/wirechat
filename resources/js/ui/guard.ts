/*
 * A page runs one runtime: wirechat.min.js, or wirechat-ui.min.js, which holds the same code and
 * Vue. wire:navigate keeps the scripts of earlier pages in the head and adds a new file name beside
 * them, so a page that changes runtime is loaded again before anything installs twice.
 *
 * Both bundles import this before anything else. It must not import anything itself.
 */

const runtimes = ['/wirechat.min.js', '/wirechat-ui.min.js'];

if (typeof document !== 'undefined' && runtimes.every(file => document.head?.querySelector?.(`script[src*="${file}"]`))) {
    window.location.reload();
    throw new Error('Two Wirechat runtimes on one page. Loading it again.');
}

export {};
