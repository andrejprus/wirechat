<div class="flex gap-x-1.5 items-baseline">
 {{-- Only show if AUTH is onwer of message --}}
 @if (($locked ?? false) || $lastMessage->isMembershipMessage())
 @elseif ($belongsToAuth)
  <span class="shrink-0 text-[13px] text-zinc-600 dark:text-zinc-400">@lang('wirechat::chats.labels.you'):</span>
 @elseif(!$belongsToAuth && $group !== null)
  <span class="max-w-28 shrink-0 truncate text-[13px] text-zinc-600 dark:text-zinc-400">{{ $lastMessage->sendable?->wirechat_name }}:</span>
 @endif

 <p dusk="messagePreviewBody"
  @class([
   'min-w-0 truncate text-[13px]',
   'font-semibold text-black dark:text-white' => $showUnreadStatus && ! $belongsToAuth,
   'font-normal text-gray-600 dark:text-zinc-400' => ! ($showUnreadStatus && ! $belongsToAuth),
  ])>{{ ($locked ?? false) ? __('wirechat::chat_lock.locked') : ($lastMessage->body != '' ? $lastMessage->body : ($lastMessage->isAttachment() ? ($attachmentLabel ?? null ?: '📎 '.__('wirechat::chats.labels.attachment')) : ($lastMessage->isMembershipMessage() ? $membershipLine : (isset($lastMessage->meta['service']) ? '📌 '.__('wirechat::chat.pins.line') : '')))) }}</p>

 @if (($receipt ?? null) && ! $lastMessage->isMembershipMessage())
  <x-wirechat::receipt :state="$receipt" :conversation="$conversation->id" :sent="$lastMessage->created_at" class="ml-auto self-center" />
 @endif

 <span dusk="messagePreviewTime"
  @class([
   'pl-1 text-xs shrink-0 tabular-nums', 'ml-auto' => ! ($receipt ?? null) || $lastMessage->isMembershipMessage(),
   'font-medium text-gray-800 dark:text-zinc-100' => $showUnreadStatus && ! $belongsToAuth,
   'font-normal text-gray-600 dark:text-zinc-400' => ! ($showUnreadStatus && ! $belongsToAuth),
  ])>{{ $previewTime }}</span>
</div>
