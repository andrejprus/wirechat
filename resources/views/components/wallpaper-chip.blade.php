{{-- A label that lies straight on the chat wallpaper, on its own surface. --}}
@props(['tag' => 'span'])
<{{ $tag }} {{ $attributes->class('wc-chip') }}>{{ $slot }}</{{ $tag }}>
