{{-- The coloured icon of a theme choice: a screen, the sun or the moon. --}}
<span aria-hidden="true" @class([
    'grid size-12 shrink-0 place-items-center rounded-xl',
    'bg-sky-500/15 text-sky-700 dark:text-sky-300' => $mode === 'system',
    'bg-amber-500/15 text-amber-700 dark:text-amber-300' => $mode === 'light',
    'bg-indigo-500/15 text-indigo-700 dark:text-indigo-300' => $mode === 'dark',
])>
    <x-wirechat::icons.sprite class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        @if ($mode === 'light')
            <circle cx="12" cy="12" r="4.2" fill="currentColor" fill-opacity=".3" />
            <path d="M12 2.5v2.2M12 19.3v2.2M2.5 12h2.2M19.3 12h2.2M5.3 5.3l1.6 1.6M17.1 17.1l1.6 1.6M5.3 18.7l1.6-1.6M17.1 6.9l1.6-1.6" />
        @elseif ($mode === 'dark')
            <path d="M20 14.2A8.5 8.5 0 0 1 9.8 4a8.5 8.5 0 1 0 10.2 10.2Z" fill="currentColor" fill-opacity=".3" />
            <path d="M16 3.5v4M14 5.5h4M20.5 9v2M19.5 10h2" />
        @else
            <rect x="2.5" y="4" width="19" height="13" rx="2.5" />
            <path d="M12 4v13h7a2.5 2.5 0 0 0 2.5-2.5v-8A2.5 2.5 0 0 0 19 4Z" fill="currentColor" fill-opacity=".3" />
            <path d="M12 17v4M8 21h8" />
        @endif
    </x-wirechat::icons.sprite>
</span>
