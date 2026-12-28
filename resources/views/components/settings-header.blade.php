{{-- "close" is the event of the host the window is in: the list's drawer, the chat's drawer or the dialog. --}}
@props(['title', 'titleId', 'home' => false, 'icon' => null, 'close' => 'closeChatListDrawer'])

<header class="flex shrink-0 items-center gap-2 px-3 py-2.5">
    @unless ($home)
        <button type="button" dusk="settings-back" x-on:click="$wire.dispatch('{{ $close }}')"
            class="inline-flex size-10 shrink-0 items-center justify-center rounded-full text-zinc-600 hover:bg-zinc-200 dark:text-zinc-300 dark:hover:bg-zinc-800"
            aria-label="{{ __('wirechat::chats.settings.actions.back.label') }}">
            <x-wirechat::icons.chevron-left class="size-5 rtl:rotate-180" aria-hidden="true" />
        </button>
    @endunless
    @if ($icon)
        <x-wirechat::settings-icon :name="$icon" class="text-zinc-500 dark:text-zinc-400" />
    @endif
    <h2 data-wc-dialog-title id="{{ $titleId }}" @class(['min-w-0 flex-1 text-start text-lg leading-6 font-semibold wrap-anywhere', 'ps-1' => $home]) {{ $attributes->only('dusk') }}>
        {{ $title }}
    </h2>
    <button type="button" dusk="settings-close" x-on:click="$wire.dispatch('{{ $close }}', { force: true })"
        class="inline-flex size-10 shrink-0 items-center justify-center rounded-full text-zinc-600 hover:bg-zinc-200 dark:text-zinc-300 dark:hover:bg-zinc-800"
        aria-label="{{ __('wirechat::chats.settings.actions.close.label') }}">
        <x-wirechat::icons.x class="size-5" aria-hidden="true" />
    </button>
</header>
