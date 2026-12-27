@props(['align' => 'right', 'width' => '48', 'contentClasses' => ''])


<div x-ref="button" class="relative" x-data="wirechatDropdown"
    @keydown.escape="escapeDropdown($event)" @click.outside="open = false" @close.stop="open = false">
    @once
        @include('wirechat::livewire.scripts')
    @endonce
    <div x-ref="trigger" {{ $trigger->attributes->class('flex items-center justify-center') }} @click="open = ! open">
        {{ $trigger }}
    </div>

    {{-- A late morph can run after Alpine released the scope. Never resolve window.open. --}}
    <div x-cloak x-show="$data.open === true"
            @if ($attributes->has('data-wc-message-menu'))
                tabindex="-1" @wc-open-message-menu="openMessageMenu($event)"
            @endif
            x-anchor="$refs.button"
            x-transition:enter="motion-safe:transition motion-safe:ease-out motion-safe:duration-200"
            x-transition:enter-start="motion-safe:opacity-0 motion-safe:scale-95"
            x-transition:enter-end="motion-safe:opacity-100 motion-safe:scale-100"
            x-transition:leave="motion-safe:transition motion-safe:ease-in motion-safe:duration-75"
            x-transition:leave-start="motion-safe:opacity-100 motion-safe:scale-100"
            x-transition:leave-end="motion-safe:opacity-0 motion-safe:scale-95"

            {{$attributes->merge(['class'=>"rounded-lg absolute z-50 mt-2 p-1  shadow-xs w-max min-w-48 max-w-[calc(100vw-2rem)] bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm overflow-hidden"])}}
            @click="selectItem($event)">
        <div>
            {{ $content }}
        </div>
    </div>
</div>
