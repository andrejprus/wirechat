<x-wirechat::avatar :src="$viewerIdentity['avatar']" class="size-9" />
<span class="block min-w-0 flex-1">
    <span class="block truncate text-xs text-zinc-500 dark:text-zinc-400">{{ __('app::auth.signed_in_as') }}</span>
    <span class="block truncate text-sm font-semibold text-zinc-900 dark:text-white" dir="auto">{{ $viewerIdentity['name'] }}</span>
    @if ($viewerIdentity['username'])
        <span class="block break-all text-xs text-zinc-600 dark:text-zinc-300" dir="ltr">{{ $viewerIdentity['username'] }}</span>
    @endif
    @if ($viewerIdentity['email'])
        <span class="block break-all text-xs text-zinc-600 dark:text-zinc-300" dir="ltr">{{ $viewerIdentity['email'] }}</span>
    @endif
</span>
