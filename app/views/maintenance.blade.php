@extends('app::auth.layout', ['title' => __('account::settings.maintenance_title')])

@section('form')
    <p class="mt-3 flex items-start gap-2 whitespace-pre-line" dir="auto"><x-wirechat::glyph name="clock" />{{ $text }}</p>
@endsection

@section('links')
    <x-wirechat::link :href="route('login')" class="underline">{{ __('app::auth.login.title') }}</x-wirechat::link>
@endsection
