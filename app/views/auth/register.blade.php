@extends('app::auth.layout', ['title' => __('app::auth.register.title')])

@section('form')
    @if ($registrationClosed)
        <p role="status" class="mt-6 text-center text-sm">{{ __('account::settings.registration_refused.closed') }}</p>
    @else
        <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
            @csrf
            @include('app::auth.field', ['name' => 'name', 'label' => __('app::auth.fields.name'), 'autocomplete' => 'name', 'autofocus' => true])
            @include('app::auth.field', ['name' => 'email', 'type' => 'email', 'label' => __('app::auth.fields.email'), 'autocomplete' => 'username'])
            @include('app::auth.field', ['name' => 'password', 'type' => 'password', 'label' => __('app::auth.fields.password'), 'autocomplete' => 'new-password'])
            @include('app::auth.field', ['name' => 'password_confirmation', 'type' => 'password', 'label' => __('app::auth.fields.password_confirmation'), 'autocomplete' => 'new-password'])
            @include('app::auth.submit', ['label' => __('app::auth.register.submit'), 'icon' => 'user-plus'])
        </form>
    @endif
@endsection

@section('links')
    <p>{{ __('app::auth.register.have_account') }}
        @include('app::auth.link', ['href' => route('login'), 'icon' => 'login', 'label' => __('app::auth.login.submit')])
    </p>
@endsection
