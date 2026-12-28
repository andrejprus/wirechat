@props(['name'])

<div {{ $attributes->class('wc-settings-row flex-wrap justify-end') }}>
    <span class="wc-settings-symbol bg-zinc-500"><x-wirechat::settings-icon name="person" /></span>
    <span class="min-w-28 flex-1 truncate" dir="auto">{{ $name }}</span>
    {{ $slot }}
</div>
