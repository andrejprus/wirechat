<script setup lang="ts">
import { computed } from 'vue';
import { useStrings } from '../../core/strings';
import AudioPlayer from '../../kit/AudioPlayer.vue';
import Icon from '../../kit/Icon.vue';
import PageLink from '../../kit/PageLink.vue';
import Receipt from '../../kit/Receipt.vue';
import VideoFrame from '../../kit/VideoFrame.vue';
import VideoNote from '../../kit/VideoNote.vue';
import type { Id, Shown } from './types';

const props = defineProps<{
    row: Shown;
    conversation: Id;
    solid: boolean;
    download: string;
}>();

const t = useStrings();
const file = computed(() => props.row.attachment!);
const mine = computed(() => props.row.mine);
const onSolid = computed(() => mine.value && props.solid);
const bare = computed(() => file.value.kind === 'video_note');
const timed = computed(() => !props.row.text && !props.row.emoji);
const sentAt = computed(() => props.row.sentAt ? Math.floor(Date.parse(props.row.sentAt) / 1000) : null);
const labels = computed(() => ({ sent: t('receipt_sent'), delivered: t('receipt_delivered'), read: t('receipt_read') }));
</script>

<template>
    <div dusk="message-attachment-shell" class="wc-attachment inline-flex max-w-full flex-col overflow-hidden rounded-2xl p-1" :class="bare ? 'wc-bare' : [
        'wc-shadow', mine ? 'wc-primary-tone-bg' : 'bg-[var(--wc-light-secondary)] dark:bg-[var(--wc-dark-secondary)]',
    ]">
        <p v-if="file.hidden" dusk="message-attachment-hidden" class="max-w-xs px-3 py-2 text-sm italic text-zinc-600 dark:text-zinc-400">{{ t('attachment_hidden') }}</p>

        <AudioPlayer v-else-if="file.kind === 'voice'" :key="file.id" :src="file.url" :duration="file.duration" :duration-label="file.durationLabel"
            :unplayed="mine ? undefined : file.id" :label="file.label" dusk="voice-message" :class="{ 'wc-audio-solid': onSolid }" />

        <VideoNote v-else-if="file.kind === 'video_note'" :key="`note-${file.id}`" :src="file.url" :name="file.name" :label="file.label"
            :duration="file.duration" :duration-label="file.durationLabel" />

        <AudioPlayer v-else-if="file.kind === 'audio'" :key="`audio-${file.id}`" :src="file.url" :name="file.name" :label="file.name" :duration="file.duration"
            :duration-label="file.durationLabel" dusk="audio-attachment" :class="{ 'wc-audio-solid': onSolid }" />

        <VideoFrame v-else-if="file.kind === 'video'" :key="`video-${file.id}`" :src="file.url" :width="file.width" :height="file.height" :portrait="file.portrait"
            :duration="file.durationLabel" />

        <template v-else-if="file.kind === 'image'">
            <span class="inline-flex max-w-full overflow-hidden rounded-xl bg-black/5 dark:bg-black/20" :class="file.orientation === 'portrait' ? 'h-[24rem]' : 'h-[14.625rem] sm:max-w-[26rem]'"
                :style="file.frame ? 'height: auto' : undefined">
                <img class="block h-full w-auto max-w-full shrink-0 object-contain" loading="lazy" draggable="false" :width="file.width ?? undefined"
                    :height="file.height ?? undefined" :style="file.frame ?? undefined" :src="file.url" :alt="t('attachment')">
            </span>
            <span v-if="file.tags" class="relative block h-0">
                <span class="absolute bottom-1 start-1 z-10 flex w-max max-w-full flex-wrap gap-1" role="group" :aria-label="t('tagged')" dusk="photo-tags">
                    <span v-for="tag in file.tags.tags" :key="tag.index" data-wc-mention class="max-w-40 truncate rounded-full px-2 py-0.5 text-xs font-semibold"
                        :class="tag.own ? 'bg-amber-300 text-zinc-900' : 'bg-black/65 text-white'">{{ '@' + tag.label }}</span>
                </span>
            </span>
        </template>

        <div v-else-if="file.kind === 'file'" dusk="message-file-attachment"
            class="grid w-72 max-w-full grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-3 overflow-hidden rounded-xl p-3 sm:w-[26rem]"
            :class="onSolid ? 'bg-black/10' : 'bg-white/30 dark:bg-zinc-900/10'">
            <span class="relative grid h-12 w-12 shrink-0 place-items-center" :class="onSolid ? 'text-white/80' : 'text-zinc-500 dark:text-zinc-500/80'">
                <Icon name="document-solid" class="h-10 w-10" />
                <span dusk="message-file-extension" class="absolute inset-x-0 top-1/2 -translate-y-[12%] text-center text-[8px] font-bold leading-none"
                    :class="onSolid ? 'text-zinc-700' : 'text-white'">{{ file.iconExtension }}</span>
            </span>
            <div class="min-w-0">
                <p class="truncate text-sm font-medium" :class="onSolid ? 'text-white' : 'text-zinc-900 dark:text-zinc-100'">{{ file.name }}</p>
                <p dusk="message-file-meta" class="mt-1 flex items-center gap-1.5 text-xs font-medium uppercase leading-none"
                    :class="onSolid ? 'text-white/80' : 'text-zinc-600 dark:text-zinc-300'">
                    <span>{{ file.extension }}</span>
                    <template v-if="file.size">
                        <span aria-hidden="true">&middot;</span>
                        <span>{{ file.size }}</span>
                    </template>
                </p>
            </div>
            <PageLink :href="`${download}?file=${encodeURIComponent(file.token)}`" download :aria-label="t('download', { file: file.name })"
                class="grid shrink-0 place-items-center rounded-full border p-2 transition-colors disabled:cursor-progress"
                :class="onSolid ? 'border-white/30 text-white/85 hover:text-white' : 'border-zinc-800/20 text-gray-500/90 hover:text-[var(--wc-brand-primary)] dark:border-zinc-500/70 dark:border-zinc-300/40 dark:text-gray-400/90 dark:hover:text-[var(--wc-brand-primary)]/90'">
                <Icon name="download-arrow" class="size-6 stroke-[0.8]" />
            </PageLink>
        </div>

        <div v-if="timed" class="wc-meta flex items-center justify-end gap-1 px-1.5 my-2 text-[11px] leading-none">
            <span dusk="message-attachment-time" :data-wirechat-timestamp="row.sentAt"
                :class="onSolid ? 'text-white/90' : mine ? 'text-zinc-800 dark:text-white/90' : 'text-zinc-600 dark:text-zinc-300'">{{ row.clock }}</span>
            <Receipt v-if="row.receipt" :state="row.receipt" :conversation="conversation" :sent-at="sentAt" :labels="labels" :class="{ 'wc-receipt-solid': solid }" />
        </div>
    </div>
</template>
