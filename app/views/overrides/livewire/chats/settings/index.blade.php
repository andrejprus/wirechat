{{-- Application only: the package drawer with the language choice and "Log out" under it. --}}
<div class="flex h-full min-h-full flex-col bg-zinc-50 dark:bg-zinc-900 [&>div:first-child]:min-h-0 [&>div:first-child]:flex-1">
    @include('wirechat-package::livewire.chats.settings.index')

    <div class="border-t border-zinc-200 px-4 py-3 dark:border-zinc-800">
        @include('app::auth.locale')
    </div>

    <form method="POST" action="{{ route('logout') }}" class="border-t border-zinc-200 px-4 py-4 dark:border-zinc-800">
        @csrf
        {{-- Only the signed-in user's own address; nobody else's is shown anywhere. --}}
        <p class="mb-3 truncate text-center text-sm text-zinc-500 dark:text-zinc-400">{{ auth()->user()?->email }}</p>
        <button type="submit" dusk="logout" class="w-full rounded-lg border border-zinc-200 px-4 py-2.5 text-sm font-semibold text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800">
            {{ __('app::auth.logout') }}
        </button>
    </form>
</div>
