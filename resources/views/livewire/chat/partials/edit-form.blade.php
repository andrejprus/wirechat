{{-- The editor that replaces the bubble of the message being edited. --}}
<form wire:submit="updateMessage" wire:key="edit-{{ $message->id }}" dusk="edit_message_form"
    class="wc-shadow flex w-64 max-w-full flex-col gap-2 rounded-xl border border-zinc-200 bg-zinc-50 p-2 sm:w-96 dark:border-zinc-700 dark:bg-zinc-800">
    @if ($isGroup)
        @include('wirechat::livewire.chat.partials.mention-list', ['field' => 'editMentionIds', 'class' => 'relative'])
    @endif
    <x-wirechat::textarea wire:model="editBody" rows="3" data-wc-mention-input maxlength="{{ $this->panel()->getMaxMessageLength() }}"
        aria-label="{{ __('wirechat::chat.actions.edit_message.heading') }}"
        :aria-invalid="$errors->has('editBody') ? 'true' : null"
        :aria-describedby="$errors->has('editBody') ? 'wc-edit-error-'.$this->getId() : null"
        x-data="wirechatEditor({{ json_encode($focusMessageEditor ?? true) }})"
        x-on:keydown.enter="saveOnEnter($event)"
        x-on:keydown.escape.stop.prevent="$wire.cancelEditingMessage()"
        class="wc-gradient-surface w-full resize-none rounded-lg border border-zinc-200 bg-white text-base text-zinc-900 focus:border-primary-500 focus:ring-primary-500 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"></x-wirechat::textarea>
    @error('editBody')
        <x-wirechat::field-error id="wc-edit-error-{{ $this->getId() }}">{{ $message }}</x-wirechat::field-error>
    @enderror
    <div class="flex justify-end gap-2 text-sm">
        <x-wirechat::button variant="plain" wire:click="cancelEditingMessage" class="rounded-md px-3 py-1 text-zinc-600 hover:bg-zinc-200 dark:text-zinc-300 dark:hover:bg-zinc-700" icon="x">
            @lang('wirechat::chat.actions.edit_message.cancel')
        </x-wirechat::button>
        <x-wirechat::button variant="plain" type="submit" class="wc-gradient rounded-md bg-primary-600 px-3 py-1 font-medium text-white hover:bg-primary-700" icon="check">
            @lang('wirechat::chat.actions.edit_message.save')
        </x-wirechat::button>
    </div>
</form>
