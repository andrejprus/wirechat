{{-- The pencil or the check beside an editable field of an info panel. "label" names it. --}}
@props(['label', 'action' => 'edit', 'type' => 'button'])
<button type="{{ $type }}" aria-label="{{ $label }}" {{ $attributes->class([
    'grid size-10 shrink-0 cursor-pointer place-items-center rounded-full outline-hidden hover:bg-zinc-200/70 focus-visible:ring-2 focus-visible:ring-primary-500 dark:hover:bg-zinc-700',
    'text-zinc-600 dark:text-zinc-300' => $action === 'edit',
    'text-primary-700 dark:text-primary-300' => $action === 'save',
]) }}>
    @if ($action === 'save')
        <x-wirechat::icons.check class="size-5" />
    @else
        <x-wirechat::glyph name="edit" class="me-0!" />
    @endif
</button>
