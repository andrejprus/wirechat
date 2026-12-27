{{-- Photo, name and member count for someone who may change them. --}}
<div @dusk="edit_group_information_section" class="flex min-w-0 flex-col items-center px-4 pb-1 text-center">
    <x-wirechat::info.group-photo :input-id="$this->wirechatElementId('photo')" :src="$cover_url" :group="$isGroup" />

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
            <x-wirechat::info.name-field x-ref="groupNameInput" x-bind:hidden="!editing" :id="$this->wirechatElementId('groupName')" wire:model="groupName"
                :aria-label="__('wirechat::chat.group.info.inputs.name.label')" :aria-invalid="$errors->has('groupName') ? 'true' : false"
                :aria-describedby="$errors->has('groupName') ? 'group-name-error-'.$this->getId() : false" />
            @error('groupName')
                <p id="group-name-error-{{ $this->getId() }}" role="alert" class="text-sm text-red-700 dark:text-red-400">{{ $message }}</p>
            @enderror
        </div>
        <span class="flex items-center justify-center">
            <x-wirechat::info.field-button :label="__('wirechat::chat.accessibility.edit_group_name')" x-ref="editButton" x-on:click="edit($refs.groupNameInput)" x-bind:hidden="editing" />
            <x-wirechat::info.field-button type="submit" action="save" :label="__('wirechat::chat.accessibility.save_group_name')" x-cloak x-show="editing" />
        </span>
    </form>

    <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('wirechat::chat.group.info.labels.members') }} {{ $totalParticipants }}</p>
</div>
