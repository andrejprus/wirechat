@extends('app::auth.layout', ['title' => __($blocked ? 'account::restrictions.blocked_title' : 'account::restrictions.notice_title')])

@section('form')
    @foreach ($cases as $case)
        <section class="mt-6 flex flex-col gap-3 text-sm wrap-anywhere">
            <dl class="space-y-3">
                @foreach ([
                    __('account::restrictions.type') => __('account::restrictions.types.'.$case['type']),
                    __('account::restrictions.reason') => $case['reason'],
                    __('account::restrictions.comment') => $case['comment'],
                    __('account::restrictions.forbidden_actions') => implode(', ', array_map(fn (string $action): string => __('account::restrictions.actions.'.$action), $case['actions'])),
                    __('account::restrictions.started') => $case['starts'],
                    __('account::restrictions.ends') => $case['ends'] ?? ($case['type'] === 'warning' ? null : __('account::restrictions.forever')),
                    __('account::restrictions.remaining') => $case['remaining'],
                ] as $label => $value)
                    @if (filled($value))
                        <div>
                            <dt class="text-zinc-500 dark:text-zinc-400">{{ $label }}</dt>
                            <dd class="font-medium" dir="auto">{{ $value }}</dd>
                        </div>
                    @endif
                @endforeach
            </dl>
            <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('account::restrictions.case', ['number' => $case['number']]) }}</p>

            @if ($case['appeal'])
                <p class="font-medium">{{ __('account::restrictions.appeal') }}: {{ __('account::restrictions.appeal_states.'.$case['appeal']) }}</p>
                @if ($case['answer'])
                    <p dir="auto">{{ $case['answer'] }}</p>
                @endif
            @elseif ($case['appealable'])
                <form method="POST" action="{{ route('account.restriction.appeal', ['case' => $case['number']]) }}" enctype="multipart/form-data" class="flex flex-col gap-2">
                    @csrf
                    <x-wirechat::label for="appeal-{{ $case['number'] }}">{{ __('account::restrictions.appeal_text') }}</x-wirechat::label>
                    <x-wirechat::textarea id="appeal-{{ $case['number'] }}" name="body" rows="3" maxlength="3000" required
                        class="rounded-lg border border-zinc-200 bg-white px-2 py-1.5 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"></x-wirechat::textarea>
                    <x-wirechat::label class="flex flex-col gap-1">
                        {{ __('account::appeals.file') }}
                        <x-wirechat::input type="file" name="file" accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,.txt" />
                    </x-wirechat::label>
                    @error('file') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
                    <x-wirechat::button type="submit" size="sm" icon="send" class="self-start">{{ __('account::restrictions.send_appeal') }}</x-wirechat::button>
                </form>
            @endif
        </section>
    @endforeach

    @if (! $blocked)
        <form method="POST" action="{{ route('account.restriction.acknowledge') }}" class="mt-6">
            @csrf
            <x-wirechat::button type="submit" icon="check">{{ __('account::restrictions.understood') }}</x-wirechat::button>
        </form>
        <form method="POST" action="{{ route('logout') }}" class="mt-2">
            @csrf
            <x-wirechat::button type="submit" icon="logout">{{ __('account::appeals.sign_out') }}</x-wirechat::button>
        </form>
    @endif
@endsection

@section('links')
    @if (array_any($cases, fn (array $case): bool => $case['type'] === 'password'))
        <p>@include('app::auth.link', ['href' => route('password.request'), 'icon' => 'question', 'label' => __('account::restrictions.reset_password')])</p>
    @endif
    <p>@include('app::auth.link', ['href' => route('rules').'#rule-'.($cases[0]['code'] ?? ''), 'icon' => 'question', 'label' => __('account::restrictions.rules')])</p>
    <p>@include('app::auth.link', ['href' => route('account.export'), 'icon' => 'question', 'label' => __('account::restrictions.export')])</p>
    @if ($blocked)
        <p>@include('app::auth.link', ['href' => route('login'), 'icon' => 'arrow-left', 'label' => __('app::auth.back')])</p>
    @endif
@endsection
