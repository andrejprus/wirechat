{{-- Opens the viewer's status, and shows the one in use. --}}
@props(['status' => null, 'widget' => false, 'panel'])
<x-wirechat::actions.open-chats-drawer component="wirechat.chats.status" :widget="$widget" :panel="$panel" x-on:wc-status-ended="$wire.$refresh()" {{ $attributes }}>
    <x-wirechat::button variant="secondary" size="sm" dusk="set-status" class="max-w-full min-w-0">
        @if ($status)
            <x-wirechat::user-status :status="$status" />
        @else
            <x-wirechat::glyph name="smile" bare class="size-4 shrink-0 text-amber-600 dark:text-amber-400" />
            <span>{{ __('wirechat::status.set') }}</span>
        @endif
    </x-wirechat::button>
</x-wirechat::actions.open-chats-drawer>
