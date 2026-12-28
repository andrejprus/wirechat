{{-- What the viewer's chat with a member of a list is like. --}}
@if ($state['muted'] ?? false)
    <span role="img" class="shrink-0 text-zinc-500 dark:text-zinc-400" aria-label="{{ __('wirechat::chat.mute.muted') }}" title="{{ __('wirechat::chat.mute.muted') }}"><x-wirechat::glyph name="bell-off" bare class="size-4" /></span>
@endif
@if ($state['archived'] ?? false)
    <span role="img" class="shrink-0 text-amber-600 dark:text-amber-400" aria-label="{{ __('wirechat::lists.filter_archived') }}" title="{{ __('wirechat::lists.filter_archived') }}"><x-wirechat::glyph name="archive" bare class="size-4" /></span>
@endif
@if (($state['unread'] ?? 0) > 0)
    <span class="wc-gradient inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-(--wc-primary-600) px-1.5 text-[11px] font-semibold leading-none tabular-nums text-white">{{ $state['unread'] }}</span>
@endif
