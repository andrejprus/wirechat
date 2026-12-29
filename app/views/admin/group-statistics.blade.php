<x-wirechat::card>
    <x-wirechat::facts>
        <x-wirechat::fact :label="__('account::groups.statistics.space')" :value="$space" />
        @foreach ($files as $label => $value)
            <x-wirechat::fact :label="$label" :value="$value" />
        @endforeach
        @foreach ($risks as $label => $value)
            <x-wirechat::fact :label="$label" :value="$value" />
        @endforeach
    </x-wirechat::facts>
</x-wirechat::card>
<x-wirechat::card :title="__('account::groups.statistics.active')" icon="users">
    <ol class="divide-y divide-zinc-200 dark:divide-zinc-800">
        @forelse ($active as $entry)
            <li class="flex items-center justify-between gap-3 py-2">@include('app::admin.ref', ['ref' => $entry['ref']])<span class="shrink-0 font-medium tabular-nums">{{ $entry['total'] }}</span></li>
        @empty
            <li class="py-2 text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</li>
        @endforelse
    </ol>
</x-wirechat::card>
<div class="wc-columns @4xl:grid-cols-2">
    @foreach ($charts as $chart)
        @include('app::admin.chart', $chart)
    @endforeach
</div>
