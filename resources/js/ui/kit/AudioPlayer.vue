<script setup lang="ts">
import { onBeforeUnmount, onMounted, reactive, useTemplateRef } from 'vue';
import { wirechatPlayer } from '../../wirechat/player';
import { useStrings } from '../core/strings';
import Glyph from './Glyph.vue';

const props = defineProps<{
    src: string;
    name?: string;
    label: string;
    duration: number | null;
    durationLabel: string | null;
    unplayed?: number | undefined;
}>();

const t = useStrings();
const root = useTemplateRef<HTMLElement>('root');
const media = useTemplateRef<HTMLAudioElement>('media');
const wave = useTemplateRef<HTMLElement>('wave');
const player = reactive(wirechatPlayer());
let observer: IntersectionObserver | undefined;

onMounted(() => {
    Object.assign(player, { $el: root.value, $refs: { media: media.value ?? undefined, wave: wave.value ?? undefined } });
    player.init();
    if (!wave.value) return;
    observer = new IntersectionObserver(entries => {
        if (!entries.some(entry => entry.isIntersecting)) return;
        observer?.disconnect();
        void player.loadWave();
    });
    observer.observe(root.value!);
});

onBeforeUnmount(() => {
    observer?.disconnect();
    player.destroy();
});
</script>

<template>
    <div ref="root" data-wc-media :data-duration="duration ?? ''" :data-unplayed="props.unplayed ?? ''" role="group" :aria-label="label" class="wc-audio">
        <audio ref="media" preload="metadata" :data-wc-media-src="src" :src="src" @play="player.onPlay()" @pause="player.onPause()" @ended="player.onEnded()"
            @timeupdate="player.onTime()" @volumechange="player.onVolume()" @loadedmetadata="player.onMetadata()" @durationchange="player.onMetadata()" @error="player.onError()"></audio>

        <button type="button" :class="{ invisible: player.failed }" dusk="player-toggle" class="wc-player-play"
            :aria-label="player.playing ? t('pause') : t('play')" @click="player.togglePlayback()">
            <svg v-show="!player.playing" aria-hidden="true" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.6v12.8c0 .8.9 1.3 1.6.9l10-6.4c.6-.4.6-1.4 0-1.8l-10-6.4c-.7-.4-1.6.1-1.6.9Z" /></svg>
            <svg v-show="player.playing" aria-hidden="true" viewBox="0 0 24 24" fill="currentColor"><path d="M7 5h3.2v14H7zM13.8 5H17v14h-3.2z" /></svg>
        </button>

        <div class="wc-player-body">
            <div v-show="!player.failed" class="wc-player-top">
                <div class="min-w-0 flex-1">
                    <template v-if="name">
                        <p class="wc-player-title" :title="name">{{ name }}</p>
                        <div class="wc-line" :style="player.progressStyle()">
                            <input type="range" class="wc-seek" min="0" step="0.1" :max="player.length || 1" :value="player.time"
                                :aria-label="t('seek')" :aria-valuetext="player.timeLabel()" @input="player.seek($event)">
                        </div>
                    </template>
                    <div v-else class="wc-wave" :style="player.progressStyle()">
                        <div ref="wave" class="wc-wave-bars" aria-hidden="true"></div>
                        <input type="range" min="0" step="0.1" :max="player.length || 1" :value="player.time"
                            :aria-label="t('seek')" :aria-valuetext="player.timeLabel()" @input="player.seek($event)">
                    </div>
                </div>
                <span class="wc-player-slot" :class="{ 'wc-player-slot-wide': name }">
                    <button type="button" class="wc-player-rate" dusk="player-rate" :aria-label="t('speed')" :title="t('speed')" @click="player.cycleRate()"><span>{{ player.rateLabel() }}</span></button>
                    <a v-if="name" :href="src" :download="name" class="wc-player-rate" :aria-label="t('download_attachment')">
                        <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v11m0 0 4-4m-4 4-4-4M5 20h14" /></svg>
                    </a>
                </span>
            </div>

            <p v-show="player.failed" role="alert" class="wc-player-top wc-player-error" :title="t('audio_unsupported')">
                <Glyph name="warning" path="M12 9v3.8m0 3.4h.01M10.3 4 2.7 17.3A2 2 0 0 0 4.4 20.3h15.2a2 2 0 0 0 1.7-3L13.7 4a2 2 0 0 0-3.4 0Z" />{{ t('audio_unsupported') }}
            </p>

            <div class="wc-player-row">
                <span v-show="!player.failed" class="wc-player-time" dusk="player-time">{{ (name ? player.timeLabel() : player.elapsedLabel()) || durationLabel }}</span>
                <span v-show="player.unplayed && !player.failed" class="wc-player-dot" aria-hidden="true" dusk="player-unplayed"></span>
                <a v-show="player.failed" :href="src" :download="name ?? ''" class="wc-player-time font-medium underline">
                    <Glyph name="download" path="M12 4v11m0 0 4-4m-4 4-4-4M5 20h14" />{{ t('download_attachment') }}
                </a>
            </div>
        </div>
    </div>
</template>
