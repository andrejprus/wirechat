{{-- Header of a modal window: close, the window's name, and a spacer that keeps the name centred. --}}
@props(['title', 'titleId', 'focusTitle' => false])

<div class="flex items-center justify-between gap-4">
    <x-wirechat::button variant="plain" aria-label="{{ __('wirechat::chat.accessibility.close') }}" x-on:click="Livewire.dispatch('closeWirechatModal')" class="rounded-full p-2 text-zinc-500 transition hover:bg-[var(--wc-light-secondary)] dark:hover:bg-[var(--wc-dark-secondary)]">
        <x-wirechat::glyph name="x" bare class="h-6 w-6" stroke="1.8" />
    </x-wirechat::button>
    <h3 data-wc-dialog-title id="{{ $titleId }}" @if ($focusTitle)autofocus tabindex="-1"@endif @class(['text-lg font-semibold', 'focus:outline-hidden' => $focusTitle])>{{ $title }}</h3>
    <span class="w-10"></span>
</div>
