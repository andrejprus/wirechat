<script setup lang="ts">
import { useStrings } from '../../core/strings';
import Button from '../../kit/Button.vue';
import Icon from '../../kit/Icon.vue';
import type { Picture, Shown } from './types';

defineProps<{ row: Shown; quoteGlyph: Picture }>();

const emit = defineEmits<{ jump: [id: number, quote?: { text: string; offset: number }] }>();

const t = useStrings();
</script>

<template>
    <div class="max-w-fit flex flex-col gap-y-2" :class="{ 'ml-auto': row.mine }">
        <p class="wc-chip w-fit rounded-xl px-2.5 py-0.5 text-xs" :class="{ 'self-end': row.mine }">{{ row.reply!.label }}</p>

        <div data-wc-quote :data-wc-quote-id="row.reply!.quote ? row.reply!.id : undefined" class="relative px-1 border-[var(--wc-light-secondary)] dark:border-[var(--wc-dark-accent)] overflow-hidden"
            :class="row.mine ? 'border-r-4 ml-auto' : 'border-l-4 mr-auto'">
            <p v-if="row.reply!.deleted" dusk="deleted-quote" class="wc-chip max-w-fit rounded-full px-3 py-1 text-sm italic">{{ t('deleted_quote') }}</p>
            <Button v-else-if="row.reply!.quote" variant="plain" dusk="reply-quote" :title="t('quote_jump')" :icon="quoteGlyph"
                class="block max-w-full cursor-pointer rounded-lg bg-zinc-100 px-3 py-1.5 text-start text-sm text-zinc-900 focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500 dark:bg-zinc-800 dark:text-white"
                @click="emit('jump', row.reply!.id!, row.reply!.quote)">
                <span class="line-clamp-4 whitespace-pre-wrap wrap-anywhere"><span aria-hidden="true" class="me-1 font-serif text-base leading-none text-primary-600 dark:text-primary-400">&ldquo;</span>{{ row.reply!.quote!.text }}</span>
            </Button>
            <template v-else-if="row.reply!.media">
                <Button variant="plain" :aria-label="t('show_original')" class="relative block cursor-pointer overflow-hidden rounded-lg focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500"
                    @click="emit('jump', row.reply!.id!)">
                    <template v-if="row.reply!.media!.video">
                        <video dusk="reply-video-quote" width="128" height="128" :data-wc-media-src="`${row.reply!.media!.url}#t=0.1`" :src="`${row.reply!.media!.url}#t=0.1`"
                            muted playsinline preload="metadata" tabindex="-1" draggable="false" disablepictureinpicture disableremoteplayback
                            :aria-label="row.reply!.media!.name || t('attachment')" class="pointer-events-none block size-32 bg-black object-cover"></video>
                        <span aria-hidden="true" class="pointer-events-none absolute inset-0 grid place-items-center">
                            <span class="grid size-10 place-items-center rounded-full bg-black/60 text-white">
                                <Icon name="play-solid" class="size-5" />
                            </span>
                        </span>
                    </template>
                    <img v-else dusk="reply-photo-quote" draggable="false" loading="lazy" decoding="async" width="128" height="128"
                        class="size-32 object-cover" :src="row.reply!.media!.url" :alt="row.reply!.media!.name || t('open_photo')">
                </Button>
                <Button variant="plain" :title="t('show_original')" :aria-label="t('show_original')"
                    class="flex max-w-full cursor-pointer items-center justify-center gap-1.5 rounded-full focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500"
                    :class="row.reply!.text ? 'mt-1 min-h-9 bg-zinc-100 px-3 py-1 text-start text-sm text-zinc-900 dark:bg-zinc-800 dark:text-white' : 'absolute end-2 bottom-1 size-9 bg-black/60 text-white hover:bg-black/80'"
                    @click="emit('jump', row.reply!.id!)">
                    <Icon name="arrow-turn-back" class="size-4 shrink-0 rtl:-scale-x-100" />
                    <span v-if="row.reply!.text" class="truncate">{{ row.reply!.text }}</span>
                </Button>
            </template>
            <p v-else class="bg-[var(--wc-light-secondary)] dark:text-white break-all dark:bg-[var(--wc-dark-secondary)] text-black line-clamp-1 text-sm rounded-full max-w-fit px-3 py-1">{{ row.reply!.text }}</p>
        </div>
    </div>
</template>
