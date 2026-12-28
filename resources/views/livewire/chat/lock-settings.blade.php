<x-wirechat::settings-page x-data="wirechatPinForm" :title="__('wirechat::chat_lock.title')" :title-id="'wc-title-'.$this->getId()" close="closeWirechatModal" :home="true" dusk="chat-lock-settings">
    @include('wirechat::livewire.scripts')

    <div class="wc-settings-body space-y-4">
    <p class="px-3 text-sm text-zinc-600 dark:text-zinc-400">{{ __('wirechat::chat_lock.hint') }}</p>

    @if (! $hasLock)
        <form wire:key="set" x-on:submit.prevent="submit($event)" data-method="setPin" class="wc-settings-group flex flex-col gap-3 p-4" autocomplete="off">
            @include('wirechat::livewire.chat.partials.pin-input', ['label' => __('wirechat::chat_lock.new'), 'autofocus' => true])
            @include('wirechat::livewire.chat.partials.pin-input', ['label' => __('wirechat::chat_lock.repeat')])
            @error('pin')
                <x-wirechat::field-error class="wc-lock-error" wire:key="pin-error-{{ str()->random(6) }}">{{ $message }}</x-wirechat::field-error>
            @enderror
            <x-wirechat::button icon="lock" type="submit" variant="primary" :full-width="true" x-bind:disabled="busy" x-bind:aria-busy="busy" dusk="chat-pin-set">{{ __('wirechat::chat_lock.set') }}</x-wirechat::button>
        </form>
    @else
        <form wire:key="change" x-on:submit.prevent="submit($event)" data-method="changePin" class="wc-settings-group flex flex-col gap-3 p-4" autocomplete="off">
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

        <form wire:key="remove" x-on:submit.prevent="submit($event)" data-method="removePin" class="wc-settings-group flex flex-col gap-3 p-4" autocomplete="off">
            @include('wirechat::livewire.chat.partials.pin-input', ['label' => __('wirechat::chat_lock.current')])
            @error('remove')
                <x-wirechat::field-error class="wc-lock-error" wire:key="remove-error-{{ str()->random(6) }}">{{ $message }}</x-wirechat::field-error>
            @enderror
            <x-wirechat::button icon="trash" type="submit" variant="danger" :full-width="true" x-bind:disabled="busy" x-bind:aria-busy="busy" dusk="chat-pin-remove">{{ __('wirechat::chat_lock.remove') }}</x-wirechat::button>
        </form>
    @endif
    </div>
</x-wirechat::settings-page>
