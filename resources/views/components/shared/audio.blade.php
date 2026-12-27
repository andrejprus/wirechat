{{-- The player of a voice message or a sound file of the list; "item" is the Alpine variable. --}}
{{-- The stored length shows before anything is loaded; the browser's controls would say 0:00. --}}
<div x-data="wirechatPlayer" x-init="length = item.duration || 0" data-wc-media dusk="shared-player" {{ $attributes->class('flex w-full items-center gap-2') }}>
    <audio x-ref="media" x-bind:preload="item.duration ? 'none' : 'metadata'" x-bind:src="item.url"
        x-on:play="onPlay()" x-on:pause="onPause()" x-on:ended="onEnded()" x-on:timeupdate="onTime()"
        x-on:loadedmetadata="onMetadata()" x-on:durationchange="onMetadata()" x-on:error="onError()"></audio>
    <button type="button" x-on:click="togglePlayback()" dusk="shared-play" class="wc-gradient grid size-11 shrink-0 cursor-pointer place-items-center rounded-full bg-primary-600 text-white outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2"
        aria-label="{{ __('wirechat::chat.accessibility.play') }}"
        x-bind:aria-label="playing ? @js(__('wirechat::chat.accessibility.pause')) : @js(__('wirechat::chat.accessibility.play'))">
        <span x-show="!playing"><x-wirechat::glyph name="play" class="me-0! fill-current" /></span>
        <span x-show="playing" x-cloak><x-wirechat::glyph name="pause" class="me-0!" /></span>
    </button>
    <input type="range" class="min-w-0 flex-1 accent-primary-600" min="0" step="0.1" x-bind:max="length || 1" x-bind:value="time" x-on:input="seek($event)"
        aria-label="{{ __('wirechat::chat.recording.seek') }}" x-bind:aria-valuetext="timeLabel()">
    <span x-show="!failed" x-text="timeLabel()" dusk="shared-time" class="shrink-0 text-xs tabular-nums text-zinc-500 dark:text-zinc-400"></span>
    <span x-cloak x-show="failed" role="alert" class="min-w-0 text-xs text-red-600 dark:text-red-400"><x-wirechat::glyph name="warning" />{{ __('wirechat::chat.recording.audio_unsupported') }}</span>
</div>
