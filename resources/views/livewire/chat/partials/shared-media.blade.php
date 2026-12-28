{{-- What was shared in the chat, at a glance in its info panel. Everything is one step further, in its own window. --}}
@if ($sharedEnabled)
    @include('wirechat::livewire.scripts')
    <x-wirechat::info.card x-data="wirechatSharedPreview" wire:ignore wire:key="wc-shared-{{ $conversation->getKey() }}" dusk="shared-media"
        data-url="{{ $sharedUrl }}" data-conversation="{{ $conversation->getKey() }}" data-panel="{{ $sharedPanel }}" data-widget="{{ $sharedWidget ? '1' : '' }}">
        <x-wirechat::info.row dusk="shared-open" x-on:click="open($event)" x-bind:disabled="nothing">
            <x-wirechat::glyph name="media" class="me-0! size-5!" />
            <span class="min-w-0 flex-1 truncate font-semibold">{{ __('wirechat::chat.search.shared') }}</span>
            <span class="text-sm tabular-nums text-zinc-500 dark:text-zinc-400" x-show="total" x-text="total" data-total></span>
            <x-wirechat::glyph name="next" :mirror="true" class="me-0! text-zinc-400" />
        </x-wirechat::info.row>

        <x-wirechat::shared.state type="loading" :label="__('wirechat::chat.accessibility.loading')" shape="line" :count="3" x-show="loading && !counts" class="py-3" />
        <x-wirechat::shared.state type="error" :label="__('wirechat::shared.failed')" x-show="failed" x-cloak class="py-3!" />
        <x-wirechat::shared.state type="empty" :label="__('wirechat::shared.nothing')" x-show="nothing" x-cloak class="py-3!" />

        <div x-show="recent.length" x-cloak class="grid grid-cols-4 gap-0.5 px-2 pb-1">
            <template x-for="item in recent" :key="item.id">
                <x-wirechat::shared.thumb dusk="shared-recent" class="rounded-md" />
            </template>
        </div>

        @foreach ($sharedTabs as $sharedTab)
            <x-wirechat::shared.kind :kind="$sharedTab['kind']" :label="$sharedTab['label']" />
        @endforeach
    </x-wirechat::info.card>
@endif
