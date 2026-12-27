{{-- Blocked people, then each setting with its audience and exceptions. --}}
<section class="space-y-3 text-left" data-wc-setting="blocked" tabindex="-1" aria-labelledby="{{ $this->wirechatElementId('settings-blocked-heading') }}" dusk="settings-blocked">
    <div class="px-3">
        <h3 id="{{ $this->wirechatElementId('settings-blocked-heading') }}" class="text-sm font-semibold">{{ __('wirechat::privacy.blocked.heading') }}</h3>
        <p class="mt-1 text-[13px] leading-5 text-zinc-600 dark:text-zinc-400">{{ __('wirechat::privacy.blocked.description') }}</p>
    </div>
    <div class="wc-settings-group">
        @foreach ($blockedPeople as $blocked)
            <div class="wc-settings-row" wire:key="blocked-{{ $blocked->id }}">
                <span class="min-w-0 flex-1 truncate">{{ $blocked->peer?->wirechat_name }}</span>
                <button type="button" wire:click="removePrivacyException(@js($blocked->id))" wire:loading.attr="disabled" wire:target="removePrivacyException"
                    class="shrink-0 cursor-pointer rounded-full px-2 py-1 text-[13px] text-red-700 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-red-400">
                    {{ __('wirechat::privacy.blocked.unblock') }}
                </button>
            </div>
        @endforeach
        <button type="button" wire:click="openPrivacyList('blocked')" dusk="settings-blocked-add" class="wc-settings-row w-full cursor-pointer text-start">
            {{ __('wirechat::privacy.blocked.add') }}
        </button>
    </div>
    @if ($privacyList === 'blocked')
        @include('wirechat::livewire.chats.settings.partials.privacy-picker', ['picks' => [[false, __('wirechat::privacy.blocked.block')]]])
    @endif
</section>

@foreach ($privacyRules as $setting => $rule)
    <section class="space-y-3 text-left" wire:key="privacy-{{ $setting }}" data-wc-setting="{{ $rule['anchor'] }}" tabindex="-1"
        aria-labelledby="{{ $this->wirechatElementId('settings-'.$setting.'-heading') }}" dusk="settings-privacy-{{ $setting }}">
        <div class="px-3">
            <h3 id="{{ $this->wirechatElementId('settings-'.$setting.'-heading') }}" class="text-sm font-semibold">{{ __('wirechat::privacy.'.$setting.'.heading') }}</h3>
            <p class="mt-1 text-[13px] leading-5 text-zinc-600 dark:text-zinc-400">{{ __('wirechat::privacy.'.$setting.'.description') }}</p>
        </div>
        <div class="wc-settings-group" role="radiogroup" aria-labelledby="{{ $this->wirechatElementId('settings-'.$setting.'-heading') }}">
            @foreach ($rule['choices'] as $choice)
                <button type="button" role="radio" aria-checked="{{ $rule['audience'] === $choice ? 'true' : 'false' }}"
                    wire:key="privacy-{{ $setting }}-{{ $choice }}" wire:click="setPrivacyAudience(@js($setting), @js($choice))"
                    wire:loading.attr="disabled" wire:target="setPrivacyAudience"
                    dusk="settings-privacy-{{ $setting }}-{{ $choice }}" class="wc-settings-row w-full cursor-pointer text-start">
                    <span class="min-w-0 flex-1">
                        {{ __('wirechat::presence.settings.'.$choice) }}
                        @if ($choice === 'contacts')
                            <small>{{ __('wirechat::presence.settings.contacts_hint') }}</small>
                        @endif
                    </span>
                    <span aria-hidden="true" @class(['text-wc-brand font-semibold', 'invisible' => $rule['audience'] !== $choice])>&#10003;</span>
                </button>
            @endforeach
        </div>
        @foreach (['always' => 'always_allow', 'never' => 'never_allow'] as $list => $label)
            @if ($rule[$list]->isNotEmpty())
                <div wire:key="privacy-{{ $setting }}-{{ $list }}">
                    <h4 class="px-3 pb-1 text-[13px] font-semibold text-zinc-600 dark:text-zinc-400">{{ __('wirechat::privacy.'.$label) }}</h4>
                    <div class="wc-settings-group">
                        @foreach ($rule[$list] as $exception)
                            <div class="wc-settings-row" wire:key="privacy-exception-{{ $exception->id }}">
                                <span class="min-w-0 flex-1 truncate">{{ $exception->peer?->wirechat_name }}</span>
                                <button type="button" wire:click="removePrivacyException(@js($exception->id))" wire:loading.attr="disabled" wire:target="removePrivacyException"
                                    class="shrink-0 cursor-pointer rounded-full px-2 py-1 text-[13px] text-red-700 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-red-400">
                                    {{ __('wirechat::presence.settings.remove') }}
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
        <button type="button" wire:click="openPrivacyList(@js($setting))" dusk="settings-privacy-{{ $setting }}-add"
            class="cursor-pointer rounded-lg px-3 py-1 text-[13px] font-semibold outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500">
            {{ __('wirechat::privacy.add_exception') }}
        </button>
        @if ($privacyList === $setting)
            @include('wirechat::livewire.chats.settings.partials.privacy-picker', ['picks' => [[true, __('wirechat::privacy.always_allow')], [false, __('wirechat::privacy.never_allow')]]])
        @endif
    </section>
@endforeach
