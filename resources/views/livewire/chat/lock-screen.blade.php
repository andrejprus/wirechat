{{-- Stands where a chat with a PIN would be, and holds none of its messages. --}}
<div x-data="wirechatPinForm" class="wc-lock" dusk="chat-lock-screen">
    @include('wirechat::livewire.scripts')

    <div class="wc-lock-back">
        @if ($this->isWidget() || $chatsRoute === null)
            <x-wirechat::back-button x-on:click="$dispatch('close-chat')" />
        @else
            <x-wirechat::link href="{{ $chatsRoute }}" dusk="chat-lock-back" class="grid size-10 place-items-center rounded-full text-zinc-600 hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-zinc-300 dark:hover:bg-zinc-800"
                aria-label="{{ __('wirechat::chat.accessibility.back') }}" title="{{ __('wirechat::chat.accessibility.back') }}">
                <x-wirechat::glyph name="previous" :mirror="true" bare class="size-5" />
            </x-wirechat::link>
        @endif
    </div>

    <div class="wc-lock-card wc-fade-in">
        <div class="relative">
            <x-wirechat::avatar :src="$avatar" :group="$conversation->isGroup()" class="size-20" />
            <span class="wc-lock-badge"><x-wirechat::glyph name="lock" bare class="size-4" /></span>
        </div>
        <h2 class="max-w-full wrap-anywhere text-lg font-semibold text-zinc-900 dark:text-white">{{ $name }}</h2>

        <form x-show="! forgot" x-on:submit.prevent="submit($event)" data-method="unlock" class="wc-lock-form" autocomplete="off">
            <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('wirechat::chat_lock.locked_hint') }}</p>
            @include('wirechat::livewire.chat.partials.pin-input', ['label' => __('wirechat::chat_lock.pin'), 'autofocus' => true])
            @error('pin')
                <x-wirechat::field-error class="wc-lock-error" wire:key="pin-error-{{ str()->random(6) }}">{{ $message }}</x-wirechat::field-error>
            @enderror
            <x-wirechat::button icon="unlock" type="submit" variant="primary" :full-width="true" x-bind:disabled="busy" x-bind:aria-busy="busy" dusk="chat-unlock">{{ __('wirechat::chat_lock.unlock') }}</x-wirechat::button>
            <x-wirechat::button icon="info" variant="link" x-on:click="toggle()">{{ __('wirechat::chat_lock.forgot') }}</x-wirechat::button>
        </form>

        <form x-cloak x-show="forgot" x-on:submit.prevent="submit($event)" data-method="forgot" class="wc-lock-form">
            <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('wirechat::chat_lock.forgot_hint') }}</p>
            <x-wirechat::field :label="__('wirechat::chat_lock.password')">
                <x-wirechat::input type="password" name="password" autocomplete="current-password" required class="wc-input w-full rounded-lg border border-zinc-200 bg-inherit p-2 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-700 dark:text-white" />
            </x-wirechat::field>
            @error('password')
                <x-wirechat::field-error class="wc-lock-error" wire:key="password-error-{{ str()->random(6) }}">{{ $message }}</x-wirechat::field-error>
            @enderror
            <x-wirechat::button icon="trash" type="submit" variant="danger" :full-width="true" x-bind:disabled="busy" x-bind:aria-busy="busy">{{ __('wirechat::chat_lock.remove_with_password') }}</x-wirechat::button>
            <x-wirechat::button icon="previous" variant="link" x-on:click="toggle()">{{ __('wirechat::chat.accessibility.back') }}</x-wirechat::button>
        </form>
    </div>
</div>
