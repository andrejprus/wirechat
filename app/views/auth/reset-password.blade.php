@extends('app::auth.layout', ['title' => __('app::auth.reset.title')])

@section('form')
    <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">
        @csrf
        <x-wirechat::input type="hidden" name="token" value="{{ $token }}" />
        @include('app::auth.field', ['name' => 'email', 'type' => 'email', 'label' => __('app::auth.fields.email'), 'autocomplete' => 'username', 'value' => $email])
        @include('app::auth.field', ['name' => 'password', 'type' => 'password', 'label' => __('app::auth.fields.new_password'), 'autocomplete' => 'new-password', 'autofocus' => true])
        @include('app::auth.field', ['name' => 'password_confirmation', 'type' => 'password', 'label' => __('app::auth.fields.password_confirmation'), 'autocomplete' => 'new-password'])
        @include('app::auth.submit', ['label' => __('app::auth.reset.submit'), 'icon' => 'key'])
    </form>
@endsection

@section('links')
    <p><x-wirechat::link href="{{ route('password.request') }}" class="inline-flex items-center gap-1 align-bottom font-medium text-primary-600 hover:underline dark:text-primary-400">@include('app::auth.icon', ['name' => 'arrow-path', 'class' => 'size-4']){{ __('app::auth.reset.again') }}</x-wirechat::link></p>
    <p><x-wirechat::link href="{{ route('login') }}" class="inline-flex items-center gap-1 align-bottom font-medium text-primary-600 hover:underline dark:text-primary-400">@include('app::auth.icon', ['name' => 'arrow-left', 'class' => 'size-4']){{ __('app::auth.back') }}</x-wirechat::link></p>
@endsection
