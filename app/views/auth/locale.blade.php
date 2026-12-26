{{-- Buttons, not a <select>: they work without JavaScript. --}}
<form method="POST" action="{{ route('locale.update') }}" aria-label="{{ __('app::auth.language') }}" class="flex flex-wrap justify-center gap-1 text-sm">
    @csrf
    @foreach ($locales as $code => $name)
        <button type="submit" name="locale" value="{{ $code }}" lang="{{ $code }}" dusk="locale-{{ $code }}"
            @if ($code === $currentLocale) aria-current="true" @endif
            class="rounded-md px-2 py-1 text-zinc-600 hover:bg-zinc-200 aria-current:bg-zinc-200 aria-current:font-semibold aria-current:text-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-700 dark:aria-current:bg-zinc-700 dark:aria-current:text-zinc-100">{{ $name }}</button>
    @endforeach
</form>
