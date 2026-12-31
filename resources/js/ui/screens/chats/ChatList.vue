<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from 'vue';
import { watchViewer } from '../../../wirechat/access';
import { openChat } from '../../../wirechat/alerts';
import { watchChanges } from '../../../wirechat/changes';
import { disposer } from '../../../wirechat/disposer';
import { conversationRow } from '../../../wirechat/dom';
import { paintDrafts } from '../../../wirechat/draft';
import { fadeNewRows } from '../../../wirechat/fade';
import { holdsNextPage, overflows, pageAsked, putBackRows, replyTimer, revealRow, rowsInView } from '../../../wirechat/list';
import { followLive, type LiveConfig } from '../../../wirechat/live';
import { scrollBehavior } from '../../../wirechat/scroll';
import { client } from '../../core/http';
import { forget } from '../../core/memory';
import { useScreen } from '../../core/mount';
import { useStrings } from '../../core/strings';
import type { ChatPaths } from '../../core/router';
import type { SlotPlace } from '../../core/slots';
import Button from '../../kit/Button.vue';
import EmptyState from '../../kit/EmptyState.vue';
import ErrorState from '../../kit/ErrorState.vue';
import LoadMore from '../../kit/LoadMore.vue';
import Skeleton from '../../kit/Skeleton.vue';
import Slot from '../../kit/Slot';
import ChatRow from './ChatRow.vue';
import ListChips from './ListChips.vue';
import ListHeader from './ListHeader.vue';
import { ignore, useList, type Chosen, type Kind, type Reply, type Row } from './list';

interface Config extends ChatPaths {
    glyphs: Record<string, { name: string; path: string }>;
    live: LiveConfig | null;
    notifications: { channel: string; events: string[] } | null;
    selected: string | null;
    handoffs: boolean;
}

const CHECK_EVERY = 8000;

const { element, state, source } = useScreen<{ data?: Reply }>();
const { panel, viewer, base, scope } = source!;
const config = source!.config as Config;
const holder = { panel, viewer };
const api = client({ base, panel, viewer, element });
const t = useStrings();

const container = useTemplateRef<HTMLElement>('container');
const moreEnd = useTemplateRef<InstanceType<typeof LoadMore>>('moreEnd');
const newerEnd = useTemplateRef<InstanceType<typeof LoadMore>>('newerEnd');

const denied = ref(false);
const searching = ref(false);
const selected = ref<number | string | null>(config.selected);

const { shown, failed, wanted, read, abort } = useList({ api, holder, initial: state?.data ?? null, selected: () => selected.value, place });
const search = ref(wanted.search);

const rows = computed(() => shown.value?.rows ?? []);
const empty = computed(() => shown.value && !rows.value.length && !shown.value.more && !shown.value.newer ? shown.value.empty : null);
const slotsAt = (place: SlotPlace) => shown.value?.slots.filter(entry => entry.place === place) ?? [];

async function place(change: () => void, kind: Kind) {
    const box = container.value;
    const anchor = kind !== 'fresh' && box && (box.scrollTop > 1 || shown.value?.newer) ? rowsInView(box) : null;
    change();
    await nextTick();
    if (kind === 'fresh' && box) box.scrollTop = 0;
    else if (box && anchor) putBackRows(box, anchor);
    moreEnd.value?.look();
    newerEnd.value?.look();
}

const refresh = () => read('refresh', true);
const reload = () => void read('refresh').catch(ignore);
const restart = () => void read('fresh').catch(ignore);

let signalled: number | undefined;
function signal() {
    signalled ??= window.setTimeout(() => {
        signalled = undefined;
        void refresh().catch(ignore);
    }, 50);
}

function loadNext() {
    return shown.value?.more ? read('more') : false;
}

function loadPrevious() {
    return shown.value?.newer ? read('newer') : false;
}

function autoLoadNext() {
    return holdsNextPage(container.value, shown.value?.newer ?? false, rows.value.length) ? false : loadNext();
}

function autoLoadPrevious() {
    return overflows(container.value) ? loadPrevious() : false;
}

let scrolled: number | undefined;
function onScroll() {
    window.clearTimeout(scrolled);
    scrolled = window.setTimeout(() => {
        const box = container.value;
        const asked = box ? pageAsked(box, shown.value?.newer ?? false) : null;
        if (!asked) return;
        const page = asked === 'newer' ? loadPrevious() : loadNext();
        if (page) void page.catch(ignore);
    }, 250);
}

