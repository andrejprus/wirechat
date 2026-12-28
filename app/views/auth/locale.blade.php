<form method="POST" action="{{ route('locale.update') }}" class="flex items-center justify-center gap-2"
    @if ($inSettings ?? false) data-wc-setting="language" x-show="!term || matches($el.querySelector('label'))" @endif>
    @csrf
    <x-wirechat::label @class([
            'wc-settings-row cursor-pointer' => $inSettings ?? false,
            'app-locale-field relative block w-full max-w-60' => ! ($inSettings ?? false),
        ])
        :data-wc-search="($inSettings ?? false) ? __('app::auth.language') : null">
        @if ($inSettings ?? false)
            <span class="wc-settings-symbol bg-sky-500"><x-wirechat::settings-icon name="language" /></span>
            <span class="flex min-w-0 flex-1 flex-wrap items-center justify-between gap-x-3 gap-y-0.5">
                <span>{{ __('app::auth.language') }}</span>
                <span aria-hidden="true" translate="no" lang="{{ $currentLocale }}" class="app-locale-value text-sm font-normal text-zinc-600 dark:text-zinc-400">
                    {{ $locales[$currentLocale] ?? $currentLocale }}
                </span>
            </span>
            <x-wirechat::icons.chevron-right class="size-4 shrink-0 rotate-90 text-zinc-400" />
        @else
            <span class="sr-only">{{ __('app::auth.language') }}</span>
        @endif
        <x-wirechat::select name="locale" dusk="locale" translate="no"
            :x-on:change="($inSettings ?? false) ? '$el.form.requestSubmit()' : null"
            :x-on:keydown.escape="($inSettings ?? false) ? 'escapeSelect($event)' : null"
            :data-submit-locale="! ($inSettings ?? false)"
            @class([
                'app-locale',
                'absolute inset-0 size-full cursor-pointer opacity-0' => $inSettings ?? false,
                'min-h-11 w-full cursor-pointer appearance-none rounded-xl border border-zinc-300 bg-white py-2 pl-4 pr-10 text-base font-medium text-zinc-800 shadow-sm transition-colors hover:border-zinc-400 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-700 dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-100 dark:hover:border-zinc-400 dark:focus-visible:outline-zinc-200' => ! ($inSettings ?? false),
            ])>
            @foreach ($locales as $code => $name)
                <option value="{{ $code }}" lang="{{ $code }}" dusk="locale-{{ $code }}" @selected($code === $currentLocale)>{{ $name }}</option>
            @endforeach
        </x-wirechat::select>
        @unless ($inSettings ?? false)
            <span class="app-locale-caption app-locale-value bg-white font-medium text-zinc-800 dark:bg-zinc-800 dark:text-zinc-100" aria-hidden="true" translate="no"></span>
            <x-wirechat::icons.chevron-down-20 class="pointer-events-none absolute right-3 top-1/2 size-5 -translate-y-1/2 text-zinc-500 dark:text-zinc-300" />
        @endunless
    </x-wirechat::label>
    <noscript>
        <x-wirechat::button variant="plain" type="submit" class="rounded-lg border border-zinc-400 p-2.5" aria-label="{{ __('app::auth.language') }}">
            @include('app::auth.icon', ['name' => 'check-circle'])
        </x-wirechat::button>
    </noscript>
</form>
