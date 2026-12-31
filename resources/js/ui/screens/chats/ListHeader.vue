<script setup lang="ts">
import Button from '../../kit/Button.vue';
import Dropdown from '../../kit/Dropdown.vue';
import Glyph from '../../kit/Glyph.vue';
import Icon from '../../kit/Icon.vue';
import IconButton from '../../kit/IconButton.vue';
import OpenChatsDrawer from '../../kit/OpenChatsDrawer.vue';
import OpenWindow from '../../kit/OpenWindow.vue';
import PageLink from '../../kit/PageLink.vue';
import SearchField from '../../kit/SearchField.vue';
import Slot from '../../kit/Slot';
import { useStrings } from '../../core/strings';
import type { SlotEntry } from '../../core/slots';
import HeaderMenu from './HeaderMenu.vue';
import type { Header } from './list';

const props = defineProps<{
    header: Header;
    panel: string;
    glyphs: Record<string, { name: string; path: string }>;
    slots: SlotEntry[];
}>();

const search = defineModel<string>('search', { required: true });

const t = useStrings();

const emit = defineEmits<{ searchMessages: [] }>();
</script>

<template>
    <header class="sticky top-0 z-10 flex w-full flex-col gap-1.5 border-b border-zinc-100 bg-[var(--wc-light-primary)] px-4 py-3 dark:border-zinc-800 dark:bg-[var(--wc-dark-primary)]" dusk="header">
        <section class="mb-1 flex items-center justify-between gap-3">
            <div v-if="props.header.heading !== null" class="min-w-0 flex-1 text-left">
                <h2 class="truncate text-[1.4rem] font-bold text-zinc-900 dark:text-white" dusk="heading">{{ props.header.heading }}</h2>
            </div>

            <div class="flex shrink-0 items-center gap-x-1">
                <PageLink v-if="header.homeUrl" id="redirect-button" :aria-label="t('home')" :href="header.homeUrl" class="flex items-center hover:bg-zinc-50 dark:hover:bg-zinc-800 rounded-full p-2 px-2.5 transition-colors shrink-0">
                    <Icon name="home-01" class="size-5.5" />
                </PageLink>

                <OpenWindow v-if="header.newChat" component="wirechat.new.chat" :panel="panel">
                    <Button id="open-new-chat-modal-button" variant="plain" :aria-label="t('new_chat')" class="hover:bg-zinc-50 dark:hover:bg-zinc-800 rounded-full p-2 px-2.5 transition-colors shrink-0 flex  items-center outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500">
                        <Icon name="message-plus-circle" class="size-6" />
                    </Button>
                </OpenWindow>

                <OpenChatsDrawer v-if="header.pendingRequests > 0" component="wirechat.chats.requests" :panel="panel">
                    <Button id="header-requests-button" variant="plain" :aria-label="`${t('requests')}: ${header.pendingRequests}`" :title="t('requests')" dusk="header-requests-button" class="relative grid size-11 shrink-0 cursor-pointer place-items-center rounded-full text-zinc-700 outline-hidden transition-colors hover:bg-zinc-50 focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-zinc-200 dark:hover:bg-zinc-800">
                        <Glyph :name="glyphs.inbox!.name" :path="glyphs.inbox!.path" flush class="size-6" />
                        <span aria-hidden="true" class="wc-gradient absolute end-0 top-0.5 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-(--wc-primary-600) px-1.5 text-[11px] font-semibold leading-none tabular-nums text-white">{{ header.pendingRequests }}</span>
                    </Button>
                </OpenChatsDrawer>

                <div v-if="header.menu" class="ml-auto my-auto flex items-center">
                    <div v-if="header.singleAction" class="wc-single-action">
                        <HeaderMenu :header="props.header" :panel="panel" :glyphs="glyphs" />
                    </div>
                    <Dropdown v-else trigger-class="size-8 flex items-center justify-center hover:bg-zinc-50 dark:hover:bg-zinc-800 rounded-full p-2 px-2.5 transition-colors shrink-0">
                        <template #trigger="{ open }">
                            <Button variant="plain" :aria-label="t('more_options')" :aria-expanded="open ? 'true' : 'false'">
                                <Icon name="ellipsis-vertical" class="size-7" />
                            </Button>
                        </template>
                        <template #content>
                            <HeaderMenu :header="props.header" :panel="panel" :glyphs="glyphs" />
                        </template>
                    </Dropdown>
                </div>

                <div v-for="entry in slots" :key="entry.component" data-wc-account class="md:hidden">
                    <Slot :name="entry.component" :data="entry.data" />
                </div>
            </div>
        </section>

        <section v-if="header.search">
            <div class="flex items-center gap-1">
                <SearchField id="chats-search-field" v-model="search" name="chats_search" :glyph="glyphs.search!"
                    :label="t('search_conversations')" :placeholder="t('search_placeholder')" />
                <IconButton v-if="header.messageSearch" :glyph="glyphs.chat!" :label="t('search_all')" dusk="search-all-button" @click="emit('searchMessages')" />
            </div>
        </section>
    </header>
</template>
