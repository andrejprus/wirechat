{{-- One permission of a group: what it allows and the switch that saves it. --}}
@props(['label', 'model', 'helper' => null])

<li class="w-full flex items-center p-5">
    <span class="w-12">{{ $icon }}</span>

    <span class="w-full text-start">
        <h5 class="font-medium">{{ $label }}</h5>
        @if ($helper)
            <p>{{ $helper }}</p>
        @endif
    </span>

    <span class="w-12 flex">
        <x-wirechat::checkbox-switch aria-label="{{ $label }}" wire:model.live.debounce="{{ $model }}" />
    </span>
</li>
