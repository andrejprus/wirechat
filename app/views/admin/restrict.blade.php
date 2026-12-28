<div class="flex flex-col gap-4">
    <div class="flex flex-wrap items-center gap-3">
        <x-wirechat::button size="sm" icon="previous" wire:click="closeCase">{{ __('account::restrictions.back') }}</x-wirechat::button>
        <x-wirechat::avatar :src="$avatar['src']" :group="$avatar['group']" class="size-12" />
        <div class="min-w-0">
            <h2 class="font-semibold wrap-anywhere" dir="auto">{{ $name }}</h2>
            @if ($email)
                <p class="text-sm text-zinc-500 wrap-anywhere dark:text-zinc-400">{{ $email }}</p>
            @endif
        </div>
    </div>

    @if ($restrictable)
        <form wire:submit="restrict" class="flex flex-col gap-3 rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
            <h3 class="flex items-center gap-2 font-semibold"><x-wirechat::glyph name="shield" />{{ __('account::restrictions.restrict') }}</h3>

            @if ($busy)
                @include('app::admin.busy')
            @endif

            @if ($step)
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <span>{{ __('account::restrictions.next_step') }}: {{ __('account::restrictions.types.'.$step[0]) }} {{ $step[1] ? __('account::restrictions.durations.'.$step[1]) : '' }}</span>
                    <x-wirechat::button size="sm" icon="check" wire:click="applyStep">{{ __('account::restrictions.apply') }}</x-wirechat::button>
                </div>
            @endif

            @include('app::admin.field', ['name' => 'reasonSearch', 'label' => __('account::restrictions.reason_search'), 'long' => false, 'live' => true])
            <x-wirechat::label class="flex flex-col gap-1 text-sm">
                {{ __('account::restrictions.reason') }}
                <x-wirechat::select wire:model.live="reason" size="8" class="rounded-lg border border-zinc-200 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-900">
                    @if ($frequent)
                        <optgroup label="{{ __('account::restrictions.frequent') }}">
                            @foreach ($frequent as $code => $label)
                                <option value="{{ $code }}">{{ $label }}</option>
                            @endforeach
                        </optgroup>
                    @endif
                    @foreach ($groups as $category => $items)
                        <optgroup label="{{ $category }}">
                            @foreach ($items as $code => $label)
                                <option value="{{ $code }}">{{ $label }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </x-wirechat::select>
            </x-wirechat::label>
            @error('reason') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror

            @if ($custom)
                @include('app::admin.field', ['name' => 'customReason', 'label' => __('account::restrictions.custom'), 'long' => false])
            @endif

            @include('app::admin.field', ['name' => 'reportId', 'label' => __('account::restrictions.report_number'), 'long' => false, 'inputType' => 'number'])
            @if ($isUser)
                <x-wirechat::label class="flex items-center gap-2 text-sm">
                    <x-wirechat::input type="checkbox" wire:model="endSessions" class="size-4 accent-primary-600" />
                    {{ __('account::restrictions.end_sessions') }}
                </x-wirechat::label>
            @endif
            @if ($blocking)
                @include('app::admin.field', ['name' => 'banDays', 'label' => __('account::restrictions.ban_days'), 'long' => false, 'inputType' => 'number'])
            @endif

            <div class="flex flex-wrap gap-3">
                <x-wirechat::label class="flex flex-col gap-1 text-sm">
                    {{ __('account::restrictions.type') }}
                    <x-wirechat::select wire:model.live="type" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-900">
                        @foreach ($types as $value)
                            <option value="{{ $value }}" @selected($value === $selected)>{{ __('account::restrictions.types.'.$value) }}</option>
                        @endforeach
                    </x-wirechat::select>
                </x-wirechat::label>
                @if ($timed)
                    <x-wirechat::label class="flex flex-col gap-1 text-sm">
                        {{ __('account::restrictions.duration') }}
                        <x-wirechat::select wire:model.live="duration" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-900">
                            @foreach ($durations as $value)
                                <option value="{{ $value }}">{{ __('account::restrictions.durations.'.$value) }}</option>
                            @endforeach
                        </x-wirechat::select>
                    </x-wirechat::label>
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
                <fieldset class="flex flex-wrap gap-x-4 gap-y-2 text-sm">
                    <legend class="mb-1">{{ __('account::restrictions.forbidden_actions') }}</legend>
                    @foreach ($forbiddable as $action)
                        <x-wirechat::label class="flex items-center gap-2">
                            <x-wirechat::input type="checkbox" wire:model="forbidden" value="{{ $action }}" class="size-4 accent-primary-600" />
                            {{ __('account::restrictions.actions.'.$action) }}
                        </x-wirechat::label>
                    @endforeach
                </fieldset>
                @error('forbidden') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
            @endif

            @include('app::admin.templates', ['method' => 'useCommentTemplate'])
            @include('app::admin.field', ['name' => 'comment', 'label' => __('account::restrictions.comment'), 'long' => true])
            @include('app::admin.field', ['name' => 'note', 'label' => __('account::restrictions.note'), 'long' => true])

            <x-wirechat::label class="flex flex-col gap-1 text-sm">
                {{ __('account::restrictions.evidence') }}
                <x-wirechat::input type="file" wire:model="evidence" accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,.txt" class="text-sm" />
            </x-wirechat::label>
            @error('evidence') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror

            @if ($isUser)
                <x-wirechat::label class="flex items-center gap-2 text-sm">
                    <x-wirechat::input type="checkbox" wire:model="appealable" class="size-4 accent-primary-600" />
                    {{ __('account::restrictions.appealable') }}
                </x-wirechat::label>
                @include('app::admin.field', ['name' => 'appealUntil', 'label' => __('account::restrictions.appeal_until'), 'long' => false, 'inputType' => 'date'])
                @if ($blocking)
                    <fieldset class="flex flex-col gap-2 text-sm">
                        <legend class="mb-1">{{ __('account::restrictions.ban_registration') }}</legend>
                        <x-wirechat::label class="flex items-center gap-2">
                            <x-wirechat::input type="checkbox" wire:model="banEmail" class="size-4 accent-primary-600" />
                            {{ __('account::restrictions.ban_email') }}
                        </x-wirechat::label>
                        <x-wirechat::label class="flex items-center gap-2">
                            <x-wirechat::input type="checkbox" wire:model="banDomain" class="size-4 accent-primary-600" />
                            {{ __('account::restrictions.ban_domain') }}
                        </x-wirechat::label>
                        @error('banDomain') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
                        @if ($address)
                            <x-wirechat::label class="flex items-center gap-2">
                                <x-wirechat::input type="checkbox" wire:model="banIp" class="size-4 accent-primary-600" />
                                IP {{ $address }}
                            </x-wirechat::label>
                        @endif
                    </fieldset>
                @endif
                <x-wirechat::label class="flex items-center gap-2 text-sm">
                    <x-wirechat::input type="checkbox" wire:model="notify" class="size-4 accent-primary-600" />
                    {{ __('account::restrictions.notify') }}
                </x-wirechat::label>
            @endif

            @include('app::admin.field', ['name' => 'password', 'label' => __('account::restrictions.password'), 'long' => false, 'inputType' => 'password'])

            <x-wirechat::button type="submit" size="sm" icon="ban" class="self-start !text-red-700 dark:!text-red-400" wire:loading.attr="disabled"
                wire:confirm="{{ __('account::restrictions.confirm_case') }}">{{ __('account::restrictions.restrict') }}</x-wirechat::button>
        </form>
    @endif

    <h3 class="flex items-center gap-2 font-semibold"><x-wirechat::glyph name="clock" />{{ __('account::restrictions.history') }}</h3>
    @if ($restrictable && array_filter($cases, fn (array $case): bool => $case['open']))
        @include('app::admin.field', ['name' => 'liftReason', 'label' => __('account::restrictions.lift_reason'), 'long' => false])
    @endif
    <ul class="flex flex-col divide-y divide-zinc-200 dark:divide-zinc-700">
        @forelse ($cases as $case)
            <li wire:key="case-{{ $case['id'] }}" class="flex flex-col gap-1 py-3 text-sm wrap-anywhere">
                <p class="flex flex-wrap justify-between gap-2 font-medium">
                    <span>{{ __('account::restrictions.case', ['number' => $case['id']]) }} · {{ __('account::restrictions.types.'.$case['type']) }}</span>
                    <span @class(['flex items-center gap-1', 'text-red-600 dark:text-red-400' => $case['state'] === 'active'])><x-wirechat::glyph :name="$case['state'] === 'active' ? 'ban' : 'clock'" />{{ __('account::restrictions.states.'.$case['state']) }}</span>
                </p>
                <p dir="auto">{{ $case['reason'] }}</p>
                @if ($case['actions'])
                    <p>{{ __('account::restrictions.forbidden_actions') }}: {{ implode(', ', array_map(fn (string $action): string => __('account::restrictions.actions.'.$action), $case['actions'])) }}</p>
                @endif
                <p class="text-zinc-500 dark:text-zinc-400">{{ $case['starts'] }} – {{ $case['ends'] ?? __('account::restrictions.forever') }}</p>
                <p class="text-zinc-500 dark:text-zinc-400">{{ __('account::restrictions.imposed', ['name' => $case['by']['label'] ?? '—', 'time' => $case['at']]) }}{{ $case['language'] ? ' · '.$case['language'] : '' }}
                    @include('app::admin.ref', ['ref' => $case['ref']])
                    @include('app::admin.ref', ['ref' => $case['by']])</p>
                @if ($case['report'])
                    <p><x-wirechat::link class="inline-flex items-center gap-1 underline" :href="route('admin.reports', ['open' => $case['report']])"><x-wirechat::glyph name="flag" />{{ __('account::reports.number', ['number' => $case['report']]) }}</x-wirechat::link></p>
                @endif
                @if ($case['comment'])
                    <p dir="auto">{{ __('account::restrictions.comment') }}: {{ $case['comment'] }}</p>
                @endif
                @if ($case['note'])
                    <p class="text-zinc-500 dark:text-zinc-400" dir="auto">{{ __('account::restrictions.note') }}: {{ $case['note'] }}</p>
                @endif
                @if ($case['evidence'])
                    <p><x-wirechat::link class="inline-flex items-center gap-1 underline" :href="$case['evidence']"><x-wirechat::glyph name="download" />{{ __('account::restrictions.evidence') }}: {{ $case['evidenceName'] }}</x-wirechat::link></p>
                @endif
                @if ($case['seen'])
                    <p class="text-zinc-500 dark:text-zinc-400">{{ __('account::restrictions.seen') }}: {{ $case['seen'] }}</p>
                @endif
                @if ($case['appeal'])
                    <p>{{ __('account::restrictions.appeal') }}: {{ __('account::restrictions.appeal_states.'.$case['appeal']) }}</p>
                @endif
                @if ($case['lifted'])
                    <p class="text-zinc-500 dark:text-zinc-400" dir="auto">{{ __('account::restrictions.states.lifted') }}: {{ $case['lifted'] }} · @include('app::admin.ref', ['ref' => $case['liftedBy']]) {{ $case['liftReason'] }}</p>
                @endif
                @if ($restrictable && $case['open'])
                    @error('password') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
                    <x-wirechat::button size="sm" class="self-start" icon="unlock" wire:click="lift({{ $case['id'] }})" wire:loading.attr="disabled" wire:confirm="{{ __('account::restrictions.lift') }}?">{{ __('account::restrictions.lift') }}</x-wirechat::button>
                @endif
            </li>
        @empty
            <li class="py-6 text-center text-sm text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</li>
        @endforelse
    </ul>
</div>
