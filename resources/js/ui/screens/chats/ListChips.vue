<script setup lang="ts">
import Button from '../../kit/Button.vue';
import Glyph from '../../kit/Glyph.vue';
import ListMark from '../../kit/ListMark.vue';
import { useStrings } from '../../core/strings';
import type { Chips, Chosen } from './list';

defineProps<{ chips: Chips; glyphs: Record<string, { name: string; path: string }> }>();

const emit = defineEmits<{ show: [list: Chosen] }>();

const t = useStrings();
</script>

<template>
    <nav :aria-label="t('lists')" dusk="contact-list-chips"
        class="flex shrink-0 items-center gap-1.5 overflow-x-auto border-b border-zinc-100 px-3 py-2 dark:border-zinc-800">
        <Button variant="plain" :aria-pressed="chips.all ? 'true' : 'false'"
            class="shrink-0 cursor-pointer rounded-full px-3 py-1 text-sm font-medium outline-hidden transition-colors focus-visible:ring-2 focus-visible:ring-primary-500"
            :class="chips.all ? 'bg-zinc-200 text-zinc-900 dark:bg-zinc-700 dark:text-white' : 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800'"
            @click="emit('show', 0)">
            {{ t('all') }}
        </Button>
        <Button v-for="list in chips.lists" :key="list.id" variant="plain" :dusk="`contact-list-chip-${list.id}`" :aria-pressed="list.pressed ? 'true' : 'false'"
            class="inline-flex max-w-44 shrink-0 cursor-pointer items-center gap-1 rounded-full px-3 py-1 text-sm font-medium outline-hidden transition-colors focus-visible:ring-2 focus-visible:ring-primary-500"
            :class="list.pressed ? 'bg-zinc-200 text-zinc-900 dark:bg-zinc-700 dark:text-white' : 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800'"
            @click="emit('show', list.id)">
            <Glyph v-if="list.nested" :name="glyphs.next!.name" :path="glyphs.next!.path" bare class="size-3 text-zinc-400 rtl:-scale-x-100" />
            <ListMark :icon="list.icon" :colour="list.colour" />
            <span class="truncate" dir="auto">{{ list.name }}</span>
        </Button>
        <Button v-if="chips.archive" variant="plain" dusk="chat-archive-chip" :aria-pressed="chips.archive.pressed ? 'true' : 'false'"
            class="inline-flex shrink-0 cursor-pointer items-center gap-1 rounded-full px-3 py-1 text-sm font-medium outline-hidden transition-colors focus-visible:ring-2 focus-visible:ring-primary-500"
            :class="chips.archive.pressed ? 'bg-zinc-200 text-zinc-900 dark:bg-zinc-700 dark:text-white' : 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800'"
            @click="emit('show', 'archive')">
            <Glyph :name="glyphs.archive!.name" :path="glyphs.archive!.path" bare class="size-4 text-amber-600 dark:text-amber-400" />
            {{ t('archive') }}
        </Button>
    </nav>
</template>
