<div class="flex flex-col gap-3">
    @include('app::admin.search', ['label' => __('account::moderation.filters.journal_search')])

    <div class="flex flex-wrap items-center gap-2">
        <x-wirechat::select wire:model.live="action" aria-label="{{ __('account::moderation.columns.action') }}"
            class="rounded-lg border border-zinc-200 bg-white py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-900">
            <option value="">{{ __('account::moderation.filters.all') }}</option>
            @foreach ($actions as $value => $label)
                <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
        </x-wirechat::select>
        @include('app::admin.dates')
        <x-wirechat::button size="sm" wire:click="export" wire:loading.attr="disabled" class="ms-auto">{{ __('account::moderation.filters.export') }}</x-wirechat::button>
    </div>

    <ul class="flex flex-col divide-y divide-zinc-200 dark:divide-zinc-700">
        @forelse ($entries as $entry)
            <li wire:key="entry-{{ $entry['id'] }}" dusk="admin-entry-{{ $entry['id'] }}" class="flex flex-col gap-1 py-3 text-sm wrap-anywhere">
                <p class="flex flex-wrap justify-between gap-2">
                    <span class="font-medium">#{{ $entry['id'] }} · {{ $entry['action'] }}</span>
                    <span class="text-zinc-500 dark:text-zinc-400">{{ $entry['time'] }}</span>
                </p>
                <p dir="auto">{{ $entry['actor'] }}</p>
                <p @class(['flex items-center gap-1', 'text-red-600 dark:text-red-400' => $entry['refused']])>
                    <x-wirechat::glyph :name="$entry['refused'] ? 'ban' : 'check'" />{{ $entry['result'] }}
                </p>
                @if ($entry['subject'])
                    <p dir="auto">{{ __('account::moderation.columns.subject') }}: {{ $entry['subject'] }} (#{{ $entry['subjectId'] }})</p>
                @endif
                @if ($entry['reason'])
                    <p>{{ __('account::moderation.columns.reason') }}: {{ $entry['reason'] }}</p>
                @endif
                @if ($entry['before'])
                    <p class="text-zinc-500 dark:text-zinc-400">{{ __('account::moderation.columns.before') }}: {{ $entry['before'] }}</p>
                @endif
                @if ($entry['after'])
                    <p class="text-zinc-500 dark:text-zinc-400">{{ __('account::moderation.columns.after') }}: {{ $entry['after'] }}</p>
                @endif
                <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $entry['origin'] }}</p>
            </li>
        @empty
            <li class="py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</li>
        @endforelse
    </ul>

    @include('app::admin.pager')
</div>
