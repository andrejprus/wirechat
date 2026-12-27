{{-- What stands in place of a list: it is loading, it is empty, or it could not be read. --}}
@props(['type', 'label'])
@if ($type === 'error')
    <x-wirechat::error-state size="inline" :text="$label" data-state="error" role="alert" {{ $attributes }}>
        <x-wirechat::button variant="plain" icon="reset" x-on:click="retry()" dusk="shared-retry" class="wc-error-action wc-gradient-neutral">{{ __('wirechat::shared.retry') }}</x-wirechat::button>
    </x-wirechat::error-state>
@else
    <div data-state="{{ $type }}" role="status" {{ $attributes->class('flex flex-col items-center gap-2 px-6 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400') }}>
        @if ($type === 'loading')
            <x-wirechat::loading-spin />
            <span class="sr-only">{{ $label }}</span>
        @else
            <x-wirechat::glyph name="inbox" class="me-0! size-8!" />
            <p class="wrap-anywhere">{{ $label }}</p>
        @endif
    </div>
@endif
