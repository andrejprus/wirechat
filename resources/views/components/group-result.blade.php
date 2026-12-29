@props(['group'])

<x-wirechat::avatar group :src="$group['cover']" class="w-10 h-10" />

<span class="block min-w-0 flex-1">
    <span class="block truncate group-hover:underline">{{ $group['name'] ?: __('wirechat::chat.group.join.lobby.labels.default_group_name') }}</span>
    @if ($group['members'] !== null)
        <span class="block truncate text-sm text-gray-500 dark:text-gray-400">{{ trans_choice('wirechat::chat.group.join.lobby.labels.members_count', $group['members'], ['count' => $group['members']]) }}</span>
    @endif
</span>

@if ($group['locked'] ?? false)
    <span role="img" aria-label="{{ __('wirechat::chat_lock.locked') }}" title="{{ __('wirechat::chat_lock.locked') }}" class="shrink-0 text-zinc-500 dark:text-zinc-400"><x-wirechat::glyph name="lock" bare class="size-3.5" /></span>
@endif

@unless ($group['member'])
    <x-wirechat::badge>{{ __('wirechat::new.chat.groups.public') }}</x-wirechat::badge>
@endunless
