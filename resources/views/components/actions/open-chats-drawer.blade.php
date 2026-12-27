@props([
    'component',
    'widget' => false,
    'panel' => null,
    'focusSetting' => null,
])

<div {{ $attributes }} x-data="wirechatActions"
    x-on:click="openChatListDrawer({
        component: @js($component),
        arguments: {
            widget: @js($widget),
            panel: @js($panel)
        }
    }, { focusSetting: @js($focusSetting) })">
    @once
        @include('wirechat::livewire.scripts')
    @endonce
    {{ $slot }}
</div>
