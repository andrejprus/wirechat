{{-- Header of a page in the chat drawer: close, then the page's name. --}}
@props(['title', 'titleId'])

<section {{ $attributes->class('sticky top-0 z-10 flex items-center gap-3 bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] px-4 py-3') }}>
    <x-wirechat::button variant="plain" aria-label="{{ __('wirechat::chat.accessibility.close') }}" wire:click="$dispatch('closeChatDrawer')" class="cursor-pointer rounded-full p-1.5 transition-colors hover:bg-zinc-100 dark:hover:bg-zinc-800 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500">
        <x-wirechat::glyph name="x" bare class="size-5" stroke="1.8" />
    </x-wirechat::button>
    <h3 data-wc-dialog-title id="{{ $titleId }}" class="text-[15px] font-semibold">{{ $title }}</h3>
</section>
