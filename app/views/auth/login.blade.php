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
            <label class="flex items-center gap-2 text-zinc-600 dark:text-zinc-300">
                <input type="checkbox" name="remember" value="1" class="size-4 accent-primary-600" @checked(old('remember'))>
                {{ __('app::auth.login.remember') }}
            </label>
            <a href="{{ route('password.request') }}" class="inline-flex items-center gap-1 align-bottom font-medium text-primary-600 hover:underline dark:text-primary-400">@include('app::auth.icon', ['name' => 'question', 'class' => 'size-4']){{ __('app::auth.login.forgot') }}</a>
        </div>

        @include('app::auth.submit', ['label' => __('app::auth.login.submit'), 'icon' => 'login'])
    </form>
@endsection

@section('links')
    <p>{{ __('app::auth.login.no_account') }}
        <a href="{{ route('register') }}" class="inline-flex items-center gap-1 align-bottom font-medium text-primary-600 hover:underline dark:text-primary-400">@include('app::auth.icon', ['name' => 'user-plus', 'class' => 'size-4']){{ __('app::auth.register.title') }}</a>
    </p>
@endsection
