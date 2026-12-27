{{-- What stands in place of a list: it is loading, it is empty, or it could not be read. --}}
@props(['type', 'label'])
<div data-state="{{ $type }}" role="{{ $type === 'error' ? 'alert' : 'status' }}" {{ $attributes->class('flex flex-col items-center gap-2 px-6 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400') }}>
    @if ($type === 'loading')
        <x-wirechat::loading-spin />
        <span class="sr-only">{{ $label }}</span>
    @else
        <x-wirechat::glyph :name="$type === 'error' ? 'info' : 'inbox'" class="me-0! size-8!" />
        <p class="wrap-anywhere">{{ $label }}</p>
    @endif
    @if ($type === 'error')
        <x-wirechat::button variant="secondary" x-on:click="retry()" dusk="shared-retry" class="min-h-11 gap-1">
            <x-wirechat::glyph name="reset" />{{ __('wirechat::shared.retry') }}
        </x-wirechat::button>
    @endif
</div>
