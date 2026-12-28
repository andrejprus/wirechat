{{-- The found messages with their loading, empty, failed and last-page states.
     Needs the state of a search scope around it; the slot stands before anything is asked for. --}}
<div {{ $attributes->class('p-1') }}>
    <p x-show="countText()" x-text="countText()" role="status" dusk="search-count" class="px-3 pt-2 text-xs tabular-nums text-zinc-500 dark:text-zinc-400"></p>
    <div x-show="!searched && !loading">{{ $slot }}</div>
    <x-wirechat::shared.state type="loading" :label="__('wirechat::chat.search.title')" x-show="loading && !items.length && (!searched || more)" x-cloak />
    <x-wirechat::shared.state type="empty" :label="__('wirechat::chat.search.none')" icon="search" :hint="__('wirechat::search.messages_hint')" x-show="searched && !error && !more && !items.length" x-cloak dusk="search-empty" />
    <template x-for="(item, index) in items" :key="item.id"><x-wirechat::search-result /></template>
    <x-wirechat::shared.state type="error" :label="__('wirechat::shared.failed')" x-show="error" x-cloak dusk="search-error" />
    <div x-ref="more" x-show="more && !error" dusk="search-more" class="min-h-8 py-1">
        <div x-show="loading && items.length" x-cloak class="wc-delay-in"><x-wirechat::skeleton shape="rows" :count="1" /></div>
    </div>
    <p x-show="searched && !more && !loading && !error && items.length" x-cloak dusk="search-end" class="px-3 py-2 text-center text-xs text-zinc-400 dark:text-zinc-500">{{ __('wirechat::search.end') }}</p>
</div>
