{{-- The messages the signed-in user marked as important, newest first. --}}
<div id="{{ $this->wirechatElementId('important-messages') }}" class="flex min-h-full flex-col bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-secondary)]">
    <x-wirechat::info.header :title="__('wirechat::chat.important.title')" :title-id="'wc-title-'.$this->getId()" :back="true" />

    @include('wirechat::livewire.scripts')

    @if ($items === [])
        <p dusk="important-empty" class="px-6 py-10 text-center text-sm text-zinc-600 dark:text-zinc-400">{{ __('wirechat::chat.important.empty') }}</p>
    @else
        <ul x-data="wirechatImportant" data-conversation="{{ $conversation->getKey() }}" class="divide-y divide-zinc-100 dark:divide-zinc-800">
            @foreach ($items as $item)
                <li wire:key="important-{{ $item['id'] }}">
                    <x-wirechat::info.row dusk="important-item" data-message="{{ $item['id'] }}" x-on:click="show($event)" class="flex-col items-stretch! gap-0.5!">
                        <span class="flex items-baseline justify-between gap-3">
                            <span class="min-w-0 truncate text-sm font-semibold">{{ $item['sender'] }}</span>
                            <time datetime="{{ $item['sentAt'] }}" class="shrink-0 text-xs text-zinc-500 dark:text-zinc-400">{{ $item['date'] }}</time>
                        </span>
                        <span dir="auto" class="line-clamp-2 wrap-anywhere text-sm text-zinc-700 dark:text-zinc-300">{{ $item['text'] }}</span>
                    </x-wirechat::info.row>
                </li>
            @endforeach
        </ul>
        @if ($hasMore)
            <div wire:loading.delay wire:target="loadMore" class="w-full"><x-wirechat::skeleton shape="rows" :count="2" /></div>
            <x-wirechat::button icon="down" variant="plain" dusk="important-more" wire:click="loadMore" wire:loading.attr="disabled" wire:target="loadMore"
                class="cursor-pointer py-3 text-sm font-semibold text-primary-600 dark:text-primary-400">
                {{ __('wirechat::chat.important.more') }}
            </x-wirechat::button>
        @endif
    @endif
</div>
