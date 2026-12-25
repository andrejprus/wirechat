@extends('demo::auth.layout', ['title' => __('demo::auth.login.title')])

@section('form')
    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
        @csrf
        @include('demo::auth.field', ['name' => 'email', 'type' => 'email', 'label' => __('demo::auth.fields.email'), 'autocomplete' => 'username', 'autofocus' => true])
        @include('demo::auth.field', ['name' => 'password', 'type' => 'password', 'label' => __('demo::auth.fields.password'), 'autocomplete' => 'current-password'])

        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
            <label class="flex items-center gap-2 text-zinc-600 dark:text-zinc-300">
                <input type="checkbox" name="remember" value="1" class="size-4 accent-primary-600" @checked(old('remember'))>
                {{ __('demo::auth.login.remember') }}
            </label>
            <a href="{{ route('password.request') }}" class="inline-flex items-center gap-1 align-bottom font-medium text-primary-600 hover:underline dark:text-primary-400">@include('demo::auth.icon', ['name' => 'question', 'class' => 'size-4']){{ __('demo::auth.login.forgot') }}</a>
        </div>

        @include('demo::auth.submit', ['label' => __('demo::auth.login.submit'), 'icon' => 'login'])
    </form>
@endsection

@section('links')
    <p>{{ __('demo::auth.login.no_account') }}
        <a href="{{ route('register') }}" class="inline-flex items-center gap-1 align-bottom font-medium text-primary-600 hover:underline dark:text-primary-400">@include('demo::auth.icon', ['name' => 'user-plus', 'class' => 'size-4']){{ __('demo::auth.register.title') }}</a>
    </p>
@endsection
