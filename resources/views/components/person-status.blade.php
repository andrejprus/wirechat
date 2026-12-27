{{-- Server rendered: these rows have no conversation the heartbeat could watch. --}}
@props(['status' => null])
@if ($status)
    <span {{ $attributes->class('block min-w-0 py-0.5 text-zinc-600 dark:text-zinc-400') }}>
        <span class="wc-status wc-status-person" @if ($status['online']) data-online @endif>{{ $status['text'] }}</span>
    </span>
@endif
