import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

const view = readFileSync(new URL('../../resources/views/components/live.blade.php', import.meta.url), 'utf8');
const source = view.match(/<script>([\s\S]*)<\/script>/)[1];

const EVENT = '.ConversationStateChanged';

function target() {
    const listeners = new Map();

    return {
        listeners,
        addEventListener: (type, listener) => listeners.set(type, [...(listeners.get(type) ?? []), listener]),
        removeEventListener: (type, listener) => listeners.set(type, (listeners.get(type) ?? []).filter((other) => other !== listener)),
        emit: (type) => (listeners.get(type) ?? []).forEach((listener) => listener()),
    };
}

/** The listener in a page with a clock the test moves itself. */
function start(config = {}, { echo = true, connectionState = 'connected' } = {}) {
    let now = 10_000;
    let timers = [];
    let nextId = 1;
    const calls = [];
    const subscriptions = [];
    const bindings = new Set();

    const document = Object.assign(target(), { hidden: false, activeElement: null });
    const root = Object.assign(target(), { contains: (element) => element?.inside === true });

    const Echo = echo && {
        private: (name) => ({
            listen: (event, listener) => subscriptions.push({ name, event, listener }),
            stopListening: (event, listener) => {
                const index = subscriptions.findIndex((entry) => entry.name === name && entry.event === event && entry.listener === listener);
                if (index >= 0) subscriptions.splice(index, 1);
            },
        }),
        connector: {
            pusher: {
                connection: {
                    state: connectionState,
                    bind: (event, listener) => bindings.add(listener),
                    unbind: (event, listener) => bindings.delete(listener),
                },
            },
        },
    };

    const window = { Echo: Echo || undefined };
    const context = vm.createContext({
        window,
        document,
        Date: { now: () => now },
        setTimeout: (callback, delay) => {
            timers.push({ id: nextId, at: now + delay, callback });

            return nextId++;
        },
        clearTimeout: (id) => (timers = timers.filter((timer) => timer.id !== id)),
    });
    vm.runInContext(source, context);

    const component = window.wirechatLive({
        channels: [{ name: 'test.conversation.1', event: EVENT }],
        scopes: ['info', 'members'],
        conversation: '1',
        throttle: 1000,
        holdWhileTyping: false,
        ...config,
    });
    component.$wire = { $el: root, syncLiveState: (scopes) => calls.push({ at: now, scopes: [...scopes] }) };
    component.init();

    return {
        component,
        calls,
        subscriptions,
        bindings,
        document,
        root,
        send: (changed, conversation = 1) => subscriptions.forEach(({ listener }) => listener({ conversation_id: conversation, changed })),
        connect: () => bindings.forEach((listener) => listener()),
        advance(milliseconds) {
            const end = now + milliseconds;

            for (;;) {
                const due = timers.filter((timer) => timer.at <= end).sort((a, b) => a.at - b.at)[0];
                if (!due) break;

                timers = timers.filter((timer) => timer !== due);
                now = due.at;
                due.callback();
            }

            now = end;
        },
    };
}

const field = (inside = true) => ({ inside, matches: () => true });

test('a change calls the component with what changed, at most once per throttle period', () => {
    const page = start();

    page.send(['info']);
    page.advance(0);
    page.send(['members']);
    page.send(['info']);
    page.advance(999);

    assert.deepEqual(page.calls.map((call) => call.scopes), [['info']]);

    page.advance(1);

    assert.deepEqual(page.calls.map((call) => call.scopes), [['info'], ['members', 'info']]);
    assert.equal(page.calls[1].at - page.calls[0].at, 1000);
});

test('other scopes and other conversations are ignored', () => {
    const page = start();

    page.send(['invites']);
    page.send(['info'], 2);
    page.advance(5000);

    assert.equal(page.calls.length, 0);
});

test('malformed live change notices do not break later deliveries', () => {
    const page = start();
    for (const invalid of ['info', 27, { info: true }]) page.send(invalid);
    page.send(['members']);
    page.advance(1000);
    assert.deepEqual(page.calls.map(call => call.scopes), [['members']]);
});

test('a hidden tab waits and calls once when it is seen again', () => {
    const page = start();
    page.document.hidden = true;

    page.send(['info']);
    page.advance(5000);
    page.send(['members']);
    page.advance(5000);
    assert.equal(page.calls.length, 0);

    page.document.hidden = false;
    page.document.emit('visibilitychange');
    page.advance(250);

    assert.deepEqual(page.calls.map((call) => call.scopes), [['info', 'members']]);
});

test('returning to a tab with nothing new sends nothing', () => {
    const page = start();

    page.document.emit('visibilitychange');
    page.advance(5000);

    assert.equal(page.calls.length, 0);
});

test('a dialog waits until the field being typed in is left', () => {
    const page = start({ holdWhileTyping: true });
    page.document.activeElement = field();

    page.send(['info']);
    page.advance(5000);
    assert.equal(page.calls.length, 0);

    page.document.activeElement = null;
    page.root.emit('focusout');
    page.advance(250);

    assert.equal(page.calls.length, 1);
});

test('a field outside the component holds nothing back', () => {
    const page = start({ holdWhileTyping: true });
    page.document.activeElement = field(false);

    page.send(['info']);
    page.advance(0);

    assert.equal(page.calls.length, 1);
});

test('after a reconnect everything is read again, but not on the first connection', () => {
    const first = start({}, { connectionState: 'connecting' });
    first.connect();
    first.advance(5000);
    assert.equal(first.calls.length, 0);

    first.connect();
    first.advance(250);
    assert.deepEqual(first.calls.map((call) => call.scopes), [['info', 'members']]);
});

test('removing the component removes its own listeners and timers', () => {
    const page = start();
    const other = () => {};
    page.subscriptions.push({ name: 'test.conversation.1', event: EVENT, listener: other });

    page.send(['info']);
    page.component.destroy();
    page.advance(5000);

    assert.equal(page.calls.length, 0);
    assert.deepEqual(page.subscriptions.map((entry) => entry.listener), [other]);
    assert.equal(page.bindings.size, 0);
    assert.equal(page.document.listeners.get('visibilitychange').length, 0);
});

test('without Echo nothing happens', () => {
    const page = start({}, { echo: false });

    page.document.emit('visibilitychange');
    page.advance(5000);

    assert.equal(page.calls.length, 0);
});
