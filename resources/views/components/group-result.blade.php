@props(['group'])

<x-wirechat::avatar group :src="$group['cover']" class="w-10 h-10" />

<span class="block min-w-0 flex-1">
    <span class="block truncate group-hover:underline">{{ $group['name'] ?: __('wirechat::chat.group.join.lobby.labels.default_group_name') }}</span>
    @if ($group['members'] !== null)
        <span class="block truncate text-sm text-gray-500 dark:text-gray-400">{{ trans_choice('wirechat::chat.group.join.lobby.labels.members_count', $group['members'], ['count' => $group['members']]) }}</span>
    @endif
</span>

@unless ($group['member'])
    <x-wirechat::badge>{{ __('wirechat::new.chat.groups.public') }}</x-wirechat::badge>
@endunless
