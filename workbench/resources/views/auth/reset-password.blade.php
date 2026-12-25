@extends('demo::auth.layout', ['title' => __('demo::auth.reset.title')])

@section('form')
    <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        @include('demo::auth.field', ['name' => 'email', 'type' => 'email', 'label' => __('demo::auth.fields.email'), 'autocomplete' => 'username', 'value' => $email])
        @include('demo::auth.field', ['name' => 'password', 'type' => 'password', 'label' => __('demo::auth.fields.new_password'), 'autocomplete' => 'new-password', 'autofocus' => true])
        @include('demo::auth.field', ['name' => 'password_confirmation', 'type' => 'password', 'label' => __('demo::auth.fields.password_confirmation'), 'autocomplete' => 'new-password'])
        @include('demo::auth.submit', ['label' => __('demo::auth.reset.submit'), 'icon' => 'key'])
    </form>
@endsection

@section('links')
    <p><a href="{{ route('password.request') }}" class="inline-flex items-center gap-1 align-bottom font-medium text-primary-600 hover:underline dark:text-primary-400">@include('demo::auth.icon', ['name' => 'arrow-path', 'class' => 'size-4']){{ __('demo::auth.reset.again') }}</a></p>
    <p><a href="{{ route('login') }}" class="inline-flex items-center gap-1 align-bottom font-medium text-primary-600 hover:underline dark:text-primary-400">@include('demo::auth.icon', ['name' => 'arrow-left', 'class' => 'size-4']){{ __('demo::auth.back') }}</a></p>
@endsection
