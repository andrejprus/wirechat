{{-- A selected person with a button that calls toggleMember() to remove them. --}}
@props([
    'member',
    'removeHoverClass' => 'hover:bg-gray-200 dark:hover:bg-gray-600',
])

<li {{ $attributes->class('flex items-center text-nowrap min-w-fit px-2 py-1 text-sm font-medium text-gray-800 bg-[var(--wc-light-secondary)] rounded-sm dark:bg-[var(--wc-dark-secondary)] dark:text-gray-300') }}>
    {{ $member->wirechat_name }}
    <button type="button"
        wire:click="toggleMember(@js((string) $member->getKey()), @js($member->getMorphClass()))"
        aria-label="{{ __('wirechat::chat.accessibility.remove_member', ['member' => $member->wirechat_name]) }}"
        @class(['relative after:absolute after:-inset-1 flex items-center p-1 ms-2 text-sm text-gray-400 bg-transparent rounded-xs hover:text-gray-900 dark:hover:text-gray-300', $removeHoverClass])>
        <svg class="w-2 h-2" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 14 14">
            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" />
        </svg>
    </button>
</li>
