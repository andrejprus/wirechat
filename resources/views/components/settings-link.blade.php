@props(['label', 'description', 'icon', 'keywords' => '', 'tone' => null])

<button type="button" {{ $attributes->class('wc-settings-row') }}
    data-wc-search="{{ $label }} {{ $keywords }}">
    <span @class([
        'wc-settings-symbol',
        'bg-rose-500' => ($tone ?? $icon) === 'bell',
        'bg-teal-600' => ($tone ?? $icon) === 'lock',
        'bg-blue-500' => ($tone ?? $icon) === 'edit',
        'bg-emerald-600' => ($tone ?? $icon) === 'messages',
        'bg-orange-600' => ($tone ?? $icon) === 'calendar',
    ])>
        <x-wirechat::settings-icon :name="$icon" />
    </span>
    <span class="min-w-0 flex-1">
        {{ $label }}
        <small>{{ $description }}</small>
    </span>
    <x-wirechat::icons.chevron-right class="size-4 shrink-0 text-zinc-400" />
</button>
