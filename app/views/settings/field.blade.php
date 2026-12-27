{{-- One field of the profile form: label, control, hint and error. The control
     is chosen by the type that ProfileForm gave it. --}}
<div class="min-w-0" data-wc-field="{{ $field['name'] }}" {{ $field['error'] === '' ? '' : 'data-invalid' }}>
    @if ($field['type'] === 'email')
        <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
            <p class="text-sm font-semibold">{{ $field['label'] }}</p>
            <p class="min-w-0 text-sm text-zinc-600 dark:text-zinc-400" dir="auto">{{ $field['value'] }}</p>
        </div>
    @else
        <x-wirechat::label for="{{ $field['id'] }}" class="mb-1.5 block text-sm font-semibold">{{ $field['label'] }}</x-wirechat::label>
        @include('app::settings.fields.'.$field['type'])
        @if ($field['hint'])
            <p id="{{ $field['hintId'] }}" class="mt-1 text-xs text-zinc-600 dark:text-zinc-400">{{ $field['hint'] }}</p>
        @endif
        @if ($field['error'] !== '')
            <x-wirechat::field-error id="{{ $field['errorId'] }}" class="mt-1.5" x-init="revealError($el)">{{ $field['error'] }}</x-wirechat::field-error>
        @endif
    @endif
</div>
