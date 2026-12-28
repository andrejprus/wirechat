{{-- Message, search and the overflow menu, shared by chat and group info. --}}
@props(['conversation', 'write' => true, 'search' => true, 'danger' => []])
<div x-data="wirechatInfoActions" data-conversation="{{ $conversation }}" {{ $attributes->class('mx-3 grid auto-cols-fr grid-flow-col gap-2') }}>
    @once
        @include('wirechat::livewire.scripts')
    @endonce
    @if ($write)
        <x-wirechat::info.action dusk="info-message" x-on:click="message()" :label="__('wirechat::chat.info.actions.message.label')">
            <svg aria-hidden="true" class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12M3 20.25l1.6-4.3A7.9 7.9 0 0 1 3 11.25C3 7.1 7.03 3.75 12 3.75s9 3.35 9 7.5-4.03 7.5-9 7.5a10 10 0 0 1-3.6-.66L3 20.25Z" /></svg>
        </x-wirechat::info.action>
    @endif
    @if ($search)
        <x-wirechat::info.action dusk="info-search" x-on:click="search()" :label="__('wirechat::chat.info.actions.search.label')">
            <svg aria-hidden="true" class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
        </x-wirechat::info.action>
    @endif
    @if (count($danger) === 1)
        @foreach ($danger as $item)
            <x-wirechat::info.action dusk="info-more-{{ $item['action'] }}" wire:click="{{ $item['action'] }}" wire:confirm="{{ $item['confirm'] }}" data-wc-danger class="!text-red-700 dark:!text-red-400" :label="$item['label']">
                <x-wirechat::glyph :name="$item['action']" class="me-0! size-5!" />
            </x-wirechat::info.action>
        @endforeach
    @elseif ($danger !== [])
        <x-wirechat::dropdown align="right">
            <x-slot name="trigger" class="w-full">
                <x-wirechat::info.action dusk="info-more" aria-haspopup="true" aria-expanded="false" x-bind:aria-expanded="open.toString()" :label="__('wirechat::chat.info.actions.more.label')">
                    <svg aria-hidden="true" class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" d="M5 12h.01M12 12h.01M19 12h.01" /></svg>
                </x-wirechat::info.action>
            </x-slot>
            <x-slot name="content">
                @foreach ($danger as $item)
                    <x-wirechat::dropdown-item dusk="info-more-{{ $item['action'] }}" wire:click="{{ $item['action'] }}" wire:confirm="{{ $item['confirm'] }}" data-wc-danger class="!text-red-700 dark:!text-red-400">
                        <x-wirechat::glyph :name="$item['action']" class="me-0!" />
                        {{ $item['label'] }}
                    </x-wirechat::dropdown-item>
                @endforeach
            </x-slot>
        </x-wirechat::dropdown>
    @endif
</div>
