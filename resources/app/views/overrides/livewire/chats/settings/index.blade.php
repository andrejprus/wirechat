{{-- Application only: the package drawer with a "Log out" button under it. --}}
<div class="flex h-full min-h-full flex-col bg-zinc-50 dark:bg-zinc-900 [&>div:first-child]:min-h-0 [&>div:first-child]:flex-1">
    @include('wirechat-package::livewire.chats.settings.index')

    <form method="POST" action="{{ route('logout') }}" class="border-t border-zinc-200 px-4 py-4 dark:border-zinc-800">
        @csrf
        <button type="submit" dusk="logout" class="w-full rounded-lg border border-zinc-200 px-4 py-2.5 text-sm font-semibold text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800">
            {{ __('app::auth.logout') }}
        </button>
    </form>
</div>
