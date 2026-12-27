{{-- The photo of a found person or chat, over its icon until there is one. Attributes go to the image:
     bind `src`, and `data-group` for the icon of a group. --}}
@props(['size' => 'size-10'])
<span aria-hidden="true" class="relative grid {{ $size }} shrink-0 place-items-center overflow-hidden rounded-full bg-zinc-200 text-zinc-500 dark:bg-zinc-700 dark:text-zinc-300">
    <img alt="" loading="lazy" decoding="async" {{ $attributes->class('peer absolute inset-0 size-full object-cover') }}>
    <x-wirechat::glyph name="user" class="me-0! size-5! peer-data-[group=true]:hidden" />
    <x-wirechat::glyph name="users" class="me-0! size-5! hidden! peer-data-[group=true]:block!" />
</span>
