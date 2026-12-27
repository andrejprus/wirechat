{{-- The blocked people, and the search that adds one. --}}
<p class="px-3 text-[13px] leading-5 text-zinc-600 dark:text-zinc-400">{{ __('wirechat::privacy.blocked.description') }}</p>
<div>
    @foreach ($blockedPeople as $blocked)
        <x-wirechat::settings-person :name="$blocked->peer?->wirechat_name" wire:key="blocked-{{ $blocked->id }}">
            <x-wirechat::button variant="plain" data-wc-remove x-on:click="rememberRemoval($el)"
                wire:click="removePrivacyException({{ json_encode($blocked->id) }})" wire:loading.attr="disabled" wire:target="removePrivacyException"
                class="inline-flex min-h-9 shrink-0 cursor-pointer items-center gap-1.5 rounded-full px-2 py-1 text-[13px] text-red-700 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 pointer-coarse:min-h-11 dark:text-red-400">
                <x-wirechat::settings-icon name="unblock" class="size-4!" />
                {{ __('wirechat::privacy.blocked.unblock') }}
            </x-wirechat::button>
        </x-wirechat::settings-person>
    @endforeach
    <x-wirechat::button variant="plain" data-wc-add="blocked" x-on:click="openPicker('blocked')" wire:click="openPrivacyList('blocked')"
        dusk="settings-blocked-add" class="wc-settings-row w-full cursor-pointer text-start">
        <span class="wc-settings-symbol bg-rose-600"><x-wirechat::settings-icon name="person-add" /></span>
        {{ __('wirechat::privacy.blocked.add') }}
    </x-wirechat::button>
</div>
@if ($privacyList === 'blocked')
    <div class="space-y-2" data-wc-picker="blocked" wire:key="picker-blocked" wire:ignore.self x-show="picking === 'blocked'" x-init="focusPicker($el)">
        @include('wirechat::livewire.chats.settings.partials.privacy-picker', ['picks' => [[false, __('wirechat::privacy.blocked.block')]]])
    </div>
@endif
