/*
 * A screen stands in an element that Blade left for it: data-wc-vue names it, data-wc-state holds
 * what it starts from, and the skeleton inside shows until it is drawn. Screens are mounted as their
 * elements appear and unmounted as they go, across wire:navigate and the redraws of Livewire.
 */

import { createApp, inject, shallowReactive, type App, type Component, type InjectionKey } from 'vue';
import { stringsKey, type Strings } from './strings';

/** What of a state is not private: where the screen reads and writes, and its words. */
export interface Source {
    /** The Livewire component around the screen. */
    id: string;
    panel: string;
    viewer: string;
    base: string;
    /** Under which the browser keeps the drafts of this account. */
    scope: string;
    strings: Strings;
    /** What else a screen needs for as long as it stands: names, addresses and pictures. */
    config?: unknown;
}

const sourceKeys = ['id', 'panel', 'viewer', 'base', 'scope', 'strings', 'config'] as const;

/** What a screen needs of its application before it is mounted, a router say. Returns the way to take it down. */
type Setup = (app: App, screen: Screen) => () => void;

export interface Screen<State = unknown> {
    /** The mount point. */
    element: HTMLElement;
    /** Null where the page did not carry it: the screen reads it then. */
    state: State | null;
    /** Kept on the mount point, so that a page brought back by Back can be drawn again. */
    source: Source | null;
}

const screenKey: InjectionKey<Screen> = Symbol('wirechat.screen');

/** For setup() of a screen. */
export function useScreen<State>() {
    return inject(screenKey) as Screen<State>;
}

// Reactive: the application's script may register a component after a slot that asks for it was drawn.
const screens = shallowReactive(new Map<string, Component>());
const setups = new Map<string, Setup>();
const mounted = new Map<HTMLElement, { name: string; app: App; stop: (() => void) | undefined }>();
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
    const current = mounted.get(element);
    current?.app.unmount();
    current?.stop?.();
    mounted.delete(element);
}

function mount(element: HTMLElement) {
    const name = element.dataset.wcVue ?? '';
    const screen = screens.get(name);
    const current = mounted.get(element);
    // A removed pane is shown a moment longer as a copy of itself.
    if (!screen || current?.name === name || element.closest('[data-wc-ghost]')) return;
    if (current) unmount(element);

    // Read once: what it holds is private and does not stay in the page. Its source is not, and stays.
    const state = parse(element.dataset.wcState) as Partial<Source> | null;
    delete element.dataset.wcState;
    if (state) element.dataset.wcSource = JSON.stringify(Object.fromEntries(sourceKeys.map(key => [key, state[key]])));
    const source = parse(element.dataset.wcSource) as Source | null;

    const app = createApp(screen);
    const context = { element, state, source };
    app.provide(screenKey, context);
    app.provide(stringsKey, source?.strings ?? {});
    mounted.set(element, { name, app, stop: setups.get(name)?.(app, context) });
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

/** What was registered under the name a slot sends (slots.ts). Nothing for an unknown one. */
export function slot(name: string): Component | undefined {
    return screens.get(name);
}

/** Names a component that data-wc-vue or a slot may ask for. */
export function register(name: string, screen: Component, setup?: Setup) {
    if (setup) setups.set(name, setup);
    screens.set(name, screen);
    if (!started) start();
    else if (document.readyState !== 'loading') scan(document.body);
}
