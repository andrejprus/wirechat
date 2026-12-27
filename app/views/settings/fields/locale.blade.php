<div class="app-locale-field relative">
    <select id="{{ $field['id'] }}" {{ $field['attributes'] }} dusk="settings-profile-locale"
        x-on:keydown.escape="escapeSelect($event)" x-effect="showLanguage($el, $wire.details.locale)"
        class="app-locale app-field flex min-h-11.5! items-center justify-between px-3 py-2">
        <option value="">{{ __('account::profile.default') }}</option>
        @foreach ($field['languages'] as $code => $language)
            <option value="{{ $code }}" lang="{{ $code }}" translate="no">{{ $language }}</option>
        @endforeach
    </select>
    <span wire:ignore class="app-locale-caption app-locale-value" aria-hidden="true" translate="no"></span>
</div>
