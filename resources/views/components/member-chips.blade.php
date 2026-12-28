{{-- The people selected so far, each with a button that removes them. --}}
@props([
    'members',
    'keyPrefix' => 'selected-member-',
    'removeHoverClass' => 'hover:bg-gray-200 dark:hover:bg-gray-600',
])

<ul style="-ms-overflow-style: none; scrollbar-width: none;" class="flex w-full overflow-x-auto gap-3">
    @foreach ($members ?? [] as $member)
        <x-wirechat::member-chip :member="$member" :remove-hover-class="$removeHoverClass"
            wire:key="{{ $keyPrefix }}{{ md5($member->getMorphClass()) }}-{{ $member->getKey() }}" />
    @endforeach
</ul>
