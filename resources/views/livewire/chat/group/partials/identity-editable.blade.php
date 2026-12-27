{{-- Photo, name and member count for someone who may change them. --}}
<div @dusk="edit_group_information_section" class="flex min-w-0 flex-col items-center px-4 pb-1 text-center">
    <div @dusk="edit_avatar_label" class="relative size-28 shrink-0 rounded-full has-focus-visible:ring-2 has-focus-visible:ring-primary-500">
        <label wire:target="photo" wire:loading.class="cursor-not-allowed" for="{{ $this->wirechatElementId('photo') }}" class="block size-full cursor-pointer overflow-clip rounded-full">
            <x-wirechat::avatar wire:loading.class="cursor-not-allowed" group="{{ $isGroup }}" :src="$cover_url" class="size-full" />
        </label>
        <input accept=".jpg,.jpeg,.png,.webp" wire:loading.attr="disabled" id="{{ $this->wirechatElementId('photo') }}"
            wire:model="photo" dusk="add_photo_field" type="file" class="sr-only" aria-label="{{ __('wirechat::chat.accessibility.group_photo') }}">

        {{-- Beside the circle, not on top of the picture. --}}
        @if (empty($cover_url))
            <label wire:target="photo" wire:loading.class="cursor-not-allowed" wire:loading.class.remove="cursor-pointer" for="{{ $this->wirechatElementId('photo') }}" aria-hidden="true"
                class="wc-gradient absolute -bottom-1 -end-1 grid size-9 cursor-pointer place-items-center rounded-full border-2 border-[var(--wc-light-secondary)] bg-primary-600 text-white dark:border-[var(--wc-dark-primary)]">
                <svg class="size-4" viewBox="0 0 24 24" fill="currentColor"><path d="M21.731 2.269a2.625 2.625 0 0 0-3.712 0l-1.157 1.157 3.712 3.712 1.157-1.157a2.625 2.625 0 0 0 0-3.712ZM19.513 8.199l-3.712-3.712-12.15 12.15a5.25 5.25 0 0 0-1.32 2.214l-.8 2.685a.75.75 0 0 0 .933.933l2.685-.8a5.25 5.25 0 0 0 2.214-1.32L19.513 8.2Z" /></svg>
            </label>
        @else
            <button type="button" aria-label="{{ __('wirechat::chat.accessibility.delete_photo') }}" wire:target="photo,deletePhoto" wire:loading.attr="disabled"
                wire:confirm="{{ __('wirechat::chat.group.info.actions.delete_photo.confirmation_message') }}" wire:click="deletePhoto"
                class="wc-gradient absolute -bottom-1 -end-1 grid size-9 cursor-pointer place-items-center rounded-full border-2 border-[var(--wc-light-secondary)] bg-red-600 text-white outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 disabled:cursor-not-allowed dark:border-[var(--wc-dark-primary)]">
                <x-wirechat::icons.trash class="size-4" />
            </button>
        @endif
    </div>

    @error('photo')
        <span role="alert" class="mt-2 text-sm text-red-700 dark:text-red-400">{{ $message }}</span>
    @enderror

    <form @dusk="edit_group_name_form" wire:submit="updateGroupName" x-data="wirechatGroupField"
        class="mt-2 grid w-full grid-cols-[2.5rem_minmax(0,1fr)_2.5rem] items-center gap-1">
        @csrf
        <span aria-hidden="true"></span>
        <div class="min-w-0">
            <div x-show="!editing">
                <h4 dusk="form_group_name_when_not_editing" class="wrap-anywhere whitespace-pre-line text-xl font-semibold dark:text-white">{{ $storedDetails['name'] ?? '' }}</h4>
            </div>
            <input x-ref="groupNameInput" x-cloak maxlength="120" x-bind:hidden="!editing" id="{{ $this->wirechatElementId('groupName') }}" type="text" aria-label="{{ __('wirechat::chat.group.info.inputs.name.label') }}"
                wire:model="groupName" @error('groupName') aria-invalid="true" aria-describedby="group-name-error-{{ $this->getId() }}" @enderror
                class="w-full border-0 border-b border-zinc-300 bg-transparent p-0 text-center text-xl font-semibold outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-600 dark:text-white">
            @error('groupName')
                <p id="group-name-error-{{ $this->getId() }}" role="alert" class="text-sm text-red-700 dark:text-red-400">{{ $message }}</p>
            @enderror
        </div>
        <span class="flex items-center justify-center">
            <button type="button" aria-label="{{ __('wirechat::chat.accessibility.edit_group_name') }}" x-ref="editButton" @click="edit($refs.groupNameInput)" x-bind:hidden="editing"
                class="grid size-10 cursor-pointer place-items-center rounded-full text-zinc-600 outline-hidden hover:bg-zinc-200/70 focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-zinc-300 dark:hover:bg-zinc-800">
                <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="currentColor"><path d="M21.731 2.269a2.625 2.625 0 0 0-3.712 0l-1.157 1.157 3.712 3.712 1.157-1.157a2.625 2.625 0 0 0 0-3.712ZM19.513 8.199l-3.712-3.712-12.15 12.15a5.25 5.25 0 0 0-1.32 2.214l-.8 2.685a.75.75 0 0 0 .933.933l2.685-.8a5.25 5.25 0 0 0 2.214-1.32L19.513 8.2Z" /></svg>
            </button>
            <button type="submit" x-cloak aria-label="{{ __('wirechat::chat.accessibility.save_group_name') }}" x-show="editing"
                class="grid size-10 cursor-pointer place-items-center rounded-full text-primary-700 outline-hidden hover:bg-zinc-200/70 focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-primary-300 dark:hover:bg-zinc-800">
                <x-wirechat::icons.check class="size-5" />
            </button>
        </span>
    </form>

    <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('wirechat::chat.group.info.labels.members') }} {{ $totalParticipants }}</p>
</div>
