<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, shallowRef, useTemplateRef } from 'vue';
import { watchViewer } from '../../../wirechat/access';
import { openChat, registerTab } from '../../../wirechat/alerts';
import { askConfirm } from '../../../wirechat/ask';
import { releaseIdleChannels } from '../../../wirechat/channels';
import { watchChanges } from '../../../wirechat/changes';
import { wirechatChatLock } from '../../../wirechat/chat-lock';
import { disposer } from '../../../wirechat/disposer';
import { followLive } from '../../../wirechat/live';
import { localizeChatTimes } from '../../../wirechat/local-time';
import { markQuote } from '../../../wirechat/quote-selection';
import { scrollBehavior } from '../../../wirechat/scroll';
import { takeJump } from '../../../wirechat/search';
import { emit as announce } from '../../core/bridge';
import { UiError } from '../../core/errors';
import { client } from '../../core/http';
import { forget, recall } from '../../core/memory';
import { useScreen } from '../../core/mount';
import { openList } from '../../core/router';
import { useStrings } from '../../core/strings';
import Button from '../../kit/Button.vue';
import ErrorState from '../../kit/ErrorState.vue';
import Glyph from '../../kit/Glyph.vue';
import Icon from '../../kit/Icon.vue';
import PageLink from '../../kit/PageLink.vue';
import Skeleton from '../../kit/Skeleton.vue';
import Slot from '../../kit/Slot';
import ChatHeader from './ChatHeader.vue';
import { useHistory, type Kind } from './history';
import MessageRow from './MessageRow.vue';
import type { Answer, Picture } from './types';

const props = defineProps<{
    conversation: string;
    initial: { data: Answer | null; refused: { status: number; message: string } | null } | null;
}>();

interface Config {
    glyphs: Record<string, Picture>;
    listPath: string;
    chatPath: string | null;
}

const END = 80;
const EDGE = 200;
const CHECK_EVERY = 4000;
const marked = ['ring-2', 'ring-offset-2', 'ring-primary-500'];

const { element, source } = useScreen();
const { panel, viewer, base, scope } = source!;
const config = source!.config as Config;
const holder = { panel, viewer };
const api = client({ base, panel, viewer, element });
const t = useStrings();
const path = `/chats/${encodeURIComponent(props.conversation)}`;

const root = useTemplateRef<HTMLElement>('root');
const body = shallowRef<HTMLElement | null>(null);
const refused = ref(props.initial?.refused ? { status: props.initial.refused.status, text: props.initial.refused.message } : null);
const following = ref(true);
const away = ref(false);
const paging = ref<'older' | 'newer' | null>(null);
const busy = ref(false);
const waiting = ref(false);
const incoming = ref<number | null>(null);

const history = useHistory({ api, holder, conversation: props.conversation, place, atEnd: () => following.value, refuse });
const { view, failed } = history;

const header = computed(() => view.value?.head.header);
const footer = computed(() => view.value?.head.footer);
const notices = computed(() => view.value?.slots.filter(entry => entry.place === 'chat.notice') ?? []);
const unreadBadge = computed(() => (view.value?.unreadBelow ?? 0) > 99 ? '99+' : String(view.value?.unreadBelow ?? 0));
const latestLabel = computed(() => view.value?.unreadBelow ? t('latest_new', { count: view.value.unreadBelow }) : t('latest'));

const stops = disposer();
let checked = false;
let marks = 0;
let connected = false;
const timers = new Map<Element, number>();

function ignore(error: unknown) {
    if (!(error instanceof UiError) && (error as Error).name !== 'AbortError') throw error;
}

const fromEnd = (box: HTMLElement) => box.scrollHeight - box.scrollTop - box.clientHeight;
const row = (id: number) => body.value?.querySelector<HTMLElement>(`[data-message-id="${id}"]`) ?? null;

function scrollToEnd() {
    if (body.value) body.value.scrollTop = body.value.scrollHeight;
}

function held(box: HTMLElement): [string, number] | null {
    const top = box.getBoundingClientRect().top;
    for (const message of box.querySelectorAll<HTMLElement>('[data-message-id]')) {
        const at = message.getBoundingClientRect();
        if (at.bottom > top) return [message.dataset.messageId!, at.top - top];
    }

    return null;
}

function centre(box: HTMLElement, message: HTMLElement, behavior: ScrollBehavior) {
    const at = message.getBoundingClientRect();
    box.scrollTo({ top: box.scrollTop + at.top - box.getBoundingClientRect().top + (at.height - box.clientHeight) / 2, behavior });
}

