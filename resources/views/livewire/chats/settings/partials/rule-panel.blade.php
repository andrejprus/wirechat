{{-- One privacy setting: who is let through, and the exceptions. Takes $setting and $rule. --}}
<p id="{{ $this->wirechatElementId('settings-'.$setting.'-description') }}" class="px-3 text-[13px] leading-5 text-zinc-600 dark:text-zinc-400">
    {{ __('wirechat::privacy.'.$setting.'.description') }}
</p>
<x-wirechat::settings-audience :choices="$rule['choices']" :selected="$rule['audience']" method="setPrivacyAudience" :setting="$setting"
    :labels="$rule['labels']" :hints="$rule['hints']"
    :dusk="'settings-privacy-'.$setting" :labelledby="$this->wirechatElementId('settings-'.$setting).'-title'"
    :describedby="$this->wirechatElementId('settings-'.$setting.'-description')" />
<x-wirechat::settings-exceptions :heading="__('wirechat::privacy.always_allow')" icon="always" :exceptions="$rule['always']"
    method="removePrivacyException" wire:key="privacy-{{ $setting }}-always" />
<x-wirechat::settings-exceptions :heading="__('wirechat::privacy.never_allow')" icon="never" :exceptions="$rule['never']"
    method="removePrivacyException" wire:key="privacy-{{ $setting }}-never" />
<x-wirechat::button variant="plain" data-wc-add="{{ $setting }}" x-on:click="openPicker('{{ $setting }}')" wire:click="openPrivacyList('{{ $setting }}')"
    dusk="settings-privacy-{{ $setting }}-add"
    class="inline-flex min-h-9 cursor-pointer items-center gap-1.5 rounded-lg px-3 py-1 text-[13px] font-semibold outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 pointer-coarse:min-h-11">
    <x-wirechat::settings-icon name="add" class="size-4!" />
    {{ __('wirechat::privacy.add_exception') }}
</x-wirechat::button>
@if ($privacyList === $setting)
    <div class="space-y-2" data-wc-picker="{{ $setting }}" wire:key="picker-{{ $setting }}" wire:ignore.self x-show="picking === @js($setting)" x-init="focusPicker($el)">
        @include('wirechat::livewire.chats.settings.partials.privacy-picker', ['picks' => [[true, __('wirechat::privacy.always_allow')], [false, __('wirechat::privacy.never_allow')]]])
    </div>
@endif
