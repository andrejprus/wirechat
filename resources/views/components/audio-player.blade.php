{{-- As in Telegram. A voice message: play, waveform, duration, a dot until it was listened to here
     and a speed chip. A sound file (`name`): play, title and a line to seek in.
     Every part keeps its place in every state. The message time lies over the end of the bottom row
     (see `.wc-attachment` in app.scss): it stays outside this ignored element, so that it morphs.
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

    <button type="button" x-on:click="togglePlayback()" x-bind:class="{ 'invisible': failed }" dusk="player-toggle" class="wc-player-play"
        aria-label="{{ __('wirechat::chat.accessibility.play') }}"
        x-bind:aria-label="playing ? @js(__('wirechat::chat.accessibility.pause')) : @js(__('wirechat::chat.accessibility.play'))">
        <x-wirechat::player-icons />
    </button>

    <div class="wc-player-body">
        <div x-show="!failed" class="wc-player-top">
            <div class="min-w-0 flex-1">
                @if ($name)
                    <p class="wc-player-title" title="{{ $name }}">{{ $name }}</p>
                    <div class="wc-line" x-bind:style="progressStyle()">
                        <input type="range" class="wc-seek" min="0" step="0.1" x-bind:max="length || 1" x-bind:value="time" x-on:input="seek($event)"
                            aria-label="{{ __('wirechat::chat.recording.seek') }}" x-bind:aria-valuetext="timeLabel()">
                    </div>
                @else
                    <div class="wc-wave" x-bind:style="progressStyle()">
                        {{-- Printed here so that nothing pops in; redrawn once the sound is measured. --}}
                        <div x-ref="wave" class="wc-wave-bars" aria-hidden="true">@foreach (\Wirechat\Wirechat\Support\Waveform::bars((string) $src) as $height)<span style="height: {{ $height }}%"></span>@endforeach</div>
                        <input type="range" min="0" step="0.1" x-bind:max="length || 1" x-bind:value="time" x-on:input="seek($event)"
                            aria-label="{{ __('wirechat::chat.recording.seek') }}" x-bind:aria-valuetext="timeLabel()">
                    </div>
                @endif
            </div>
            {{-- Always shown, also before the first play. --}}
            <span @class(['wc-player-slot', 'wc-player-slot-wide' => $name && $src])>
                <button type="button" x-on:click="cycleRate()" class="wc-player-rate" dusk="player-rate"
                    aria-label="{{ __('wirechat::media.speed') }}" title="{{ __('wirechat::media.speed') }}"><span x-text="rateLabel()">1x</span></button>
                @if ($name && $src)
                    <a href="{{ $src }}" download="{{ $name }}" class="wc-player-rate" aria-label="{{ __('wirechat::chat.actions.download_attachment.label') }}">
                        <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v11m0 0 4-4m-4 4-4-4M5 20h14" /></svg>
                    </a>
                @endif
            </span>
        </div>

        <p x-cloak x-show="failed" role="alert" class="wc-player-top wc-player-error" title="{{ __('wirechat::chat.recording.audio_unsupported') }}">
            {{ __('wirechat::chat.recording.audio_unsupported') }}
        </p>

        <div class="wc-player-row">
            @if ($name)
                <span x-show="!failed" x-text="timeLabel()" class="wc-player-time" dusk="player-time">{{ $duration ? \Wirechat\Wirechat\Support\MediaDuration::label((int) $duration) : '' }}</span>
            @else
                <span x-show="!failed" x-text="elapsedLabel()" class="wc-player-time" dusk="player-time">{{ $duration ? \Wirechat\Wirechat\Support\MediaDuration::label((int) $duration) : '' }}</span>
            @endif
            <span x-cloak x-show="unplayed && ! failed" class="wc-player-dot" aria-hidden="true" dusk="player-unplayed"></span>
            @if ($src)
                <a x-cloak x-show="failed" href="{{ $src }}" download="{{ $name }}" class="wc-player-time font-medium underline">{{ __('wirechat::chat.actions.download_attachment.label') }}</a>
            @endif
        </div>
    </div>
</div>
