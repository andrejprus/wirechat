@props([
    'value',
    'successMessage',
    'promptMessage',
])

@once
    @include('wirechat::livewire.scripts')
@endonce

<div {{ $attributes }} x-data="wirechatCopy"
    x-on:click.prevent.stop="copy(@js($value ?? ''), @js($successMessage), @js($promptMessage))">
    {{ $slot }}
</div>
