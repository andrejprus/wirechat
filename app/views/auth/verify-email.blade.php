@extends('app::auth.layout', ['title' => __('app::auth.verify.title')])

@section('form')
    <p class="mt-2 text-sm break-words text-zinc-500 dark:text-zinc-400">{{ __('app::auth.verify.intro', ['email' => $email]) }}</p>

    @if ($reason)
        <div class="mt-4 text-sm wrap-anywhere">
            <p class="font-medium" dir="auto">{{ __('account::restrictions.reason') }}: {{ $reason }}</p>
            @if ($comment)
                <p dir="auto">{{ $comment }}</p>
            @endif
        </div>
    @endif

    <form method="POST" action="{{ route('verification.send') }}" class="mt-6">
        @csrf
        @include('app::auth.submit', ['label' => __('app::auth.verify.resend'), 'icon' => 'paper-airplane'])
    </form>
@endsection

@section('links')
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <x-wirechat::button variant="plain" type="submit" class="inline-flex items-center gap-1 font-medium text-primary-600 hover:underline dark:text-primary-400">@include('app::auth.icon', ['name' => 'arrow-left', 'class' => 'size-4']){{ __('app::auth.logout') }}</x-wirechat::button>
    </form>
@endsection
