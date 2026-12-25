{{-- The search field of a dialog, bound to the component's $search. --}}
@props(['label'])

<input
    {{ $attributes->class('wc-input w-full border-0 outline-hidden focus:outline-hidden rounded-lg focus:ring-0 hover:ring-0') }}
    type="search"
    aria-label="{{ $label }}"
    placeholder="{{ $label }}"
    wire:model.live.debounce="search"
    autocomplete="off"
>
