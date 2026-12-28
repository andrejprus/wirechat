<div x-data="wirechatPinForm" class="flex flex-col gap-4 bg-white p-4 text-zinc-900 dark:bg-zinc-900 dark:text-white" dusk="chat-lock-settings">
    @include('wirechat::livewire.scripts')

    <x-wirechat::modal-header :title="__('wirechat::chat_lock.title')" :title-id="'wc-title-'.$this->getId()" />

    <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('wirechat::chat_lock.hint') }}</p>

    @if (! $hasLock)
        <form wire:key="set" x-on:submit.prevent="submit($event)" data-method="setPin" class="flex flex-col gap-3" autocomplete="off">
            @include('wirechat::livewire.chat.partials.pin-input', ['label' => __('wirechat::chat_lock.new'), 'autofocus' => true])
            @include('wirechat::livewire.chat.partials.pin-input', ['label' => __('wirechat::chat_lock.repeat')])
            @error('pin')
                <x-wirechat::field-error class="wc-lock-error" wire:key="pin-error-{{ str()->random(6) }}">{{ $message }}</x-wirechat::field-error>
            @enderror
            <x-wirechat::button icon="lock" type="submit" variant="primary" :full-width="true" x-bind:disabled="busy" x-bind:aria-busy="busy" dusk="chat-pin-set">{{ __('wirechat::chat_lock.set') }}</x-wirechat::button>
        </form>
    @else
        <form wire:key="change" x-on:submit.prevent="submit($event)" data-method="changePin" class="flex flex-col gap-3" autocomplete="off">
            @include('wirechat::livewire.chat.partials.pin-input', ['label' => __('wirechat::chat_lock.current'), 'autofocus' => true])
            @include('wirechat::livewire.chat.partials.pin-input', ['label' => __('wirechat::chat_lock.new')])
            @include('wirechat::livewire.chat.partials.pin-input', ['label' => __('wirechat::chat_lock.repeat')])
            @foreach (['current', 'pin'] as $field)
                @error($field)
                    <x-wirechat::field-error class="wc-lock-error" wire:key="{{ $field }}-error-{{ str()->random(6) }}">{{ $message }}</x-wirechat::field-error>
                @enderror
            @endforeach
            <x-wirechat::button icon="check" type="submit" variant="primary" :full-width="true" x-bind:disabled="busy" x-bind:aria-busy="busy" dusk="chat-pin-change">{{ __('wirechat::chat_lock.change') }}</x-wirechat::button>
        </form>

        <form wire:key="remove" x-on:submit.prevent="submit($event)" data-method="removePin" class="flex flex-col gap-3 border-t border-zinc-200 pt-4 dark:border-zinc-700" autocomplete="off">
            @include('wirechat::livewire.chat.partials.pin-input', ['label' => __('wirechat::chat_lock.current')])
            @error('remove')
                <x-wirechat::field-error class="wc-lock-error" wire:key="remove-error-{{ str()->random(6) }}">{{ $message }}</x-wirechat::field-error>
            @enderror
            <x-wirechat::button icon="trash" type="submit" variant="danger" :full-width="true" x-bind:disabled="busy" x-bind:aria-busy="busy" dusk="chat-pin-remove">{{ __('wirechat::chat_lock.remove') }}</x-wirechat::button>
        </form>
    @endif
</div>
