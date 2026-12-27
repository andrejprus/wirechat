@props([
    'previousMessage' => null,
    'message' => null,
    'nextMessage' => null,
    'belongsToAuth' => false,
    'hasSolidColorTone' => false,
    'receipt' => null,
    'conversationId' => null,
    'bare' => false,
])


<div
    dusk="message-attachment-shell"
    @class([
        'wc-attachment inline-flex max-w-full flex-col overflow-hidden',
        'rounded-2xl p-1',
        'wc-bare' => $bare,
        'wc-shadow' => ! $bare,
        'wc-primary-tone-bg' => $belongsToAuth && ! $bare,
        'bg-zinc-200/70 dark:bg-zinc-700/70' => ! $belongsToAuth && ! $bare,

    ])
>
    {{ $slot }}

    @if (trim((string) ($message?->body ?? '')) === '')
        <div @class(['wc-meta flex items-center justify-end gap-1 px-1.5 my-2 text-[11px] leading-none'])>
            <span dusk="message-attachment-time" data-wirechat-timestamp="{{ $message?->created_at?->toIso8601String() }}"
                @class([
                    'text-white/90' => $belongsToAuth && $hasSolidColorTone,
                    'text-zinc-800 dark:text-white/90' => $belongsToAuth && ! $hasSolidColorTone,
                    'text-zinc-600 dark:text-zinc-300' => ! $belongsToAuth,
                ])>{{ \Wirechat\Wirechat\Support\ViewerTime::clock($message?->created_at) }}</span>
            @if ($receipt)
                <x-wirechat::receipt :state="$receipt" :conversation="$conversationId" :sent="$message->created_at" @class(['wc-receipt-solid' => $hasSolidColorTone]) />
            @endif
        </div>
    @endif
</div>
