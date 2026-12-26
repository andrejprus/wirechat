import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

const view = readFileSync(new URL('../../resources/views/livewire/modals/partials/dialog.blade.php', import.meta.url), 'utf8');
const source = view.replace(/\{\{--[\s\S]*?--\}\}/g, '');

function dialog() {
    const calls = [];
    const observers = new Set();
    const button = name => ({
        isConnected: true,
        getClientRects: () => root.getClientRects(),
        focus: () => calls.push(name),
    });
    const name = button('name');
    const root = {
        isConnected: true,
        offsetWidth: 0,
        offsetHeight: 0,
        getClientRects: () => root.offsetWidth ? [{}] : [],
        querySelector: selector => selector === '[data-wc-dialog-title]' ? { id: 'editor' } : name,
    };
    const state = vm.runInNewContext('({' + source + '})', {
        setTimeout: callback => callback(),
        clearTimeout() {},
        ResizeObserver: class {
            constructor(callback) { this.notify = callback; }
            observe(element) {
                assert.equal(element, root);
                observers.add(this);
            }
            disconnect() { observers.delete(this); }
        },
    });
    state.$refs = { profile: root };
    state.$el = { isConnected: true };
    state.$nextTick = callback => callback();
    state.show = true;
    state.activeId = 'profile';
    const render = () => {
        root.offsetWidth = 340;
        root.offsetHeight = 480;
        for (const listener of [...observers]) listener.notify();
    };

    return { state, calls, observers, render, button };
}

test('a hidden dialog waits for layout before selecting the return control', () => {
    const { state, calls, observers, render, button } = dialog();
    state.returnFocus.profile = button('search result');
    state.focusComponent('profile');
    assert.deepEqual(calls, []);
    render();
    render();
    assert.deepEqual(calls, ['search result']);
    assert.equal(state.titleId, 'editor');
    assert.equal(observers.size, 0);
});

for (const action of ['cancelPending', 'hide', 'destroy']) {
    test(action + ' cancels a focus request even when its callback was already queued', () => {
        const { state, calls, observers, render } = dialog();
        state.focusComponent('profile');
        const queued = [...observers];
        assert.equal(queued.length, 1);
        state[action]();
        assert.equal(observers.size, 0);
        render();
        for (const observer of queued) observer.notify();
        assert.deepEqual(calls, []);
    });
}
