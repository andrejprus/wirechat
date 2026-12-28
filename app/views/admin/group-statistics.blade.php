<x-wirechat::card>
    <x-wirechat::facts>
        <x-wirechat::fact :label="__('account::groups.statistics.space')">{{ $space }}</x-wirechat::fact>
        @foreach ($files as $label => $value)
            <x-wirechat::fact :label="$label">{{ $value }}</x-wirechat::fact>
        @endforeach
        @foreach ($risks as $label => $value)
            <x-wirechat::fact :label="$label">{{ $value }}</x-wirechat::fact>
        @endforeach
    </x-wirechat::facts>
</x-wirechat::card>
<x-wirechat::card :title="__('account::groups.statistics.active')" icon="users">
    <ol class="divide-y divide-zinc-200 dark:divide-zinc-800">
        @forelse ($active as $entry)
            <li class="flex items-center justify-between gap-3 py-2">@include('app::admin.ref', ['ref' => $entry['ref']])<span class="font-medium tabular-nums">{{ $entry['total'] }}</span></li>
        @empty
            <li class="py-2 text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</li>
        @endforelse
    </ol>
</x-wirechat::card>
<div class="grid gap-4 @4xl:grid-cols-2">
    @foreach ($charts as $title => $values)
        @include('app::admin.chart')
    @endforeach
</div>
