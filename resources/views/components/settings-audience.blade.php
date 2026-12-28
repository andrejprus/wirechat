{{--
    Who is let through: one radio per choice. The arrow keys move between them,
    Enter or Space saves. Without a setting, the method takes the choice alone.
--}}
@props(['choices', 'selected', 'method', 'dusk', 'labelledby', 'describedby', 'setting' => null, 'labels' => [], 'hints' => []])

<div role="radiogroup" aria-labelledby="{{ $labelledby }}" aria-describedby="{{ $describedby }}" x-on:keydown="moveChoice($event)">
    @foreach ($choices as $choice)
        <button type="button" role="radio" aria-checked="{{ $selected === $choice ? 'true' : 'false' }}"
            tabindex="{{ $selected === $choice || ($loop->first && ! in_array($selected, $choices, true)) ? 0 : -1 }}"
            wire:key="{{ $dusk }}-{{ $choice }}"
            @if ($setting === null) wire:click="$call(@js($method), @js($choice))" @else wire:click="$call(@js($method), @js($setting), @js($choice))" @endif
            wire:loading.attr="disabled" wire:target="{{ $method }}"
            dusk="{{ $dusk }}-{{ $choice }}" class="wc-settings-row w-full cursor-pointer text-start">
            <span class="wc-settings-symbol bg-zinc-500"><x-wirechat::settings-icon :name="$choice" /></span>
            <span class="min-w-0 flex-1 wrap-anywhere">
                {{ $labels[$choice] ?? __('wirechat::presence.settings.'.$choice) }}
                @if ($choice === 'contacts')
                    <small>{{ $hints[$choice] ?? __('wirechat::presence.settings.contacts_hint') }}</small>
                @endif
            </span>
            <span class="relative grid size-5 shrink-0 place-items-center">
                <x-wirechat::settings-icon name="check" @class(['text-wc-brand', 'invisible' => $selected !== $choice]) />
                <span class="absolute inset-0 hidden"
                    @if ($setting === null) wire:target="{{ $method }}(@js($choice))" @else wire:target="{{ $method }}(@js($setting), @js($choice))" @endif
                    wire:loading.class.remove="hidden">
                    <x-wirechat::loading-spin class="bg-transparent" />
                </span>
            </span>
        </button>
    @endforeach
</div>
