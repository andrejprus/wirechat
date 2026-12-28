<form method="POST" action="{{ route('locale.update') }}" class="flex items-center justify-center gap-2">
    @csrf
    <x-wirechat::label class="app-locale-field relative block w-full max-w-60">
        <span class="sr-only">{{ __('app::auth.language') }}</span>
        <x-wirechat::select name="locale" dusk="locale" translate="no" data-submit-locale
            class="app-locale min-h-11 w-full cursor-pointer appearance-none rounded-xl border border-zinc-300 bg-white py-2 pl-4 pr-10 text-base font-medium text-zinc-800 shadow-sm transition-colors hover:border-zinc-400 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-700 dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-100 dark:hover:border-zinc-400 dark:focus-visible:outline-zinc-200">
            @foreach ($locales as $code => $name)
                <option value="{{ $code }}" lang="{{ $code }}" dusk="locale-{{ $code }}" @selected($code === $currentLocale)>{{ $name }}</option>
            @endforeach
        </x-wirechat::select>
        <span class="app-locale-caption app-locale-value bg-white font-medium text-zinc-800 dark:bg-zinc-800 dark:text-zinc-100" aria-hidden="true" translate="no"></span>
        <x-wirechat::icons.chevron-down-20 class="pointer-events-none absolute right-3 top-1/2 size-5 -translate-y-1/2 text-zinc-500 dark:text-zinc-300" />
    </x-wirechat::label>
    <noscript>
        <x-wirechat::button variant="plain" type="submit" class="rounded-lg border border-zinc-400 p-2.5" aria-label="{{ __('app::auth.language') }}">
            @include('app::auth.icon', ['name' => 'check-circle'])
        </x-wirechat::button>
    </noscript>
</form>
