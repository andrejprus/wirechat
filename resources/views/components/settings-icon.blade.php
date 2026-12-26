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
        @case('logout')
            <path d="M11 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5m5-13 5 5-5 5M9 12h12" />
            @break
    @endswitch
</svg>
