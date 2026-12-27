{{-- The type chips of a search. Needs `type` and `setType()` in the scope around it. --}}
<div {{ $attributes->class('flex gap-1 overflow-x-auto py-1') }} role="group">
    @foreach (['media', 'files', 'links', 'music', 'voice', 'gif'] as $kind)
        <x-wirechat::search.chip :glyph="$kind" dusk="search-type-{{ $kind }}" data-kind="{{ $kind }}" x-on:click="setType($el.dataset.kind)" x-bind:aria-pressed="(type === $el.dataset.kind).toString()">{{ __('wirechat::chat.search.'.$kind) }}</x-wirechat::search.chip>
    @endforeach
</div>
