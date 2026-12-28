@extends('app::auth.layout', ['title' => __('app::auth.forgot.title')])

@section('form')
    <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">{{ __('app::auth.forgot.intro') }}</p>

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
        @csrf
        @include('app::auth.field', ['name' => 'email', 'type' => 'email', 'label' => __('app::auth.fields.email'), 'autocomplete' => 'username', 'autofocus' => true])
        @include('app::auth.submit', ['label' => __('app::auth.forgot.submit'), 'icon' => 'paper-airplane'])
    </form>
@endsection

@section('links')
    <p>@include('app::auth.link', ['href' => route('login'), 'icon' => 'arrow-left', 'label' => __('app::auth.back')])</p>
@endsection
