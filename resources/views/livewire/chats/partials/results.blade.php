@if ($this->windowStart !== null)
    @include('wirechat::livewire.chats.partials.load-newer-button')
@endif

@include('wirechat::livewire.chats.partials.list', ['wirechatRowsView' => 'wirechat::livewire.chats.partials.page'])

@if (count($conversations) === 0 && ! $canLoadMore && $this->windowStart === null)
    <div class="flex h-full min-h-40 w-full flex-col items-center justify-center pb-4" dusk="chats-empty-state">
        <x-wirechat::empty-state :icon="$emptyState['icon']"
            :title="$emptyState['title']"
            :hint="$emptyState['hint']" />
        @if ($searching && $this->panel()->hasMessageSearch())
            <x-wirechat::button variant="secondary" dusk="chats-search-messages" data-q="{{ $search }}" x-data x-on:click="$dispatch('wc-search-all', { q: $el.dataset.q })" class="min-h-11" icon="search">
                {{ __('wirechat::search.in_messages') }}
            </x-wirechat::button>
        @endif
    </div>
@endif

@island(name: 'conversation-more', always: true)
    @includeWhen($this->canLoadMore && ! $this->publishedLoadMore, 'wirechat::livewire.chats.partials.load-more-button')
@endisland
