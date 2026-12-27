@props([
    'value',
    'successMessage',
    'promptMessage',
])

@once
    @include('wirechat::livewire.scripts')
@endonce

{{-- Alpine caches expressions by their source. Keep per-message text in the row, including its original line endings. --}}
<div {{ $attributes }} x-data="wirechatCopy"
    data-wc-copy-value='@json($value ?? "")'
    data-wc-copy-success="{{ $successMessage }}"
    data-wc-copy-prompt="{{ $promptMessage }}"
    x-on:click.prevent.stop="copy(JSON.parse($el.dataset.wcCopyValue), $el.dataset.wcCopySuccess, $el.dataset.wcCopyPrompt)">
    {{ $slot }}
</div>
