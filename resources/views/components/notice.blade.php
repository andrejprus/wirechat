{{-- The outcome of an action, or something to mind. Tones: success (default), warning, danger. --}}
@props(['tone' => 'success', 'icon' => 'check'])

<div {{ $attributes->merge(['role' => $tone === 'success' ? 'status' : 'alert'])->class([
    'flex min-w-0 items-start gap-2 rounded-lg border px-3 py-2.5 text-sm wrap-anywhere',
    match ($tone) {
        'danger' => 'border-red-300 bg-red-50 text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200',
        'warning' => 'border-amber-300 bg-amber-50 text-amber-900 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-100',
        default => 'border-emerald-300 bg-emerald-50 text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-100',
    },
]) }}><x-wirechat::glyph :name="$icon" /><div class="min-w-0">{{ $slot }}</div></div>
