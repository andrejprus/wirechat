<div class="flex flex-col gap-3">
    @include('app::admin.search', ['label' => __('account::moderation.filters.signins_search')])

    <div class="flex flex-wrap items-center gap-2">
        <x-wirechat::select wire:model.live="outcome" aria-label="{{ __('account::moderation.columns.result') }}"
            class="rounded-lg border border-zinc-200 bg-white py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-900">
            <option value="">{{ __('account::moderation.filters.all') }}</option>
            <option value="success">{{ __('account::moderation.signins.success') }}</option>
            <option value="failed">{{ __('account::moderation.signins.failed') }}</option>
        </x-wirechat::select>
        @include('app::admin.dates')
    </div>

    <ul class="flex flex-col divide-y divide-zinc-200 dark:divide-zinc-700">
        @forelse ($attempts as $attempt)
            <li wire:key="attempt-{{ $attempt['id'] }}" dusk="admin-attempt-{{ $attempt['id'] }}" class="flex flex-col gap-1 py-3 text-sm wrap-anywhere">
                <p class="flex flex-wrap justify-between gap-2">
                    <span class="font-medium">{{ $attempt['email'] }}</span>
                    <span class="text-zinc-500 dark:text-zinc-400">{{ $attempt['time'] }}</span>
                </p>
                <p @class(['text-red-600 dark:text-red-400' => ! $attempt['succeeded']])>
                    {{ __('account::moderation.signins.'.($attempt['succeeded'] ? 'success' : 'failed')) }}
                </p>
                <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $attempt['origin'] }}</p>
            </li>
        @empty
            <li class="py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</li>
        @endforelse
    </ul>

    @include('app::admin.pager')
</div>
