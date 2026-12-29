@props(['kind', 'refused' => false, 'unavailable' => false])

@if ($unavailable)
    <x-wirechat::button variant="plain" dusk="record-{{ $kind }}-button"
        disabled aria-label="{{ __('wirechat::chat.recording.unavailable') }}" title="{{ __('wirechat::chat.recording.unavailable') }}"
        {{ $attributes->class('grid size-9 cursor-pointer place-items-center rounded-full text-zinc-600 outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 disabled:cursor-default disabled:opacity-40 aria-disabled:opacity-40 dark:text-zinc-300 dark:hover:bg-zinc-800') }}>
        {{ $slot }}
    </x-wirechat::button>
@elseif ($refused)
    <x-wirechat::button variant="plain" dusk="record-{{ $kind }}-button"
        aria-disabled="true" data-message="{{ __('wirechat::privacy.voice_refused') }}" x-on:click="$dispatch('wirechat-toast', { type: 'warning', message: $el.dataset.message })"
        aria-label="{{ __('wirechat::privacy.voice_refused') }}" title="{{ __('wirechat::privacy.voice_refused') }}"
        {{ $attributes->class('grid size-9 cursor-pointer place-items-center rounded-full text-zinc-600 outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 disabled:cursor-default disabled:opacity-40 aria-disabled:opacity-40 dark:text-zinc-300 dark:hover:bg-zinc-800') }}>
        {{ $slot }}
    </x-wirechat::button>
@else
    <x-wirechat::button variant="plain" dusk="record-{{ $kind }}-button"
        x-on:click="openRecorder('{{ $kind }}')" x-bind:disabled="busy()"
        aria-label="{{ $kind === 'video' ? __('wirechat::chat.recording.record_video') : __('wirechat::chat.recording.record_voice') }}" title="{{ $kind === 'video' ? __('wirechat::chat.recording.record_video') : __('wirechat::chat.recording.record_voice') }}"
        {{ $attributes->class('grid size-9 cursor-pointer place-items-center rounded-full text-zinc-600 outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 disabled:cursor-default disabled:opacity-40 aria-disabled:opacity-40 dark:text-zinc-300 dark:hover:bg-zinc-800') }}>
        {{ $slot }}
    </x-wirechat::button>
@endif
