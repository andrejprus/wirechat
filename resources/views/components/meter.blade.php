{{-- How full something is, from 0 to 100. Tones: accent (default), warning, danger. --}}
@props(['value', 'label', 'tone' => 'accent'])

<div {{ $attributes->class('h-2.5 w-full overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-800') }} role="meter" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $value }}" aria-label="{{ $label }}">
    <div @class([
        'h-full rounded-full',
        'bg-red-600 dark:bg-red-500' => $tone === 'danger',
        'bg-amber-500' => $tone === 'warning',
        'bg-primary-600 dark:bg-primary-400' => $tone === 'accent',
    ]) style="width: {{ min(100, max(0, $value)) }}%"></div>
</div>
