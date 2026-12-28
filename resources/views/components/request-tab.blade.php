{{-- One of the two tabs of the message requests. --}}
@props(['tab', 'other', 'active', 'count', 'panelId', 'id', 'icon', 'iconMirror' => false])

<x-wirechat::button
    variant="plain"
    role="tab"
    x-ref="{{ $tab }}Tab"
    id="{{ $id }}"
    aria-controls="{{ $panelId }}"
    tabindex="{{ $active ? '0' : '-1' }}"
    x-on:keydown.arrow-left.prevent="selectTab('{{ $other }}')"
    x-on:keydown.arrow-right.prevent="selectTab('{{ $other }}')"
    wire:click="setActiveTab('{{ $tab }}')"
    dusk="{{ $tab }}-requests-tab"
    @class([
        'inline-flex min-h-10 items-center gap-2 border-b-2 text-sm font-medium transition',
        'border-zinc-900 text-zinc-900 dark:border-zinc-100 dark:text-zinc-100' => $active,
        'border-transparent text-zinc-500 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-100' => ! $active,
    ])
    aria-selected="{{ $active ? 'true' : 'false' }}" :icon="$icon" :icon-mirror="$iconMirror" icon-class="me-0!"
>
    <span>{{ __('wirechat::chats.requests.labels.'.$tab) }}</span>
    <span @class([
        'text-xs',
        'text-zinc-700 dark:text-zinc-300' => $active,
        'text-zinc-500 dark:text-zinc-400' => ! $active,
    ])>{{ $count }}</span>
</x-wirechat::button>
