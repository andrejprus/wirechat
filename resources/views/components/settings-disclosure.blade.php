{{-- A setting with its current value; it opens its panel in place. Needs the wirechatPrivacy provider. --}}
@props(['name', 'icon', 'title', 'value', 'id'])

<div {{ $attributes }} data-wc-setting="{{ $icon }}" data-wc-screen="{{ $name }}" tabindex="-1">
    <button type="button" id="{{ $id }}-button" wire:ignore.self data-wc-disclosure="{{ $name }}" aria-expanded="false"
        aria-controls="{{ $id }}-panel" x-bind:aria-expanded="isOpen(@js($name))" x-on:click="toggle(@js($name))"
        class="wc-settings-row w-full cursor-pointer text-start">
        <span @class([
            'wc-settings-symbol',
            'bg-rose-600' => $icon === 'blocked',
            'bg-sky-600' => $icon === 'messages',
            'bg-violet-600' => $icon === 'voice-messages',
            'bg-emerald-600' => $icon === 'add-me',
            'bg-teal-600' => $icon === 'last-seen',
            'bg-blue-600' => $icon === 'profile-photo',
            'bg-indigo-600' => $icon === 'profile',
            'bg-amber-600' => $icon === 'forwarded-messages',
            'bg-pink-600' => $icon === 'marital-status',
        ])>
            <x-wirechat::settings-icon :name="$icon" />
        </span>
        <span class="min-w-0 flex-1 wrap-anywhere">
            <span id="{{ $id }}-title">{{ $title }}</span>
            <small data-wc-value>{{ $value }}</small>
        </span>
        <span class="shrink-0 text-zinc-400 transition-transform motion-reduce:transition-none" wire:ignore.self
            x-bind:class="isOpen(@js($name)) && 'rotate-90'">
            <x-wirechat::icons.chevron-right class="size-4" aria-hidden="true" />
        </span>
    </button>
    <div id="{{ $id }}-panel" role="region" aria-labelledby="{{ $id }}-button" wire:ignore.self
        x-show="isOpen(@js($name))" style="display: none;"
        class="space-y-3 border-t border-zinc-100 py-3 dark:border-zinc-800">
        {{ $slot }}
    </div>
</div>
