{{-- Header of the past and banned member lists: back, the list's name and its search. --}}
@props(['title', 'titleId', 'searchLabel'])

<header class="sticky top-0 bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] z-10 p-2">
    <div class="flex items-center pb-2">
        <x-wirechat::actions.close-modal>
            <x-wirechat::back-button />
        </x-wirechat::actions.close-modal>

        <h3 data-wc-dialog-title id="{{ $titleId }}" class="text-sm mx-auto font-semibold">{{ $title }}</h3><span class="size-9 shrink-0" aria-hidden="true"></span>
    </div>

    <section class="flex flex-wrap items-center px-0 border-b border-zinc-200 dark:border-zinc-700">
        <x-wirechat::search-input :label="$searchLabel"
            class="p-1 w-auto dark:bg-none dark:bg-transparent bg-none" />
    </section>
</header>
