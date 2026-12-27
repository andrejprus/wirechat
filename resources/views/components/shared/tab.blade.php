{{-- One kind of shared media, with how much of it there is. A kind without anything has no tab. --}}
@props(['kind', 'label', 'controls'])
<button type="button" role="tab" id="{{ $controls }}-{{ $kind }}" aria-controls="{{ $controls }}" dusk="shared-tab-{{ $kind }}" data-kind="{{ $kind }}"
    x-show="shows($el.dataset.kind)" x-on:click="select($el.dataset.kind)" x-bind:aria-selected="(tab === $el.dataset.kind).toString()" x-bind:tabindex="tab === $el.dataset.kind ? 0 : -1"
    {{ $attributes->class('flex min-h-12 shrink-0 cursor-pointer items-center gap-1.5 border-b-2 border-transparent px-3 text-sm whitespace-nowrap text-zinc-600 outline-hidden focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500 aria-selected:border-primary-500 aria-selected:font-semibold aria-selected:text-zinc-900 dark:text-zinc-400 dark:aria-selected:text-white') }}>
    <x-wirechat::glyph :name="$kind" class="me-0!" />
    <span>{{ $label }}</span>
    <span class="rounded-full bg-zinc-100 px-1.5 text-xs tabular-nums text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300" data-count="{{ $kind }}" x-text="count($el.dataset.count)"></span>
</button>
