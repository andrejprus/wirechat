/*
 * A screen stands in an element that Blade left for it: data-wc-vue names it, data-wc-state holds
 * what it starts from, and the skeleton inside shows until it is drawn. Screens are mounted as their
 * elements appear and unmounted as they go, across wire:navigate and the redraws of Livewire.
 */

import { createApp, inject, type App, type Component, type InjectionKey } from 'vue';
import { stringsKey, type Strings } from './strings';

export interface Screen<State = unknown> {
    /** The mount point. */
    element: HTMLElement;
    /** Null where the page did not carry it: the screen reads it then. */
    state: State | null;
}

const screenKey: InjectionKey<Screen> = Symbol('wirechat.screen');

/** For setup() of a screen. */
export function useScreen<State>() {
    return inject(screenKey) as Screen<State>;
}

const screens = new Map<string, Component>();
const mounted = new Map<HTMLElement, { name: string; app: App }>();
let started = false;

function parse(state: string | undefined): unknown {
    if (!state) return null;
    try {
        return JSON.parse(state);
    } catch {
        return null;
    }
}

function unmount(element: HTMLElement) {
    mounted.get(element)?.app.unmount();
    mounted.delete(element);
}

function mount(element: HTMLElement) {
    const name = element.dataset.wcVue ?? '';
    const screen = screens.get(name);
    const current = mounted.get(element);
    // A removed pane is shown a moment longer as a copy of itself.
    if (!screen || current?.name === name || element.closest('[data-wc-ghost]')) return;
    if (current) unmount(element);

    // Read once: what it holds is private and does not stay in the page.
    const state = parse(element.dataset.wcState);
    delete element.dataset.wcState;

    const app = createApp(screen);
    app.provide(screenKey, { element, state });
    app.provide(stringsKey, (state as { strings?: Strings } | null)?.strings ?? {});
    mounted.set(element, { name, app });
    app.mount(element);
}

function scan(root: HTMLElement) {
    if (root.dataset.wcVue !== undefined) mount(root);
    for (const element of root.querySelectorAll<HTMLElement>('[data-wc-vue]')) mount(element);
}

function sweep() {
    for (const element of mounted.keys()) {
        if (!element.isConnected) unmount(element);
    }
}

function observe() {
    new MutationObserver(records => {
        let removed = false;
        for (const record of records) {
            if (record.type === 'attributes') scan(record.target as HTMLElement);
            for (const node of record.addedNodes) {
                if (node instanceof HTMLElement) scan(node);
            }
            removed ||= record.removedNodes.length > 0;
        }
        // A task later: the copy of a leaving pane is taken first, and a moved element stays.
        if (removed && mounted.size) setTimeout(sweep, 0);
    }).observe(document.documentElement, { childList: true, subtree: true, attributes: true, attributeFilter: ['data-wc-vue'] });

    // Livewire keeps the page's HTML for Back right after this: no screen's content may be in it.
    document.addEventListener('livewire:navigating', () => {
        for (const element of [...mounted.keys()]) unmount(element);
    });
    document.addEventListener('livewire:navigated', () => scan(document.body));
}

function start() {
    started = true;
    // Not while the page is read: the parser would add to an element that was drawn already.
    const ready = () => {
        observe();
        scan(document.body);
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', ready, { once: true });
    else ready();
}

/** Names a component that data-wc-vue may ask for. */
export function register(name: string, screen: Component) {
    screens.set(name, screen);
    if (!started) start();
    else if (document.readyState !== 'loading') scan(document.body);
}
