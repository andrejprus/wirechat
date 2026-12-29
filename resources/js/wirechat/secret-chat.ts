/**
 * The page of a secret chat or an encrypted group. It is drawn here and nowhere else: no Livewire state, no drafts
 * in storage, and readable text only ever through textContent.
 */
import { dateTimeFormat } from './date-format';
import { askConfirm } from './ask';
import {
    createDevice, createIdentity, decryptMessage, deviceIsAuthentic, encryptMessage, epochIsSigned, keyCheck, messageIsSigned,
    newRecoveryCode, normalizeCode, openBackup, readEnvelope, recoveryIsAuthentic, safetyNumber, signEpoch, unwrapChatKey, uuid,
    wrapChatKey,
    type Envelope, type Epoch, type LocalDevice, type Payload, type PublicDevice, type PublicIdentity, type StoredIdentity, type Wrap,
} from './secret-crypto';
import { read, wipe, write } from './secret-store';

interface Config {
    conversation: string;
    group: boolean;
    me: string;
    peer: string;
    urls: { state: string; keys: string; messages: string; identity: string; devices: string; history: string };
    text: Record<string, string>;
    replies: boolean;
    deletes: boolean;
    maxLength: number;
}
interface Directory { identities: Record<string, PublicIdentity>; devices: PublicDevice[] }
interface Message { id: number; sender: string; body: string | null; reply: number | null; at: string | null; edited: boolean }
interface State extends Directory {
    canSend: boolean; version: number; current: boolean; recipients: string[]; wraps: Wrap[]; messages: Message[];
    members: string[]; names: Record<string, string>; epoch: Epoch | null;
}
interface Shown { message: Message; payload: Payload | null; uuid: string | null }

const INTERVAL = 4000;

class Refused extends Error {
    constructor(readonly status: number) { super(String(status)); }
}

async function call<T>(method: string, url: string, body?: object): Promise<T> {
    const token = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
        ...(body && { body: JSON.stringify(body) }),
    });
    if (!response.ok) throw new Refused(response.status);

    return await response.json() as T;
}

