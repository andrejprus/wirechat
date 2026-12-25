{{-- Header of the past and banned member lists: back, the list's name and its search. --}}
@props(['title', 'titleId', 'searchLabel'])

<header class="sticky top-0 bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] z-10 p-2">
    <div class="flex items-center pb-2">
        <x-wirechat::actions.close-modal>
            <button type="button" aria-label="{{ __('wirechat::chat.accessibility.back') }}" class="p-2 ml-0 text-gray-600 hover:bg-[var(--wc-light-secondary)] dark:hover:bg-[var(--wc-dark-secondary)] dark:hover:text-white rounded-full hover:text-gray-800">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                </svg>
            </button>
        </x-wirechat::actions.close-modal>

        <h3 data-wc-dialog-title id="{{ $titleId }}" class="text-sm mx-auto font-semibold">{{ $title }}</h3><span class="size-9 shrink-0" aria-hidden="true"></span>
    </div>

    <section class="flex flex-wrap items-center px-0 border-b border-zinc-200 dark:border-zinc-700">
        <x-wirechat::search-input :label="$searchLabel"
            class="p-1 w-auto dark:bg-none dark:bg-transparent bg-none" />
    </section>
</header>