function highlight(message: HTMLElement) {
    message.classList.add(...marked);
    window.clearTimeout(timers.get(message));
    timers.set(message, window.setTimeout(() => {
        message.classList.remove(...marked);
        timers.delete(message);
    }, 1200));
}

function reveal(id: number, behavior: ScrollBehavior = 'instant') {
    const message = row(id);
    if (!message || !body.value) return false;
    centre(body.value, message, behavior);
    highlight(message);

    return true;
}

async function place(change: () => void, kind: Kind, anchor: number | null) {
    const stick = following.value;
    const last = view.value?.rows.at(-1)?.id ?? 0;
    const keep = body.value && kind !== 'open' && kind !== 'latest' ? held(body.value) : null;
    change();
    await nextTick();
    const box = body.value;
    if (!box) return;
    localizeChatTimes(box);

    const newest = view.value?.rows.at(-1);
    if (kind === 'sync' && newest && last && newest.id > last && !newest.mine) incoming.value = newest.id;

    const unread = box.querySelector('[data-wc-unread]');
    if (anchor !== null && (kind === 'jump' || kind === 'open')) reveal(anchor);
    else if ((kind === 'open' || kind === 'unread') && unread) unread.scrollIntoView({ block: 'start' });
    else if (kind === 'open' || kind === 'latest' || (kind === 'sync' && stick && !view.value?.newer)) scrollToEnd();
    else if (keep) {
        const message = box.querySelector<HTMLElement>(`[data-message-id="${keep[0]}"]`);
        if (message) box.scrollTop += message.getBoundingClientRect().top - box.getBoundingClientRect().top - keep[1];
    }
    position();
}

function position() {
    const box = body.value;
    if (!box) return;
    following.value = fromEnd(box) < END && !view.value?.newer;
    away.value = !following.value;
}

async function page(direction: 'older' | 'newer') {
    if (paging.value) return;
    paging.value = direction;
    const held = view.value?.rows.length ?? 0;
    try {
        await history[direction]();
    } catch (error) {
        ignore(error);
    } finally {
        paging.value = null;
    }
    const box = body.value;
    if (box && box.scrollHeight <= box.clientHeight + 1 && (view.value?.rows.length ?? 0) > held) edges();
}

function edges() {
    const box = body.value;
    const shown = view.value;
    if (!box || !shown || !checked) return;
    if (shown.older && box.scrollTop < EDGE && (box.scrollHeight > box.clientHeight + 1 || shown.rows.length < 40)) void page('older');
    else if (shown.newer && fromEnd(box) < EDGE && box.scrollHeight > box.clientHeight + 1) void page('newer');
}

function seen() {
    const newest = view.value?.rows.at(-1);
    if (!checked || !newest || view.value?.newer || !following.value || newest.id === marks) return;
    if (document.visibilityState !== 'visible' || !document.hasFocus()) return;
    marks = newest.id;
    void api.post(`${path}/read`, { message: newest.id }, { background: true }).catch(ignore);
}

let scrolled: number | undefined;
function onScroll() {
    position();
    window.clearTimeout(scrolled);
    scrolled = window.setTimeout(() => {
        edges();
        seen();
    }, 150);
}

function settled() {
    if (following.value) scrollToEnd();
}

async function sync() {
    await history.sync();
    edges();
    seen();
}

const resync = () => void sync().catch(ignore);

let signalled: number | undefined;
function signal() {
    window.clearTimeout(signalled);
    signalled = window.setTimeout(resync, 250);
}

async function jump(id: number, quote?: { text: string; offset: number }) {
    if (!reveal(id, scrollBehavior())) await history.jump(id).catch(ignore);
    const message = row(id);
    if (!message || !quote) return;
    const clear = markQuote(message, { ...quote, id: String(id) });
    if (!clear) return;
    const timer = window.setTimeout(clear, 2000);
    stops.add(() => window.clearTimeout(timer));
}

async function latest() {
    if (view.value?.newer) {
        busy.value = true;
        await history.latest().catch(ignore);
        busy.value = false;
    } else {
        body.value?.scrollTo({ top: body.value.scrollHeight, behavior: scrollBehavior() });
    }
}

async function firstUnread() {
    busy.value = true;
    await history.firstUnread().catch(ignore);
    busy.value = false;
}

function toList() {
    forget(holder, `chat:${props.conversation}`);
    if (!openList()) window.location.assign(config.listPath);
}

