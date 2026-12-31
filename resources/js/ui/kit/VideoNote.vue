<script setup lang="ts">
import { onBeforeUnmount, onMounted, reactive, useTemplateRef } from 'vue';
import { wirechatPlayer } from '../../wirechat/player';
import { useStrings } from '../core/strings';
import Glyph from './Glyph.vue';

defineProps<{ src: string; name: string; label: string; duration: number | null; durationLabel: string | null }>();

const t = useStrings();
const root = useTemplateRef<HTMLElement>('root');
const frame = useTemplateRef<HTMLElement>('frame');
const media = useTemplateRef<HTMLVideoElement>('media');
const player = reactive(wirechatPlayer());
let observer: IntersectionObserver | undefined;

onMounted(() => {
    Object.assign(player, { $el: root.value, $refs: { media: media.value ?? undefined } });
    player.init();
    observer = new IntersectionObserver(([entry]) => {
        if (!entry) return;
        if (entry.intersectionRatio >= 0.5) player.loopSilently();
        else if (!entry.isIntersecting) player.stopLoop();
    }, { threshold: [0, 0.5] });
    observer.observe(frame.value!);
});

onBeforeUnmount(() => {
    observer?.disconnect();
    player.destroy();
});
</script>

<template>
    <div ref="root" data-wc-media :data-duration="duration ?? ''" dusk="video-message" role="group" :aria-label="label" class="wc-note">
        <div v-show="!player.failed" ref="frame" class="wc-note-frame">
            <video ref="media" data-wc-loop :data-wc-media-src="`${src}#t=0.001`" :src="`${src}#t=0.001`" preload="metadata" playsinline muted
                draggable="false" disablepictureinpicture disableremoteplayback @play="player.onPlay()" @pause="player.onPause()" @ended="player.onNoteEnded()"
                @timeupdate="player.onTime()" @volumechange="player.onVolume()" @loadedmetadata="player.onMetadata()" @durationchange="player.onMetadata()" @error="player.onError()">
                {{ t('video_unsupported') }}
            </video>
            <svg v-show="player.sounding()" class="wc-note-ring" viewBox="0 0 36 36" aria-hidden="true">
                <circle cx="18" cy="18" r="17.6" pathLength="100" :stroke-dashoffset="player.ringOffset()" />
            </svg>
            <button type="button" dusk="player-toggle" class="wc-note-toggle" :aria-label="player.sounding() ? t('mute') : t('play')" @click="player.toggleSound()"></button>
            <span class="wc-note-time">
                <span dusk="player-time">{{ player.noteLabel() || durationLabel }}</span>
                <svg v-show="!player.sounding()" aria-hidden="true" class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 5 6 9H3v6h3l5 4zM16 9l6 6M22 9l-6 6" /></svg>
            </span>
        </div>
        <div v-show="player.failed" role="alert" data-wc-error="inline" class="wc-error wc-error-inline wc-error-on-media rounded-xl">
            <span class="wc-error-art wc-gradient" aria-hidden="true">
                <Glyph name="warning" bare class="wc-error-icon" path="M12 9v3.8m0 3.4h.01M10.3 4 2.7 17.3A2 2 0 0 0 4.4 20.3h15.2a2 2 0 0 0 1.7-3L13.7 4a2 2 0 0 0-3.4 0Z" />
            </span>
            <div class="wc-error-copy">
                <p class="wc-error-text">{{ t('video_unsupported') }}</p>
            </div>
            <div class="wc-error-actions">
                <a :href="src" :download="name" class="wc-error-action">
                    <Glyph name="download" path="M12 4v11m0 0 4-4m-4 4-4-4M5 20h14" />{{ ' ' }}{{ t('download_attachment') }}
                </a>
            </div>
        </div>
    </div>
</template>
