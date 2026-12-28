<x-wirechat::select glyph="globe" id="{{ $field['id'] }}" :attributes="$field['attributes']" dusk="settings-profile-locale" class="app-locale">
    <option value="">{{ __('account::profile.default') }}</option>
    @foreach ($field['languages'] as $code => $language)
        <option value="{{ $code }}" lang="{{ $code }}" translate="no">{{ $language }}</option>
    @endforeach
</x-wirechat::select>
