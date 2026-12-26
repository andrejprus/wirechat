{{-- Header of a settings page: back to the settings list, and the page's name. --}}
@props(['title', 'titleId'])

<header class="sticky top-0 z-10 border-b border-zinc-200 bg-zinc-50/95 px-4 py-3 backdrop-blur dark:border-zinc-800 dark:bg-zinc-900/95">
    <div class="flex items-center gap-3">
        <button type="button" x-on:click="Livewire.dispatch('closeChatListDrawer')" class="inline-flex size-9 items-center justify-center rounded-full text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-100" aria-label="{{ __('wirechat::chats.settings.actions.back.label') }}">
            <x-wirechat::icons.chevron-left class="size-5" />
        </button>
        <h2 data-wc-dialog-title id="{{ $titleId }}" class="min-w-0 break-words text-left text-lg font-semibold" {{ $attributes->only('dusk') }}>
            {{ $title }}
        </h2>
    </div>
</header>
