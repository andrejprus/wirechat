<div class="flex min-w-0 flex-col gap-4 text-sm wrap-anywhere">
    @include('app::admin.loading', ['target' => 'back'])
    @include('app::admin.group-head')


    @if ($tab === 'overview')
        @include('app::admin.group-overview')
    @else
        @include('app::admin.group-statistics')
    @endif
</div>
