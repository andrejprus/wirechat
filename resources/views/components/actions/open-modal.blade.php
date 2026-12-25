@props([
    'component',
    'conversation' => null,
    'widget' => false,
    'panel' => null,
    'arguments' => [],
])


<div
    {{ $attributes }}
    x-data
    x-on:click="Livewire.dispatch('openWirechatModal', {
        component: @js($component),
        arguments: @js(array_merge(['conversation' => $conversation, 'widget' => $widget, 'panel' => $panel], $arguments))
    })"
>
    {{ $slot }}
</div>
