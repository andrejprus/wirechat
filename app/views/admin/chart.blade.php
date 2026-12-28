<section>
    <h3 class="flex items-center gap-2 font-semibold"><x-wirechat::glyph name="chart" />{{ $title }}</h3>
    <table class="w-full text-xs">
        <caption class="sr-only">{{ $title }}</caption>
        <tbody>
            @forelse ($values as $label => $value)
                <tr>
                    <th scope="row" class="w-28 pe-2 text-start font-normal text-zinc-500 dark:text-zinc-400">{{ $label }}</th>
                    <td><progress class="h-2 w-full accent-primary-600" max="{{ max(1, ...array_values($values)) }}" value="{{ $value }}" aria-hidden="true"></progress></td>
                    <td class="w-12 ps-2 text-end">{{ $value }}</td>
                </tr>
            @empty
                <tr><td class="text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</section>
