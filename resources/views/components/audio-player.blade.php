{{-- As in Telegram. A voice message: play, waveform, duration, a dot until it was listened to here
     and a speed chip. A sound file (`name`): play, title and a line to seek in once started.
     `preview` plays the recorder's file, which is not sent yet. --}}
@props(['src' => null, 'preview' => false, 'name' => null, 'duration' => null, 'label' => null, 'unplayed' => null])

<div x-data="wirechatPlayer" wire:ignore data-wc-media data-duration="{{ $duration }}" data-unplayed="{{ $unplayed }}"
    @if (! $name) x-intersect.once="loadWave()" @endif
    role="group" aria-label="{{ $label ?? $name }}" {{ $attributes->class('wc-audio') }}>

    {{-- Livewire parses a detached response before mounting a row. A literal
         src there would start a second request for the same file. --}}
    <audio x-ref="media" preload="metadata"
        @if ($preview) x-bind:src="previewUrl" @else data-wc-media-src="{{ $src }}" x-bind:src="$el.dataset.wcMediaSrc" @endif
        x-on:play="onPlay()" x-on:pause="onPause()" x-on:ended="onEnded()" x-on:timeupdate="onTime()" x-on:volumechange="onVolume()"
        x-on:loadedmetadata="onMetadata()" x-on:durationchange="onMetadata()" x-on:error="onError()"
        @if ($preview) dusk="recorder-audio-preview" @endif></audio>

    <button type="button" x-show="!failed" x-on:click="togglePlayback()" dusk="player-toggle" class="wc-player-play"
        aria-label="{{ __('wirechat::chat.accessibility.play') }}"
        x-bind:aria-label="playing ? @js(__('wirechat::chat.accessibility.pause')) : @js(__('wirechat::chat.accessibility.play'))">
        <x-wirechat::player-icons />
    </button>

    <div x-show="!failed" class="min-w-0 flex-1">
        @if ($name)
            <p class="truncate text-sm font-medium">{{ $name }}</p>
            <div class="wc-line" x-cloak x-show="started()" x-bind:style="progressStyle()">
                <input type="range" class="wc-seek" min="0" step="0.1" x-bind:max="length || 1" x-bind:value="time" x-on:input="seek($event)"
                    aria-label="{{ __('wirechat::chat.recording.seek') }}" x-bind:aria-valuetext="timeLabel()">
            </div>
        @else
            <div class="wc-wave" x-bind:style="progressStyle()">
                <div x-ref="wave" class="wc-wave-bars" aria-hidden="true"></div>
                <input type="range" min="0" step="0.1" x-bind:max="length || 1" x-bind:value="time" x-on:input="seek($event)"
                    aria-label="{{ __('wirechat::chat.recording.seek') }}" x-bind:aria-valuetext="timeLabel()">
            </div>
        @endif
        <div class="wc-player-row">
            @if ($name)
                <span x-text="timeLabel()" class="wc-player-time" dusk="player-time"></span>
            @else
                <span x-text="elapsedLabel()" class="wc-player-time" dusk="player-time"></span>
            @endif
            <span x-cloak x-show="unplayed" class="wc-player-dot" aria-hidden="true" dusk="player-unplayed"></span>
            <span class="flex-1"></span>
            @if (! $name)
                <button type="button" x-cloak x-show="started()" x-on:click="cycleRate()" class="wc-player-rate" dusk="player-rate"
                    aria-label="{{ __('wirechat::media.speed') }}" title="{{ __('wirechat::media.speed') }}"><span x-text="rateLabel()">1x</span></button>
            @elseif ($src)
                <a href="{{ $src }}" download="{{ $name }}" class="wc-player-rate" aria-label="{{ __('wirechat::chat.actions.download_attachment.label') }}">
                    <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v11m0 0 4-4m-4 4-4-4M5 20h14" /></svg>
                </a>
            @endif
        </div>
    </div>

    <p x-cloak x-show="failed" role="alert" class="px-1 text-sm">
        {{ __('wirechat::chat.recording.audio_unsupported') }}
        @if ($src)
            <a href="{{ $src }}" download="{{ $name }}" class="font-medium underline">{{ __('wirechat::chat.actions.download_attachment.label') }}</a>
        @endif
    </p>
</div>
