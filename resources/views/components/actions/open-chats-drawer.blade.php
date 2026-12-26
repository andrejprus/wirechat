@props([
    'component',
    'widget' => false,
    'panel' => null,
    'focusSetting' => null,
])

<div {{ $attributes }} x-data x-on:click="
    const host = $el.closest('[data-wc-widget]')?.querySelector('[data-modal-type=ChatListDrawer]')?.parentElement;
    const drawer = host && Livewire.find(host.getAttribute('wire:id'));
    const detail = {
        component: @js($component),
        @if($focusSetting)
        modalAttributes: { focusSetting: @js($focusSetting) },
        @endif
        arguments: {
            widget: @js($widget),
            panel: @js($panel)
        }
    };
    if (drawer) drawer.$dispatchSelf('openChatListDrawer', detail);
    else Livewire.dispatch('openChatListDrawer', detail);
">
    {{ $slot }}
</div>
