{{-- The type chips of a search. Needs `type` and `setType()` in the scope around it. --}}
<div {{ $attributes->class('flex gap-1 overflow-x-auto py-1') }} role="group">
    @foreach (['media', 'files', 'links', 'music', 'voice', 'gif'] as $kind)
        <button type="button" dusk="search-type-{{ $kind }}" data-kind="{{ $kind }}" x-on:click="setType($el.dataset.kind)" x-bind:aria-pressed="(type === $el.dataset.kind).toString()"
            class="wc-gradient-pressed min-h-8 shrink-0 cursor-pointer rounded-full border border-zinc-200 px-3 text-xs text-zinc-700 aria-pressed:border-primary-500 aria-pressed:bg-primary-500 aria-pressed:text-white dark:border-zinc-700 dark:text-zinc-300 dark:aria-pressed:text-white"><x-wirechat::glyph :name="$kind" />{{ __('wirechat::chat.search.'.$kind) }}</button>
    @endforeach
</div>
