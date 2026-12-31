<script setup lang="ts">
import { Avatar, Button, Glyph, HeaderButton, UiError, client, on, openChat, useScreen } from '#wirechat/ui';
import { computed, onBeforeUnmount, ref, shallowRef, watch } from 'vue';
import { notify, type Notice } from '../occasion-notices';

interface Picture {
    name: string;
    path: string;
}

interface Item {
    kind: string;
    peer: number;
    today: boolean;
    avatar: string | null;
    text: string;
    glyph: Picture;
    conversation?: number | string;
    url?: string;
    action?: 'congratulate' | 'write';
}

interface Shown {
    items: Item[];
    panel: string;
    strings: Record<'heading' | 'dismiss' | 'congratulate' | 'write', string>;
    icons: { open: Picture; dismiss: Picture };
}

const props = defineProps<{ data: { base: string; conversation?: number | string } }>();

const { element, source } = useScreen();
const { panel, viewer } = source!;
const api = client({ base: props.data.base, panel, viewer, element });

const query = computed(() => props.data.conversation === undefined
    ? '' : `?conversation=${encodeURIComponent(props.data.conversation)}`);
const shown = shallowRef<Shown | null>(null);
const dismissing = ref(false);
let reading: AbortController | undefined;

function ignore(error: unknown) {
    if (!(error instanceof UiError) && (error as Error).name !== 'AbortError') throw error;
}

async function read(background = false) {
    reading?.abort();
    const { signal } = reading = new AbortController();
    try {
        shown.value = await api.get<Shown>(`/occasion-cards${query.value}`, { signal, background });
    } catch (error) {
        ignore(error);
    }
}

async function dismiss({ kind, peer }: Item) {
    dismissing.value = true;
    try {
        await api.post('/occasion-cards/dismiss', { kind, peer });
    } catch (error) {
        ignore(error);
    } finally {
        dismissing.value = false;
    }
}

function open(event: MouseEvent, { url, conversation }: Item) {
    const button = event.currentTarget as HTMLElement;
    if (url && conversation !== undefined) openChat({ url, conversation, panel: shown.value!.panel });
    button.dispatchEvent(new CustomEvent('focus-input-field', { bubbles: true }));
}

async function claim() {
    const reply = await api.post<{ notices: Notice[] }>('/occasion-cards/claim', {}, { background: true });

    return reply.notices;
}

const announce = () => void notify(claim).catch(() => console.warn('Reminder notification unavailable'));

watch(query, () => {
    shown.value = null;
    void read();
});

const stop = on('wc-occasions-changed', () => void read(true));
const poll = window.setInterval(() => void read(true), 900_000);
let announcing: number | undefined;
if (props.data.conversation === undefined) {
    announce();
    announcing = window.setInterval(announce, 15 * 60_000);
}

onBeforeUnmount(() => {
    stop();
    window.clearInterval(poll);
    window.clearInterval(announcing);
    reading?.abort();
});

void read();
</script>

<template>
    <div>
        <section v-if="shown?.items.length" :aria-label="shown.strings.heading" dusk="occasion-card"
            class="wc-fade-in mx-2 my-1.5 max-h-48 overflow-y-auto overscroll-contain rounded-xl border border-zinc-200 bg-zinc-50 text-zinc-900 shadow-sm divide-y divide-zinc-200 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100 dark:divide-zinc-700">
            <div v-for="item in shown.items" :key="`${item.kind}-${item.peer}`" class="flex items-center gap-2 p-2">
                <Avatar :src="item.avatar" class="size-9" />
                <div class="min-w-0 flex-1">
                    <p class="flex items-start gap-1.5 text-sm wrap-anywhere" dir="auto">
                        <Glyph :name="item.glyph.name" :path="item.glyph.path" class="mt-0.5 text-wc-brand" />
                        <span class="min-w-0">{{ item.text }}</span>
                    </p>
                    <Button v-if="item.today" variant="secondary" size="sm" class="mt-1" :icon="shown.icons.open"
                        :dusk="`occasion-open-${item.kind}-${item.peer}`" :data-url="item.url" :data-conversation="item.conversation"
                        :data-panel="shown.panel" @click="open($event, item)">
                        {{ shown.strings[item.action ?? 'write'] }}
                    </Button>
                </div>
                <HeaderButton :disabled="dismissing" :aria-label="shown.strings.dismiss" :title="shown.strings.dismiss"
                    :dusk="`occasion-dismiss-${item.kind}-${item.peer}`" @click="dismiss(item)">
                    <Glyph :name="shown.icons.dismiss.name" :path="shown.icons.dismiss.path" bare class="size-4" />
                </HeaderButton>
            </div>
        </section>
    </div>
</template>
