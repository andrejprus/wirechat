{{-- An icon-only control of a shared media row: a link when the tag is "a". Its label is its name and tooltip. --}}
@props(['glyph', 'label', 'tag' => 'button', 'mirror' => false])
<{{ $tag }} @if ($tag === 'button') type="button" @endif aria-label="{{ $label }}" title="{{ $label }}"
    {{ $attributes->class('grid size-11 shrink-0 cursor-pointer place-items-center rounded-full text-zinc-600 outline-hidden transition-colors hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-zinc-300 dark:hover:bg-zinc-800') }}>
    <x-wirechat::glyph :name="$glyph" :mirror="$mirror" class="me-0! size-5!" />
</{{ $tag }}>
