<div class="flex min-w-0 flex-col gap-4 text-sm">
    @if ($under)
        <div hidden x-data="wirechatBackStep('{{ $under[1] }}')" wire:key="{{ $under[0] }}"></div>
    @endif
    <div hidden x-data="wirechatBackStep('closeCase')" wire:key="admin-case-step"></div>
    @include('app::admin.loading', ['target' => 'closeCase'])
    <x-wirechat::subject-header :title="$name">
        <x-slot:back>
            <x-wirechat::button size="sm" variant="subtle" icon="previous" class="-ms-2 px-2!" wire:click="closeCase">{{ __($avatar['group'] ? 'account::admin.groups.back' : 'account::restrictions.back') }}</x-wirechat::button>
        </x-slot:back>
        <x-slot:picture>
            <x-wirechat::avatar :src="$avatar['src']" :group="$avatar['group']" class="size-14" />
        </x-slot:picture>
    </x-wirechat::subject-header>

    @if ($email)
        <x-wirechat::card>
            <x-wirechat::facts>
                <x-wirechat::fact :label="__('account::records.fields.email')" :icon="$fieldGlyphs['email'] ?? 'send'" :value="$email" />
            </x-wirechat::facts>
        </x-wirechat::card>
    @endif

    <div @class(['wc-columns', '@5xl:grid-cols-2' => $restrictable])>
        @if ($restrictable)
            <form wire:submit="restrict" class="min-w-0">
                <x-wirechat::card :title="__('account::restrictions.restrict')" icon="shield">
                    @if ($busy)
                        @include('app::admin.busy')
                    @endif

                    @if ($step)
                        <div class="flex min-w-0 items-center gap-2">
                            <x-wirechat::glyph name="next" flush class="shrink-0" /><span class="min-w-0 truncate" title="{{ __('account::restrictions.next_step') }}: {{ __('account::restrictions.types.'.$step[0]) }} {{ $step[1] ? __('account::restrictions.durations.'.$step[1]) : '' }}">{{ __('account::restrictions.next_step') }}: {{ __('account::restrictions.types.'.$step[0]) }} {{ $step[1] ? __('account::restrictions.durations.'.$step[1]) : '' }}</span>
                            <x-wirechat::button size="sm" icon="check" class="shrink-0" wire:click="applyStep">{{ __('account::restrictions.apply') }}</x-wirechat::button>
                        </div>
                    @endif

                    @include('app::admin.field', ['name' => 'reasonSearch', 'label' => __('account::restrictions.reason_search'), 'long' => false, 'live' => true])
                    <x-wirechat::field :label="__('account::restrictions.reason')" :icon="$fieldGlyphs['reason'] ?? 'info'">
                        <x-wirechat::select glyph="flag" :glyphs="$reasonGlyphs['pictures'] ?? []" wire:model.live="reason">
                            @if ($frequent)
                                <optgroup label="{{ __('account::restrictions.frequent') }}" data-wc-picker-key="frequent">
                                    @foreach ($frequent as $code => $label)
                                        <option value="{{ $code }}">{{ $label }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                            @foreach ($groups as $category => $items)
                                <optgroup label="{{ $category }}" data-wc-picker-key="{{ $reasonGlyphs['headings'][$category] ?? '' }}">
                                    @foreach ($items as $code => $label)
                                        <option value="{{ $code }}">{{ $label }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </x-wirechat::select>
                    </x-wirechat::field>
                    @error('reason') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror

                    @if ($custom)
                        @include('app::admin.field', ['name' => 'customReason', 'label' => __('account::restrictions.custom'), 'long' => false])
                    @endif

                    @include('app::admin.field', ['name' => 'reportId', 'label' => __('account::restrictions.report_number'), 'long' => false, 'inputType' => 'number'])
                    @if ($isUser)
                        <x-wirechat::check :icon="$fieldGlyphs['endSessions'] ?? 'logout'" wire:model="endSessions">{{ __('account::restrictions.end_sessions') }}</x-wirechat::check>
                    @endif
                    @if ($blocking)
                        @include('app::admin.field', ['name' => 'banDays', 'label' => __('account::restrictions.ban_days'), 'long' => false, 'inputType' => 'number'])
                    @endif

                    <div class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,12rem),1fr))] gap-3">
                        <x-wirechat::field :label="__('account::restrictions.type')" :icon="$fieldGlyphs['restriction_type'] ?? 'info'">
                            <x-wirechat::select glyph="ban" :glyphs="$adminGlyphs" wire:model.live="type">
                                @foreach ($types as $value)
                                    <option value="{{ $value }}" @selected($value === $selected)>{{ __('account::restrictions.types.'.$value) }}</option>
                                @endforeach
                            </x-wirechat::select>
                        </x-wirechat::field>
                        @if ($timed)
                            <x-wirechat::field :label="__('account::restrictions.duration')" :icon="$fieldGlyphs['duration'] ?? 'info'">
                                <x-wirechat::select glyph="clock" :glyphs="$adminGlyphs" wire:model.live="duration">
                                    @foreach ($durations as $value)
                                        <option value="{{ $value }}">{{ __('account::restrictions.durations.'.$value) }}</option>
                                    @endforeach
                                </x-wirechat::select>
                            </x-wirechat::field>
                            @if ($this->duration === 'date')
                                @include('app::admin.field', ['name' => 'until', 'label' => __('account::restrictions.durations.date'), 'long' => false, 'inputType' => 'datetime-local'])
                            @endif
                        @endif
                        @if ($selected !== 'email')
                            @include('app::admin.field', ['name' => 'startsOn', 'label' => __('account::restrictions.starts_on').' ('.$zone.')', 'long' => false, 'inputType' => 'datetime-local'])
                        @endif
                    </div>

                    @error('type') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror

                    @if ($selected === 'partial')
                        <fieldset class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,13rem),1fr))] gap-x-4 gap-y-1">
                            <legend class="mb-2 font-medium"><x-wirechat::glyph :name="$sectionGlyphs['forbidden_actions'] ?? 'ban'" />{{ __('account::restrictions.forbidden_actions') }}</legend>
                            @foreach ($forbiddable as $action)
                                <x-wirechat::check :icon="$fieldGlyphs[$action] ?? 'ban'" wire:model="forbidden" value="{{ $action }}">{{ __('account::restrictions.actions.'.$action) }}</x-wirechat::check>
                            @endforeach
                        </fieldset>
                        @error('forbidden') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
                    @endif

                    @include('app::admin.templates', ['method' => 'useCommentTemplate'])
                    @include('app::admin.field', ['name' => 'comment', 'label' => __('account::restrictions.comment'), 'long' => true])
                    @include('app::admin.field', ['name' => 'note', 'label' => __('account::restrictions.note'), 'long' => true])

                    <x-wirechat::field :label="__('account::restrictions.evidence')" :icon="$fieldGlyphs['evidence'] ?? 'info'">
                        <x-wirechat::input type="file" wire:model="evidence" accept=".jpg,.jpeg,.png,.webp,.pdf,.txt" class="wc-file text-sm" />
                    </x-wirechat::field>
                    @error('evidence') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror

                    @if ($isUser)
                        <x-wirechat::check :icon="$fieldGlyphs['appealable'] ?? 'reply'" wire:model="appealable">{{ __('account::restrictions.appealable') }}</x-wirechat::check>
                        @include('app::admin.field', ['name' => 'appealUntil', 'label' => __('account::restrictions.appeal_until'), 'long' => false, 'inputType' => 'date'])
                        @if ($blocking)
                            <fieldset class="flex flex-col gap-1">
                                <legend class="mb-2 font-medium"><x-wirechat::glyph :name="$sectionGlyphs['ban_registration'] ?? 'ban'" />{{ __('account::restrictions.ban_registration') }}</legend>
                                <x-wirechat::check :icon="$fieldGlyphs['ban_email'] ?? 'send'" wire:model="banEmail">{{ __('account::restrictions.ban_email') }}</x-wirechat::check>
                                <x-wirechat::check :icon="$fieldGlyphs['ban_domain'] ?? 'globe'" wire:model="banDomain">{{ __('account::restrictions.ban_domain') }}</x-wirechat::check>
                                @error('banDomain') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
                                @if ($address)
                                    <x-wirechat::check :icon="$fieldGlyphs['ban_ip'] ?? 'share'" wire:model="banIp">IP {{ $address }}</x-wirechat::check>
                                @endif
                            </fieldset>
                        @endif
                        <x-wirechat::check :icon="$fieldGlyphs['notify'] ?? 'bell'" wire:model="notify">{{ __('account::restrictions.notify') }}</x-wirechat::check>
                    @endif

                    @include('app::admin.field', ['name' => 'password', 'label' => __('account::restrictions.password'), 'long' => false, 'inputType' => 'password'])

                    <x-wirechat::button type="submit" size="sm" variant="danger" icon="ban" class="self-start" wire:loading.attr="disabled"
                        data-wc-danger wire:confirm="{{ __('account::restrictions.confirm') }}">{{ __('account::restrictions.restrict') }}</x-wirechat::button>
                </x-wirechat::card>
            </form>
        @endif

        <x-wirechat::card :title="__('account::restrictions.history')" :icon="$sectionGlyphs['history'] ?? 'ban'">
            @if ($restrictable && $hasOpenCase)
                @include('app::admin.field', ['name' => 'liftReason', 'label' => __('account::restrictions.lift_reason'), 'long' => false])
            @endif
            <ul class="flex flex-col divide-y divide-zinc-200 dark:divide-zinc-800">
                @forelse ($cases as $case)
                    <li wire:key="case-{{ $case['id'] }}" class="flex min-w-0 flex-col gap-1.5 py-3 wrap-anywhere">
                        <p class="flex min-w-0 items-center justify-between gap-2 font-semibold">
                            <span class="truncate" title="{{ __('account::restrictions.case', ['number' => $case['id']]) }}, {{ __('account::restrictions.types.'.$case['type']) }}">{{ __('account::restrictions.case', ['number' => $case['id']]) }}, {{ __('account::restrictions.types.'.$case['type']) }}</span>
                            <x-wirechat::badge :tone="$case['state'] === 'active' ? 'danger' : 'muted'" class="shrink-0" :icon="$choiceGlyphs['case_state'][$case['state']][0] ?? 'clock'">{{ __('account::restrictions.states.'.$case['state']) }}</x-wirechat::badge>
                        </p>
                        <p class="truncate" dir="auto" title="{{ $case['reason'] }}">{{ $case['reason'] }}</p>
                        @if ($case['actions'])
                            <p><x-wirechat::glyph :name="$sectionGlyphs['forbidden_actions'] ?? 'ban'" />{{ __('account::restrictions.forbidden_actions') }}: {{ $case['actionsText'] }}</p>
                        @endif
                        <p class="truncate text-zinc-500 dark:text-zinc-400" title="{{ $case['starts'] }} – {{ $case['ends'] ?? __('account::restrictions.forever') }}">{{ $case['starts'] }} – {{ $case['ends'] ?? __('account::restrictions.forever') }}</p>
                        <p class="truncate text-zinc-500 dark:text-zinc-400" title="{{ __('account::restrictions.imposed', ['name' => $case['by']['label'] ?? '—', 'time' => $case['at']]) }}{{ $case['language'] ? ', '.$case['language'] : '' }}">{{ __('account::restrictions.imposed', ['name' => $case['by']['label'] ?? '—', 'time' => $case['at']]) }}{{ $case['language'] ? ', '.$case['language'] : '' }}</p>
                        <div class="flex min-w-0 items-center gap-x-4">
                            @include('app::admin.ref', ['ref' => $case['ref']])
                            @include('app::admin.ref', ['ref' => $case['by']])
                        </div>
                        @if ($case['report'])
                            <p><x-wirechat::link class="inline-flex items-center gap-1 underline" :href="route('admin.reports', ['open' => $case['report']])"><x-wirechat::glyph name="flag" />{{ __('account::reports.number', ['number' => $case['report']]) }}</x-wirechat::link></p>
                        @endif
                        @if ($case['comment'])
                            <p dir="auto"><x-wirechat::glyph :name="$fieldGlyphs['comment'] ?? 'chat'" />{{ __('account::restrictions.comment') }}: {{ $case['comment'] }}</p>
                        @endif
                        @if ($case['note'])
                            <p class="text-zinc-500 dark:text-zinc-400" dir="auto"><x-wirechat::glyph :name="$fieldGlyphs['note'] ?? 'edit'" />{{ __('account::restrictions.note') }}: {{ $case['note'] }}</p>
                        @endif
                        @if ($case['evidence'])
                            <p class="flex min-w-0"><x-wirechat::link class="inline-flex min-w-0 items-center gap-1 underline" :href="$case['evidence']"><x-wirechat::glyph name="download" /><x-wirechat::line :value="__('account::restrictions.evidence').': '.$case['evidenceName']" /></x-wirechat::link></p>
                        @endif
                        @if ($case['seen'])
                            <p class="text-zinc-500 dark:text-zinc-400"><x-wirechat::glyph :name="$fieldGlyphs['seen'] ?? 'login'" />{{ __('account::restrictions.seen') }}: {{ $case['seen'] }}</p>
                        @endif
                        @if ($case['appeal'])
                            <p><x-wirechat::glyph :name="$fieldGlyphs['appeal'] ?? 'reply'" />{{ __('account::restrictions.appeal') }}: {{ __('account::restrictions.appeal_states.'.$case['appeal']) }}</p>
                        @endif
                        @if ($case['lifted'])
                            <div class="text-zinc-500 dark:text-zinc-400" dir="auto"><x-wirechat::glyph :name="$fieldGlyphs['lifted'] ?? 'unlock'" />{{ __('account::restrictions.states.lifted') }}: {{ $case['lifted'] }} @include('app::admin.ref', ['ref' => $case['liftedBy']]) {{ $case['liftReason'] }}</div>
                        @endif
                        @if ($restrictable && $case['open'])
                            @error('password') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
                            <x-wirechat::button size="sm" class="self-start" icon="unlock" wire:click="lift({{ $case['id'] }})" wire:loading.attr="disabled" wire:confirm="{{ __('account::restrictions.lift') }}?">{{ __('account::restrictions.lift') }}</x-wirechat::button>
                        @endif
                    </li>
                @empty
                    <li><x-wirechat::empty-state :icon="$sectionGlyphs['history'] ?? 'ban'">{{ __('account::admin.empty') }}</x-wirechat::empty-state></li>
                @endforelse
            </ul>
        </x-wirechat::card>
    </div>
</div>
