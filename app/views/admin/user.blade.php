<div class="flex min-w-0 flex-col gap-4 text-sm">
    <div hidden x-data="wirechatBackStep('closeCard')" wire:key="admin-card-step"></div>
    @include('app::admin.loading', ['target' => 'closeCard, manage, startRemoval', 'except' => 'closeCard, manage, startRemoval'])
    <div wire:loading.delay.remove wire:target="closeCard, manage, startRemoval" class="flex min-w-0 flex-col gap-4">
        <x-wirechat::subject-header :title="$name">
            <x-slot:back>
                <x-wirechat::button size="sm" variant="subtle" icon="previous" class="-ms-2 px-2!" wire:click="closeCard">{{ __('account::restrictions.back') }}</x-wirechat::button>
            </x-slot:back>
            <x-slot:picture>
                <x-wirechat::avatar :src="$avatar['src']" class="size-16" />
            </x-slot:picture>
            <p class="flex min-w-0 items-center gap-1.5 text-zinc-500 dark:text-zinc-400" title="ID {{ $id }}"><x-wirechat::glyph :name="$fieldGlyphs['id'] ?? 'record'" flush class="shrink-0" /><span class="truncate">ID {{ $id }}</span></p>
            <p class="shrink-0"><x-wirechat::badge :icon="$statusGlyph ?? 'info'">{{ $status }}</x-wirechat::badge></p>
            <x-slot:actions>
                <x-wirechat::button size="sm" variant="primary" icon="shield" wire:click="manage({{ $id }})">{{ __('account::restrictions.manage') }}</x-wirechat::button>
                @if ($removable)
                    <x-wirechat::button size="sm" variant="danger" icon="trash" wire:click="startRemoval({{ $id }})">{{ __('account::removal.title') }}</x-wirechat::button>
                @endif
            </x-slot:actions>
        </x-wirechat::subject-header>

        @if ($this->failed)
            <x-wirechat::field-error class="wc-gutter">{{ __('account::usercard.not_sent') }}</x-wirechat::field-error>
        @endif

        <div class="wc-columns @5xl:grid-cols-[minmax(0,1fr)_minmax(0,26rem)]">
            <div class="flex min-w-0 flex-col gap-4">
                <x-wirechat::card>
                    <x-wirechat::facts>
                        @foreach ($facts as $label => $value)
                            <x-wirechat::fact :label="$label" :icon="$factGlyphs[$label] ?? 'info'" :value="$value" />
                        @endforeach
                    </x-wirechat::facts>
                </x-wirechat::card>

                <x-wirechat::card :title="__('account::usercard.security')" icon="lock">
                    <div class="wc-bar">
                        <x-wirechat::badge :tone="$verified ? 'success' : 'warning'" :icon="$verified ? 'check' : 'warning'">{{ $verified ? __('account::users.email_confirmed').': '.$verifiedAt : __('account::admin.users.unverified') }}</x-wirechat::badge>
                        <x-wirechat::badge icon="shield">{{ __('account::users.two_factor') }}: {{ __($twoFactor ? 'account::users.yes' : 'account::users.no') }}</x-wirechat::badge>
                    </div>
                    @if ($canEdit)
                        @if ($twoFactor)
                            @include('app::admin.field', ['name' => 'resetSecret', 'label' => __('account::restrictions.password'), 'long' => false, 'inputType' => 'password'])
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('account::security.hint') }}</p>
                        @endif
                        <div class="wc-bar">
                            @unless ($verified)
                                <x-wirechat::button size="sm" icon="check" wire:click="verifyNow" wire:loading.attr="disabled" wire:confirm="{{ __('account::usercard.verify_now') }}?">{{ __('account::usercard.verify_now') }}</x-wirechat::button>
                                <x-wirechat::button size="sm" icon="send" wire:click="resendVerification" wire:loading.attr="disabled">{{ __('account::usercard.resend_verification') }}</x-wirechat::button>
                            @endunless
                            <x-wirechat::button size="sm" icon="reset" wire:click="sendReset" wire:loading.attr="disabled" wire:confirm="{{ __('account::usercard.send_reset') }}?">{{ __('account::usercard.send_reset') }}</x-wirechat::button>
                            @if ($twoFactor)
                                <x-wirechat::button size="sm" icon="shield-off" wire:click="resetTwoFactor" data-wc-danger wire:loading.attr="disabled" wire:confirm="{{ __('account::users.reset_two_factor') }}?">{{ __('account::users.reset_two_factor') }}</x-wirechat::button>
                            @endif
                        </div>
                    @endif

                    <h3 class="flex items-center gap-1.5 font-semibold"><x-wirechat::glyph :name="$sectionGlyphs['sessions'] ?? 'lock'" flush />{{ __('account::users.sessions') }}</h3>
                    <ul class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @forelse ($sessions as $session)
                            <li wire:key="session-{{ $session['id'] }}" class="wc-entry">
                                @include('app::admin.ref', ['ref' => $session['ref']])
                                <span class="tabular-nums">{{ $session['ip'] }}</span>
                                <span class="flex-1 truncate text-zinc-500 dark:text-zinc-400" title="{{ __('account::users.session_started') }}: {{ $session['started'] }}. {{ __('account::users.last_activity') }}: {{ $session['seen'] }}"><x-wirechat::glyph :name="$fieldGlyphs['last_sign_in'] ?? 'login'" />{{ __('account::users.session_started') }}: {{ $session['started'] }}. <x-wirechat::glyph :name="$fieldGlyphs['last_activity'] ?? 'clock'" />{{ __('account::users.last_activity') }}: {{ $session['seen'] }}</span>
                                @if ($canEdit)
                                    <x-wirechat::button size="sm" icon="logout" wire:click="endSession({{ $session['id'] }})" data-wc-danger wire:loading.attr="disabled" wire:confirm="{{ __('account::users.end_session') }}?">{{ __('account::users.end_session') }}</x-wirechat::button>
                                @endif
                            </li>
                        @empty
                            <li><x-wirechat::empty-state :icon="$sectionGlyphs['sessions'] ?? 'lock'" compact>{{ __('account::admin.empty') }}</x-wirechat::empty-state></li>
                        @endforelse
                    </ul>
                    @if ($canEdit && $sessions)
                        <x-wirechat::button size="sm" variant="danger" icon="logout" class="self-start" wire:click="endAllSessions" data-wc-danger wire:loading.attr="disabled" wire:confirm="{{ __('account::users.end_all') }}?">{{ __('account::users.end_all') }}</x-wirechat::button>
                    @endif

                    @if ($failures)
                        <h3 class="flex items-center gap-1.5 font-semibold"><x-wirechat::glyph :name="$sectionGlyphs['failed_attempts'] ?? 'warning'" flush />{{ __('account::users.failed_attempts') }}</h3>
                        <ul class="flex flex-col gap-1">
                            @foreach ($failures as $entry)
                                <li class="flex items-center gap-1.5 whitespace-nowrap tabular-nums"><x-wirechat::glyph name="warning" />{{ $entry['time'] }}, {{ $entry['ip'] }}</li>
                            @endforeach
                        </ul>
                    @endif
                </x-wirechat::card>

                <x-wirechat::card :title="__('account::restrictions.history')" icon="ban">
                    <ul class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @forelse ($cases as $case)
                            <li class="wc-entry">
                                @include('app::admin.ref', ['ref' => $case['ref']])
                                <x-wirechat::line :value="$case['line']" class="flex-1" />
                                <x-wirechat::badge :icon="$case['stateGlyph'] ?? 'ban'" class="shrink-0">{{ $case['state'] }}</x-wirechat::badge>
                                @if ($case['appeal'])<x-wirechat::badge tone="warning" :icon="$case['appealGlyph'] ?? 'reply'" class="shrink-0">{{ __('account::restrictions.appeal') }}: {{ $case['appeal'] }}</x-wirechat::badge>@endif
                            </li>
                        @empty
                            <li><x-wirechat::empty-state :icon="$sectionGlyphs['history'] ?? 'ban'" compact>{{ __('account::admin.empty') }}</x-wirechat::empty-state></li>
                        @endforelse
                    </ul>
                </x-wirechat::card>

                <x-wirechat::card :title="__('account::users.complaints')" icon="flag">
                    <ul class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @forelse ($reports as $report)
                            <li class="wc-entry">
                                @include('app::admin.ref', ['ref' => $report['ref']])
                                <x-wirechat::line :value="$report['line']" class="flex-1" />
                                <x-wirechat::badge :icon="$report['statusGlyph'] ?? 'flag'" class="shrink-0">{{ $report['status'] }}</x-wirechat::badge>
                            </li>
                        @empty
                            <li><x-wirechat::empty-state :icon="$sectionGlyphs['complaints'] ?? 'flag'" compact>{{ __('account::admin.empty') }}</x-wirechat::empty-state></li>
                        @endforelse
                    </ul>
                </x-wirechat::card>

                <x-wirechat::card :title="__('account::moderation.nav.signins')" icon="login">
                    <ul class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @forelse ($signIns as $entry)
                            <li class="wc-entry">
                                <x-wirechat::badge :tone="$entry['ok'] ? 'success' : 'danger'" :icon="$entry['ok'] ? 'check' : 'warning'" class="shrink-0">{{ __($entry['ok'] ? 'account::moderation.signins.success' : 'account::moderation.signins.failed') }}</x-wirechat::badge>
                                @include('app::admin.ref', ['ref' => $entry['ref']])
                                <span class="flex-1 truncate text-zinc-500 tabular-nums dark:text-zinc-400" title="{{ $entry['time'] }}, {{ $entry['ip'] }}, {{ $entry['device'] }}">{{ $entry['time'] }}, {{ $entry['ip'] }}, {{ $entry['device'] }}</span>
                            </li>
                        @empty
                            <li><x-wirechat::empty-state :icon="$sectionGlyphs['signins'] ?? 'login'" compact>{{ __('account::admin.empty') }}</x-wirechat::empty-state></li>
                        @endforelse
                    </ul>
                </x-wirechat::card>

                @if ($actions)
                    <x-wirechat::card :title="__('account::moderation.nav.journal')" icon="list">
                        <ul class="divide-y divide-zinc-200 dark:divide-zinc-800">
                            @foreach ($actions as $entry)
                                <li class="wc-entry">
                                    <span class="text-zinc-500 tabular-nums dark:text-zinc-400">{{ $entry['time'] }}</span>
                                    @include('app::admin.ref', ['ref' => $entry['ref']])
                                    @if ($entry['by']) @include('app::admin.ref', ['ref' => $entry['by']]) @else <x-wirechat::line :value="$entry['actor']" /> @endif
                                    @if ($entry['reason'])<x-wirechat::line :value="$entry['reason']" class="flex-1" />@endif
                                </li>
                            @endforeach
                        </ul>
                    </x-wirechat::card>
                @endif
            </div>

            <div class="flex min-w-0 flex-col gap-4">
                @if ($groups)
                    <x-wirechat::card :title="__('account::admin.nav.groups')" icon="users">
                        <ul class="flex flex-col gap-2">
                            @foreach ($groups as $group)
                                <li class="flex items-center justify-between gap-2">
                                    @include('app::admin.ref', ['ref' => $group['ref']])
                                    <x-wirechat::badge :icon="$group['roleGlyph'] ?? 'user'" class="shrink-0">{{ $group['role'] }}</x-wirechat::badge>
                                </li>
                            @endforeach
                        </ul>
                    </x-wirechat::card>
                @endif

                @if ($conversations)
                    <x-wirechat::card :title="__('account::records.related.conversations')" icon="chat">
                        <div class="flex flex-col gap-2">
                            @foreach ($conversations as $ref)
                                @include('app::admin.ref')
                            @endforeach
                        </div>
                    </x-wirechat::card>
                @endif

                @include('app::admin.records')

                @if ($canEdit)
                    @include('app::admin.user-form')
                @endif

                @if ($offersBirthDate)
                    @include('app::admin.user-birth-date')
                @endif
            </div>
        </div>
    </div>
</div>
