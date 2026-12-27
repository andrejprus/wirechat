{{-- Photo, name and member count as everyone else sees them. --}}
<div @dusk="non_editable_group_information_section" class="flex min-w-0 flex-col items-center px-4 pb-1 text-center">
    <x-wirechat::avatar group :src="$cover_url" class="size-28" />
    <h4 dusk="group_name" class="mt-3 max-w-full wrap-anywhere whitespace-pre-line text-xl font-semibold dark:text-white">{{ $storedDetails['name'] ?? '' }}</h4>
    <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('wirechat::chat.group.info.labels.members') }} {{ $totalParticipants }}</p>
</div>
