{{-- A link to someone's profile; without a URL it is only its content. --}}
@props(['url' => null])
<a @if (filled($url)) href="{{ $url }}" @endif {{ $attributes->class('outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500') }}>
    {{ $slot }}
</a>
