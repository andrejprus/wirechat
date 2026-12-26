@props([
    'component',
    'widget' => false,
    'panel' => null,
    'focusSetting' => null,
])

<div {{ $attributes }} x-data="wirechatActions"
    x-on:click="openChatListDrawer({
        component: @js($component),
        @if($focusSetting)
        modalAttributes: { focusSetting: @js($focusSetting) },
        @endif
        arguments: {
            widget: @js($widget),
            panel: @js($panel)
        }
    })">
    @once
        @include('wirechat::livewire.scripts')
    @endonce
    {{ $slot }}
</div>
