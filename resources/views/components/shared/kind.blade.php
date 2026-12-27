{{-- A row of the info panel's block: one kind and how much there is. Opens the window on that kind. --}}
@props(['kind', 'label'])
<x-wirechat::info.row dusk="shared-kind-{{ $kind }}" data-kind="{{ $kind }}" x-cloak x-show="shows($el.dataset.kind)" x-on:click="open($event, $el.dataset.kind)" {{ $attributes }}>
    <x-wirechat::glyph :name="$kind" class="me-0! size-5!" />
    <span class="min-w-0 flex-1 truncate">{{ $label }}</span>
    <span class="text-sm tabular-nums text-zinc-500 dark:text-zinc-400" data-count="{{ $kind }}" x-text="count($el.dataset.count)"></span>
    <x-wirechat::glyph name="next" :mirror="true" class="me-0! text-zinc-400" />
</x-wirechat::info.row>
