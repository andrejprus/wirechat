<div class="flex gap-x-1.5 items-baseline">

    {{-- Only show if AUTH is onwer of message --}}
    @if ($belongsToAuth)
        <span class="shrink-0 text-[13px] text-zinc-600 dark:text-zinc-400">
            @lang('wirechat::chats.labels.you'):
        </span>
    @elseif(!$belongsToAuth && $group !== null)
        <span class="max-w-28 shrink-0 truncate text-[13px] text-zinc-600 dark:text-zinc-400">
            {{ $lastMessage->sendable?->wirechat_name }}:
        </span>
    @endif

    <p
        dusk="messagePreviewBody"
        @class([
            'min-w-0 truncate text-[13px]',
            'font-semibold text-black dark:text-white' => $showUnreadStatus && ! $belongsToAuth,
            'font-normal text-gray-600 dark:text-zinc-400' => ! ($showUnreadStatus && ! $belongsToAuth),
        ])
    >
        {{ $lastMessage->body != '' ? $lastMessage->body : ($lastMessage->isAttachment() ? '📎 '.__('wirechat::chats.labels.attachment') : '') }}
    </p>

    <span
        dusk="messagePreviewTime"
        @class([
            'ml-auto pl-1 text-xs shrink-0 tabular-nums',
            'font-medium text-gray-800 dark:text-zinc-100' => $showUnreadStatus && ! $belongsToAuth,
            'font-normal text-gray-600 dark:text-zinc-400' => ! ($showUnreadStatus && ! $belongsToAuth),
        ])
    >
        @if ($lastMessage->created_at->diffInMinutes(now()) < 1)
          @lang('wirechat::chats.labels.now')
        @else
            {{ $lastMessage->created_at->shortAbsoluteDiffForHumans() }}
        @endif
    </span>


</div>