function controller(root: HTMLElement) {
    const config = JSON.parse(root.dataset.config ?? '{}') as Config;
    const text = (key: string) => config.text[key] ?? key;
    const part = <T extends HTMLElement = HTMLElement>(name: string) => root.querySelector<T>(`[data-secret="${name}"]`)!;
    const at = (...keys: (string | number)[]) => [config.me, ...keys].join('|');
    const listeners = new AbortController();
    const decrypted = new Map<string, Shown>();

    let device: LocalDevice | undefined;
    let state: State | undefined;
    let trusted = false;
    let timer: number | undefined;
    let drawn = '';
    let read_up_to = 0;
    let seen = 0;
    let used = false;
    /** The new message not yet known to be stored: sending it again under its identifier stores it once. */
    let pending: { text: string; reply: number | undefined; uuid: string } | undefined;
    let replying: Shown | undefined;
    let editing: Shown | undefined;
    let code = '';
    let replacing = false;
    let gone = false;
    let queue: Promise<unknown> = Promise.resolve();

    const same = (one: string[], other: string[]) => JSON.stringify(one) === JSON.stringify(other);
    const named = (key: string, people: string[]) => text(key).replace(':names', people.map(one => state?.names[one] ?? one).join(', '));

    /** One piece of work at a time, so that a poll never crosses a send. */
    function serially<T>(work: () => Promise<T>): Promise<T> {
        const next = queue.then(work, work);
        queue = next.catch(() => {});

        return next;
    }

    function notice(key: string | null) {
        part('notice').textContent = key ? text(key) : '';
        part('notice').hidden = key === null;
    }

    function step(name: 'setup' | 'confirm' | 'restore' | 'chat') {
        for (const section of ['setup', 'confirm', 'restore', 'chat']) part(section).hidden = section !== name;
    }

    function composer() {
        // In a group those who have not set up yet are left out, not waited for.
        const enrolled = config.group || state?.identities[config.peer] !== undefined;
        const enabled = !!state?.canSend && enrolled && trusted && device !== undefined;
        part<HTMLTextAreaElement>('input').disabled = !enabled;
        part<HTMLButtonElement>('send').disabled = !enabled;
        notice(!state || !trusted ? null : !enrolled ? 'pending' : !state.canSend ? 'blocked' : null);
        const waiting = config.group ? state?.members.filter(one => !state!.identities[one]) ?? [] : [];
        if (trusted && state?.canSend && waiting.length) {
            part('notice').textContent = named('group_pending', waiting);
            part('notice').hidden = false;
        }
    }

    function setUp() {
        device = undefined;
        code = newRecoveryCode();
        part('code').textContent = code;
        step('setup');
    }

    function confirmCode() {
        part('code').textContent = '';
        step('confirm');
        part<HTMLInputElement>('confirm-input').focus();
    }

    async function register(identityKey: CryptoKey, signPublic: string): Promise<LocalDevice> {
        const created = await createDevice(config.me, identityKey, signPublic);
        await call('POST', config.urls.devices, {
            uuid: created.uuid, ecdhPublic: created.ecdhPublic, signPublic: created.signPublic, certificate: created.certificate,
        });
        await write(at('device'), created);

        return created;
    }

    async function finishSetup() {
        const input = part<HTMLInputElement>('confirm-input');
        const typed = normalizeCode(input.value);
        if (typed === null || typed !== normalizeCode(code)) return void (part('confirm-error').hidden = false);
        input.value = '';
        part('confirm-error').hidden = true;
        const identity = await createIdentity(config.me, typed);
        await call('PUT', config.urls.identity, { ...identity, reset: replacing });
        await wipe(config.me);
        const keys = await openBackup(config.me, identity, typed);
        device = await register(keys.sign, identity.signPublic);
        code = '';
        step('chat');
        await refresh();
    }

    /** A new or cleared browser: certify it with the identity and fetch the earlier chat keys. */
    async function restore() {
        const input = part<HTMLInputElement>('restore-input');
        const typed = normalizeCode(input.value);
        const { identity } = await call<{ identity: StoredIdentity | null }>('GET', config.urls.identity);
        if (identity === null) return setUp();
        let keys: Awaited<ReturnType<typeof openBackup>>;
        try {
            if (typed === null || !await recoveryIsAuthentic(config.me, identity)) throw new Error();
            keys = await openBackup(config.me, identity, typed);
        } catch {
            return void (part('restore-error').hidden = false);
        }
        input.value = '';
        part('restore-error').hidden = true;
        const current = await read<LocalDevice>(at('device'));
        device = current?.identity === identity.signPublic ? current : await register(keys.sign, identity.signPublic);

        const history = await call<Directory & { wraps: Wrap[] }>('GET', config.urls.history);
        for (const wrap of history.wraps) {
            await keep(wrap, keys.recovery, history);
        }
        decrypted.clear();
        drawn = '';
        step('chat');
        await refresh();
    }

    /** Stores a chat key if a certified browser of one of its people signed it. */
    async function keep(wrap: Wrap, privateKey: CryptoKey, directory: Directory): Promise<void> {
        const name = at('key', wrap.conversation, wrap.version);
        if (await read(name)) return;
        const signer = directory.devices.find(one => one.uuid === wrap.signerDevice && one.owner === wrap.signer);
        const identity = directory.identities[wrap.signer];
        if (!signer || !identity || !await deviceIsAuthentic(signer, identity)) return;
        const pinned = wrap.signer === config.me ? device?.identity : await read<string>(at('pin', wrap.signer));
        if (pinned !== undefined && pinned !== identity.signPublic) return;
        const opened = await unwrapChatKey(wrap, signer.signPublic, privateKey);
        if (!opened) return;
        await write(at('check', wrap.conversation, wrap.version), opened.check);
        await write(name, opened.key);
    }

    async function refresh(): Promise<void> {
        device ??= await read<LocalDevice>(at('device'));
        if (!device) return;
        const visible = read_up_to > seen && document.visibilityState === 'visible';
        let next: State;
        try {
            next = await call<State>('GET', `${config.urls.state}?device=${device.uuid}${visible ? '&visible=1' : ''}${used ? '&active=1' : ''}`);
        used = false;
        } catch (error) {
            if (error instanceof Refused && (error.status === 403 || error.status === 404)) removed();

            throw error;
        }
        if (visible) seen = read_up_to;

        const mine = next.identities[config.me];
        const registered = next.devices.find(one => one.uuid === device!.uuid && one.owner === config.me);
        if (!mine || mine.signPublic !== device.identity || !registered?.active) {
            // Revoked, or replaced by new keys: nothing of it stays here.
            await wipe(config.me);
            device = undefined;
            decrypted.clear();
            part('list').replaceChildren();
            drawn = '';
            step('restore');

            return;
        }
        // The page left while the answer was on its way.
        if (gone) return;
        state = next;

        if (config.group) await checkMembers(next, mine);
        else await checkPeer(next, mine);

        for (const wrap of next.wraps) {
            if (wrap.recipient === `device:${device.uuid}`) await keep(wrap, device.ecdh, next);
        }
        composer();
        await draw(next.messages);
    }

    /** Access ended while the page was open: nothing readable stays on it. */
    function removed() {
        state = undefined;
        decrypted.clear();
        drawn = '';
        part('list').replaceChildren();
        composer();
        notice('left');
    }

    async function checkPeer(next: State, mine: PublicIdentity) {
        const theirs = next.identities[config.peer];
        const pinned = await read<string>(at('pin', config.peer));
        if (theirs && pinned === undefined) await write(at('pin', config.peer), theirs.signPublic);
        trusted = pinned === undefined || theirs?.signPublic === pinned;
        part('warning').hidden = trusted;
        part('safety-number').textContent = theirs
            ? await safetyNumber([[config.me, mine.signPublic], [config.peer, theirs.signPublic]]) : '';
    }

    /**
     * The server says who the members are, so whoever appears after this browser first saw
     * the group, or comes with new keys, is named and waits for a yes before the next key.
     */
    async function checkMembers(next: State, mine: PublicIdentity) {
        const stored = await read<string[]>(at('roster', config.conversation));
        const accepted = (stored ?? next.members).filter(one => next.members.includes(one));
        await write(at('roster', config.conversation), accepted);
        const joined = next.members.filter(one => one !== config.me && !accepted.includes(one));
        const changed: string[] = [];
        const lines: HTMLLIElement[] = [];
        for (const member of next.members.filter(one => one !== config.me)) {
            const identity = next.identities[member];
            const pinned = await read<string>(at('pin', member));
            if (identity && pinned === undefined) await write(at('pin', member), identity.signPublic);
            if (identity && pinned !== undefined && pinned !== identity.signPublic) changed.push(member);
            const element = document.createElement('li');
            element.append(line('font-medium', next.names[member] ?? member), line(identity ? 'font-mono break-words' : 'text-zinc-500 dark:text-zinc-400',
                identity ? await safetyNumber([[config.me, mine.signPublic], [member, identity.signPublic]]) : text('group_not_set_up')));
            lines.push(element);
        }
        trusted = joined.length === 0 && changed.length === 0;
        part('warning').hidden = trusted;
        part('warning-text').textContent = [
            changed.length ? text('group_key_changed').replace(':names', changed.map(one => next.names[one] ?? one).join(', ')) : '',
            joined.length ? text('group_joined').replace(':names', joined.map(one => next.names[one] ?? one).join(', ')) : '',
        ].filter(Boolean).join(' ');
        // Rebuilt only when it says something new: a poll must not take away a selection.
        const list = part('members');
        const written = lines.map(element => element.textContent).join('\n');
        if (list.dataset.written !== written) {
            list.dataset.written = written;
            list.replaceChildren(...lines);
        }
    }

    async function accept() {
        if (!state) return;
        for (const member of config.group ? state.members : [config.peer]) {
            const identity = state.identities[member];
            if (member !== config.me && identity) await write(at('pin', member), identity.signPublic);
        }
        if (config.group) await write(at('roster', config.conversation), state.members);
        await refresh();
    }

    /** The signing key of a sender's browser, remembered so that old messages outlast it. */
    async function signerKey(sender: string, id: string): Promise<string | null> {
        // Verified when it was stored: it outlives later new keys of the sender.
        const known = await read<string>(at('signer', sender, id));
        if (known) return known;
        const identity = state?.identities[sender];
        const pinned = sender === config.me ? device?.identity : await read<string>(at('pin', sender));
        if (pinned !== undefined && identity && identity.signPublic !== pinned) return null;
        const signer = state?.devices.find(one => one.uuid === id && one.owner === sender);
        if (!signer || !identity || !await deviceIsAuthentic(signer, identity)) return null;
        await write(at('signer', sender, id), signer.signPublic);

        return signer.signPublic;
    }

    async function isSigned(sender: string, envelope: Envelope): Promise<boolean> {
        const key = envelope.d ? await signerKey(sender, envelope.d) : null;

        return key !== null && messageIsSigned(config.conversation, sender, envelope, key);
    }

    async function open(message: Message): Promise<Shown> {
        // The sender is part of what was checked: the same text under another name is checked again.
        const cacheKey = `${message.id}:${message.sender}:${message.body}`;
        const cached = decrypted.get(cacheKey);
        if (cached) return { ...cached, message };
        const envelope = message.body === null ? null : readEnvelope(message.body);
        const key = envelope ? await read<CryptoKey>(at('key', config.conversation, envelope.v)) : undefined;
        // In a group all members hold the key, so only the signature says who wrote.
        const payload = envelope && key && (!config.group || await isSigned(message.sender, envelope))
            ? await decryptMessage(key, config.conversation, message.sender, envelope) : null;
        const result = { message, payload, uuid: payload ? envelope!.u : null };
        if (payload && !gone) decrypted.set(cacheKey, result);

        return result;
    }

    function button(label: string, action: () => void): HTMLButtonElement {
        const element = document.createElement('button');
        element.type = 'button';
        element.className = 'rounded px-1 underline-offset-2 hover:underline focus-visible:ring-2 focus-visible:ring-primary-500';
        element.textContent = label;
        element.addEventListener('click', action);

        return element;
    }

    function line(className: string, content: string): HTMLParagraphElement {
        const element = document.createElement('p');
        element.className = className;
        element.dir = 'auto';
        element.textContent = content;

        return element;
    }

    function row(item: Shown, byUuid: Map<string, Shown>, stamp: (at: Date) => string): HTMLLIElement {
        const own = item.message.sender === config.me;
        const element = document.createElement('li');
        element.className = own ? 'flex flex-col items-end' : 'flex flex-col items-start';
        const bubble = document.createElement('div');
        bubble.className = own
            ? 'max-w-[85%] rounded-2xl bg-primary-600 px-3 py-2 text-white'
            : 'max-w-[85%] rounded-2xl bg-zinc-100 px-3 py-2 text-zinc-900 dark:bg-zinc-800 dark:text-zinc-100';
        if (config.group && !own) element.append(line('px-1 text-xs font-medium text-zinc-500 dark:text-zinc-400', state?.names[item.message.sender] ?? ''));
        const quoted = item.payload?.r ? byUuid.get(item.payload.r) : undefined;
        if (quoted?.payload) bubble.append(line('mb-1 line-clamp-2 border-s-2 ps-2 text-sm opacity-80', quoted.payload.t));
        bubble.append(item.payload
            ? line('whitespace-pre-wrap break-words', item.payload.t)
            : line('italic opacity-80', text('unreadable')));
        element.append(bubble);

        const actions = document.createElement('div');
        actions.className = 'flex gap-2 text-xs text-zinc-500 dark:text-zinc-400';
        const time = document.createElement('time');
        time.textContent = item.message.at ? stamp(new Date(item.message.at)) : '';
        actions.append(time);
        if (item.message.edited) actions.append(text('edited'));
        if (item.payload) {
            if (config.replies) actions.append(button(text('reply'), () => compose(item, undefined)));
            if (own && !config.group) actions.append(button(text('edit'), () => compose(undefined, item)));
        }
        if (own && config.deletes) actions.append(button(text('delete'), () => void remove(item)));
        element.append(actions);

        return element;
    }

    async function draw(messages: Message[]) {
        const items = await Promise.all(messages.map(open));
        // Leaving cleared the list: no readable text goes back into it.
        if (gone) return;
        const used = new Set<string>();
        for (const item of items) {
            // A repeated identifier is a replayed message.
            if (item.uuid && used.has(item.uuid)) item.payload = null;
            else if (item.uuid) used.add(item.uuid);
        }
        const signature = JSON.stringify(items.map(item => [item.message.id, item.message.sender, item.message.body, item.payload !== null]));
        part('locked').hidden = !items.some(item => item.message.body !== null && item.payload === null);
        read_up_to = Math.max(0, ...messages.filter(message => message.sender !== config.me).map(message => message.id));
        if (signature === drawn) return;
        drawn = signature;

        const list = part('list');
        const atEnd = list.scrollHeight - list.scrollTop - list.clientHeight < 80;
        const byUuid = new Map(items.filter(item => item.uuid).map(item => [item.uuid!, item]));
        // One formatter for all rows of a redraw, so that a changed preference still applies to the next.
        const stamp = dateTimeFormat({ dateStyle: 'short', timeStyle: 'short' });
        list.replaceChildren(...items.map(item => row(item, byUuid, stamp)));
        if (atEnd) list.scrollTop = list.scrollHeight;
    }

    function compose(reply: Shown | undefined, edit: Shown | undefined) {
        const input = part<HTMLTextAreaElement>('input');
        if (editing && !edit) input.value = '';
        replying = reply;
        editing = edit;
        if (edit) input.value = edit.payload!.t;
        part('context').hidden = !reply && !edit;
        part('context-text').textContent = (reply ?? edit)?.payload?.t ?? '';
        input.focus();
    }

    /** The key to write with: the newest one, or a new one when its holders have changed. */
    async function chatKey(): Promise<{ key: CryptoKey; version: number }> {
        await refresh();
        if (!state || !device || !trusted) throw new Refused(403);
        const top = await read<number>(at('top', config.conversation)) ?? 0;
        // A server offering an older key than one already used would reach removed browsers.
        if (state.version < top) throw new Refused(409);
        const held = await read<CryptoKey>(at('key', config.conversation, state.version));
        if (state.current && held && (!config.group || await epochHolds(state))) {
            await write(at('top', config.conversation), state.version);

            return { key: held, version: state.version };
        }

        const version = state.version + 1;
        const raw = crypto.getRandomValues(new Uint8Array(32));
        const wraps = [];
        for (const recipient of state.recipients) {
            const target = { conversation: config.conversation, version, recipient };
            wraps.push(await wrapChatKey(raw, target, await publicFor(recipient, state), device));
        }
        const needed = config.group ? [config.me] : [config.me, config.peer];
        if (!needed.every(owner => state!.recipients.includes(`recovery:${owner}`))) throw new Refused(409);
        const key = await crypto.subtle.importKey('raw', raw, 'AES-GCM', false, ['encrypt', 'decrypt']);
        const check = await keyCheck(config.conversation, version, raw);
        raw.fill(0);
        let epoch = {};
        if (config.group) {
            const made = {
                version, members: state.members, recipients: state.recipients, commitment: check,
                signer: config.me, signerDevice: device.uuid,
            };
            epoch = { members: state.members, commitment: check, signature: await signEpoch(config.conversation, made, device.sign) };
        }
        await call('POST', config.urls.keys, { version, device: device.uuid, wraps, ...epoch });
        await write(at('check', config.conversation, version), check);
        await write(at('key', config.conversation, version), key);
        await write(at('top', config.conversation), version);

        return { key, version };
    }

    /**
     * Whether the newest group key is the one a member signed for exactly the members and
     * browsers of now. The server's word that it is current is not enough.
     */
    async function epochHolds(now: State): Promise<boolean> {
        const epoch = now.epoch;
        if (!epoch || epoch.version !== now.version || !same(epoch.members, now.members) || !same(epoch.recipients, now.recipients)) return false;
        if (epoch.commitment !== await read<string>(at('check', config.conversation, now.version))) return false;
        const signer = await signerKey(epoch.signer, epoch.signerDevice);
        if (signer === null || !now.members.includes(epoch.signer) || !await epochIsSigned(config.conversation, epoch, signer)) return false;
        for (const recipient of now.recipients) await publicFor(recipient, now);

        return true;
    }

    /** The public key of a recipient, only if the identity of a member vouches for it. */
    async function publicFor(recipient: string, directory: Directory): Promise<string> {
        const people = config.group ? state!.members : [config.me, config.peer];
        if (recipient.startsWith('recovery:')) {
            const owner = recipient.slice('recovery:'.length);
            const identity = people.includes(owner) ? directory.identities[owner] : undefined;
            if (identity && await recoveryIsAuthentic(owner, identity)) return identity.recoveryPublic;
        } else {
            const one = directory.devices.find(item => `device:${item.uuid}` === recipient && item.active);
            const identity = one && people.includes(one.owner) ? directory.identities[one.owner] : undefined;
            if (one && identity && await deviceIsAuthentic(one, identity)) return one.ecdhPublic;
        }
        throw new Refused(409);
    }

    async function send() {
        const input = part<HTMLTextAreaElement>('input');
        const value = input.value.trim();
        if (value === '' || value.length > config.maxLength) return;
        const edit = editing;
        const reply = replying;
        // Cancelling a reply leaves it the same message; a reply to another one makes it a new one.
        if (!edit?.uuid && (pending?.text !== value || (reply && reply.message.id !== pending.reply))) {
            pending = { text: value, reply: reply?.message.id, uuid: uuid() };
        }
        const id = edit?.uuid ?? pending!.uuid;
        const quoted = edit ? edit.payload?.r : reply?.uuid ?? undefined;
        part('failed').hidden = true;

        for (let attempt = 0; ; attempt++) {
            try {
                const { key, version } = await chatKey();
                const body = await encryptMessage(key, config.conversation, config.me, version, id, { t: value, ...(quoted && { r: quoted }) },
                    config.group ? device : undefined);
                if (edit) await call('PATCH', `${config.urls.messages}/${edit.message.id}`, { body });
                else await call('POST', config.urls.messages, { body, reply: reply?.message.id ?? null });
                break;
            } catch (error) {
                // Somebody else changed the key in between: once more with theirs.
                if (attempt === 0 && error instanceof Refused && error.status === 409) continue;
                part('failed').hidden = false;

                return;
            }
        }
        if (!edit) pending = undefined;
        // What was typed or chosen while this was on its way stays.
        const next = input.value;
        const changed = next.trim() !== value;
        if (editing === edit && replying === reply && !(edit && changed)) compose(undefined, undefined);
        input.value = changed ? next : '';
        // It is stored: a failed re-read is no failed send, and the next one comes by itself.
        await refresh().catch(() => undefined);
        part('list').scrollTop = part('list').scrollHeight;
    }

    async function remove(item: Shown) {
        const confirmed = await askConfirm({ message: text('delete_confirm'), label: text('delete'), danger: true, owner: root });
        if (!confirmed || gone) return;
        await serially(async () => {
            await call('DELETE', `${config.urls.messages}/${item.message.id}`);
            await refresh();
        }).catch(() => { part('failed').hidden = false; });
    }

    function on(name: string, event: string, work: () => void | Promise<unknown>) {
        part(name).addEventListener(event, happened => {
            happened.preventDefault();
            void serially(async () => work()).catch(() => { part('failed').hidden = false; });
        }, { signal: listeners.signal });
    }

    for (const name of ['pointerdown', 'keydown', 'wheel', 'touchstart']) {
        root.addEventListener(name, () => { used = true; }, { signal: listeners.signal, passive: true });
    }

    function schedule() {
        if (gone) return;
        timer = window.setTimeout(async () => {
            if (document.visibilityState === 'visible') {
                // A closed PIN or an ended session takes the chat off the screen: the page asks again.
                await serially(refresh).catch(error => {
                    if (error instanceof Refused && (error.status === 401 || error.status === 423)) window.location.reload();
                });
            }
            schedule();
        }, INTERVAL);
    }

    async function start() {
        if (!window.isSecureContext || !crypto.subtle || !window.indexedDB) return notice('unsupported');
        on('setup-next', 'click', confirmCode);
        on('confirm', 'submit', finishSetup);
        on('restore', 'submit', restore);
        part('reset').addEventListener('click', event => {
            event.preventDefault();
            void askConfirm({ message: text('reset_confirm'), label: text('confirm'), danger: true, owner: root }).then(confirmed => {
                if (!confirmed || gone) return;
                replacing = true;
                void serially(async () => setUp()).catch(() => { part('failed').hidden = false; });
            });
        }, { signal: listeners.signal });
        on('unlock', 'click', () => step('restore'));
        on('form', 'submit', send);
        on('cancel', 'click', () => compose(undefined, undefined));
        on('trust', 'click', accept);
        part('input').addEventListener('keydown', event => {
            if (event.key === 'Enter' && !event.shiftKey && !event.isComposing && window.matchMedia('(pointer: fine)').matches) {
                event.preventDefault();
                part<HTMLFormElement>('form').requestSubmit();
            }
        }, { signal: listeners.signal });
        // An emptied composer gives up the identifier: the same text typed again is a new message.
        part('input').addEventListener('input', () => {
            if (!part<HTMLTextAreaElement>('input').value.trim()) pending = undefined;
        }, { signal: listeners.signal });

        const { identity } = await call<{ identity: StoredIdentity | null }>('GET', config.urls.identity);
        device = await read<LocalDevice>(at('device'));
        if (identity === null) setUp();
        else if (!device || device.identity !== identity.signPublic) {
            device = undefined;
            step('restore');
        } else {
            step('chat');
            await serially(refresh);
        }
        schedule();
    }

    return {
        start: () => start().catch(() => { part('failed').hidden = false; schedule(); }),
        stop() {
            gone = true;
            window.clearTimeout(timer);
            listeners.abort();
            code = '';
            decrypted.clear();
            part('list').replaceChildren();
        },
    };
}

export function wirechatSecretChat() {
    let active: ReturnType<typeof controller> | undefined;

    return {
        init(this: { $el: HTMLElement }) {
            active = controller(this.$el);
            void active.start();
        },
        destroy() {
            active?.stop();
        },
    };
}
