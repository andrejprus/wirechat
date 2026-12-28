<div class="flex flex-wrap gap-2">
    @foreach (['from', 'to'] as $edge)
        <x-wirechat::label class="flex items-center gap-2 text-sm text-zinc-500 dark:text-zinc-400">
            {{ __('account::moderation.filters.'.$edge) }}
            <x-wirechat::input type="date" wire:model.live="{{ $edge }}"
                class="rounded-lg border border-zinc-200 bg-white px-2 py-1.5 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
        </x-wirechat::label>
    @endforeach
</div>
