<form method="POST" action="{{ route('locale.update') }}" class="flex items-center justify-center gap-2">
    @csrf
    <x-wirechat::label class="block w-full max-w-60">
        <span class="sr-only">{{ __('app::auth.language') }}</span>
        <x-wirechat::select glyph="globe" name="locale" dusk="locale" translate="no" data-submit-locale class="app-locale">
            @foreach ($locales as $code => $name)
                <option value="{{ $code }}" lang="{{ $code }}" dusk="locale-{{ $code }}" @selected($code === $currentLocale)>{{ $name }}</option>
            @endforeach
        </x-wirechat::select>
    </x-wirechat::label>
    <noscript>
        <x-wirechat::button variant="plain" type="submit" class="rounded-lg border border-zinc-400 p-2.5" aria-label="{{ __('app::auth.language') }}">
            @include('app::auth.icon', ['name' => 'check-circle'])
        </x-wirechat::button>
    </noscript>
</form>
