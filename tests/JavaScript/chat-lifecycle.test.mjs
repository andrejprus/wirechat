import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

function mount(view) {
    const source = readFileSync(new URL('../../resources/views/livewire/chat/' + view + '.blade.php', import.meta.url), 'utf8')
        .replaceAll(/@include\([^\n]*\)|@if\([^\n]*\)|@endif|\{\{--.*?--\}\}/g, '')
        .replaceAll(/@js\([^\n]*\)/g, '1');
    const data = source.match(/x-data="([\s\S]*?)"\s+x-init=/)[1];
    const init = source.match(/x-init="([\s\S]*?)"/)[1];
    const timers = new Map(), frames = new Map(), observers = [], calls = [];
    let counter = 0;
    const queue = map => callback => { map.set(++counter, callback); return counter; };
    const flush = map => {
        for (const [id, callback] of [...map]) {
            if (map.delete(id)) callback();
        }
    };
    class Observer {
        constructor(callback) { observers.push(this); this.callback = callback; }
        observe() { this.active = true; }
        disconnect() { this.active = false; }
    }
    const document = Object.assign(new EventTarget(), { visibilityState: 'visible' });
    const window = Object.assign(new EventTarget(), { MutationObserver: Observer, ResizeObserver: Observer });
    const node = { offsetTop: 1, offsetHeight: 1, classList: {add() {}, remove() {}} };
    const el = { isConnected: true, scrollHeight: 500, clientHeight: 100, scrollTop: 60,
        querySelector: () => node, querySelectorAll: () => [node] };
    const wire = { dispatch: event => calls.push(event), resyncConversation: () => calls.push('sync') };
    const context = vm.createContext({
        document, window, $wire: wire, $el: el, CSS: {escape: String},
        MutationObserver: Observer, ResizeObserver: Observer,
        setTimeout: queue(timers), clearTimeout: id => timers.delete(id),
        requestAnimationFrame: queue(frames), cancelAnimationFrame: id => frames.delete(id),
    });
    if (view === 'partials/body') {
        wire.$js = (name, factory) => { wire.$js[name] = factory; };
        vm.runInContext(source.match(/<script>([\s\S]*?)<\/script>/)[1], context);
        assert.equal(typeof wire.$js.wirechatHistory, 'function');
    }
    const component = vm.runInContext('(' + data + ')', context);
    Object.assign(component, { $wire: wire, $el: el });
    context.component = component;
    vm.runInContext('with (component) {' + init + '}', context);
    return { component, calls, document, window, el, observers, frames, timers, flush };
}

test('removing a chat cancels both stages of initial focus and reconnect work', () => {
    for (const afterTimer of [false, true]) {
        const { component, calls, frames, timers, window, flush } = mount('chat');
        if (afterTimer) flush(timers);
        window.dispatchEvent(new Event('online'));
        component.destroy();
        window.dispatchEvent(new Event('online'));
        assert.equal(timers.size + frames.size, 0);
        assert.deepEqual(calls, []);
    }
});

test('a chat hidden during the reconnect debounce waits for visibility and runs once', () => {
    const { component, document, window, timers, calls, flush } = mount('chat');
    component.startRealtimeSync();
    window.dispatchEvent(new Event('online'));
    document.visibilityState = 'hidden';
    document.dispatchEvent(new Event('visibilitychange'));
    flush(timers);
    assert.deepEqual(calls, []);
    document.visibilityState = 'visible';
    document.dispatchEvent(new Event('visibilitychange'));
    window.dispatchEvent(new Event('online'));
    flush(timers);
    assert.deepEqual(calls, ['sync']);
    component.destroy();
});

