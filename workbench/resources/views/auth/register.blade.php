@extends('demo::auth.layout', ['title' => __('demo::auth.register.title')])

@section('form')
    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
        @csrf
        @include('demo::auth.field', ['name' => 'name', 'label' => __('demo::auth.fields.name'), 'autocomplete' => 'name', 'autofocus' => true])
        @include('demo::auth.field', ['name' => 'email', 'type' => 'email', 'label' => __('demo::auth.fields.email'), 'autocomplete' => 'username'])
        @include('demo::auth.field', ['name' => 'password', 'type' => 'password', 'label' => __('demo::auth.fields.password'), 'autocomplete' => 'new-password'])
        @include('demo::auth.field', ['name' => 'password_confirmation', 'type' => 'password', 'label' => __('demo::auth.fields.password_confirmation'), 'autocomplete' => 'new-password'])
        @include('demo::auth.submit', ['label' => __('demo::auth.register.submit'), 'icon' => 'user-plus'])
    </form>
@endsection

@section('links')
    <p>{{ __('demo::auth.register.have_account') }}
        <a href="{{ route('login') }}" class="inline-flex items-center gap-1 align-bottom font-medium text-primary-600 hover:underline dark:text-primary-400">@include('demo::auth.icon', ['name' => 'login', 'class' => 'size-4']){{ __('demo::auth.login.submit') }}</a>
    </p>
@endsection
