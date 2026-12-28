{{-- The second lines of a person in a list: what they say about themselves and whether they are around. --}}
@props(['subtitle' => null, 'status' => null, 'textStatus' => null])

@if (filled($subtitle))
    <span class="block truncate text-sm text-gray-500 dark:text-gray-400">{{ $subtitle }}</span>
@endif
<x-wirechat::user-status :status="$textStatus" class="text-sm" />
<x-wirechat::person-status :status="$status" />