test('removing message history disconnects observers, retries, highlight and initial scroll', () => {
    const { component, observers, timers, frames, el } = mount('partials/body');
    component.anchorId = '1';
    component.observePrependedMessageResizes();
    assert.equal(observers.length, 2);
    for (const observer of observers) observer.callback();
    component.scrollToMessageCenter('1');
    component.scrollToMessageCenterWithRetry('2');
    component.pendingPrependRestore = true;
    el.isConnected = false;
    component.destroy();
    component.restoreAfterOlderLoaded();
    assert.deepEqual(observers.map(observer => observer.active), [false, false]);
    assert.equal(timers.size + frames.size, 0);
});

test('manual scrolling cancels a jump whose row has not arrived yet', () => {
    const { component, timers, frames, flush, el } = mount('partials/body');
    flush(timers);
    flush(frames);
    const find = el.querySelector;
    el.querySelector = () => null;
    component.scrollToMessageCenterWithRetry(5);
    flush(frames);
    el.scrollTop = 90;
    component.onScroll();
    el.querySelector = find;
    flush(frames);
    assert.equal(el.scrollTop, 90);
    component.destroy();
});

function banner(conversationId) {
    const source = readFileSync(new URL('../../resources/views/livewire/chat/partials/header.blade.php', import.meta.url), 'utf8');
    const data = source.match(/x-data="(\{\s+key:[^"]*joinRequestsBannerDismissed[^"]+)"/)[1].replaceAll(/@js\([^\n]*\)/g, '0');
    const Alpine = { store: () => ({ isDismissed: () => false, clear() {} }) };
    const component = vm.runInNewContext('(' + data + ')', { Alpine });
    return Object.assign(component, { conversationId, $wire: { panel: 'work', wirechatViewer: 'reviewer' } });
}

test('UUID conversations receive the current join request count', () => {
    const id = '575af5fe-4ee0-40be-b55d-1fa604a9dfca';
    const current = banner(id);
    current.handleBannerUpdate({ conversationId: id, count: 2, latestRequestId: 5 });
    assert.equal(current.pendingCount, 2);
    assert.equal(current.latestRequestId, 5);
});

test('join request banners ignore another panel, reviewer or conversation', () => {
    const current = banner('1');
    current.handleBannerUpdate({ conversationId: 1, count: 3 });
    for (const scope of [{ panel: 'other' }, { viewer: 'different' }, { conversationId: 2 }]) {
        current.handleBannerUpdate({ conversationId: 1, count: 0, ...scope });
        assert.equal(current.pendingCount, 3);
    }
});

function memberLimit(view) {
    const read = path => readFileSync(new URL('../../resources/views/' + path + '.blade.php', import.meta.url), 'utf8');
    assert.match(read(view), /<x-wirechat::member-limit-error>/);
    const markup = read('components/member-limit-error');
    let id = 0;
    const timers = new Map(), owner = {}, window = {};
    const context = vm.createContext({
        window, $wire: { $el: owner },
        setTimeout(callback) { timers.set(++id, callback); return id; },
        clearTimeout(key) { timers.delete(key); },
    });
    const data = markup.match(/x-data="([^"]+)"/)[1];
    const onWarning = markup.match(/x-on:show-member-limit-error\.window="([^"]+)"/)[1];
    const state = context.state = vm.runInContext('(' + data + ')', context);
    const warn = (target = owner) => {
        context.$event = { target };
        vm.runInContext('with (state) { ' + onWarning + ' }', context);
    };
    return { state, timers, warn };
}

for (const view of ['livewire/new/group', 'livewire/chat/group/members/add']) {
    test(view + ' ignores another dialog reaching its member limit', () => {
        const { state, timers, warn } = memberLimit(view);
        warn({});
        assert.equal(state.showError, false);
        assert.equal(timers.size, 0);
    });

    test(view + ' restarts the member limit warning and clears it on removal', () => {
        const { state, timers, warn } = memberLimit(view);
        warn();
        const first = [...timers.keys()][0];
        warn();
        assert.equal(state.showError, true);
        assert.equal(timers.size, 1);
        assert.equal(timers.has(first), false);
        state.destroy();
        assert.equal(timers.size, 0);
    });
}
