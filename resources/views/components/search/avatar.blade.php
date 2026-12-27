{{-- The photo of a found person or chat, over the app's avatar until there is one. Attributes go to
     the image: bind `src`, and `data-group` for the avatar of a group. --}}
@props(['size' => 'size-10'])
<span aria-hidden="true" class="relative block {{ $size }} shrink-0">
    <img alt="" loading="lazy" decoding="async" x-on:load="$el.hidden = false" x-on:error="$el.hidden = true"{{ $attributes->class('peer absolute inset-0 z-1 size-full rounded-full object-cover') }}>
    <span class="block size-full peer-data-[group=true]:hidden"><x-wirechat::avatar class="{{ $size }}" /></span>
    <span class="hidden size-full peer-data-[group=true]:block"><x-wirechat::avatar :group="true" class="{{ $size }}" /></span>
</span>
