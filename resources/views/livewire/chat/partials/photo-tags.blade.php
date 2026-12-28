{{-- The people named on a photo, over its lower edge: it adds no height, so albums keep their grid. --}}
@if ($tags)
    <span class="relative block h-0">
        <span class="absolute bottom-1 start-1 z-10 flex w-max max-w-full flex-wrap gap-1" role="group" aria-label="{{ __('wirechat::media.editor.tagged') }}" dusk="photo-tags">
            @foreach ($tags as ['index' => $index, 'label' => $label, 'own' => $own, 'opens' => $opens])
                @if ($opens)
                    <x-wirechat::button variant="plain" data-wc-photo-tag="{{ $token }}" wire:click="openTaggedPerson($event.currentTarget.dataset.wcPhotoTag, {{ $index }})"
                        class="max-w-40 cursor-pointer truncate rounded-full bg-black/65 px-2 py-0.5 text-xs font-semibold text-white outline-hidden hover:underline focus-visible:ring-2 focus-visible:ring-primary-500">{{ '@'.$label }}</x-wirechat::button>
                @else
                    <span data-wc-mention @class(['max-w-40 truncate rounded-full px-2 py-0.5 text-xs font-semibold', 'bg-amber-300 text-zinc-900' => $own, 'bg-black/65 text-white' => ! $own])>{{ '@'.$label }}</span>
                @endif
            @endforeach
        </span>
    </span>
@endif
