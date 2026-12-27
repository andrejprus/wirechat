{{-- Kept for published copies of the earlier security-privacy view, which include this file. --}}
<div x-data="wirechatPrivacy" class="space-y-6">
    <section class="space-y-3 text-left" data-wc-setting="blocked" tabindex="-1" dusk="settings-blocked">
        <h3 class="px-3 text-sm font-semibold">{{ __('wirechat::privacy.blocked.heading') }}</h3>
        @include('wirechat::livewire.chats.settings.partials.blocked-panel')
    </section>
    @foreach ($privacyRules as $setting => $rule)
        <section class="space-y-3 text-left" wire:key="privacy-{{ $setting }}" data-wc-setting="{{ $rule['anchor'] }}" tabindex="-1"
            dusk="settings-privacy-{{ $setting }}">
            <h3 class="px-3 text-sm font-semibold">{{ __('wirechat::privacy.'.$setting.'.heading') }}</h3>
            @include('wirechat::livewire.chats.settings.partials.rule-panel')
        </section>
    @endforeach
</div>
