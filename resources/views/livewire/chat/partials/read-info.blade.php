{{-- Created only while the menu is open. --}}
<template x-if="open">
    <div x-data="wirechatReadInfo" x-show="line !== ''" x-on:click.stop wire:ignore dusk="read-info"
        data-today="{{ __('wirechat::chat.read_info.today') }}" data-yesterday="{{ __('wirechat::chat.read_info.yesterday') }}"
        data-on="{{ __('wirechat::chat.read_info.on') }}" data-read="{{ __('wirechat::chat.read_info.read') }}"
        data-seen="{{ __('wirechat::chat.read_info.seen_by') }}" class="border-t border-zinc-200 pt-1 text-xs text-zinc-500 dark:border-zinc-700 dark:text-zinc-400">
        <x-wirechat::button variant="plain" dusk="read-info-line" data-wc-unfolds x-on:click="toggle()" x-text="line" x-bind:aria-expanded="list.length ? expanded.toString() : null"
            class="block min-h-9 w-full cursor-pointer rounded-md px-3 py-1 text-start hover:bg-zinc-100 dark:hover:bg-zinc-800"></x-wirechat::button>
        <ul x-show="expanded" class="max-h-48 overflow-y-auto">
            <template x-for="(reader, index) in list" :key="index">
                <li dusk="seen-by" class="flex items-center gap-2 px-3 py-1">
                    <img x-show="reader.avatar" x-bind:src="reader.avatar || ''" alt="" class="size-6 shrink-0 rounded-full object-cover">
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm text-zinc-800 dark:text-zinc-100" x-text="reader.name"></span>
                        <span class="block" x-text="reader.time"></span>
                    </span>
                </li>
            </template>
        </ul>
    </div>
</template>