function keep(input: { search: string } | { list: Chosen }) {
    void api.post('/list-state', input).catch(ignore);
}

async function show(change: { search: string } | { list: Chosen }) {
    Object.assign(wanted, change);
    keep(change);
    const waiting = 'search' in change ? window.setTimeout(() => { searching.value = true; }, 200) : undefined;
    try {
        await read('fresh');
    } catch (error) {
        ignore(error);
    } finally {
        window.clearTimeout(waiting);
        if (!('search' in change) || change.search === wanted.search) searching.value = false;
    }
}

let typed: number | undefined;
watch(search, value => {
    window.clearTimeout(typed);
    typed = window.setTimeout(() => {
        if (value !== wanted.search) void show({ search: value });
    }, 300);
});

function choose(row: Row, event: MouseEvent | KeyboardEvent) {
    if (!row.url) {
        window.dispatchEvent(new CustomEvent('open-chat', { detail: { conversation: row.id } }));

        return;
    }
    if (row.secret || row.locked) return;
    if (!config.drawsChat || !(event instanceof MouseEvent) || event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    selected.value = row.id;
    openChat({ url: row.url, conversation: row.id, panel });
}

function openMessageSearch(q: string) {
    window.dispatchEvent(new CustomEvent('wc-search-all', { detail: { q } }));
}

async function reveal() {
    await nextTick();
    const box = container.value;
    const row = box && selected.value !== null ? conversationRow(box, selected.value) : null;
    if (box && row) revealRow(box, row, scrollBehavior());
}

interface Selection {
    conversation?: number | string;
    panel?: string;
    arguments?: { panel?: string };
}

function select(event: Event) {
    const detail = (event as CustomEvent<Selection>).detail;
    const owner = detail?.arguments?.panel ?? detail?.panel;
    if (owner && owner !== panel) return;
    const id = detail?.conversation;
    if (typeof id === 'number' || typeof id === 'string') selected.value = id;
}

function deselect(event: Event) {
    const id = (event as CustomEvent<Selection>).detail?.conversation;
    if (id == null || String(id) === String(selected.value)) selected.value = null;
}

const replies = replyTimer(() => shown.value?.waitingDue ?? null, refresh);
watch(() => shown.value?.waitingDue, () => replies.wait());

const stops = disposer();
let stopChanges: (() => void) | undefined;

function followChanges() {
    const changes = shown.value?.changes;
    if (stopChanges || !changes?.url) return;
    element.dataset.wcChanges = changes.url;
    element.dataset.wcDigest = changes.digest ?? '';
    element.dataset.wcChannels = changes.channels;
    stopChanges = watchChanges(element, { every: CHECK_EVERY, changed: refresh });
}

const REDRAWS = new Set(['refresh', 'refresh-chats', 'wc-chat-lock-changed', 'wc-profile-updated', 'chat-deleted', 'chat-exited']);
const RESTARTS = new Set(['hardRefresh', 'wirechat-lists-changed']);

function heard(name: string) {
    if (RESTARTS.has(name)) restart();
    else if (REDRAWS.has(name)) reload();
}

function hear() {
    for (const name of [...REDRAWS, ...RESTARTS]) stops.on(window, name, () => heard(name));
    const release = window.Livewire?.interceptMessage(({ onSuccess }) => {
        onSuccess(({ payload }) => {
            for (const { name, component } of payload.effects.dispatches ?? []) {
                if (component === 'wirechat.chats') heard(name);
            }
        });
    });
    if (release) stops.add(release);
}

function listen() {
    const follow = config.live ? followLive(element, config.live, refresh) : undefined;
    if (follow) stops.add(follow);

    const { notifications } = config;
    if (!notifications || !window.Echo) return;
    const channel = window.Echo.private(notifications.channel);
    const listener = (payload: { is_request?: boolean }) => {
        if (!payload?.is_request) signal();
    };
    for (const event of notifications.events) {
        channel.listen(event, listener);
        stops.add(() => channel.stopListening(event, listener));
    }
}

async function takeHandoffs() {
    const { conversation, inviteToken } = await api.post<{ conversation: number | string | null; inviteToken: string | null }>('/handoffs');
    if (conversation !== null) {
        selected.value = conversation;
        void reveal();
    }
    if (inviteToken) {
        const lobby = window.setTimeout(() => window.Livewire?.dispatch('openWirechatModal', {
            component: 'wirechat.chat.group.join.lobby',
            modalAttributes: {},
            arguments: { token: inviteToken, panel, widget: false },
        }), 250);
        stops.add(() => window.clearTimeout(lobby));
    }
}

onMounted(() => {
    stops.add(paintDrafts(element, scope, t('draft')));
    stops.add(fadeNewRows(element, 'li'));
    const unwatch = watchViewer({ panel, wirechatViewer: viewer });
    if (unwatch) stops.add(unwatch);
    stops.on<CustomEvent<{ panel: string; viewer: string }>>(window, 'wc-panel-denied', ({ detail }) => {
        if (detail?.panel !== panel || detail?.viewer !== viewer) return;
        denied.value = true;
        leave();
        forget(holder, 'chats');
    });
    stops.on(window, 'open-chat', select);
    stops.on(window, 'chat-opened', select);
    stops.on(window, 'chat-closed', deselect);
    stops.on(document, 'visibilitychange', () => replies.wait());
    stops.on<PageTransitionEvent>(window, 'pageshow', event => {
        if (event.persisted) reload();
    });
    hear();
    followChanges();
    listen();
    replies.wait();
    stops.add(watch(shown, followChanges));
    if (!state?.data) void read(shown.value ? 'refresh' : 'fresh').then(reveal, ignore);
    else void reveal();
    if (config.handoffs) void takeHandoffs().catch(ignore);
});

function leave() {
    stops.dispose();
    stopChanges?.();
    replies.stop();
    abort();
    window.clearTimeout(signalled);
    window.clearTimeout(scrolled);
    window.clearTimeout(typed);
}

onBeforeUnmount(leave);
</script>

<template>
    <template v-if="!denied">
        <ListHeader v-if="shown?.header.shows" v-model:search="search" :header="shown.header" :panel="panel" :glyphs="config.glyphs" :slots="slotsAt('list.header')" @search-messages="openMessageSearch(search)" />
        <ListChips v-if="shown?.chips" :chips="shown.chips" :glyphs="config.glyphs" @show="show({ list: $event })" />
        <Slot v-for="entry in slotsAt('list.notice')" :key="entry.component" :name="entry.component" :data="entry.data" />

        <div id="wirechat-chats-scrollable-container" ref="container" data-wc-chat-list
            class=" overflow-y-auto overscroll-contain py-1.5  scrollbar-thumb-zinc-400/70 dark:scrollbar-thumb-zinc-700 scrollbar-track-transparent grow  h-full relative " style="contain:content"
            @scroll.self="onScroll">
            <div v-if="searching" class="transition-all duration-300">
                <Skeleton shape="rows" :count="6" class="px-2" />
            </div>
            <ErrorState v-else-if="failed" @retry="restart" />
            <template v-else-if="shown">
                <section v-if="shown.newer" class="relative flex w-full items-center justify-center">
                    <LoadMore ref="newerEnd" dusk="loadNewerButton" :progress="String(rows[0]?.id ?? '')" :ask="autoLoadPrevious" />
                </section>

                <ul class="empty:hidden px-2 grid grid-cols-1 w-full gap-0.5">
                    <ChatRow v-for="row in rows" :key="row.id" :row="row" :glyphs="config.glyphs" :indicator="shown.unreadIndicator !== null"
                        :selected="String(selected) === String(row.id)" @choose="choose(row, $event)" />
                </ul>

                <div v-if="empty" class="flex h-full min-h-40 w-full flex-col items-center justify-center pb-4" dusk="chats-empty-state">
                    <EmptyState :glyph="config.glyphs[empty.icon]!" :title="empty.title" :hint="empty.hint" />
                    <Button v-if="shown.search && shown.header.messageSearch" variant="secondary" dusk="chats-search-messages" :data-q="shown.search" class="min-h-11" :icon="config.glyphs.search" @click="openMessageSearch(shown.search)">
                        {{ t('search_in_messages') }}
                    </Button>
                </div>

                <section v-if="shown.more" class="relative flex w-full items-center justify-center">
                    <LoadMore ref="moreEnd" dusk="loadMoreButton" :progress="`${rows.length}:${rows.at(-1)?.id ?? ''}`" :ask="autoLoadNext" />
                </section>
            </template>
            <Skeleton v-else shape="rows" :count="6" class="px-2" />
        </div>

        <Slot v-for="entry in slotsAt('list.footer')" :key="entry.component" :name="entry.component" :data="entry.data" />
    </template>
</template>
