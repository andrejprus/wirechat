{{-- Listens for changes made by others and asks the component around it to render again. --}}
@props(['config' => null])

@if ($config)
    @include('wirechat::livewire.scripts')
    <span x-data="wirechatLive(@js($config))" wire:key="wirechat-live-{{ $config['conversation'] }}-{{ md5(implode(',', $config['scopes'])) }}" data-wirechat-live
        {{ $attributes->class('pointer-events-none absolute end-2 top-2 z-10 block') }}>
        <span wire:loading.delay wire:target="syncLiveState" role="status">
            <x-wirechat::loading-spin class="!size-4" />
        </span>
    </span>
@endif
