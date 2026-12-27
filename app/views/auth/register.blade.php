@extends('app::auth.layout', ['title' => __('app::auth.register.title')])

@section('form')
    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
        @csrf
        @include('app::auth.field', ['name' => 'name', 'label' => __('app::auth.fields.name'), 'autocomplete' => 'name', 'autofocus' => true])
        @include('app::auth.field', ['name' => 'email', 'type' => 'email', 'label' => __('app::auth.fields.email'), 'autocomplete' => 'username'])
        @include('app::auth.field', ['name' => 'password', 'type' => 'password', 'label' => __('app::auth.fields.password'), 'autocomplete' => 'new-password'])
        @include('app::auth.field', ['name' => 'password_confirmation', 'type' => 'password', 'label' => __('app::auth.fields.password_confirmation'), 'autocomplete' => 'new-password'])
        @include('app::auth.submit', ['label' => __('app::auth.register.submit'), 'icon' => 'user-plus'])
    </form>
@endsection

@section('links')
    <p>{{ __('app::auth.register.have_account') }}
        <x-wirechat::link href="{{ route('login') }}" class="inline-flex items-center gap-1 align-bottom font-medium text-primary-600 hover:underline dark:text-primary-400">@include('app::auth.icon', ['name' => 'login', 'class' => 'size-4']){{ __('app::auth.login.submit') }}</x-wirechat::link>
    </p>
@endsection
