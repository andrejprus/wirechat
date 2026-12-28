<div class="flex flex-col gap-4 text-sm wrap-anywhere">
    @include('app::admin.group-head')

    @if ($this->saved)
        <p role="status" class="flex items-center gap-2 rounded-lg bg-zinc-100 p-3 dark:bg-zinc-800"><x-wirechat::glyph name="check" />{{ __('account::usercard.done') }}</p>
    @endif

    @if ($tab === 'overview')
        @include('app::admin.group-overview')
    @elseif ($tab === 'invites')
        @include('app::admin.group-invites')
    @else
        @include('app::admin.group-statistics')
    @endif
</div>
