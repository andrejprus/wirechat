<div class="flex min-w-0 flex-col gap-4 text-sm wrap-anywhere">
    @include('app::admin.loading', ['target' => 'back'])
    @include('app::admin.group-head')

    @if ($this->saved)
        <x-wirechat::notice>{{ __('account::usercard.done') }}</x-wirechat::notice>
    @endif

    @if ($tab === 'overview')
        @include('app::admin.group-overview')
    @else
        @include('app::admin.group-statistics')
    @endif
</div>
