{{-- Blocked people, then each setting with its audience and exceptions. --}}
<section class="space-y-3 text-left" data-wc-setting="blocked" tabindex="-1" aria-labelledby="{{ $this->wirechatElementId('settings-blocked-heading') }}" dusk="settings-blocked">
    <div class="px-3">
        <h3 id="{{ $this->wirechatElementId('settings-blocked-heading') }}" class="flex items-center gap-2 text-sm font-semibold"><x-wirechat::settings-icon name="blocked" class="size-4!" />{{ __('wirechat::privacy.blocked.heading') }}</h3>
        <p class="mt-1 text-[13px] leading-5 text-zinc-600 dark:text-zinc-400">{{ __('wirechat::privacy.blocked.description') }}</p>
    </div>
    <div class="wc-settings-group">
        @foreach ($blockedPeople as $blocked)
            <div class="wc-settings-row flex-wrap justify-end" wire:key="blocked-{{ $blocked->id }}">
                <span class="wc-settings-symbol bg-zinc-500"><x-wirechat::settings-icon name="person" /></span>
                <span class="min-w-28 flex-1 truncate">{{ $blocked->peer?->wirechat_name }}</span>
                <button type="button" wire:click="removePrivacyException(@js($blocked->id))" wire:loading.attr="disabled" wire:target="removePrivacyException"
                    class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-full px-2 py-1 text-[13px] text-red-700 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-red-400">
                    <x-wirechat::settings-icon name="unblock" class="size-4!" />
                    {{ __('wirechat::privacy.blocked.unblock') }}
                </button>
            </div>
        @endforeach
        <button type="button" wire:click="openPrivacyList('blocked')" dusk="settings-blocked-add" class="wc-settings-row w-full cursor-pointer text-start">
            <span class="wc-settings-symbol bg-rose-600"><x-wirechat::settings-icon name="person-add" /></span>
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
            <h3 id="{{ $this->wirechatElementId('settings-'.$setting.'-heading') }}" class="flex items-center gap-2 text-sm font-semibold"><x-wirechat::settings-icon :name="$rule['anchor']" class="size-4!" />{{ __('wirechat::privacy.'.$setting.'.heading') }}</h3>
            <p class="mt-1 text-[13px] leading-5 text-zinc-600 dark:text-zinc-400">{{ __('wirechat::privacy.'.$setting.'.description') }}</p>
        </div>
        <div class="wc-settings-group" role="radiogroup" aria-labelledby="{{ $this->wirechatElementId('settings-'.$setting.'-heading') }}">
            @foreach ($rule['choices'] as $choice)
                <button type="button" role="radio" aria-checked="{{ $rule['audience'] === $choice ? 'true' : 'false' }}"
                    wire:key="privacy-{{ $setting }}-{{ $choice }}" wire:click="setPrivacyAudience(@js($setting), @js($choice))"
                    wire:loading.attr="disabled" wire:target="setPrivacyAudience"
                    dusk="settings-privacy-{{ $setting }}-{{ $choice }}" class="wc-settings-row w-full cursor-pointer text-start">
                    <span class="wc-settings-symbol bg-zinc-500"><x-wirechat::settings-icon :name="$choice" /></span>
                    <span class="min-w-0 flex-1">
                        {{ __('wirechat::presence.settings.'.$choice) }}
                        @if ($choice === 'contacts')
                            <small>{{ __('wirechat::presence.settings.contacts_hint') }}</small>
                        @endif
                    </span>
                    <x-wirechat::settings-icon name="check" @class(['text-wc-brand', 'invisible' => $rule['audience'] !== $choice]) />
                </button>
            @endforeach
        </div>
        @foreach (['always' => 'always_allow', 'never' => 'never_allow'] as $list => $label)
            @if ($rule[$list]->isNotEmpty())
                <div wire:key="privacy-{{ $setting }}-{{ $list }}">
                    <h4 class="flex items-center gap-2 px-3 pb-1 text-[13px] font-semibold text-zinc-600 dark:text-zinc-400"><x-wirechat::settings-icon :name="$list" class="size-4!" />{{ __('wirechat::privacy.'.$label) }}</h4>
                    <div class="wc-settings-group">
                        @foreach ($rule[$list] as $exception)
                            <div class="wc-settings-row flex-wrap justify-end" wire:key="privacy-exception-{{ $exception->id }}">
                                <span class="wc-settings-symbol bg-zinc-500"><x-wirechat::settings-icon name="person" /></span>
                                <span class="min-w-28 flex-1 truncate">{{ $exception->peer?->wirechat_name }}</span>
                                <button type="button" wire:click="removePrivacyException(@js($exception->id))" wire:loading.attr="disabled" wire:target="removePrivacyException"
                                    class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-full px-2 py-1 text-[13px] text-red-700 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-red-400">
                                    <x-wirechat::settings-icon name="remove" class="size-4!" />
                                    {{ __('wirechat::presence.settings.remove') }}
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
        <button type="button" wire:click="openPrivacyList(@js($setting))" dusk="settings-privacy-{{ $setting }}-add"
            class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg px-3 py-1 text-[13px] font-semibold outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500">
            <x-wirechat::settings-icon name="add" class="size-4!" />
            {{ __('wirechat::privacy.add_exception') }}
        </button>
        @if ($privacyList === $setting)
            @include('wirechat::livewire.chats.settings.partials.privacy-picker', ['picks' => [[true, __('wirechat::privacy.always_allow')], [false, __('wirechat::privacy.never_allow')]]])
        @endif
    </section>
@endforeach
