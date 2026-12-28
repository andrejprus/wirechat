<x-wirechat::settings-page :title="__('app::auth.language')" :title-id="'wc-title-'.$this->getId()"
    heading-dusk="settings-language-heading">
    <div class="wc-settings-body">
        <form method="POST" action="{{ route('locale.update') }}" data-wc-setting="language"
            class="wc-settings-group divide-y divide-zinc-100 dark:divide-zinc-800">
            @csrf
            @foreach ($locales as $code => $name)
                <x-wirechat::button variant="plain" type="submit" name="locale" value="{{ $code }}" dusk="locale-{{ $code }}"
                    class="wc-settings-row cursor-pointer" aria-current="{{ $code === $currentLocale ? 'true' : 'false' }}">
                    <span class="app-locale-value min-w-0 flex-1" lang="{{ $code }}" translate="no">{{ $name }}</span>
                    @if ($code === $currentLocale)
                        <x-wirechat::icons.check class="size-5 shrink-0 stroke-[2.5] text-primary-600 dark:text-primary-400" />
                    @endif
                </x-wirechat::button>
            @endforeach
        </form>
    </div>
</x-wirechat::settings-page>
