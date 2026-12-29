<script setup lang="ts">
import { onBeforeUnmount, reactive, shallowRef } from 'vue';
import { focusInPlace, FOCUSABLE } from '../../../wirechat/dom';
import { draftedChats } from '../../../wirechat/draft';
import { reportFailure } from '../../../wirechat/failures';
import { moveChoice } from '../../../wirechat/menus';
import { emitFrom } from '../../core/bridge';
import { UiError } from '../../core/errors';
import { client } from '../../core/http';
import { useScreen, type Source } from '../../core/mount';
import Button from '../../kit/Button.vue';
import Dropdown from '../../kit/Dropdown.vue';
import DropdownItem from '../../kit/DropdownItem.vue';
import ErrorState from '../../kit/ErrorState.vue';
import Glyph from '../../kit/Glyph.vue';
import Icon from '../../kit/Icon.vue';
import SettingsPage from '../../kit/SettingsPage.vue';
import Skeleton from '../../kit/Skeleton.vue';

type Key = 'waiting' | 'archive';

interface Picture {
    name: string;
    path: string;
}

interface Group {
    key: Key;
    label: string;
    description: string;
    value: string;
    options: { value: string; label: string; glyph: Picture & { class: string } }[];
}

interface Shown {
    strings: Source['strings'];
    check: Picture;
    groups: Group[];
}

const { element, state, source } = useScreen<Source & Shown>();
const { id, panel, viewer, base, scope, strings } = source!;

const shown = shallowRef<Shown | null>(state);
const failed = shallowRef(false);
const busy = reactive<Record<Key, boolean>>({ waiting: false, archive: false });
const roving = reactive<Partial<Record<Key, string | undefined>>>({});

const api = client({ base, panel, viewer, element });
const reading = new AbortController();
onBeforeUnmount(() => reading.abort());

function show(reply: Shown) {
    shown.value = reply;
    delete roving.waiting;
    delete roving.archive;
}

function refused(error: unknown) {
    if (!(error instanceof UiError)) {
        if ((error as Error).name === 'AbortError') return;
        throw error;
    }
    if ((error.status !== 403 && error.status !== 404) || !['forbidden', 'gone', ''].includes(error.code)) return;
    reportFailure(error.status, { el: element });
    emitFrom(element, 'closeChatListDrawer', { force: true });
}

async function read() {
    failed.value = false;
    try {
        show(await api.get<Shown>('', { signal: reading.signal }));
    } catch (error) {
        failed.value = !shown.value;
        refused(error);
    }
}

function retry() {
    focusInPlace(element.querySelector<HTMLElement>('[autofocus]') ?? element.querySelector<HTMLElement>(FOCUSABLE));
    void read();
}

async function choose(key: Key, value: string) {
    const path = key === 'waiting' ? '/waiting-reply' : '/auto-archive';
    const body = key === 'waiting' ? { delay: value } : { period: value, drafts: draftedChats(scope) };

    busy[key] = true;
    try {
        show(await api.post<Shown>(path, body));
    } catch (error) {
        refused(error);
        if (error instanceof UiError && error.code === 'busy') await read();
    } finally {
        busy[key] = false;
    }
}

function move(key: Key, event: KeyboardEvent) {
    moveChoice(event);
    if (event.defaultPrevented) roving[key] = (document.activeElement as HTMLElement | null)?.dataset.wcChoice;
}

const chosen = (group: Group) => group.options.find(option => option.value === group.value) ?? group.options[0]!;
const tabStop = (group: Group) => roving[group.key] ?? group.value;

if (!state) void read();
</script>

<template>
    <SettingsPage :title="shown?.strings.heading ?? strings.heading ?? ''" :title-id="'wc-title-' + id"
        heading-dusk="settings-chat-list-heading">

        <ErrorState v-if="failed" @retry="retry" />
        <Skeleton v-else-if="!shown" shape="rows" :count="3" class="wc-delay-in" />
        <div v-else class="wc-settings-body space-y-4" :data-wc-draft-scope="scope">
            <div v-for="group in shown.groups" :key="group.key" class="wc-settings-group">
                <div :data-wc-setting="group.key" tabindex="-1" class="wc-settings-row flex-wrap">
                    <span class="min-w-0 flex-1">
                        <span :id="`wc-${id}-${group.key}-label`">{{ group.label }}</span>
                        <small :id="`wc-${id}-${group.key}`">{{ group.description }}</small>
                    </span>
                    <div class="w-full">
                        <Dropdown match-trigger trigger-class="w-full" class="font-normal">
                            <template #trigger="{ open, openChoices }">
                                <Button variant="plain" :dusk="`settings-chat-list-${group.key}`"
                                    :disabled="busy[group.key]"
                                    :aria-expanded="open ? 'true' : 'false'" @keydown.down.prevent="openChoices"
                                    :aria-labelledby="`wc-${id}-${group.key}-label wc-${id}-${group.key}-value`"
                                    :aria-describedby="`wc-${id}-${group.key}`"
                                    class="wc-choice-trigger">
                                    <Glyph :name="chosen(group).glyph.name" :path="chosen(group).glyph.path" :class="chosen(group).glyph.class" />
                                    <span :id="`wc-${id}-${group.key}-value`" class="min-w-0 flex-1">{{ chosen(group).label }}</span>
                                    <Icon name="chevron-down-bold" class="size-4 shrink-0 text-zinc-500 dark:text-zinc-400" />
                                </Button>
                            </template>
                            <template #content>
                                <div role="radiogroup" :aria-labelledby="`wc-${id}-${group.key}-label`" @keydown="move(group.key, $event)">
                                    <DropdownItem v-for="option in group.options" :key="option.value" role="radio"
                                        :aria-checked="group.value === option.value ? 'true' : 'false'"
                                        :tabindex="tabStop(group) === option.value ? 0 : -1"
                                        @click="choose(group.key, option.value)"
                                        :data-wc-choice="option.value" :dusk="`settings-chat-list-${group.key}-${option.value}`">
                                        <Glyph :name="option.glyph.name" :path="option.glyph.path" :class="option.glyph.class" />
                                        <span class="min-w-0 flex-1">{{ option.label }}</span>
                                        <Glyph :name="shown.check.name" :path="shown.check.path" class="text-wc-brand" :class="{ invisible: group.value !== option.value }" />
                                    </DropdownItem>
                                </div>
                            </template>
                        </Dropdown>
                    </div>
                </div>
            </div>
        </div>
    </SettingsPage>
</template>
