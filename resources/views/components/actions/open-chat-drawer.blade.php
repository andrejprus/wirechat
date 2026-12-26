@props([
    'component', 
    'conversation' => null,
    'widget' => false,
    'panel' => null
])

<div {{ $attributes }} x-data="wirechatActions"
    x-on:click="openChatDrawer($event, {
        component: @js($component),
        arguments: {
            conversation: @js($conversation),
            widget: @js($widget),
            panel: @js($panel)
        }
    })">
    @once
        @include('wirechat::livewire.scripts')
    @endonce
    {{ $slot }}
</div>
