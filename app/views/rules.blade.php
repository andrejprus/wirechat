@extends('app::auth.layout', ['title' => __('account::reasons.title')])

@section('form')
    <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">{{ __('account::reasons.intro') }}</p>

    <dl class="mt-6 space-y-4 text-sm">
        @foreach ($rules as $category => $items)
            <div>
                <dt class="font-semibold">{{ $category }}</dt>
                <dd class="mt-1 text-zinc-600 dark:text-zinc-300">{{ implode(' · ', $items) }}</dd>
            </div>
        @endforeach
    </dl>
@endsection
