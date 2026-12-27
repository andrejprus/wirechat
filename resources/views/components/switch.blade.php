{{-- A button that shows an on/off setting. The state stays on the server. --}}
@props(['on' => false])

<button
    type="button"
    {{ $attributes->class('wc-switch relative h-6 w-11 shrink-0 rounded-full bg-zinc-300 transition disabled:cursor-not-allowed dark:bg-zinc-700') }}
    @style(['background-color: var(--wc-brand-primary)' => $on])
    aria-pressed="{{ $on ? 'true' : 'false' }}"
>
    <span class="absolute left-0 top-0.5 size-5 rounded-full bg-white shadow transition" @style(['transform: translateX(1.375rem)' => $on, 'transform: translateX(0.125rem)' => ! $on])></span>
</button>
