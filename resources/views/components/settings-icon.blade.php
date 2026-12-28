@props(['name'])

<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85"
    stroke-linecap="round" stroke-linejoin="round" {{ $attributes->merge(['class' => 'size-5 shrink-0']) }}>
    @switch($name)
        @case('search')
            <circle cx="10.5" cy="10.5" r="7" />
            <path d="m16 16 5 5" />
            @break
        @case('edit')
            <path d="M14.5 5.5 18.5 9.5M4 20l5-1 11-11a2.83 2.83 0 0 0-4-4L5 15z" />
            @break
        @case('bell')
            <path d="M10 20a2.4 2.4 0 0 0 4 0M3.5 17c2-2.6 2.25-4.8 2.25-7.5a6.25 6.25 0 1 1 12.5 0c0 2.7.25 4.9 2.25 7.5z" />
            @break
        @case('lock')
            <rect x="4.5" y="10" width="15" height="11" rx="3" />
            <path d="M8 10V7a4 4 0 0 1 8 0v3m-4 4v3" />
            @break
        @case('appearance')
            <circle cx="12" cy="12" r="9" />
            <path d="M12 3a9 9 0 0 1 0 18Z" fill="currentColor" />
            @break
        @case('language')
            <circle cx="12" cy="12" r="9.5" />
            <ellipse cx="12" cy="12" rx="4" ry="9.5" />
            <path d="M3 12h18" />
            @break
        @case('calendar')
            <rect x="3.5" y="5" width="17" height="16" rx="3" />
            <path d="M3.5 10h17M8 3v4m8-4v4" />
            @break
        @case('logout')
            <path d="M11 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5m5-13 5 5-5 5M9 12h12" />
            @break
        @case('shield')
            <path d="M12 3 5 6v5c0 4.6 2.9 8.2 7 10 4.1-1.8 7-5.4 7-10V6z" />
            <path d="m9 12 2 2 4-4" />
            @break
        @case('blocked')
            <circle cx="9" cy="8" r="4" />
            <path d="M2.5 20a6.5 6.5 0 0 1 10-5.5" />
            <circle cx="17" cy="17" r="4" />
            <path d="m14.2 14.2 5.6 5.6" />
            @break
        @case('unblock')
            <rect x="4.5" y="10" width="15" height="11" rx="3" />
            <path d="M8 10V7a4 4 0 0 1 7.7-1.5M12 14v3" />
            @break
        @case('messages')
            <path d="M21 11.5a8.5 8 0 0 1-12.4 7.1L3 20l1.6-4.6A8 8 0 0 1 4 11.5a8.5 8 0 0 1 17 0Z" />
            @break
        @case('voice-messages')
            <rect x="9" y="2.5" width="6" height="11.5" rx="3" />
            <path d="M5.5 11a6.5 6.5 0 0 0 13 0M12 17.5V21m-3 0h6" />
            @break
        @case('add-me')
            <circle cx="9" cy="8" r="3.5" />
            <path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.6a3.5 3.5 0 0 1 0 6.8M18 14.2a6.5 6.5 0 0 1 3.5 5.8" />
            @break
        @case('profile')
            <rect x="3" y="5" width="18" height="14" rx="2" />
            <circle cx="8.5" cy="10.5" r="2" />
            <path d="M5.5 16a3 3 0 0 1 6 0M14.5 10h4M14.5 14h4" />
            @break
        @case('profile-photo')
            <path d="M4 7.5h3L8.5 5h7L17 7.5h3a1 1 0 0 1 1 1V19a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V8.5a1 1 0 0 1 1-1Z" />
            <circle cx="12" cy="13.5" r="3.5" />
            @break
        @case('marital-status')
            <circle cx="9" cy="14" r="6" />
            <circle cx="15" cy="14" r="6" />
            <path d="M9.5 4h5" />
            @break
        @case('forwarded-messages')
            <path d="m14.5 5 6 6-6 6M20 11h-9a7 7 0 0 0-7 7v1" />
            @break
        @case('last-seen')
            <circle cx="12" cy="12" r="9" />
            <path d="M12 7v5l3.5 2" />
            @break
        @case('read-receipts')
            <path d="m2.5 12.5 4.5 4.5 9-10M11.5 15.5 13 17l8.5-10" />
            @break
        @case('typing-indicator')
            <rect x="2.5" y="6" width="19" height="12" rx="6" />
            <path d="M8 12h.01M12 12h.01M16 12h.01" />
            @break
        @case('everybody')
            <circle cx="12" cy="12" r="9" />
            <path d="M3.5 9H8l2 3-2 2v3l1.5 3.5M15 3.8 13.5 7l2 3H20" />
            @break
        @case('contacts')
            <rect x="5" y="3" width="15" height="18" rx="2.5" />
            <path d="M3 8h3M3 12h3M3 16h3M9.5 17a3 3 0 0 1 6 0" />
            <circle cx="12.5" cy="10" r="2" />
            @break
        @case('nobody')
            <circle cx="12" cy="12" r="9" />
            <path d="m5.7 5.7 12.6 12.6" />
            @break
        @case('person')
            <circle cx="12" cy="8" r="4" />
            <path d="M4.5 20.5a7.5 7.5 0 0 1 15 0" />
            @break
        @case('person-add')
            <circle cx="9.5" cy="8" r="4" />
            <path d="M2.5 20.5a7 7 0 0 1 14 0M19 8v6m-3-3h6" />
            @break
        @case('always')
            <circle cx="9.5" cy="8" r="4" />
            <path d="M2.5 20.5a7 7 0 0 1 14 0m.5-9.5 2 2 3.5-4" />
            @break
        @case('never')
            <circle cx="9.5" cy="8" r="4" />
            <path d="M2.5 20.5a7 7 0 0 1 14 0m.5-12 5 5m0-5-5 5" />
            @break
        @case('remove')
            <path d="M4 7h16M9.5 7V4.5h5V7M6 7l1 13h10l1-13M10 11v5m4-5v5" />
            @break
        @case('add')
            <circle cx="12" cy="12" r="9" />
            <path d="M12 8v8m-4-4h8" />
            @break
        @case('check')
            <path d="m5 12.5 4.5 4.5L19 7.5" />
            @break
        @case('no-results')
            <circle cx="10.5" cy="10.5" r="7" />
            <path d="m16 16 5 5M8 8l5 5m0-5-5 5" />
            @break
    @endswitch
</svg>
