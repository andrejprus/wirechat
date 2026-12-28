<p {{ $attributes->merge(['role' => 'alert'])->class('wc-field-error') }}>
    <x-wirechat::glyph name="warning" />
    <span>{{ $slot }}</span>
</p>
