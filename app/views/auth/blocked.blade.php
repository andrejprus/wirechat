@extends('app::auth.layout', ['title' => __('account::restrictions.blocked_title')])

@section('form')
    <dl class="mt-6 space-y-3 text-sm wrap-anywhere">
        @foreach ([
            __('account::restrictions.type') => __('account::restrictions.types.'.$type),
            __('account::restrictions.reason') => $reason,
            __('account::restrictions.comment') => $comment,
            __('account::restrictions.started') => $starts,
            __('account::restrictions.ends') => $ends ?? __('account::restrictions.forever'),
            __('account::restrictions.remaining') => $remaining,
        ] as $label => $value)
            @if (filled($value))
                <div>
                    <dt class="text-zinc-500 dark:text-zinc-400">{{ $label }}</dt>
                    <dd class="font-medium" dir="auto">{{ $value }}</dd>
                </div>
            @endif
        @endforeach
    </dl>
    <p class="mt-4 text-xs text-zinc-500 dark:text-zinc-400">{{ __('account::restrictions.case', ['number' => $number]) }}</p>
@endsection

@section('links')
    @if ($type === 'password')
        <p>@include('app::auth.link', ['href' => route('password.request'), 'icon' => 'question', 'label' => __('account::restrictions.reset_password')])</p>
    @endif
    <p>@include('app::auth.link', ['href' => route('rules'), 'icon' => 'question', 'label' => __('account::restrictions.rules')])</p>
    <p>@include('app::auth.link', ['href' => route('login'), 'icon' => 'arrow-left', 'label' => __('app::auth.back')])</p>
@endsection
