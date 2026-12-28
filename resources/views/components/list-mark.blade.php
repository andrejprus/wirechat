{{-- The picture of a contact list, in its colour. --}}
@props(['icon', 'colour'])

<x-wirechat::glyph :name="$icon" {{ $attributes->class([
    'text-zinc-500 dark:text-zinc-400' => $colour === 'zinc',
    'text-red-600 dark:text-red-400' => $colour === 'red',
    'text-amber-600 dark:text-amber-400' => $colour === 'amber',
    'text-emerald-600 dark:text-emerald-400' => $colour === 'emerald',
    'text-sky-600 dark:text-sky-400' => $colour === 'sky',
    'text-violet-600 dark:text-violet-400' => $colour === 'violet',
    'text-pink-600 dark:text-pink-400' => $colour === 'pink',
]) }} />
