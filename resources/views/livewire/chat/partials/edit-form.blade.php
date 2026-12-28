{{-- The composer while a sent message is being edited. --}}
<form x-on:submit.prevent="saveEdit()" x-on:keydown.escape="escapeEdit($event)" wire:key="edit-{{ $editingMessageId }}" dusk="edit_message_form"
    class="relative flex w-full flex-col gap-1">
    @if ($conversation->isGroup())
        @include('wirechat::livewire.chat.partials.mention-list', ['field' => 'editMentionIds', 'class' => 'wc-shadow-raised absolute inset-x-2 bottom-full z-50 mb-1 sm:inset-x-6 sm:max-w-sm'])
    @endif

    <div dusk="edit_message_bar" role="status" class="flex w-full items-center gap-3 px-px py-1">
        <x-wirechat::glyph name="edit" bare class="size-5 shrink-0 text-primary-600 dark:text-primary-400" />
        <div class="min-w-0 flex-1 border-s-2 border-primary-500 ps-2">
            <h6 class="truncate text-sm font-medium text-zinc-900 dark:text-white">{{ __('wirechat::chat.actions.edit_message.heading') }}</h6>
            <p class="truncate text-sm text-zinc-500 dark:text-zinc-300" dir="auto">{{ $editingPreview }}</p>
        </div>
        <x-wirechat::button variant="plain" x-on:click="cancelEdit()" ::disabled="saving" dusk="cancel_edit_button"
            aria-label="{{ __('wirechat::chat.actions.edit_message.cancel') }}" title="{{ __('wirechat::chat.actions.edit_message.cancel') }}"
            class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-full text-zinc-500 hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-zinc-400 dark:hover:bg-zinc-800">
            <x-wirechat::glyph name="x" bare class="size-5" stroke="2" />
        </x-wirechat::button>
    </div>

    <div data-wc-compose-row class="flex w-full items-center gap-2">
        @if ($hasEmojiPicker)
            @include('wirechat::livewire.chat.partials.emoji-button', ['dusk' => 'edit-emoji-trigger-button'])
        @endif

        <div data-wc-compose-field class="flex min-w-0 w-full items-center rounded-[1.5rem] px-1 bg-[var(--wc-light-secondary)] dark:bg-[var(--wc-dark-primary)] ring-primary-500/40 focus-within:ring-2">
            <x-wirechat::textarea id="{{ $this->wirechatElementId('chat-edit-field') }}" wire:model="editBody" rows="1" data-wc-mention-input data-wc-edit-field
                autocomplete="off" maxlength="{{ $this->panel()->getMaxMessageLength() }}"
                aria-label="{{ __('wirechat::chat.actions.edit_message.heading') }}"
                :aria-invalid="$errors->has('editBody') ? 'true' : null"
                :aria-describedby="$errors->has('editBody') ? 'wc-edit-error-'.$this->getId() : null"
                x-data="wirechatEditor({{ json_encode($focusMessageEditor ?? true) }})"
                x-bind:readonly="saving"
                x-on:input="fit()"
                x-on:keydown.enter="saveOnEnter($event)"
                class="wc-textarea bg-inherit dark:bg-inherit w-full resize-none max-h-40 sm:max-h-72 border-0 outline-0 focus:border-0 focus:ring-0 focus:shadow-none rounded-[1.5rem] px-3 py-2.5 text-[15px] leading-5 dark:text-white focus:outline-hidden"></x-wirechat::textarea>
        </div>
        <x-wirechat::button variant="plain" type="submit" ::disabled="saving" ::aria-busy="saving" dusk="save_edit_button"
            aria-label="{{ __('wirechat::chat.actions.edit_message.save') }}" title="{{ __('wirechat::chat.actions.edit_message.save') }}"
            class="wc-compose-action grid size-10 shrink-0 cursor-pointer place-items-center rounded-full bg-(--primary-600) text-white transition hover:brightness-110 disabled:cursor-progress outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2">
            <x-wirechat::glyph name="check" bare class="size-5" stroke="2" />
        </x-wirechat::button>
    </div>

    @error('editBody')
        <x-wirechat::field-error id="wc-edit-error-{{ $this->getId() }}" class="w-full">{{ $message }}</x-wirechat::field-error>
    @enderror
</form>
