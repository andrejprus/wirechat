<div class="flex flex-col gap-4 text-sm wrap-anywhere">
    @include('app::admin.loading')
    <div class="flex flex-wrap items-center gap-3">
        <x-wirechat::button size="sm" icon="previous" wire:click="back" wire:loading.attr="disabled">{{ __('account::reports.back') }}</x-wirechat::button>
        <h2 class="flex items-center gap-2 font-semibold"><x-wirechat::glyph name="flag" />{{ __('account::reports.number', ['number' => $report->id]) }}</h2>
    </div>
    @if (session('report-saved'))
        <p role="status" class="flex items-center gap-2 rounded-lg bg-zinc-100 p-3 dark:bg-zinc-800"><x-wirechat::glyph name="check" />{{ __('account::usercard.done') }}</p>
    @endif

    @if ($busy)
        @include('app::admin.busy')
    @endif

    <dl class="grid gap-3 sm:grid-cols-2">
        @foreach (['reporter' => $reporter, 'reported' => $reported] as $side => $person)
            <div wire:key="side-{{ $side }}">
                <dt class="text-zinc-500 dark:text-zinc-400">{{ __('account::reports.'.$side) }}</dt>
                <dd class="flex items-center gap-2">
                    @if ($person['ref'])
                        @include('app::admin.ref', ['ref' => $person['ref']])
                    @else
                        —
                    @endif
                </dd>
            </div>
        @endforeach
        @foreach ($people as $label => $ref)
            <div wire:key="person-{{ $loop->index }}">
                <dt class="text-zinc-500 dark:text-zinc-400">{{ $label }}</dt>
                <dd>@include('app::admin.ref')</dd>
            </div>
        @endforeach
        <div>
            <dt class="text-zinc-500 dark:text-zinc-400">{{ __('account::lists.kind') }}</dt>
            <dd>{{ __('account::reports.targets.'.$report->target_type) }}</dd>
        </div>
        @foreach ($outcome as $label => $value)
            <div wire:key="outcome-{{ $loop->index }}">
                <dt class="text-zinc-500 dark:text-zinc-400">{{ $label }}</dt>
                <dd class="whitespace-pre-line" dir="auto">{{ $value }}</dd>
            </div>
        @endforeach
        @unless (isset($people[__('account::restrictions.reason')]))
            <div>
                <dt class="text-zinc-500 dark:text-zinc-400">{{ __('account::restrictions.reason') }}</dt>
                <dd>{{ $reason }}</dd>
            </div>
        @endunless
        <div>
            <dt class="text-zinc-500 dark:text-zinc-400">{{ __('account::reports.columns.created') }}</dt>
            <dd>{{ $created }}</dd>
        </div>
        <div>
            <dt class="text-zinc-500 dark:text-zinc-400">{{ __('account::reports.unfounded_count') }}</dt>
            <dd>{{ $unfoundedCount }}</dd>
        </div>
    </dl>
    @if ($report->reported_group_id)
        <x-wirechat::link :href="route('admin.groups', ['open' => $report->reported_group_id])" class="inline-flex items-center gap-1 self-start underline"><x-wirechat::glyph name="users" />{{ __('account::reports.targets.group') }}</x-wirechat::link>
    @endif

    <section class="flex flex-col gap-2">
        <h3 class="flex items-center gap-2 font-semibold"><x-wirechat::glyph name="clip" />{{ __('account::reports.attached') }}</h3>
        @if ($report->comment)
            <p class="whitespace-pre-line" dir="auto">{{ $report->comment }}</p>
        @endif
        @if ($report->excerpt)
            <blockquote class="whitespace-pre-line border-s-4 border-zinc-300 ps-3 dark:border-zinc-600" dir="auto">{{ $report->excerpt }}</blockquote>
        @endif
        @if ($report->screenshot_path)
            <x-wirechat::link :href="route('admin.report-file', $report->id)" class="inline-flex items-center gap-1 self-start underline"><x-wirechat::glyph name="download" />{{ __('account::reports.screenshot') }}</x-wirechat::link>
        @endif
        @if (! $report->comment && ! $report->excerpt && ! $report->screenshot_path)
            <p class="text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</p>
        @endif
    </section>

    <section>
        <h3 class="flex items-center gap-2 font-semibold"><x-wirechat::glyph name="list" />{{ __('account::reports.similar') }}</h3>
        <ul>
            @forelse ($similar as $other)
                <li wire:key="similar-{{ $other['id'] }}">
                    <x-wirechat::button size="sm" icon="flag" wire:click="show({{ $other['id'] }})">#{{ $other['id'] }} · {{ $other['reason'] }} · {{ __('account::reports.statuses.'.$other['status']) }} · {{ $other['at'] }}</x-wirechat::button>
                </li>
            @empty
                <li class="text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</li>
            @endforelse
        </ul>
    </section>

    <section>
        <h3 class="flex items-center gap-2 font-semibold"><x-wirechat::glyph name="shield" />{{ __('account::reports.history') }}</h3>
        <ul>
            @forelse ($history as $case)
                <li>@include('app::admin.ref', ['ref' => $case['ref']]) · {{ __('account::restrictions.types.'.$case['type']) }} · {{ $case['reason'] }} · {{ $case['at'] }}</li>
            @empty
                <li class="text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</li>
            @endforelse
        </ul>
    </section>

    @if ($canHandle)
        <form wire:submit="save" class="flex flex-col gap-3 rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
            @include('app::admin.templates', ['method' => 'useTemplate'])
            <div class="flex flex-wrap gap-3">
                <x-wirechat::label class="flex flex-col gap-1">
                    {{ __('account::users.status') }}
                    <x-wirechat::select wire:model="form.status" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}">{{ __('account::reports.statuses.'.$status) }}</option>
                        @endforeach
                    </x-wirechat::select>
                </x-wirechat::label>
                <x-wirechat::label class="flex flex-col gap-1">
                    {{ __('account::reports.priority') }}
                    <x-wirechat::select wire:model="form.priority" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                        @foreach ([3, 2, 1] as $priority)
                            <option value="{{ $priority }}">{{ __('account::reports.priorities.'.$priority) }}</option>
                        @endforeach
                    </x-wirechat::select>
                </x-wirechat::label>
                <x-wirechat::label class="flex flex-col gap-1">
                    {{ __('account::reports.assignee') }}
                    <x-wirechat::select wire:model="form.assignee" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                        <option value="">{{ __('account::reports.nobody') }}</option>
                        @foreach ($moderators as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </x-wirechat::select>
                </x-wirechat::label>
                @include('app::admin.field', ['name' => 'form.due', 'label' => __('account::reports.due'), 'long' => false, 'inputType' => 'date'])
            </div>
            @include('app::admin.field', ['name' => 'form.note', 'label' => __('account::reports.note'), 'long' => true])
            @include('app::admin.field', ['name' => 'form.decision', 'label' => __('account::reports.decision'), 'long' => true])
            @include('app::admin.field', ['name' => 'form.answer_reporter', 'label' => __('account::reports.answer_reporter'), 'long' => true])
            @if ($report->reported_user_id)
                @include('app::admin.field', ['name' => 'form.answer_reported', 'label' => __('account::reports.answer_reported'), 'long' => true])
            @endif
            <x-wirechat::label class="flex items-center gap-2">
                <x-wirechat::input type="checkbox" wire:model="form.unfounded" class="size-4 accent-primary-600" />
                {{ __('account::reports.unfounded') }}
            </x-wirechat::label>
            <x-wirechat::button type="submit" size="sm" icon="check" class="self-start" wire:loading.attr="disabled">{{ __('account::usercard.save') }}</x-wirechat::button>
        </form>
    @endif
</div>
