@extends('demo::auth.layout', ['title' => __('demo::auth.forgot.title')])

@section('form')
    <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">{{ __('demo::auth.forgot.intro') }}</p>

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
        @csrf
        @include('demo::auth.field', ['name' => 'email', 'type' => 'email', 'label' => __('demo::auth.fields.email'), 'autocomplete' => 'username', 'autofocus' => true])
        @include('demo::auth.submit', ['label' => __('demo::auth.forgot.submit'), 'icon' => 'paper-airplane'])
    </form>
@endsection

@section('links')
    <p><a href="{{ route('login') }}" class="inline-flex items-center gap-1 align-bottom font-medium text-primary-600 hover:underline dark:text-primary-400">@include('demo::auth.icon', ['name' => 'arrow-left', 'class' => 'size-4']){{ __('demo::auth.back') }}</a></p>
@endsection
