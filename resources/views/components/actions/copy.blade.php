@props([
    'value',
    'successMessage',
    'promptMessage',
])

@once
    @include('wirechat::livewire.scripts')
@endonce

<div {{ $attributes }} x-data="wirechatCopy"
    data-wc-copy-value='@json($value ?? "")'
    data-wc-copy-success="{{ $successMessage }}"
    data-wc-copy-prompt="{{ $promptMessage }}"
    x-on:click.prevent.stop="copy(JSON.parse($el.dataset.wcCopyValue), $el.dataset.wcCopySuccess, $el.dataset.wcCopyPrompt)">
    {{ $slot }}
</div>
