{{-- A group's photo for someone who may change it. Picking one or deleting it goes to the Livewire component. --}}
@props(['inputId', 'src' => null, 'group' => true])
<div dusk="edit_avatar_label" class="relative size-28 shrink-0 rounded-full has-focus-visible:ring-2 has-focus-visible:ring-primary-500">
    <label wire:target="photo" wire:loading.class="cursor-not-allowed" for="{{ $inputId }}" class="block size-full cursor-pointer overflow-clip rounded-full">
        <x-wirechat::avatar wire:loading.class="cursor-not-allowed" :group="$group" :src="$src" class="size-full" />
    </label>
    <input accept=".jpg,.jpeg,.png,.webp" wire:loading.attr="disabled" id="{{ $inputId }}"
        wire:model="photo" dusk="add_photo_field" type="file" class="sr-only" aria-label="{{ __('wirechat::chat.accessibility.group_photo') }}">

    {{-- Beside the circle, not on top of the picture. --}}
    @if (empty($src))
        <label wire:target="photo" wire:loading.class="cursor-not-allowed" wire:loading.class.remove="cursor-pointer" for="{{ $inputId }}" aria-hidden="true"
            class="wc-gradient absolute -bottom-1 -end-1 grid size-9 cursor-pointer place-items-center rounded-full border-2 border-[var(--wc-light-secondary)] bg-primary-600 text-white dark:border-[var(--wc-dark-primary)]">
            <x-wirechat::glyph name="edit" class="me-0!" />
        </label>
    @else
        <button type="button" aria-label="{{ __('wirechat::chat.accessibility.delete_photo') }}" wire:target="photo,deletePhoto" wire:loading.attr="disabled"
            wire:confirm="{{ __('wirechat::chat.group.info.actions.delete_photo.confirmation_message') }}" wire:click="deletePhoto" data-wc-danger
            class="wc-gradient absolute -bottom-1 -end-1 grid size-9 cursor-pointer place-items-center rounded-full border-2 border-[var(--wc-light-secondary)] bg-red-600 text-white outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 disabled:cursor-not-allowed dark:border-[var(--wc-dark-primary)]">
            <x-wirechat::icons.trash class="size-4" />
        </button>
    @endif
</div>
