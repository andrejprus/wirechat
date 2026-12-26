@props([
    'component',
    'widget' => false,
    'panel' => null,
    'focusSetting' => null,
])

<div {{ $attributes }} x-data x-on:click="Livewire.dispatch('openChatListDrawer', {
        component: @js($component),
        @if($focusSetting)
        modalAttributes: { focusSetting: @js($focusSetting) },
        @endif
        arguments: {
            widget: @js($widget),
            panel: @js($panel)
        }
    })">
    {{ $slot }}
</div>
