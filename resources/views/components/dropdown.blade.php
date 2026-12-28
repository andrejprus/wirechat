{{-- "match-trigger" hangs the menu from its trigger, as wide as the trigger and with no gap. --}}
@props(['align' => 'right', 'width' => '48', 'contentClasses' => '', 'matchTrigger' => false])


<div x-ref="button" class="relative" x-data="wirechatDropdown"
    @keydown.escape="escapeDropdown($event)" @click.outside="open = false" @close.stop="open = false">
    @once
        @include('wirechat::livewire.scripts')
    @endonce
    <div x-ref="trigger" {{ $trigger->attributes->class('flex items-center justify-center') }} @click="toggle()">
        {{ $trigger }}
    </div>

    {{-- A late morph can run after Alpine released the scope. Never resolve window.open. --}}
    <div x-cloak x-show="$data.open === true"
            @if ($attributes->has('data-wc-message-menu'))
                tabindex="-1" @wc-open-message-menu="openMessageMenu($event)"
            @endif
            @if ($matchTrigger)
                data-wc-attached x-anchor.bottom-start="$refs.button" x-effect="markSide"
            @else
                x-anchor="$refs.button"
            @endif
            {{ $attributes->class([
                'wc-dropdown-panel wc-popup absolute z-50 origin-top border-zinc-200 bg-white p-1 wc-shadow-raised dark:border-zinc-700 dark:bg-zinc-900',
                'mt-2 w-max max-w-[calc(100vw-2rem)] min-w-48 rounded-xl border' => ! $matchTrigger,
                'w-full' => $matchTrigger,
            ]) }}
            @click="selectItem($event)">
        <div>
            {{ $content }}
        </div>
    </div>
</div>
