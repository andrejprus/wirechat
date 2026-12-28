@props([
    'component',
    'widget' => false,
    'panel' => null,
    'focusSetting' => null,
    // A settings section opens in the window of all settings, with their list behind it.
    'withList' => false,
])

<div {{ $attributes }} x-data="wirechatActions"
    x-on:click="openChatListDrawer({
        component: @js($component),
        arguments: {
            widget: @js($widget),
            panel: @js($panel)
        }
    }, { focusSetting: @js($focusSetting), withList: @js($withList) })">
    @once
        @include('wirechat::livewire.scripts')
    @endonce
    {{ $slot }}
</div>
