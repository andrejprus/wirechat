@if ($secretStartUrl ?? null)
    <form method="POST" action="{{ $secretStartUrl }}">
        @csrf
        <x-wirechat::button type="submit" variant="plain" class="wc-dropdown-item">
            <x-wirechat::glyph name="lock" />
            {{ __('wirechat::secret.title') }}
        </x-wirechat::button>
    </form>
@endif
