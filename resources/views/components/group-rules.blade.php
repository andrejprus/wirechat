{{-- The text of a group's rules. Every piece is escaped; only addresses become links. --}}
@props(['segments'])
<p {{ $attributes->class('whitespace-pre-wrap text-start text-sm leading-6 wrap-anywhere') }} dir="auto">@foreach ($segments as $segment)@if ($segment['href'])<x-wirechat::link :href="$segment['href']" target="_blank" rel="noopener noreferrer nofollow" class="underline text-primary-600 dark:text-primary-400">{{ $segment['text'] }}</x-wirechat::link>@else{{ $segment['text'] }}@endif@endforeach</p>
