<div class="flex flex-col gap-4 text-sm wrap-anywhere">
    @include('app::admin.loading')
    <div class="flex flex-wrap items-center gap-3">
        <x-wirechat::button size="sm" icon="previous" wire:click="closeCard">{{ __('account::restrictions.back') }}</x-wirechat::button>
        <x-wirechat::avatar :src="$avatar['src']" class="size-16" />
        <div class="min-w-0 flex-1">
            <h2 class="text-base font-semibold" dir="auto">{{ $name }}</h2>
            <p class="text-zinc-500 dark:text-zinc-400">ID {{ $id }} · {{ $email }}</p>
            <p class="flex items-center gap-1 font-medium"><x-wirechat::glyph name="info" />{{ $status }}</p>
        </div>
        <x-wirechat::button size="sm" icon="shield" wire:click="manage({{ $id }})">{{ __('account::restrictions.manage') }}</x-wirechat::button>
        @if ($removable)
            <x-wirechat::button size="sm" icon="trash" class="!text-red-700 dark:!text-red-400" wire:click="startRemoval({{ $id }})">{{ __('account::removal.title') }}</x-wirechat::button>
        @endif
    </div>

    @if ($this->done)
        <p role="status" class="flex items-center gap-2 rounded-lg bg-zinc-100 p-3 dark:bg-zinc-800"><x-wirechat::glyph name="check" />{{ __('account::usercard.done') }}</p>
    @endif

    @if ($this->failed)
        <x-wirechat::field-error>{{ __('account::usercard.not_sent') }}</x-wirechat::field-error>
    @endif

    <dl class="grid gap-x-4 gap-y-2 sm:grid-cols-2">
        @foreach ($facts as $label => $value)
            <div>
                <dt class="text-zinc-500 dark:text-zinc-400">{{ $label }}</dt>
                <dd class="font-medium" dir="auto">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    <section class="flex flex-col gap-2">
        <h3 class="flex items-center gap-2 font-semibold"><x-wirechat::glyph name="lock" />{{ __('account::usercard.security') }}</h3>
        <p class="flex items-center gap-1">
            <x-wirechat::glyph :name="$verified ? 'check' : 'clock'" />
            {{ $verified ? __('account::users.email_confirmed').': '.$verifiedAt : __('account::admin.users.unverified') }}
        </p>
        <p>{{ __('account::users.two_factor') }}: {{ __($twoFactor ? 'account::users.yes' : 'account::users.no') }}</p>
        @if ($canEdit)
            <div class="flex flex-wrap gap-2">
                @unless ($verified)
                    <x-wirechat::button size="sm" icon="check" wire:click="verifyNow" wire:loading.attr="disabled" wire:confirm="{{ __('account::usercard.verify_now') }}?">{{ __('account::usercard.verify_now') }}</x-wirechat::button>
                    <x-wirechat::button size="sm" icon="send" wire:click="resendVerification" wire:loading.attr="disabled">{{ __('account::usercard.resend_verification') }}</x-wirechat::button>
                @endunless
                <x-wirechat::button size="sm" icon="reset" wire:click="sendReset" wire:loading.attr="disabled" wire:confirm="{{ __('account::usercard.send_reset') }}?">{{ __('account::usercard.send_reset') }}</x-wirechat::button>
                @if ($twoFactor)
                    <x-wirechat::button size="sm" icon="shield-off" wire:click="resetTwoFactor" wire:loading.attr="disabled" wire:confirm="{{ __('account::users.reset_two_factor') }}?">{{ __('account::users.reset_two_factor') }}</x-wirechat::button>
                @endif
            </div>
        @endif

        <h4 class="font-medium">{{ __('account::users.sessions') }}</h4>
        <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
            @forelse ($sessions as $session)
                <li wire:key="session-{{ $session['id'] }}" class="flex flex-wrap items-center gap-2 py-2">
                    <p class="min-w-0 flex-1">@include('app::admin.ref', ['ref' => $session['ref']]) · {{ $session['ip'] }}
                        <span class="block text-xs text-zinc-500 dark:text-zinc-400">{{ __('account::users.session_started') }}: {{ $session['started'] }} · {{ __('account::users.last_activity') }}: {{ $session['seen'] }}</span>
                    </p>
                    @if ($canEdit)
                        <x-wirechat::button size="sm" icon="logout" wire:click="endSession({{ $session['id'] }})" wire:loading.attr="disabled" wire:confirm="{{ __('account::users.end_session') }}?">{{ __('account::users.end_session') }}</x-wirechat::button>
                    @endif
                </li>
            @empty
                <li class="py-2 text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</li>
            @endforelse
        </ul>
        @if ($canEdit && $sessions)
            <x-wirechat::button size="sm" icon="logout" class="self-start" wire:click="endAllSessions" wire:loading.attr="disabled" wire:confirm="{{ __('account::users.end_all') }}?">{{ __('account::users.end_all') }}</x-wirechat::button>
        @endif

        @if ($failures)
            <h4 class="font-medium">{{ __('account::users.failed_attempts') }}</h4>
            <ul>
                @foreach ($failures as $entry)
                    <li class="flex items-center gap-1"><x-wirechat::glyph name="warning" />{{ $entry['time'] }} · {{ $entry['ip'] }}</li>
                @endforeach
            </ul>
        @endif
    </section>

    @include('app::admin.records')

    @if ($conversations)
        <section class="flex flex-col gap-1">
            <h3 class="flex items-center gap-2 font-semibold"><x-wirechat::glyph name="chat" />{{ __('account::records.related.conversations') }}</h3>
            @foreach ($conversations as $ref)
                @include('app::admin.ref')
            @endforeach
        </section>
    @endif

    @if ($canEdit)
        @include('app::admin.user-form')
    @endif

    @if ($groups)
        <section class="flex flex-col gap-2">
            <h3 class="flex items-center gap-2 font-semibold"><x-wirechat::glyph name="users" />{{ __('account::admin.nav.groups') }}</h3>
            <ul class="flex flex-col gap-2">
                @foreach ($groups as $group)
                    <li class="flex items-center gap-2">
                        @include('app::admin.ref', ['ref' => $group['ref']])
                        <span>{{ $group['role'] }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section>
        <h3 class="flex items-center gap-2 font-semibold"><x-wirechat::glyph name="ban" />{{ __('account::restrictions.history') }}</h3>
        <ul>
            @forelse ($cases as $case)
                <li>@include('app::admin.ref', ['ref' => $case['ref']]) · {{ $case['line'] }} · {{ $case['state'] }} @if ($case['appeal'])· {{ __('account::restrictions.appeal') }}: {{ $case['appeal'] }}@endif</li>
            @empty
                <li class="py-2 text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</li>
            @endforelse
        </ul>
    </section>

    <section>
        <h3 class="flex items-center gap-2 font-semibold"><x-wirechat::glyph name="flag" />{{ __('account::users.complaints') }}</h3>
        <ul>
            @forelse ($reports as $report)
                <li>@include('app::admin.ref', ['ref' => $report['ref']]) · {{ $report['line'] }} · {{ $report['status'] }}</li>
            @empty
                <li class="py-2 text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</li>
            @endforelse
        </ul>
    </section>

    <section>
        <h3 class="flex items-center gap-2 font-semibold"><x-wirechat::glyph name="login" />{{ __('account::moderation.nav.signins') }}</h3>
        <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
            @forelse ($signIns as $entry)
                <li class="flex items-center gap-2 py-1">
                    <x-wirechat::glyph :name="$entry['ok'] ? 'check' : 'warning'" />
                    @include('app::admin.ref', ['ref' => $entry['ref']])
                    <span>{{ $entry['time'] }} · {{ __($entry['ok'] ? 'account::moderation.signins.success' : 'account::moderation.signins.failed') }} · {{ $entry['ip'] }} · {{ $entry['device'] }}</span>
                </li>
            @empty
                <li class="py-2 text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</li>
            @endforelse
        </ul>
    </section>

    @if ($actions)
        <section>
            <h3 class="flex items-center gap-2 font-semibold"><x-wirechat::glyph name="list" />{{ __('account::moderation.nav.journal') }}</h3>
            <ul>
                @foreach ($actions as $entry)
                    <li>{{ $entry['time'] }} · @include('app::admin.ref', ['ref' => $entry['ref']]) · @if ($entry['by']) @include('app::admin.ref', ['ref' => $entry['by']]) @else {{ $entry['actor'] }} @endif @if ($entry['reason'])· {{ $entry['reason'] }}@endif</li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
