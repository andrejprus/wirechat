<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, useTemplateRef } from 'vue';
import { pauseOthers, tryPlay } from '../../wirechat/media';
import { useStrings } from '../core/strings';
import Glyph from './Glyph.vue';

const props = defineProps<{
    src: string;
    width: number | null;
    height: number | null;
    portrait: boolean;
    duration: string | null;
}>();

const t = useStrings();
const root = useTemplateRef<HTMLElement>('root');
const video = useTemplateRef<HTMLVideoElement>('video');
const playing = ref(false);
const muted = ref(false);
const failed = ref(false);
let observer: IntersectionObserver | undefined;

function onPlay() {
    playing.value = true;
    pauseOthers(video.value);
}

async function toggle() {
    const element = video.value!;
    if (!element.paused) return element.pause();
    await tryPlay(element, () => window.dispatchEvent(new CustomEvent('wirechat-toast', { detail: { type: 'error', message: t('video_unsupported') } })));
}

function toggleMute() {
    const element = video.value!;
    element.muted = !element.muted;
    muted.value = element.muted;
}

function outside(event: MouseEvent) {
    if (!root.value?.contains(event.target as Node)) video.value?.pause();
}

onMounted(() => {
    observer = new IntersectionObserver(([entry]) => {
        if (entry && !entry.isIntersecting) video.value?.pause();
    });
    observer.observe(root.value!);
    document.addEventListener('click', outside);
});

onBeforeUnmount(() => {
    observer?.disconnect();
    document.removeEventListener('click', outside);
});
</script>

<template>
    <div ref="root" class="relative inline-block max-w-full overflow-hidden rounded-xl bg-black/5 dark:bg-black/20 max-h-[24rem] sm:max-w-[26rem] [overflow-anchor:none]"
        data-wc-media dusk="message-video-frame">
        <div v-show="props.portrait" class="h-[24rem] w-[13.5rem]" aria-hidden="true"></div>
        <div v-show="!props.portrait" class="aspect-video w-[26rem] max-w-full" aria-hidden="true"></div>

        <video ref="video" :data-wc-media-src="src" :src="src" preload="metadata" playsinline draggable="false" disablepictureinpicture disableremoteplayback
            :width="width ?? undefined" :height="height ?? undefined" class="absolute inset-0 block h-full w-full rounded-xl object-contain"
            @play="onPlay" @pause="playing = false" @error="failed = true" @volumechange="muted = ($event.target as HTMLVideoElement).muted">
            {{ t('video_unsupported') }}
        </video>

        <div v-show="failed" role="alert" data-wc-error="inline" class="wc-error wc-error-inline wc-error-on-media absolute inset-0 z-20 rounded-xl">
            <span class="wc-error-art wc-gradient" aria-hidden="true">
                <Glyph name="warning" bare class="wc-error-icon" path="M12 9v3.8m0 3.4h.01M10.3 4 2.7 17.3A2 2 0 0 0 4.4 20.3h15.2a2 2 0 0 0 1.7-3L13.7 4a2 2 0 0 0-3.4 0Z" />
            </span>
            <div class="wc-error-copy">
                <p class="wc-error-text">{{ t('video_unsupported') }}</p>
            </div>
            <div class="wc-error-actions">
                <a :href="src" download="" class="wc-error-action">
                    <Glyph name="download" path="M12 4v11m0 0 4-4m-4 4-4-4M5 20h14" />{{ ' ' }}{{ t('download_attachment') }}
                </a>
            </div>
        </div>

        <span v-if="duration" dusk="video-duration" class="pointer-events-none absolute start-2 top-2 z-10 rounded-full bg-black/60 px-2 py-0.5 text-[11px] tabular-nums text-white">{{ duration }}</span>

        <button type="button" :aria-label="playing ? t('pause') : t('play')"
            class="group/play absolute z-10 inset-0 flex items-center justify-center w-full h-full cursor-pointer rounded-xl outline-hidden focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500"
            @click="toggle">
            <svg v-show="!playing" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-play-fill w-16 h-16 text-white" viewBox="0 0 16 16">
                <path d="m11.596 8.697-6.363 3.692c-.54.313-1.233-.066-1.233-.697V4.308c0-.63.692-1.01 1.233-.696l6.363 3.692a.802.802 0 0 1 0 1.393z"/>
            </svg>
            <svg v-show="playing" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-pause-fill  w-16 h-16 text-white invisible group-focus-visible/play:visible" viewBox="0 0 16 16">
                <path d="M5.5 3.5A1.5 1.5 0 0 1 7 5v6a1.5 1.5 0 0 1-3 0V5a1.5 1.5 0 0 1 1.5-1.5zm5 0A1.5 1.5 0 0 1 12 5v6a1.5 1.5 0 0 1-3 0V5a1.5 1.5 0 0 1 1.5-1.5z"/>
            </svg>
        </button>

        <button v-show="!failed" type="button" :aria-pressed="muted" :aria-label="t('mute')"
            class="wc-gradient absolute z-100 bottom-2 right-2 m-4 flex bg-gray-900 text-white rounded-lg p-1 cursor-pointer outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500"
            @click="toggleMute">
            <svg v-show="!muted" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-volume-mute-fill w-4" viewBox="0 0 16 16">
                <path d="M6.717 3.55A.5.5 0 0 1 7 4v8a.5.5 0 0 1-.812.39L3.825 10.5H1.5A.5.5 0 0 1 1 10V6a.5.5 0 0 1 .5-.5h2.325l2.363-1.89a.5.5 0 0 1 .529-.06zm7.137 2.096a.5.5 0 0 1 0 .708L12.207 8l1.647 1.646a.5.5 0 0 1-.708.708L11.5 8.707l-1.646 1.647a.5.5 0 0 1-.708-.708L10.793 8 9.146 6.354a.5.5 0 1 1 .708-.708L11.5 7.293l1.646-1.647a.5.5 0 0 1 .708 0z"/>
            </svg>
            <svg v-show="muted" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-volume-off-fill w-4 h-4" viewBox="0 0 16 16">
                <path d="M10.717 3.55A.5.5 0 0 1 11 4v8a.5.5 0 0 1-.812.39L7.825 10.5H5.5A.5.5 0 0 1 5 10V6a.5.5 0 0 1 .5-.5h2.325l2.363-1.89a.5.5 0 0 1 .529-.06z"/>
            </svg>
        </button>
    </div>
</template>
