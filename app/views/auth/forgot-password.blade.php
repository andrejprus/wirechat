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
    <p><x-wirechat::link href="{{ route('login') }}" class="inline-flex items-center gap-1 align-bottom font-medium text-primary-600 hover:underline dark:text-primary-400">@include('app::auth.icon', ['name' => 'arrow-left', 'class' => 'size-4']){{ __('app::auth.back') }}</x-wirechat::link></p>
@endsection
