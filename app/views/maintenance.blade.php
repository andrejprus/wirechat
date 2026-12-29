@extends('app::auth.layout', ['title' => __('account::settings.maintenance_title')])

@section('form')
    <p class="mt-3 flex items-start gap-2 whitespace-pre-line" dir="auto"><x-wirechat::glyph name="clock" class="mt-0.75" />{{ $text }}</p>
@endsection

@section('links')
    @include('app::auth.link', ['href' => route('login'), 'icon' => 'login', 'label' => __('app::auth.login.title')])
@endsection
