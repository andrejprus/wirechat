{{-- The messages the signed-in user marked as important, newest first. --}}
<x-wirechat::settings-page id="{{ $this->wirechatElementId('important-messages') }}" :title="__('wirechat::chat.important.title')" :title-id="'wc-title-'.$this->getId()" close="closeChatDrawer">
    @include('wirechat::livewire.scripts')

    <div class="wc-settings-body">
    @if ($items === [])
        <x-wirechat::empty-state icon="star" dusk="important-empty" :title="__('wirechat::chat.important.empty')" />
    @else
        <ul x-data="wirechatImportant" data-conversation="{{ $conversation->getKey() }}" class="wc-settings-group divide-y divide-zinc-100 dark:divide-zinc-800">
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
                class="w-full cursor-pointer py-3 text-sm font-semibold text-primary-600 dark:text-primary-400">
                {{ __('wirechat::chat.important.more') }}
            </x-wirechat::button>
        @endif
    @endif
    </div>
</x-wirechat::settings-page>
