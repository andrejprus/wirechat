{{-- A person who is no longer in the group. The slot says more about them; `action` sits at the end. --}}
@props(['member'])

<li {{ $attributes->class('py-4') }}>
    <div class="flex items-start gap-3">
        <x-wirechat::avatar :src="$member?->wirechat_avatar_url" class="w-10 h-10 shrink-0" />

        <div class="min-w-0 flex-1">
            <p class="truncate font-medium">{{ $member?->wirechat_name }}</p>
            <x-wirechat::person-about :subtitle="$member?->wirechat_visible_subtitle" />
            {{ $slot }}
        </div>

        {{ $action ?? '' }}
    </div>
</li>
