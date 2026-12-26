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
    x-on:click="
    if ($event.detail > 0) $event.target.closest('button')?.focus({ preventScroll: true });
    Livewire.dispatch('openWirechatModal', {
        component: @js($component),
        modalAttributes: {
            widgetId: $el.closest('[data-wc-widget]')?.getAttribute('wire:id')
                ?? $el.closest('[data-wc-widget-owner]')?.dataset.wcWidgetOwner
        },
        arguments: @js(array_merge(['conversation' => $conversation, 'widget' => $widget, 'panel' => $panel], $arguments))
    })"
>
    {{ $slot }}
</div>
