{{-- What stands in place of a list: it is loading, it is empty, or it could not be read. --}}
@props(['type', 'label', 'shape' => 'rows', 'count' => 3, 'icon' => 'inbox', 'hint' => null, 'compact' => false])
@if ($type === 'error')
    <x-wirechat::error-state size="inline" :text="$label" data-state="error" role="alert" {{ $attributes }}>
        <x-wirechat::button variant="plain" icon="reset" x-on:click="retry()" dusk="shared-retry" class="wc-error-action wc-gradient-neutral">{{ __('wirechat::shared.retry') }}</x-wirechat::button>
    </x-wirechat::error-state>
@elseif ($type === 'loading')
    <div data-state="loading" role="status" {{ $attributes->class('wc-delay-in w-full') }}>
        <span class="sr-only">{{ $label }}</span>
        <x-wirechat::skeleton :shape="$shape" :count="$count" :announce="false" />
    </div>
@else
    <x-wirechat::empty-state :icon="$icon" :title="$label" :hint="$hint" :compact="$compact" data-state="{{ $type }}" role="status" {{ $attributes }} />
@endif
