@extends('app::auth.layout', ['title' => __('account::settings.two_factor.title')])

@section('form')
    @if ($codes)
        <p class="mt-3 text-sm">{{ __('account::settings.two_factor.recovery') }}</p>
        <ul class="mt-2 grid grid-cols-2 gap-1 font-mono text-sm" dir="ltr">
            @foreach ($codes as $code)
                <li>{{ $code }}</li>
            @endforeach
        </ul>
    @endif

    @if ($mode === 'setup')
        <p class="mt-3 text-sm">{{ __('account::settings.two_factor.setup') }}</p>
        <p class="mt-2 font-mono text-sm break-all" dir="ltr">{{ $secret }}</p>
        <x-wirechat::link :href="$address" class="mt-2 inline-flex items-center gap-1 text-sm underline"><x-wirechat::glyph name="shield" />{{ __('account::settings.two_factor.open_app') }}</x-wirechat::link>
    @endif

    @if ($mode === 'on')
        <p class="mt-3 flex items-center gap-2 text-sm"><x-wirechat::glyph name="shield" />{{ __('account::settings.two_factor.on') }}</p>
        <form method="POST" action="{{ route('two-factor.destroy') }}" class="mt-4 flex flex-col gap-3">
            @csrf
            @method('DELETE')
            <x-wirechat::label class="flex flex-col gap-1 text-sm">
                {{ __('account::restrictions.password') }}
                <x-wirechat::input type="password" name="password" required autocomplete="current-password" class="rounded-lg border border-zinc-200 bg-white px-2 py-1.5 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
            </x-wirechat::label>
            @error('password') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
            <x-wirechat::button type="submit" size="sm" icon="shield-off">{{ __('account::settings.two_factor.disable') }}</x-wirechat::button>
        </form>
    @else
        <form method="POST" action="{{ route('two-factor.store') }}" class="mt-4 flex flex-col gap-3">
            @csrf
            <x-wirechat::label class="flex flex-col gap-1 text-sm">
                {{ __('account::settings.two_factor.code') }}
                <x-wirechat::input type="text" name="code" required autocomplete="one-time-code" inputmode="text" maxlength="20" class="rounded-lg border border-zinc-200 bg-white px-2 py-1.5 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
            </x-wirechat::label>
            @error('code') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
            @include('app::auth.submit', ['label' => __('account::settings.two_factor.confirm'), 'icon' => 'check-circle'])
        </form>
    @endif
@endsection

@section('links')
    @include('app::auth.link', ['href' => url('/'), 'icon' => 'arrow-left', 'label' => __('account::settings.two_factor.back')])
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <x-wirechat::button variant="plain" type="submit" icon="logout" class="inline-flex items-center gap-1 font-medium text-primary-600 hover:underline dark:text-primary-400">{{ __('app::auth.logout') }}</x-wirechat::button>
    </form>
@endsection
