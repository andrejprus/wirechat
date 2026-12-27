@props([
    'attachment',
    'mediaWidth' => null,
    'mediaHeight' => null,
    'incoming' => false,
    'solid' => false,
])

{{-- A voice or video message. The stored duration serves until the file reports its own. --}}
@if ($attachment->isVoiceMessage())
    <x-wirechat::audio-player :src="$attachment->url" :duration="$attachment->durationSeconds()"
        :unplayed="$incoming ? $attachment->getKey() : null"
        :label="$attachmentLabel" dusk="voice-message" @class(['wc-audio-solid' => $solid]) />
@else
    {{-- As in Telegram: a circle that loops without sound while on screen. A tap plays it from
         the start with sound and a progress ring; another tap goes back to the silent loop. --}}
    <div x-data="wirechatPlayer" wire:ignore data-wc-media data-duration="{{ $attachment->durationSeconds() }}"
        dusk="video-message" role="group" aria-label="{{ $attachmentLabel }}" class="wc-note">
        <div x-show="!failed" class="wc-note-frame" x-intersect.half="loopSilently()" x-intersect:leave="stopLoop()">
            {{-- The fragment makes the browser show the first frame as the poster. --}}
            <video x-ref="media" data-wc-loop data-wc-media-src="{{ $attachment->url }}#t=0.001" x-bind:src="$el.dataset.wcMediaSrc" preload="metadata" playsinline muted
                x-on:play="onPlay()" x-on:pause="onPause()" x-on:ended="onNoteEnded()" x-on:timeupdate="onTime()" x-on:volumechange="onVolume()"
                x-on:loadedmetadata="onMetadata()" x-on:durationchange="onMetadata()" x-on:error="onError()"
                draggable="false" disablepictureinpicture disableremoteplayback>
                {{ __('wirechat::chat.labels.video_unsupported') }}
            </video>
            <svg x-show="sounding()" x-cloak class="wc-note-ring" viewBox="0 0 36 36" aria-hidden="true">
                <circle cx="18" cy="18" r="17.6" pathLength="100" x-bind:stroke-dashoffset="ringOffset()" stroke-dashoffset="100" />
            </svg>
            <button type="button" x-on:click="toggleSound()" dusk="player-toggle" class="wc-note-toggle"
                aria-label="{{ __('wirechat::chat.accessibility.play') }}"
                x-bind:aria-label="sounding() ? @js(__('wirechat::chat.accessibility.mute')) : @js(__('wirechat::chat.accessibility.play'))"></button>
            <span class="wc-note-time">
                <span x-text="noteLabel()" dusk="player-time">{{ $durationLabel }}</span>
                <svg x-show="!sounding()" aria-hidden="true" class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 5 6 9H3v6h3l5 4zM16 9l6 6M22 9l-6 6" /></svg>
            </span>
        </div>
        <x-wirechat::error-state size="inline" x-cloak x-show="failed" role="alert" :text="__('wirechat::chat.labels.video_unsupported')"
            class="wc-error-on-media rounded-xl">
            <x-wirechat::link :href="$attachment->url" :download="$attachment->original_name" icon="download" class="wc-error-action">{{ __('wirechat::chat.actions.download_attachment.label') }}</x-wirechat::link>
        </x-wirechat::error-state>
    </div>
@endif
