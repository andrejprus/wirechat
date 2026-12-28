{{-- A slider over fixed choices with a button under each stop. `fallback` is the choice with no limit, shown as infinity. --}}
@props(['model', 'key', 'label', 'keys', 'options', 'index', 'selected', 'fallback'])

<div class="mt-3 flex w-full flex-col items-center">
    <div class="w-full">
        {{-- syncPreset sets the property, not the attribute: it moves a thumb the user has already dragged. --}}
        <x-wirechat::input
            wire:key="{{ $key }}"
            aria-label="{{ $label }}"
            type="range"
            min="0"
            max="{{ count($keys) - 1 }}"
            step="1"
            value="{{ $index === false ? count($keys) - 1 : $index }}"
            x-data="wirechatPreset(JSON.parse($el.dataset.keys))"
            data-keys="{{ json_encode(array_values($keys)) }}"
            x-effect="syncPreset($el, $wire.{{ $model }})"
            x-on:change="$wire.set('{{ $model }}', keys[$el.value] ?? '{{ $fallback }}')"
            class="wc-range-zinc mx-auto w-full"
        />
    </div>

    <div class="relative mt-2 h-9 w-full text-xs">
        @foreach ($options as $value => $text)
            <x-wirechat::button variant="plain" wire:click="$set('{{ $model }}', '{{ $value }}')"
                @class(['absolute top-0 flex flex-col gap-1 transition cursor-pointer', 'items-start' => $loop->first, 'items-center' => ! $loop->first, 'font-medium text-[var(--primary-600)] dark:text-[var(--primary-400)]' => (string) $selected === (string) $value, 'text-zinc-600 dark:text-zinc-300' => (string) $selected !== (string) $value])
                style="left: calc(0.5rem + (100% - 1rem) * {{ $loop->index / ($loop->count - 1) }}); transform: translateX({{ $loop->first ? '-0.125rem' : '-50%' }});">
                <span class="leading-4 text-zinc-500 dark:text-zinc-400">|</span>
                @if ((string) $value === $fallback) <x-wirechat::icons.infinite class="size-3" /><span class="sr-only">{{ $text }}</span> @else {{ $text }} @endif
            </x-wirechat::button>
        @endforeach
    </div>
</div>
