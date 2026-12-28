{{-- Shallow indentation: every byte of this row is sent once per loaded conversation. --}}
<li data-show-unread-status="{{ $row['showUnreadStatus'] ? '1' : '0' }}"
 id="{{ $this->wirechatElementId('conversation-'.$row['conversation']->id) }}"
 @if ($this->isWidget()) data-wc-row="conversation-{{ $row['conversation']->id }}" @endif
 wire:key="conversation-em-{{ $row['conversation']->id }}">
<x-wirechat::link data-wc-chat="{{ $row['conversation']->id }}"
 :tabindex="$row['useInternalChatNavigation'] ? '0' : null"
 :role="$row['useInternalChatNavigation'] ? 'button' : null"
 :dusk="$row['useInternalChatNavigation'] ? 'openChatWidgetButton' : null"
 :data-internal-chat-action="$row['useInternalChatNavigation'] ? 'true' : null"
 :@click="$row['useInternalChatNavigation'] ? '$dispatch(\'open-chat\',{conversation:'.json_encode($row['conversation']->id).'})' : null"
 :@keydown.enter="$row['useInternalChatNavigation'] ? '$dispatch(\'open-chat\',{conversation:'.json_encode($row['conversation']->id).'})' : null"
 :@keydown.space.prevent="$row['useInternalChatNavigation'] ? '$dispatch(\'open-chat\',{conversation:'.json_encode($row['conversation']->id).'})' : null"
 :wire:navigate="! $row['useInternalChatNavigation']"
 :href="$row['useInternalChatNavigation'] ? null : $row['chatRoute']"
 class="flex items-center gap-3 px-2 py-2.5 dark:hover:bg-[var(--wc-dark-secondary)]/60 hover:bg-[var(--wc-light-secondary)]/60 rounded-2xl transition-colors duration-150 relative w-full cursor-pointer outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500"
 ::class="String($wire.selectedConversationId) === $el.dataset.wcChat && 'wc-gradient-selected dark:bg-[var(--wc-dark-secondary)] bg-[var(--wc-light-secondary)]'">

 <div class="relative shrink-0">
  <x-wirechat::avatar wire:key="chatslist-key-{{ $row['conversation']->id }}" disappearing="{{ $row['conversation']->hasDisappearingTurnedOn() }}"
   group="{{ $row['conversation']->isGroup() }}"
   :src="$row['group'] ? $row['group']->coverImageUrl('small', $this->panel()) : $row['receiver']?->wirechat_avatar_url ?? null" class="w-12 h-12" />
  @if ($row['showOnline'])
   <span class="wc-online-dot" data-wc-online="{{ $row['conversation']->id }}" wire:ignore hidden></span>
  @endif
 </div>

 <div class="flex min-w-0 flex-1 items-center gap-2">
  <div class="relative min-w-0 flex-1 overflow-hidden leading-5">
   {{-- name --}}
   <div class="flex gap-1 mb-0.5 w-full items-center">
    <span class="truncate text-[15px] font-semibold text-zinc-900 dark:text-zinc-50">{{ $row['group'] ? $row['group']?->name : $row['receiver']?->wirechat_name }}</span>
    @if ($row['conversation']->isSelfConversation())
     <span class="text-[15px] font-medium dark:text-white">({{ __('wirechat::chats.labels.you') }})</span>
    @endif
    @include('wirechat::livewire.chats.partials.secret-mark')
    @if ($row['locked'] ?? false)
     <span dusk="chat-locked" role="img" aria-label="{{ __('wirechat::chat_lock.locked') }}" title="{{ __('wirechat::chat_lock.locked') }}" class="shrink-0 text-zinc-500 dark:text-zinc-400"><x-wirechat::glyph name="lock" bare class="size-3.5" /></span>
    @endif
    @if ($row['muted'])
     <span dusk="chat-muted" role="img" aria-label="{{ __('wirechat::chat.mute.muted') }}" title="{{ __('wirechat::chat.mute.muted') }}" class="shrink-0 text-zinc-500 dark:text-zinc-400"><x-wirechat::icons.bell-slash class="size-3.5" /></span>
    @endif
    @if ($row['owesReply'])
     <span dusk="chat-owes-reply" role="img" aria-label="{{ __('wirechat::chats.reply_marks.owed') }}" title="{{ __('wirechat::chats.reply_marks.owed') }}" class="shrink-0 text-primary-600 dark:text-primary-400"><x-wirechat::glyph name="chat" bare class="size-3.5" /></span>
    @endif
   </div>

   <x-wirechat::user-status :status="$row['status'] ?? null" class="text-xs" />

   @if ($row['waiting'] ?? false)
    <span dusk="chat-waiting" class="block truncate text-xs font-semibold text-primary-600 dark:text-primary-400">{{ __('wirechat::chats.waiting.marker') }}</span>
   @endif

   {{-- Replaces the preview while somebody is typing. --}}
   @if ($row['showTyping'])
    <span class="wc-typing block truncate text-[13px]" data-wc-typing="{{ $row['conversation']->id }}" data-wc-group="{{ $row['group'] ? 1 : 0 }}" wire:ignore hidden></span>
   @endif

   {{-- Filled by the browser, which alone holds unsent text. --}}
   @unless ($row['locked'] ?? false)
    <span class="wc-draft block truncate text-[13px] text-red-600 dark:text-red-400" data-wc-draft="{{ $row['conversation']->id }}" wire:ignore hidden></span>
   @endunless

   {{-- Message body --}}
   @if ($row['lastMessage'] != null)
    @include('wirechat::livewire.chats.partials.message-body', $row)
   @endif
  </div>

  {{-- Read status. Only shown if AUTH is not the owner of the message. --}}
  <div @class(['flex shrink-0 justify-end', 'min-w-2.5' => $this->panel()->hasUnreadIndicator()])>
  @if ($row['showUnreadStatus'])
   @if ($row['showsUnreadCount'])
    <div x-show="String($wire.selectedConversationId) !== String(@js($row['conversation']->getKey()))" dusk="unreadMessagesCount" class="flex shrink-0 flex-col items-end text-center">
     <span class="sr-only">{{ __('wirechat::chat.accessibility.unread_count') }}</span>
     <span class="wc-gradient inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-(--wc-primary-600) px-1.5 text-[11px] font-semibold leading-none tabular-nums text-white">{{ $row['unreadIndicatorCount'] }}</span>
    </div>
   @else
    <div x-show="String($wire.selectedConversationId) !== String(@js($row['conversation']->getKey()))" dusk="unreadMessagesDot" class="flex shrink-0 items-center">
     {{-- Dots icon --}}
     <span dusk="unreadDotItem" class="sr-only">{{ __('wirechat::chat.accessibility.unread_dot') }}</span>
     <x-wirechat::icons.grp-unread-dot class="bi bi-dot size-2.5 text-wc-brand" />
    </div>
   @endif
  @endif
  </div>
 </div>
</x-wirechat::link>
</li>