function back(event: MouseEvent) {
    if (event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    if (!openList()) window.location.assign(config.listPath);
}

function refuse(error: { status: number; text: string }) {
    stops.dispose();
    checked = false;
    if (error.status === 423) {
        const url = config.chatPath?.replace('__chat__', encodeURIComponent(props.conversation)) ?? config.listPath;
        window.location.replace(url);

        return;
    }
    refused.value = { status: error.status, text: error.text };
    announce('refresh-chats');
}

const questions = {
    clear: ['clear_chat_confirm', 'clear_chat'],
    delete: ['delete_chat_confirm', 'delete_chat'],
    leave: ['exit_group_confirm', 'exit_group'],
} as const;

async function write(address: string, input: object = {}) {
    try {
        await api.post(`${path}/${address}`, input);

        return true;
    } catch (error) {
        if (error instanceof UiError && [403, 404, 423].includes(error.status)) resync();
        else ignore(error);

        return false;
    }
}

async function act(action: 'mute' | 'unmute' | 'clear' | 'delete' | 'leave' | 'lock', duration?: string) {
    if (action === 'clear' || action === 'delete' || action === 'leave') {
        const [message, label] = questions[action];
        if (!await askConfirm({ message: t(message), label: t(label), danger: true, owner: root.value! })) return;
    }
    if (await write(action, duration ? { duration } : {}) && (action === 'mute' || action === 'unmute')) resync();
}

async function answer(action: 'accept' | 'dismiss') {
    if (busy.value) return;
    busy.value = true;
    if (await write(`request/${action}`) && action === 'accept') resync();
    busy.value = false;
}

async function invite(link: string) {
    try {
        const reply = await api.post<{ conversation: number | null; url: string | null; inviteToken: string | null }>(`${path}/open-invite`, { link });
        if (reply.conversation !== null && reply.url) openChat({ url: reply.url, conversation: reply.conversation, panel });
        else if (reply.inviteToken) {
            window.Livewire.dispatch('openWirechatModal', {
                component: 'wirechat.chat.group.join.lobby',
                modalAttributes: {},
                arguments: { token: reply.inviteToken, panel, widget: false },
            });
        }
    } catch (error) {
        ignore(error);
    }
}

function connect() {
    const shown = view.value;
    if (connected || !shown || !root.value) return;
    connected = true;
    const follow = shown.head.live.follow ? followLive(root.value, shown.head.live.follow, sync) : undefined;
    if (follow) stops.add(follow);

    for (const { name, events } of shown.head.live.channels) {
        const channel = window.Echo?.private(name);
        if (!channel) break;
        for (const event of events) {
            channel.listen(event, signal);
            stops.add(() => channel.stopListening(event, signal));
        }
    }

    const { url, digest, channels } = shown.changes;
    if (url) {
        root.value.dataset.wcChanges = url;
        root.value.dataset.wcDigest = digest ?? '';
        root.value.dataset.wcChannels = channels;
        const stop = watchChanges(root.value, { every: CHECK_EVERY, chat: true, changed: sync });
        if (stop) stops.add(stop);
    }

    const connector = window.Echo?.connector;
    if (typeof connector?.onConnectionChange === 'function') {
        stops.add(connector.onConnectionChange((status: string) => {
            if (status === 'connected') signal();
        }));
    }
    stops.on(window, 'online', signal);

    if (shown.head.header.lockable) {
        const lock = Object.assign(wirechatChatLock(), {
            $wire: {
                keepChatUnlocked: () => api.post(`${path}/keep`, {}, { background: true }).then(() => {}, (error: unknown) => {
                    if (error instanceof UiError && error.status === 423) refuse(error);
                    else ignore(error);
                }),
                checkChatLock: sync,
            },
        });
        lock.init();
        stops.add(() => lock.destroy());
    }
}

const concerns = (event: Event) => {
    const detail = (event as CustomEvent<{ conversation?: number | string; conversationId?: number | string }>).detail;

    return String(detail?.conversation ?? detail?.conversationId) === props.conversation;
};

let slow: number | undefined;

onMounted(async () => {
    const unwatch = watchViewer({ panel, wirechatViewer: viewer });
    if (unwatch) stops.add(unwatch);
    registerTab(`${panel}-wirechat-tab`);
    stops.on<CustomEvent<{ panel: string; viewer: string }>>(window, 'wc-panel-denied', ({ detail }) => {
        if (detail?.panel !== panel || detail?.viewer !== viewer) return;
        history.stop();
        view.value = null;
        refused.value = { status: 403, text: '' };
        stops.dispose();
    });
    stops.on(window, 'wc-jump', event => {
        if (!concerns(event)) return;
        event.preventDefault();
        void jump((event as CustomEvent<{ id: number }>).detail.id);
    });
    for (const name of ['refresh', 'wc-forwarded', 'wc-chat-lock-changed', 'wc-profile-updated']) stops.on(window, name, signal);
    for (const name of ['close-chat', 'chat-deleted', 'chat-exited']) {
        stops.on(window, name, event => {
            if (concerns(event)) toList();
        });
    }
    const release = window.Livewire?.interceptMessage(({ onSuccess }) => {
        onSuccess(({ payload }) => {
            for (const { name, component } of payload.effects.dispatches ?? []) {
                if (component === 'wirechat.chat' && name === 'refresh') signal();
            }
        });
    });
    if (release) stops.add(release);
    stops.on(document, 'visibilitychange', () => {
        if (document.visibilityState === 'visible') signal();
    });
    stops.on(window, 'focus', seen);
    if (refused.value) return;

    slow = window.setTimeout(() => { waiting.value = true; }, 150);
    const listed = recall<{ rows: { id: number | string; locked: boolean; secret: boolean }[] }>(holder, 'chats')
        ?.rows.find(chat => String(chat.id) === props.conversation);
    try {
        await history.open(props.initial?.data ?? null, takeJump(props.conversation), !listed?.locked && !listed?.secret);
    } catch (error) {
        ignore(error);
    } finally {
        window.clearTimeout(slow);
    }
    if (!view.value || refused.value) return;
    checked = true;
    position();
    connect();
    void api.post(`${path}/opened`, {}, { background: true }).catch(ignore);
    edges();
    seen();
});

async function retry() {
    failed.value = false;
    await history.open(null, undefined, false).catch(ignore);
    if (!view.value) return;
    checked = true;
    connect();
    seen();
}

let resized: ResizeObserver | undefined;
function bind(box: unknown) {
    const next = box instanceof HTMLElement ? box : null;
    if (next === body.value) return;
    body.value = next;
    resized?.disconnect();
    if (!next) return;
    resized = new ResizeObserver(settled);
    resized.observe(next);
}

onBeforeUnmount(() => {
    history.stop();
    stops.dispose();
    resized?.disconnect();
    window.clearTimeout(slow);
    window.clearTimeout(scrolled);
    window.clearTimeout(signalled);
    for (const timer of timers.values()) window.clearTimeout(timer);
    releaseIdleChannels();
});
</script>

<template>
    <div ref="root" data-wc-chat-root :data-wc-presence-scope="scope"
        class="w-full transition wc-scrollbar-theme bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] overflow-hidden h-full relative" style="contain:content">
        <div data-wc-incoming role="status" aria-live="polite" aria-atomic="true" class="sr-only">
            <span v-if="incoming" :key="incoming">{{ t('incoming') }}</span>
        </div>

        <div v-if="refused" class="flex h-full flex-col items-center justify-center gap-4 p-4" dusk="chat-refused">
            <p v-if="refused.text" role="alert" class="max-w-xs text-center text-sm text-zinc-600 dark:text-zinc-300">{{ refused.text }}</p>
            <PageLink :href="config.listPath" class="text-sm font-medium text-primary-600 underline dark:text-primary-400" @click="back">{{ t('back') }}</PageLink>
        </div>

        <div v-else-if="failed" class="flex h-full flex-col items-center justify-center">
            <ErrorState @retry="retry" />
        </div>

        <div v-else-if="view && header && footer" class="flex flex-col grow h-full relative">
            <ChatHeader :header="header" :conversation="conversation" :panel="panel" :viewer="viewer" :glyphs="config.glyphs" :slots="view.slots" @list="back" @act="act" />

            <Slot v-for="entry in notices" :key="entry.component" :name="entry.component" :data="entry.data" />

            <div v-if="view.above" class="relative z-[9] h-0">
                <Button variant="plain" dusk="first-unread" :disabled="busy"
                    class="wc-shadow absolute inset-x-0 top-12 mx-auto flex min-h-9 w-fit max-w-[90%] cursor-pointer items-center gap-1.5 rounded-full border border-zinc-200 bg-white px-4 py-1.5 text-center text-xs font-medium text-primary-600 outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 disabled:cursor-progress dark:border-zinc-700 dark:bg-zinc-800 dark:text-primary-400 dark:hover:bg-zinc-700"
                    @click="firstUnread">
                    <Icon name="chevron-up-bold" class="size-4 shrink-0" />
                    {{ t('first_unread') }}
                </Button>
            </div>

            <div :ref="bind" data-wc-chat-body data-wc-chat-history data-wc-wallpaper
                role="region" tabindex="0"
                class="flex flex-col h-full scrollbar-thumb-zinc-400/70 dark:scrollbar-thumb-zinc-700 scrollbar-track-transparent relative gap-1 p-4 md:p-5 lg:p-4 grow overscroll-contain overflow-x-hidden w-full my-auto focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-zinc-700 dark:focus-visible:outline-zinc-200"
                :data-message-today="t('today')" :data-message-yesterday="t('yesterday')" style="contain: layout paint"
                @scroll.passive="onScroll" @load.capture="settled" @loadedmetadata.capture="settled">
                <div class="transition-all duration-300" :class="{ invisible: paging !== 'older' }">
                    <div class="flex h-7 items-center"><Skeleton v-if="paging === 'older'" shape="line" :count="1" /></div>
                </div>

                <MessageRow v-for="message in view.rows" :key="message.id" :row="message" :conversation="conversation" :group="header.group"
                    :direct="view.head.type === 'private'" :solid="view.head.solidTone" :download="`${base}${path}/download`" :glyphs="config.glyphs"
                    @jump="jump" @invite="invite" />

                <div aria-hidden="true" class="pointer-events-none -mt-1 -mb-px h-px shrink-0"></div>
            </div>

            <div class="relative z-50 h-0">
                <Button v-show="away" variant="plain" dusk="scroll-latest" :disabled="busy" :aria-label="latestLabel" :title="latestLabel"
                    class="wc-shadow absolute bottom-3 end-3 grid size-10 cursor-pointer place-items-center rounded-full border border-zinc-200 bg-white text-zinc-600 outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 disabled:cursor-progress dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700"
                    @click="latest">
                    <Icon name="chevron-down-bold" class="size-5" />
                    <span v-if="view.unreadBelow > 0" aria-hidden="true" dusk="scroll-latest-count"
                        class="wc-gradient absolute -top-2 min-w-5 rounded-full bg-primary-600 px-1.5 py-0.5 text-center text-[11px] font-semibold leading-none text-white tabular-nums">{{ unreadBadge }}</span>
                </Button>
            </div>

            <footer class="wc-shadow-top shrink-0 h-auto relative sticky bottom-0 mt-auto">
                <div v-if="footer.notice === 'request'" class="border-t border-zinc-200 bg-zinc-50 px-4 py-4 dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ t('request_heading') }}</h2>
                            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ t('request_description') }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <Button variant="plain" :icon="config.glyphs.x" :disabled="busy"
                                class="wc-gradient-neutral inline-flex items-center justify-center rounded-full border border-zinc-300 px-4 py-2 text-sm font-medium text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-600 dark:text-zinc-200 dark:hover:bg-zinc-800"
                                @click="answer('dismiss')">{{ t('request_dismiss') }}</Button>
                            <Button variant="plain" :icon="config.glyphs.check" :disabled="busy"
                                class="wc-gradient inline-flex items-center justify-center rounded-full bg-zinc-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-zinc-700 dark:bg-zinc-100 dark:text-zinc-900 dark:hover:bg-zinc-200"
                                @click="answer('accept')">{{ t('request_accept') }}</Button>
                        </div>
                    </div>
                </div>
                <div v-else-if="footer.notice === 'pending'" class="border-t border-b border-amber-200 bg-amber-50 px-4 py-2 text-sm text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-200">
                    {{ t('request_pending') }}
                </div>
                <div v-else-if="footer.notice" :dusk="footer.notice === 'self' ? 'self-read-only' : undefined"
                    class="dark:bg-[var(--wc-dark-secondary)] bg-[var(--wc-light-secondary)] w-full px-4 text-center text-gray-600 dark:text-gray-200 justify-center text-sm flex py-4">
                    {{ footer.notice === 'admins' ? t('only_admins') : footer.notice === 'self' ? t('self_read_only') : t('replies_unavailable') }}
                </div>
                <div v-if="footer.canCompose" dusk="chat-writing-unavailable"
                    class="dark:bg-[var(--wc-dark-secondary)] bg-[var(--wc-light-secondary)] w-full px-4 text-center text-gray-600 dark:text-gray-200 justify-center text-sm flex py-4">
                    <Glyph :name="config.glyphs.info!.name" :path="config.glyphs.info!.path" />
                    {{ t('writing_unavailable') }}
                </div>
            </footer>
        </div>

        <Skeleton v-else-if="waiting" shape="chat" class="h-full" />
    </div>
</template>
