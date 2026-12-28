@props([
    'component',
    'conversation' => null,
    'widget' => false,
    'panel' => null,
    'arguments' => [],
    'wholeScreen' => false,
])


<div {{ $attributes }} x-data="wirechatActions"
    x-on:click="openWirechatModal($event, @js($component), @js(array_merge(['conversation' => $conversation, 'widget' => $widget, 'panel' => $panel], $arguments)), @js($wholeScreen))">
    @once
        @include('wirechat::livewire.scripts')
    @endonce
    {{ $slot }}
</div>
