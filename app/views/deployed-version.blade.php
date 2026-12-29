@if ($deployedAt !== null)
    <p class="text-center text-sm text-zinc-500 dark:text-zinc-400 {{ $spacing ?? '' }}" dir="auto">{{ __('Version of :date', ['date' => $deployedAt]) }}</p>
@endif
