@extends('app::auth.layout', ['title' => __('app::auth.login.title')])

@section('form')
    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
        @foreach(session('signedOutPanels', []) as $panel)
            <template data-signed-out-panel="{{ $panel }}"></template>
        @endforeach
        @csrf
        @include('app::auth.field', ['name' => 'email', 'type' => 'email', 'label' => __('app::auth.fields.email'), 'autocomplete' => 'username', 'autofocus' => true])
        @include('app::auth.field', ['name' => 'password', 'type' => 'password', 'label' => __('app::auth.fields.password'), 'autocomplete' => 'current-password'])

        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
            @if ($canRemember)
                <x-wirechat::label class="flex items-center gap-2 text-zinc-600 dark:text-zinc-300">
                    <x-wirechat::input type="checkbox" name="remember" value="1" class="size-4 accent-primary-600" :checked="(bool) old('remember')" />
                    {{ __('app::auth.login.remember') }}
                </x-wirechat::label>
            @endif
            @include('app::auth.link', ['href' => route('password.request'), 'icon' => 'question', 'label' => __('app::auth.login.forgot')])
        </div>

        @include('app::auth.submit', ['label' => __('app::auth.login.submit'), 'icon' => 'login'])
    </form>
@endsection

@section('links')
    <p>{{ __('app::auth.login.no_account') }}
        @include('app::auth.link', ['href' => route('register'), 'icon' => 'user-plus', 'label' => __('app::auth.register.title')])
    </p>
@endsection
