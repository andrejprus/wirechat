{{-- A person's text status. It takes itself off the screen when its time is up. --}}
@props(['status' => null])
@if ($shownStatus)
    <span {{ $attributes->class('wc-user-status flex min-w-0 items-center gap-1 text-zinc-600 dark:text-zinc-400') }} data-wc-text-status
        wire:key="user-status-{{ md5($shownStatus['emoji'].'|'.$shownStatus['text'].'|'.$shownStatus['ends']) }}"
        @if ($statusLeft !== null) x-data="wirechatStatusExpiry" data-left="{{ $statusLeft }}" @endif>
        @if (filled($shownStatus['emoji']))
            <span class="shrink-0" aria-hidden="true">{{ $shownStatus['emoji'] }}</span>
        @endif
        <span class="min-w-0 truncate" dir="auto" title="{{ $shownStatus['text'] }}">{{ $shownStatus['text'] }}</span>
    </span>
@endif
