<script setup lang="ts">
import { useStrings } from '../core/strings';

withDefaults(defineProps<{
    shape?: 'rows' | 'line' | 'grid' | 'table' | 'page' | 'settings' | 'chat' | 'panel' | 'info';
    count?: number;
    announce?: boolean;
    /** What is read out, where the words of the screen have not arrived yet. */
    label?: string;
}>(), { shape: 'rows', count: 3, announce: true, label: '' });

const t = useStrings();
</script>

<template>
    <div :data-wc-skeleton="shape" class="w-full min-w-0" :role="announce ? 'status' : undefined">
        <span v-if="announce" class="sr-only">{{ label || t('loading') }}</span>

        <div aria-hidden="true" class="w-full motion-safe:animate-pulse" :class="{ 'flex h-full flex-col': shape === 'chat' }">
            <template v-if="shape === 'line'">
                <div v-for="i in count" :key="i" class="mx-auto my-1 h-3 w-32 rounded-full bg-zinc-200 dark:bg-zinc-700"></div>
            </template>

            <div v-else-if="shape === 'grid'" class="grid grid-cols-[repeat(auto-fill,minmax(6rem,1fr))] gap-0.5">
                <div v-for="i in count" :key="i" class="aspect-square bg-zinc-200 dark:bg-zinc-800"></div>
            </div>

            <div v-else-if="shape === 'table'" class="divide-y divide-zinc-200 dark:divide-zinc-800">
                <div v-for="i in count" :key="i" class="flex items-center gap-4 px-4 py-3">
                    <div class="size-9 shrink-0 rounded-lg bg-zinc-200 dark:bg-zinc-800"></div>
                    <div class="h-4 flex-[2] rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                    <div class="h-4 flex-1 rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                    <div class="hidden h-4 flex-1 rounded-full bg-zinc-200 sm:block dark:bg-zinc-800"></div>
                </div>
            </div>

            <div v-else-if="shape === 'page'" class="mx-auto flex w-full max-w-3xl flex-col gap-4 p-4">
                <div class="h-8 w-48 rounded-lg bg-zinc-200 dark:bg-zinc-800"></div>
                <div class="h-10 rounded-lg bg-zinc-200 dark:bg-zinc-800"></div>
                <div v-for="i in count" :key="i" class="h-16 rounded-xl bg-zinc-200 dark:bg-zinc-800"></div>
            </div>

            <template v-else-if="shape === 'settings'">
                <div class="flex h-16 items-center gap-3 border-b border-zinc-200 px-4 dark:border-zinc-700">
                    <div class="size-6 rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                    <div class="h-4 w-36 rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                </div>
                <div class="flex flex-col gap-4 p-4">
                    <template v-for="i in count" :key="i">
                        <div class="h-3 w-24 rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                        <div class="h-24 rounded-2xl bg-zinc-200 dark:bg-zinc-800"></div>
                    </template>
                </div>
            </template>

            <template v-else-if="shape === 'chat'">
                <div class="flex h-16 shrink-0 items-center gap-3 border-b border-zinc-200 px-4 dark:border-zinc-700">
                    <div class="size-10 shrink-0 rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                    <div class="h-4 w-40 rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                </div>
                <div class="flex min-h-0 flex-1 flex-col justify-end gap-3 overflow-hidden p-4">
                    <div v-for="i in count" :key="i" class="shrink-0 rounded-2xl bg-zinc-200 dark:bg-zinc-800"
                        :class="{
                            'h-12 w-3/5 max-w-sm': (i - 1) % 3 === 0,
                            'h-16 w-1/2 max-w-xs self-end': (i - 1) % 3 === 1,
                            'h-10 w-2/5 max-w-2xs': (i - 1) % 3 === 2,
                        }"></div>
                </div>
                <div class="flex h-16 shrink-0 items-center gap-3 border-t border-zinc-200 px-4 dark:border-zinc-700">
                    <div class="size-9 shrink-0 rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                    <div class="h-9 flex-1 rounded-xl bg-zinc-200 dark:bg-zinc-800"></div>
                    <div class="size-9 shrink-0 rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                </div>
            </template>

            <template v-else>
                <div v-if="shape === 'panel' || shape === 'info'" class="flex h-16 items-center gap-3 border-b border-zinc-200 px-4 dark:border-zinc-700">
                    <div class="size-6 rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                    <div class="h-4 w-36 rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                </div>
                <div v-if="shape === 'info'" class="flex flex-col items-center gap-3 py-6">
                    <div class="size-24 rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                    <div class="h-5 w-40 rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                    <div class="h-3 w-24 rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                </div>
                <div v-for="i in count" :key="i" class="flex items-center gap-3 px-4 py-2.5">
                    <div class="size-10 shrink-0 rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <div class="h-3.5 rounded-full bg-zinc-200 dark:bg-zinc-800" :class="(i - 1) % 2 === 0 ? 'w-1/2' : 'w-2/5'"></div>
                        <div class="h-3 rounded-full bg-zinc-200 dark:bg-zinc-800" :class="(i - 1) % 2 === 0 ? 'w-3/4' : 'w-3/5'"></div>
                    </div>
                </div>
            </template>
        </div>
    </div>
</template>
