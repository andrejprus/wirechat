{{-- One series over time: columns for the eye, the same values as a table for screen readers. --}}
<x-wirechat::card :title="$title" icon="chart">
    @if ($values && max($values) > 0)
        <div aria-hidden="true">
            <p class="text-xs text-zinc-500 tabular-nums dark:text-zinc-400">{{ max($values) }}</p>
            <div class="mt-1 flex h-32 items-end gap-0.5 border-t border-b border-t-zinc-100 border-b-zinc-300 dark:border-t-zinc-800 dark:border-b-zinc-700">
                @foreach ($values as $label => $value)
                    <div class="group flex h-full min-w-0 flex-1 items-end" title="{{ $label }}: {{ $value }}">
                        <div class="w-full rounded-t-sm bg-primary-600 group-hover:bg-primary-800 dark:bg-primary-400 dark:group-hover:bg-primary-200" style="height: {{ round($value / max($values) * 100, 1) }}%"></div>
                    </div>
                @endforeach
            </div>
            <p class="mt-1 flex justify-between gap-2 text-xs text-zinc-500 tabular-nums dark:text-zinc-400"><span>{{ array_key_first($values) }}</span><span>{{ array_key_last($values) }}</span></p>
        </div>
    @else
        <x-wirechat::empty-state icon="chart">{{ __('account::admin.empty') }}</x-wirechat::empty-state>
    @endif
    <table class="sr-only">
        <caption>{{ $title }}</caption>
        <tbody>
            @foreach ($values as $label => $value)
                <tr><th scope="row">{{ $label }}</th><td>{{ $value }}</td></tr>
            @endforeach
        </tbody>
    </table>
</x-wirechat::card>
