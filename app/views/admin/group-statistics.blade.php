<dl class="grid gap-2 sm:grid-cols-2">
    <div>
        <dt class="text-zinc-500 dark:text-zinc-400">{{ __('account::groups.statistics.space') }}</dt>
        <dd class="font-medium">{{ $space }}</dd>
    </div>
    @foreach ($files as $label => $value)
        <div>
            <dt class="text-zinc-500 dark:text-zinc-400">{{ $label }}</dt>
            <dd class="font-medium">{{ $value }}</dd>
        </div>
    @endforeach
    @foreach ($risks as $label => $value)
        <div>
            <dt class="flex items-center gap-1 text-zinc-500 dark:text-zinc-400"><x-wirechat::glyph name="warning" />{{ $label }}</dt>
            <dd class="font-medium">{{ $value }}</dd>
        </div>
    @endforeach
</dl>
<section>
    <h3 class="flex items-center gap-2 font-semibold"><x-wirechat::glyph name="users" />{{ __('account::groups.statistics.active') }}</h3>
    <ol class="flex flex-col gap-1">
        @forelse ($active as $entry)
            <li class="flex items-center gap-2"><x-wirechat::avatar :src="$entry['avatar']['src']" class="size-7" /><span dir="auto">{{ $entry['name'] }}</span> · {{ $entry['total'] }}</li>
        @empty
            <li class="text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</li>
        @endforelse
    </ol>
</section>
@foreach ($charts as $title => $values)
    @include('app::admin.chart')
@endforeach
