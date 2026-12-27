{{-- Server rendered: these rows have no conversation the heartbeat could watch. --}}
@props(['status' => null])
@if ($status)
    <span {{ $attributes->class(['wc-status block min-w-0 truncate text-[13px]', 'text-zinc-600 dark:text-zinc-400' => ! $status['online']]) }} @if ($status['online']) data-online @endif>{{ $status['text'] }}</span>
@endif
