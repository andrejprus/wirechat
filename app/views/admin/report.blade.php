<div class="flex min-w-0 flex-col gap-4 text-sm">
    @include('app::admin.loading', ['target' => 'back, show', 'except' => 'back, show'])
    <div wire:loading.delay.remove wire:target="back, show" class="flex min-w-0 flex-col gap-4">
        <x-wirechat::subject-header :title="__('account::reports.number', ['number' => $report->id])">
            <x-slot:back>
                <x-wirechat::button size="sm" variant="subtle" icon="previous" class="-ms-2 px-2!" wire:click="back" wire:loading.attr="disabled">{{ __('account::reports.back') }}</x-wirechat::button>
            </x-slot:back>
        </x-wirechat::subject-header>

        @if ($busy)
            @include('app::admin.busy')
        @endif

        <div @class(['wc-columns', '@5xl:grid-cols-[minmax(0,1fr)_minmax(0,28rem)]' => $canHandle])>
            <div class="flex min-w-0 flex-col gap-4">
                <x-wirechat::card>
                    <x-wirechat::facts>
                        @foreach (['reporter' => $reporter, 'reported' => $reported] as $side => $person)
                            <x-wirechat::fact :label="__('account::reports.'.$side)" wire:key="side-{{ $side }}">@if ($person['ref'])@include('app::admin.ref', ['ref' => $person['ref']])@else—@endif</x-wirechat::fact>
                        @endforeach
                        @foreach ($people as $label => $ref)
                            <x-wirechat::fact :label="$label" wire:key="person-{{ $loop->index }}">@include('app::admin.ref')</x-wirechat::fact>
                        @endforeach
                        <x-wirechat::fact :label="__('account::lists.kind')" :value="__('account::reports.targets.'.$report->target_type)" />
                        @foreach ($outcome as $label => $value)
                            <x-wirechat::fact :label="$label" wire:key="outcome-{{ $loop->index }}" :value="$value" />
                        @endforeach
                        @unless (isset($people[__('account::restrictions.reason')]))
                            <x-wirechat::fact :label="__('account::restrictions.reason')" :value="$reason" />
                        @endunless
                        <x-wirechat::fact :label="__('account::reports.columns.created')" :value="$created" />
                        <x-wirechat::fact :label="__('account::reports.unfounded_count')" :value="$unfoundedCount" />
                    </x-wirechat::facts>
                    @if ($report->reported_group_id)
                        <x-wirechat::link :href="route('admin.groups', ['open' => $report->reported_group_id])" class="inline-flex items-center gap-1 self-start underline"><x-wirechat::glyph name="users" />{{ __('account::reports.targets.group') }}</x-wirechat::link>
                    @endif
                </x-wirechat::card>

                <x-wirechat::card :title="__('account::reports.attached')" icon="file">
                    @if ($report->comment)
                        <p class="wrap-anywhere whitespace-pre-line" dir="auto">{{ $report->comment }}</p>
                    @endif
                    @if ($report->excerpt)
                        <blockquote class="wrap-anywhere whitespace-pre-line rounded-lg bg-zinc-100 px-3 py-2 dark:bg-zinc-800" dir="auto">{{ $report->excerpt }}</blockquote>
                    @endif
                    @if ($report->screenshot_path)
                        <x-wirechat::link :href="route('admin.report-file', $report->id)" class="inline-flex items-center gap-1 self-start underline"><x-wirechat::glyph name="download" />{{ __('account::reports.screenshot') }}</x-wirechat::link>
                    @endif
                    @if (! $report->comment && ! $report->excerpt && ! $report->screenshot_path)
                        <p class="text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</p>
                    @endif
                </x-wirechat::card>

                <x-wirechat::card :title="__('account::reports.similar')" icon="list">
                    <ul class="flex min-w-0 flex-col gap-2">
                        @forelse ($similar as $other)
                            <li wire:key="similar-{{ $other['id'] }}" class="flex min-w-0">
                                <x-wirechat::button size="sm" icon="flag" class="min-w-0" wire:click="show({{ $other['id'] }})" title="#{{ $other['id'] }}, {{ $other['reason'] }}, {{ __('account::reports.statuses.'.$other['status']) }}, {{ $other['at'] }}"><span class="truncate">#{{ $other['id'] }}, {{ $other['reason'] }}, {{ __('account::reports.statuses.'.$other['status']) }}, {{ $other['at'] }}</span></x-wirechat::button>
                            </li>
                        @empty
                            <li class="text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</li>
                        @endforelse
                    </ul>
                </x-wirechat::card>

                <x-wirechat::card :title="__('account::reports.history')" icon="shield">
                    <ul class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @forelse ($history as $case)
                            <li class="wc-entry">
                                @include('app::admin.ref', ['ref' => $case['ref']])
                                <span class="flex-1 truncate" title="{{ __('account::restrictions.types.'.$case['type']) }}, {{ $case['reason'] }}, {{ $case['at'] }}">{{ __('account::restrictions.types.'.$case['type']) }}, {{ $case['reason'] }}, {{ $case['at'] }}</span>
                            </li>
                        @empty
                            <li class="py-2 text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</li>
                        @endforelse
                    </ul>
                </x-wirechat::card>
            </div>

            @if ($canHandle)
                <form wire:submit="save" class="min-w-0">
                    <x-wirechat::card>
                        @include('app::admin.templates', ['method' => 'useTemplate'])
                        <div class="grid gap-3 @lg:grid-cols-2">
                            <x-wirechat::field :label="__('account::users.status')">
                                <x-wirechat::select glyph="flag" :glyphs="$adminGlyphs" wire:model="form.status">
                                    @foreach ($statuses as $status)
                                        <option value="{{ $status }}">{{ __('account::reports.statuses.'.$status) }}</option>
                                    @endforeach
                                </x-wirechat::select>
                            </x-wirechat::field>
                            <x-wirechat::field :label="__('account::reports.priority')">
                                <x-wirechat::select glyph="flag" :glyphs="['3' => ['up', 'text-red-600 dark:text-red-400'], '2' => ['next', 'text-amber-600 dark:text-amber-400'], '1' => ['down', 'text-sky-600 dark:text-sky-400']]" wire:model="form.priority">
                                    @foreach ([3, 2, 1] as $priority)
                                        <option value="{{ $priority }}">{{ __('account::reports.priorities.'.$priority) }}</option>
                                    @endforeach
                                </x-wirechat::select>
                            </x-wirechat::field>
                            <x-wirechat::field :label="__('account::reports.assignee')">
                                <x-wirechat::select glyph="user" :glyphs="['' => 'user-minus']" wire:model="form.assignee">
                                    <option value="">{{ __('account::reports.nobody') }}</option>
                                    @foreach ($moderators as $id => $name)
                                        <option value="{{ $id }}">{{ $name }}</option>
                                    @endforeach
                                </x-wirechat::select>
                            </x-wirechat::field>
                            @include('app::admin.field', ['name' => 'form.due', 'label' => __('account::reports.due'), 'long' => false, 'inputType' => 'date'])
                        </div>
                        @include('app::admin.field', ['name' => 'form.note', 'label' => __('account::reports.note'), 'long' => true])
                        @include('app::admin.field', ['name' => 'form.decision', 'label' => __('account::reports.decision'), 'long' => true])
                        @include('app::admin.field', ['name' => 'form.answer_reporter', 'label' => __('account::reports.answer_reporter'), 'long' => true])
                        @if ($report->reported_user_id)
                            @include('app::admin.field', ['name' => 'form.answer_reported', 'label' => __('account::reports.answer_reported'), 'long' => true])
                        @endif
                        <x-wirechat::check wire:model="form.unfounded">{{ __('account::reports.unfounded') }}</x-wirechat::check>
                        <x-wirechat::button type="submit" size="sm" variant="primary" icon="check" class="self-start" wire:loading.attr="disabled">{{ __('account::usercard.save') }}</x-wirechat::button>
                    </x-wirechat::card>
                </form>
            @endif
        </div>
    </div>
</div>
