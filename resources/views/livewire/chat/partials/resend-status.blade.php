{{-- A message that got no answer goes again by itself. Inside the composer's Alpine scope. --}}
<div x-cloak x-show="resending" role="status" dusk="resend-waiting"
    class="flex w-full items-center justify-between gap-3 px-2 text-sm text-zinc-600 dark:text-zinc-300">
    <span class="flex min-w-0 items-center gap-2">
        <x-wirechat::icons.sending-clock />
        <span>{{ __('wirechat::presence.resend.waiting') }}</span>
    </span>
    <x-wirechat::button icon="x" variant="link" dusk="resend-cancel" x-on:click="resending = false" class="shrink-0">
        {{ __('wirechat::presence.resend.cancel') }}
    </x-wirechat::button>
</div>
