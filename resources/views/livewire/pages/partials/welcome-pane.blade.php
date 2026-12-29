<div {{ $isMain ? 'data-wc-main' : '' }} data-wc-wallpaper class="wc-gradient-pane hidden md:grid h-full min-h-full w-full bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)]  h-full relative overflow-y-auto"  style="contain:content">
    @includeIf('wirechat::livewire.partials.account', ['panel' => $panel, 'spot' => 'pane', 'class' => 'wc-account-corner'])
    <div class="m-auto text-center justify-center flex gap-3 flex-col   items-center  col-span-12">

        <span class="grid size-16 place-items-center rounded-full wc-gradient-avatar ">
            <x-wirechat::icons.message-plus-circle class="size-7" />
        </span>
        <p class="wc-welcome max-w-xs px-4 text-[15px] font-medium text-zinc-600 dark:text-zinc-300">@lang('wirechat::pages.chat.messages.welcome')</p>

    </div>
</div>
