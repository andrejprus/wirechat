<div class="flex min-w-0 flex-col gap-4 text-sm">
    @include('app::admin.loading', ['except' => 'look, findOrphans'])

    @if ($canStorage)
        <x-wirechat::card :title="__('account::system.space')" :icon="$sectionGlyphs['space'] ?? 'database'">
            <div class="flex flex-col gap-2">
                <p @class(['text-base font-semibold', 'text-amber-700 dark:text-amber-300' => $diskTone === 'warning'])>{{ __('account::system.used', ['percent' => $used]) }}</p>
                <x-wirechat::meter :value="$used" :label="__('account::system.used', ['percent' => $used])" :tone="$diskTone" />
            </div>
            <x-wirechat::facts>
                @foreach ($space as $label => $value)
                    <x-wirechat::fact :label="$label" :icon="$spaceGlyphs[$label] ?? 'database'" :value="$value" />
                @endforeach
            </x-wirechat::facts>
        </x-wirechat::card>

        @include('app::admin.chart', $filesChart)

        <div class="wc-columns @4xl:grid-cols-3">
            @foreach (['by_user' => $byUser, 'by_group' => $byGroup, 'largest' => $largest] as $title => $rows)
                <x-wirechat::card :title="__('account::system.'.$title)" :icon="$sectionGlyphs[$title] ?? 'list'" wire:key="list-{{ $title }}">
                    <ul class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @forelse ($rows as [$name, $value])
                            <li class="flex justify-between gap-3 py-1.5"><x-wirechat::line :value="$name" dir="auto" /><span class="shrink-0 tabular-nums">{{ $value }}</span></li>
                        @empty
                            <li><x-wirechat::empty-state :icon="$sectionGlyphs[$title] ?? 'inbox'" compact>{{ __('account::admin.empty') }}</x-wirechat::empty-state></li>
                        @endforelse
                    </ul>
                </x-wirechat::card>
            @endforeach
        </div>
    @endif

    <x-wirechat::card :title="__('account::system.services')" :icon="$sectionGlyphs['services'] ?? 'wrench'">
        <x-wirechat::facts>
            @foreach ($services as $name => $value)
                <x-wirechat::fact :label="__('account::system.service.'.$name)" :icon="$fieldGlyphs[$name] ?? 'info'" :value="$value ?? __('account::system.unknown')" />
            @endforeach
            <x-wirechat::fact :label="__('account::system.waiting')" :icon="$fieldGlyphs['waiting'] ?? 'clock'" :value="$waiting ?? __('account::system.unknown')" />
        </x-wirechat::facts>
        @if ($canJobs)
            <x-wirechat::link :href="route('admin.jobs')" class="inline-flex items-center gap-1 self-start underline"><x-wirechat::glyph name="warning" />{{ __('account::system.failed_jobs') }}</x-wirechat::link>
        @endif
    </x-wirechat::card>

    @if ($canJobs && $pending)
        <x-wirechat::card :title="__('account::system.waiting')" icon="clock">
            <ul class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @foreach ($pending as $job)
                    <li wire:key="pending-{{ $job['id'] }}" class="flex items-center justify-between gap-3 py-1">
                        <span class="truncate" title="#{{ $job['id'] }}, {{ $job['class'] }}, {{ $job['queue'] }}, {{ __('account::system.attempts') }}: {{ $job['attempts'] }}, {{ $job['created'] }}">#{{ $job['id'] }}, {{ $job['class'] }}, {{ $job['queue'] }}, {{ __('account::system.attempts') }}: {{ $job['attempts'] }}, {{ $job['created'] }}</span>
                        <x-wirechat::button variant="icon" icon="trash" wire:click="dropJob({{ (int) $job['id'] }})" data-wc-danger wire:confirm="{{ __('account::system.delete') }}?" wire:loading.attr="disabled"
                            aria-label="{{ __('account::system.delete') }}: #{{ $job['id'] }}" title="{{ __('account::system.delete') }}"></x-wirechat::button>
                    </li>
                @endforeach
            </ul>
        </x-wirechat::card>
    @endif

    @if ($canStorage)
        <x-wirechat::card :title="__('account::system.cleanup')" icon="broom" tone="danger">
            <p>{{ __('account::system.cleanup_help') }}</p>
            <div class="flex min-w-0 flex-col gap-2 @md:flex-row @md:items-end">
                <div class="@md:w-40">@include('app::admin.field', ['name' => 'days', 'label' => __('account::system.older_than'), 'long' => false, 'inputType' => 'number'])</div>
                <x-wirechat::field :label="__('account::lists.kind')" :icon="$fieldGlyphs['kind'] ?? 'list'">
                    <x-wirechat::select glyph="file" :glyphs="$adminGlyphs" wire:model.live="kind">
                        @foreach ($kinds as $name)
                            <option value="{{ $name }}">{{ __('account::users.file_kinds.'.$name) }}</option>
                        @endforeach
                    </x-wirechat::select>
                </x-wirechat::field>
                <x-wirechat::button size="sm" icon="search" class="min-h-10 self-start @md:self-auto" wire:click="look" wire:loading.attr="disabled">{{ __('account::system.preview') }}</x-wirechat::button>
            </div>
            @include('app::admin.loading', ['target' => 'look'])
            <div class="max-w-xs">@include('app::admin.field', ['name' => 'password', 'label' => __('account::restrictions.password'), 'long' => false, 'inputType' => 'password'])</div>
            @if ($found)
                <p role="status" wire:loading.delay.remove wire:target="look">{{ $found }}</p>
                <x-wirechat::button size="sm" variant="danger" icon="trash" class="self-start" wire:click="clean" data-wc-danger wire:confirm="{{ __('account::system.cleanup') }}?" wire:loading.attr="disabled">{{ __('account::system.delete') }}</x-wirechat::button>
            @endif
            <div class="flex min-w-0 flex-col items-start gap-2 border-t border-zinc-200 pt-3 dark:border-zinc-800">
                <x-wirechat::button size="sm" icon="search" wire:click="findOrphans" wire:loading.attr="disabled">{{ __('account::system.find_orphans') }}</x-wirechat::button>
                @include('app::admin.loading', ['target' => 'findOrphans'])
                @if ($this->orphanCount !== null)
                    <span role="status">{{ __('account::system.orphans', ['count' => $this->orphanCount]) }}</span>
                    @if ($this->orphanCount > 0)
                        <ul class="w-full min-w-0 text-xs">
                            @foreach ($this->orphanFiles as $path)
                                <li><x-wirechat::line :value="$path" /></li>
                            @endforeach
                        </ul>
                        <x-wirechat::button size="sm" variant="danger" icon="trash" wire:click="deleteOrphans" data-wc-danger wire:confirm="{{ __('account::system.delete') }}?" wire:loading.attr="disabled">{{ __('account::system.delete') }}</x-wirechat::button>
                    @endif
                @endif
                @if ($this->missingCount !== null)
                    <span role="status" class="w-full">{{ __('account::extras.missing_files', ['count' => $this->missingCount]) }}</span>
                    <ul class="w-full min-w-0 text-xs">
                        @foreach ($this->missingFiles as $path)
                            <li><x-wirechat::line :value="$path" /></li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </x-wirechat::card>
    @endif
</div>
