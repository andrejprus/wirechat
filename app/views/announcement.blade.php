@extends('app::auth.layout', ['title' => $announcement->title()])

@section('form')
    <p class="mt-4 whitespace-pre-line wrap-anywhere" dir="auto">{{ $announcement->body() }}</p>
    @unless (session('status'))
        <form method="POST" action="{{ $action }}" class="mt-4 flex justify-end">
            @csrf
            <x-wirechat::button variant="plain" type="submit" icon="check" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 font-medium underline">
                {{ __($announcement->needs_confirmation ? 'account::announcements.confirm' : 'account::announcements.close') }}
            </x-wirechat::button>
        </form>
    @endunless
@endsection
