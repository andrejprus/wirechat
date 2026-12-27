
<div dusk="message-file-attachment" @class([
    'grid w-72 max-w-full grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-3 overflow-hidden rounded-xl p-3 sm:w-[26rem]',
    'bg-black/10' => $usesSolidOutgoingTone,
    'bg-white/30 dark:bg-zinc-900/10' => ! $usesSolidOutgoingTone,
])>
    <span
        @class([
            'relative grid h-12 w-12 shrink-0 place-items-center',
            'text-white/80' => $usesSolidOutgoingTone,
            'text-zinc-500 dark:text-zinc-500/80' => ! $usesSolidOutgoingTone,
        ])
    >
        <x-wirechat::icons.document-solid class="h-10 w-10" />
        <span dusk="message-file-extension"
            @class([
                'absolute inset-x-0 top-1/2 -translate-y-[12%] text-center text-[8px] font-bold leading-none',
                'text-zinc-700' => $usesSolidOutgoingTone,
                'text-white' => ! $usesSolidOutgoingTone,
            ])>
            {{ $fileIconExtension }}
        </span>
    </span>

    <div class="min-w-0">
        <p @class([
            'truncate text-sm font-medium',
            'text-white' => $usesSolidOutgoingTone,
            'text-zinc-900 dark:text-zinc-100' => ! $usesSolidOutgoingTone,
        ])>
            {{ $attachment->original_name }}
        </p>

        <p dusk="message-file-meta"
            @class([
                'mt-1 flex items-center gap-1.5 text-xs font-medium uppercase leading-none',
                'text-white/80' => $usesSolidOutgoingTone,
                'text-zinc-600 dark:text-zinc-300' => ! $usesSolidOutgoingTone,
            ])>
            <span>{{ $fileExtension }}</span>

            @if ($attachment->formatted_size)
                <span aria-hidden="true">&middot;</span>
                <span>{{ $attachment->formatted_size }}</span>
            @endif
        </p>
    </div>

    <x-wirechat::button
        variant="plain"
        wire:loading.attr="disabled"
        aria-label="{{ __('wirechat::chat.accessibility.download', ['file' => $attachment->original_name]) }}"
        data-wc-file-token="{{ encrypt($attachment->id) }}"
        wire:click="download($event.currentTarget.dataset.wcFileToken)"
        @class([
            'grid shrink-0 place-items-center rounded-full border p-2 transition-colors disabled:cursor-progress',
            'border-white/30 text-white/85 hover:text-white' => $usesSolidOutgoingTone,
            'border-zinc-800/20 text-gray-500/90 hover:text-[var(--wc-brand-primary)] dark:border-zinc-500/70 dark:border-zinc-300/40 dark:text-gray-400/90 dark:hover:text-[var(--wc-brand-primary)]/90' => ! $usesSolidOutgoingTone,
        ])
    >
     
    <x-wirechat::icons.download-arrow class="size-6 stroke-[0.8]" />

    </x-wirechat::button>
</div>
