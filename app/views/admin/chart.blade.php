{{-- One series: Google Charts draws it, the table holds the same figures. --}}
<x-wirechat::card :title="$title" icon="chart" wire:key="chart-{{ $title }}">
    @if (array_sum(array_column($rows, 1)) > 0)
        <wc-admin-chart data-type="{{ $type }}" data-title="{{ $title }}" data-rows="{{ json_encode($rows) }}" data-area="{{ route('admin.statistics') }}" class="group block min-w-0 text-zinc-600 dark:text-zinc-300">
            <p role="status" class="mb-2 hidden text-zinc-500 group-[:state(failed)]:block dark:text-zinc-400">{{ __('account::statistics.charts_unavailable') }}</p>
            <div wire:ignore class="group-[:state(failed)]:hidden">
                <div data-canvas aria-hidden="true" class="h-64 w-full overflow-hidden border-zinc-200 text-primary-600 dark:border-zinc-700 dark:text-primary-400"></div>
            </div>
            <div class="sr-only group-[:state(failed)]:not-sr-only group-[:state(failed)]:max-h-64 group-[:state(failed)]:overflow-y-auto">
                <table class="w-full">
                    <caption class="sr-only">{{ $title }}</caption>
                    <tbody>
                        @foreach ($rows as [$label, $value, $written])
                            <tr class="border-t border-zinc-200 dark:border-zinc-800">
                                <th scope="row" class="py-1 text-start font-normal" dir="auto">{{ $label }}</th>
                                <td class="py-1 text-end tabular-nums">{{ $written }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </wc-admin-chart>
    @else
        <x-wirechat::empty-state icon="chart">{{ __('account::admin.empty') }}</x-wirechat::empty-state>
    @endif
</x-wirechat::card>
