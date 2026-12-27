@props([
    'attachment',
    'mediaWidth' => null,
    'mediaHeight' => null,
])

{{-- A voice or video message. The stored duration serves until the file reports its own. --}}
<div x-data="wirechatPlayer" wire:ignore data-wc-media
    data-duration="{{ $attachment->typed_meta->duration() }}"
    dusk="{{ $attachment->isVoiceMessage() ? 'voice-message' : 'video-message' }}"
    role="group" aria-label="{{ \Wirechat\Wirechat\Models\Attachment::previewLabel($attachment) }}"
    class="{{ $attachment->isVoiceMessage() ? 'w-64' : 'w-72' }} flex max-w-full flex-col gap-1 rounded-xl bg-white p-2 text-zinc-800 dark:bg-zinc-900 dark:text-zinc-100">

    {{-- Livewire parses a detached response before mounting a row. A literal
         src there would start a second request for the same recording. --}}
    @if ($attachment->isVideoMessage())
        {{-- The fragment makes the browser show the first frame as the poster. --}}
        <video x-ref="media" data-wc-media-src="{{ $attachment->url }}#t=0.001" x-bind:src="$el.dataset.wcMediaSrc" preload="metadata" playsinline
            x-on:play="onPlay()" x-on:pause="onPause()" x-on:ended="onPause()" x-on:timeupdate="onTime()"
            x-on:loadedmetadata="onMetadata()" x-on:durationchange="onMetadata()" x-on:error="onError()"
            x-intersect:leave="pausePlayback()" data-wc-view-src="{{ $attachment->url }}"
            draggable="false" disablepictureinpicture disableremoteplayback
            @if ($mediaWidth && $mediaHeight) width="{{ (int) $mediaWidth }}" height="{{ (int) $mediaHeight }}" style="aspect-ratio: {{ (int) $mediaWidth }} / {{ (int) $mediaHeight }}" @endif
            class="h-auto max-h-[24rem] w-full cursor-pointer rounded-lg bg-black object-contain {{ $mediaWidth && $mediaHeight ? '' : 'aspect-video' }}">
            {{ __('wirechat::chat.labels.video_unsupported') }}
        </video>
    @else
        <audio x-ref="media" data-wc-media-src="{{ $attachment->url }}" x-bind:src="$el.dataset.wcMediaSrc" preload="metadata"
            x-on:play="onPlay()" x-on:pause="onPause()" x-on:ended="onPause()" x-on:timeupdate="onTime()"
            x-on:loadedmetadata="onMetadata()" x-on:durationchange="onMetadata()" x-on:error="onError()"></audio>
    @endif

    <div x-show="!failed" class="flex items-center gap-2">
        <button type="button" x-on:click="togglePlayback()" dusk="player-toggle"
            aria-label="{{ __('wirechat::chat.accessibility.play') }}"
            x-bind:aria-label="playing ? @js(__('wirechat::chat.accessibility.pause')) : @js(__('wirechat::chat.accessibility.play'))"
            class="grid size-9 shrink-0 cursor-pointer place-items-center rounded-full bg-zinc-900 text-white outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:bg-zinc-100 dark:text-zinc-900">
            <svg x-show="!playing" aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="currentColor"><path d="m11.6 8.7-6.4 3.7c-.5.3-1.2-.1-1.2-.7V4.3c0-.6.7-1 1.2-.7l6.4 3.7c.5.3.5 1.1 0 1.4Z" /></svg>
            <svg x-cloak x-show="playing" aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="currentColor"><path d="M5.5 3.5A1.5 1.5 0 0 1 7 5v6a1.5 1.5 0 0 1-3 0V5a1.5 1.5 0 0 1 1.5-1.5Zm5 0A1.5 1.5 0 0 1 12 5v6a1.5 1.5 0 0 1-3 0V5a1.5 1.5 0 0 1 1.5-1.5Z" /></svg>
        </button>
        <div class="flex min-w-0 flex-1 flex-col">
            <input type="range" min="0" step="0.1" x-bind:max="length || 1" x-bind:value="time" x-on:input="seek($event)"
                aria-label="{{ __('wirechat::chat.recording.seek') }}" x-bind:aria-valuetext="timeLabel()"
                class="w-full cursor-pointer accent-(--primary-600)">
            <span x-text="timeLabel()" class="text-[11px] tabular-nums text-zinc-600 dark:text-zinc-400" dusk="player-time"></span>
        </div>
        @if ($attachment->isVideoMessage())
            <button type="button" data-wc-view-src="{{ $attachment->url }}" aria-label="{{ __('wirechat::chat.recording.fullscreen') }}"
                class="grid size-8 shrink-0 cursor-pointer place-items-center rounded-full outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:hover:bg-zinc-800">
                <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 9V4h5M15 4h5v5M20 15v5h-5M9 20H4v-5" /></svg>
            </button>
        @endif
    </div>

    <p x-cloak x-show="failed" role="alert" class="px-1 text-sm">
        {{ $attachment->isVoiceMessage() ? __('wirechat::chat.recording.audio_unsupported') : __('wirechat::chat.labels.video_unsupported') }}
        <a href="{{ $attachment->url }}" download="{{ $attachment->original_name }}" class="font-medium underline focus-visible:ring-2 focus-visible:ring-primary-500">{{ __('wirechat::chat.actions.download_attachment.label') }}</a>
    </p>
</div>
