{{-- Why a field, an upload or a recording was refused. --}}
<p {{ $attributes->merge(['role' => 'alert'])->class('wc-field-error') }}>
    <x-wirechat::glyph name="warning" />
    <span>{{ $slot }}</span>
</p>
