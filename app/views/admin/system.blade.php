<div class="flex flex-col gap-5 text-sm wrap-anywhere">
    @include('app::admin.loading')
    @if ($this->notice)
        <p role="status" class="flex items-center gap-2 rounded-lg bg-zinc-100 p-3 dark:bg-zinc-800"><x-wirechat::glyph name="check" />{{ __('account::usercard.done') }}</p>
    @endif

    @if ($canStorage)
    <section class="flex flex-col gap-2">
        <h2 class="flex items-center gap-2 font-semibold"><x-wirechat::glyph name="database" />{{ __('account::system.space') }}</h2>
        <progress class="h-2 w-full accent-primary-600" max="100" value="{{ $used }}" aria-label="{{ __('account::system.used', ['percent' => $used]) }}"></progress>
        <p>{{ __('account::system.used', ['percent' => $used]) }}</p>
        <dl class="grid gap-2 sm:grid-cols-2">
            @foreach ($space as $label => $value)
                <div><dt class="text-zinc-500 dark:text-zinc-400">{{ $label }}</dt><dd class="font-medium">{{ $value }}</dd></div>
            @endforeach
        </dl>
    </section>

    @foreach (['by_user' => $byUser, 'by_group' => $byGroup, 'largest' => $largest] as $title => $rows)
        <details wire:key="list-{{ $title }}" class="rounded-lg border border-zinc-200 p-2 dark:border-zinc-700">
            <summary class="flex cursor-pointer items-center gap-2"><x-wirechat::glyph name="list" />{{ __('account::system.'.$title) }}</summary>
            <ul class="mt-2">
                @forelse ($rows as [$name, $value])
                    <li class="flex justify-between gap-3"><span dir="auto">{{ $name }}</span><span>{{ $value }}</span></li>
                @empty
                    <li class="text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</li>
                @endforelse
            </ul>
        </details>
    @endforeach

    <section class="flex flex-col gap-3 rounded-xl border border-red-300 p-3 dark:border-red-800">
        <h2 class="flex items-center gap-2 font-semibold"><x-wirechat::glyph name="broom" />{{ __('account::system.cleanup') }}</h2>
        <p>{{ __('account::system.cleanup_help') }}</p>
        <div class="flex flex-wrap items-end gap-2">
            @include('app::admin.field', ['name' => 'days', 'label' => __('account::system.older_than'), 'long' => false, 'inputType' => 'number'])
            <x-wirechat::label class="flex flex-col gap-1">
                {{ __('account::lists.kind') }}
                <x-wirechat::select wire:model.live="kind" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                    @foreach ($kinds as $name)
                        <option value="{{ $name }}">{{ __('account::users.file_kinds.'.$name) }}</option>
                    @endforeach
                </x-wirechat::select>
            </x-wirechat::label>
            <x-wirechat::button size="sm" icon="search" wire:click="look" wire:loading.attr="disabled">{{ __('account::system.preview') }}</x-wirechat::button>
        </div>
        @include('app::admin.field', ['name' => 'password', 'label' => __('account::restrictions.password'), 'long' => false, 'inputType' => 'password'])
        @if ($found)
            <p role="status">{{ $found }}</p>
            <x-wirechat::button size="sm" icon="trash" class="self-start !text-red-700 dark:!text-red-400" wire:click="clean" wire:confirm="{{ __('account::system.cleanup') }}?" wire:loading.attr="disabled">{{ __('account::system.delete') }}</x-wirechat::button>
        @endif
        <div class="flex flex-wrap items-center gap-2">
            <x-wirechat::button size="sm" icon="search" wire:click="findOrphans" wire:loading.attr="disabled">{{ __('account::system.find_orphans') }}</x-wirechat::button>
            @if ($this->orphanCount !== null)
                <span role="status">{{ __('account::system.orphans', ['count' => $this->orphanCount]) }}</span>
                @if ($this->orphanCount > 0)
                    <ul class="w-full text-xs">
                        @foreach ($this->orphanFiles as $path)
                            <li>{{ $path }}</li>
                        @endforeach
                    </ul>
                    <x-wirechat::button size="sm" icon="trash" wire:click="deleteOrphans" wire:confirm="{{ __('account::system.delete') }}?" wire:loading.attr="disabled">{{ __('account::system.delete') }}</x-wirechat::button>
                @endif
            @endif
        </div>
    </section>
    @endif

    <section>
        <h2 class="flex items-center gap-2 font-semibold"><x-wirechat::glyph name="info" />{{ __('account::system.services') }}</h2>
        <dl class="grid gap-2 sm:grid-cols-2">
            @foreach ($services as $name => $value)
                <div><dt class="text-zinc-500 dark:text-zinc-400">{{ __('account::system.service.'.$name) }}</dt><dd class="font-medium">{{ $value ?? __('account::system.unknown') }}</dd></div>
            @endforeach
            <div><dt class="text-zinc-500 dark:text-zinc-400">{{ __('account::system.waiting') }}</dt><dd class="font-medium">{{ $waiting ?? __('account::system.unknown') }}</dd></div>
        </dl>
    </section>

    @if ($canJobs && $pending)
        <section>
            <h2 class="flex items-center gap-2 font-semibold"><x-wirechat::glyph name="clock" />{{ __('account::system.waiting') }}</h2>
            <ul>
                @foreach ($pending as $job)
                    <li wire:key="pending-{{ $job['id'] }}">#{{ $job['id'] }} · {{ $job['class'] }} · {{ $job['queue'] }} · {{ __('account::system.attempts') }}: {{ $job['attempts'] }} · {{ $job['created'] }}</li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($canJobs)
        <section>
            <h2 class="flex items-center gap-2 font-semibold"><x-wirechat::glyph name="warning" />{{ __('account::system.failed_jobs') }}</h2>
            <ul class="flex flex-col divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($jobs as $job)
                    <li wire:key="job-{{ $job['id'] }}" class="flex flex-wrap items-center gap-2 py-2">
                        <p class="min-w-0 flex-1">
                            <span class="font-medium">#{{ $job['id'] }} · {{ $job['class'] }} · {{ $job['queue'] }}</span>
                            <span class="block text-xs text-zinc-500 dark:text-zinc-400">{{ $job['failed'] }} · {{ __('account::system.attempts') }}: {{ $job['attempts'] ?? '—' }} · {{ $job['error'] }}</span>
                        </p>
                        <x-wirechat::button size="sm" icon="reset" wire:click="retry({{ $job['id'] }})" wire:loading.attr="disabled">{{ __('account::system.retry') }}</x-wirechat::button>
                        <x-wirechat::button size="sm" icon="trash" wire:click="forget({{ $job['id'] }})" wire:confirm="{{ __('account::system.delete') }}?" wire:loading.attr="disabled">{{ __('account::system.delete') }}</x-wirechat::button>
                    </li>
                @empty
                    <li class="py-2 text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</li>
                @endforelse
            </ul>
        </section>
    @endif
</div>
