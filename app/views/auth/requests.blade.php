@extends('app::auth.layout', ['title' => __('account::removal.my_data')])

@section('form')
    <div class="mt-6 flex flex-col gap-4 text-sm">
        <p>@include('app::auth.link', ['href' => route('account.export'), 'icon' => 'question', 'label' => __('account::restrictions.export')])</p>

        @if (! $pending)
            <form method="POST" action="{{ route('account.requests.store') }}" class="flex flex-col gap-2">
                @csrf
                <x-wirechat::input type="hidden" name="type" value="deletion" />
                <p>{{ __('account::removal.ask_deletion_help') }}</p>
                <x-wirechat::button type="submit" size="sm" icon="trash" class="self-start !text-red-700 dark:!text-red-400">{{ __('account::removal.ask_deletion') }}</x-wirechat::button>
            </form>
        @endif

        <ul class="flex flex-col divide-y divide-zinc-200 dark:divide-zinc-700">
            @foreach ($requests as $entry)
                <li class="py-2">
                    <p class="font-medium">{{ __('account::removal.request_types.'.$entry['type']) }} · {{ __('account::removal.request_states.'.$entry['status']) }}</p>
                    <p class="text-zinc-500 dark:text-zinc-400">{{ $entry['sent'] }}@if ($entry['due']) · {{ __('account::removal.due', ['date' => $entry['due']]) }}@endif</p>
                </li>
            @endforeach
        </ul>
    </div>
@endsection

@section('links')
    <p>@include('app::auth.link', ['href' => url('/'), 'icon' => 'arrow-left', 'label' => __('account::admin.nav.chats')])</p>
@endsection
