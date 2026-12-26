@props([
    'component', 
    'conversation' => null,
    'widget' => false,
    'panel' => null
])

<div {{ $attributes }} x-data x-on:click="
    if ($event.detail > 0) $event.target.closest('button')?.focus({ preventScroll: true });
    const host = $el.closest('[data-wc-widget]')?.querySelector('[data-modal-type=ChatDrawer]')?.parentElement;
    const drawer = host && Livewire.find(host.getAttribute('wire:id'));
    const detail = {
        component: @js($component),
        arguments: {
            conversation: @js($conversation),
            widget: @js($widget),
            panel: @js($panel)
        }
    };
    if (drawer) drawer.$dispatchSelf('openChatDrawer', detail);
    else Livewire.dispatch('openChatDrawer', detail);
">

    {{ $slot }}
</div>
