<div class="flex gap-x-1.5 items-baseline">
 @if ($prefix === 'none')
 @elseif ($prefix === 'you')
  <span class="shrink-0 text-[13px] text-zinc-600 dark:text-zinc-400">@lang('wirechat::chats.labels.you'):</span>
 @elseif ($prefix === 'sender')
  <span class="max-w-28 shrink-0 truncate text-[13px] text-zinc-600 dark:text-zinc-400">{{ $senderName }}:</span>
 @endif

 <p dusk="messagePreviewBody"
  @class([
   'min-w-0 truncate text-[13px]',
   'font-semibold text-black dark:text-white' => $showUnreadStatus && ! $belongsToAuth,
   'font-normal text-gray-600 dark:text-zinc-400' => ! ($showUnreadStatus && ! $belongsToAuth),
  ])>{{ $preview }}</p>

 @if ($showsReceipt)
  <x-wirechat::receipt :state="$receipt" :conversation="$conversation->id" :sent="$lastMessage->created_at" class="ml-auto self-center" />
 @endif

 <span dusk="messagePreviewTime"
  @class([
   'pl-1 text-xs shrink-0 tabular-nums', 'ml-auto' => ! $showsReceipt,
   'font-medium text-gray-800 dark:text-zinc-100' => $showUnreadStatus && ! $belongsToAuth,
   'font-normal text-gray-600 dark:text-zinc-400' => ! ($showUnreadStatus && ! $belongsToAuth),
  ])>{{ $previewTime }}</span>
</div>
