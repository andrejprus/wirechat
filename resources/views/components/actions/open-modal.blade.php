@props([
    'component',
    'conversation' => null,
    'widget' => false,
    'panel' => null,
    'arguments' => [],
])


<div {{ $attributes }} x-data="wirechatActions"
    x-on:click="openWirechatModal($event, @js($component), @js(array_merge(['conversation' => $conversation, 'widget' => $widget, 'panel' => $panel], $arguments)))">
    @once
        @include('wirechat::livewire.scripts')
    @endonce
    {{ $slot }}
</div>
