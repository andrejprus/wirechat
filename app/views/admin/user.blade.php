<div class="flex flex-col gap-4 text-sm wrap-anywhere">
    <div class="flex flex-wrap items-center gap-3">
        <x-wirechat::button size="sm" wire:click="closeCard">{{ __('account::restrictions.back') }}</x-wirechat::button>
        <div class="min-w-0 flex-1">
            <h2 class="text-base font-semibold" dir="auto">{{ $name }}</h2>
            <p class="text-zinc-500 dark:text-zinc-400">ID {{ $id }} · {{ $email }}</p>
        </div>
        <x-wirechat::button size="sm" wire:click="manage({{ $id }})">{{ __('account::restrictions.manage') }}</x-wirechat::button>
        @if ($removable)
            <x-wirechat::button size="sm" class="!text-red-700 dark:!text-red-400" wire:click="startRemoval({{ $id }})">{{ __('account::removal.title') }}</x-wirechat::button>
        @endif
    </div>

    @if ($this->done)
        <p role="status" class="rounded-lg bg-zinc-100 p-3 dark:bg-zinc-800">{{ __('account::usercard.done') }}</p>
    @endif

    @if ($this->failed)
        <x-wirechat::field-error>{{ __('account::usercard.not_sent') }}</x-wirechat::field-error>
    @endif

    <dl class="grid gap-x-4 gap-y-2 sm:grid-cols-2">
        @foreach ($facts as $label => $value)
            <div>
                <dt class="text-zinc-500 dark:text-zinc-400">{{ $label }}</dt>
                <dd class="font-medium" dir="auto">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    <section class="flex flex-col gap-2">
        <h3 class="font-semibold">{{ __('account::usercard.security') }}</h3>
        @unless ($verified)
            <p>{{ __('account::admin.users.unverified') }}</p>
        @endunless
        <div class="flex flex-wrap gap-2">
            @unless ($verified)
                <x-wirechat::button size="sm" wire:click="verifyNow" wire:loading.attr="disabled" wire:confirm="{{ __('account::usercard.verify_now') }}?">{{ __('account::usercard.verify_now') }}</x-wirechat::button>
                <x-wirechat::button size="sm" wire:click="resendVerification" wire:loading.attr="disabled">{{ __('account::usercard.resend_verification') }}</x-wirechat::button>
            @endunless
            <x-wirechat::button size="sm" wire:click="sendReset" wire:loading.attr="disabled" wire:confirm="{{ __('account::usercard.send_reset') }}?">{{ __('account::usercard.send_reset') }}</x-wirechat::button>
        </div>
    </section>

    <form wire:submit="saveCard" class="flex flex-col gap-3 rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
        <h3 class="font-semibold">{{ __('account::profile.heading') }}</h3>
        @include('app::admin.field', ['name' => 'editName', 'label' => __('app::auth.fields.name'), 'long' => false])
        @include('app::admin.field', ['name' => 'editCity', 'label' => __('account::profile.city'), 'long' => false])
        @include('app::admin.field', ['name' => 'editBio', 'label' => __('account::profile.bio'), 'long' => true])
        @include('app::admin.field', ['name' => 'tags', 'label' => __('account::usercard.tags'), 'long' => false])
        @include('app::admin.field', ['name' => 'notes', 'label' => __('account::restrictions.note'), 'long' => true])
        <x-wirechat::button type="submit" size="sm" class="self-start" wire:loading.attr="disabled">{{ __('account::usercard.save') }}</x-wirechat::button>
    </form>

    @if ($groups)
        <section>
            <h3 class="font-semibold">{{ __('account::admin.nav.groups') }}</h3>
            <ul>
                @foreach ($groups as $group)
                    <li dir="auto">{{ $group['name'] }} · {{ $group['role'] }}</li>
                @endforeach
            </ul>
        </section>
    @endif

    <section>
        <h3 class="font-semibold">{{ __('account::moderation.nav.signins') }}</h3>
        <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
            @forelse ($signIns as $entry)
                <li class="py-1">
                    {{ $entry['time'] }} · {{ __($entry['ok'] ? 'account::moderation.signins.success' : 'account::moderation.signins.failed') }} · {{ $entry['ip'] }}
                    <span class="block text-xs text-zinc-500 dark:text-zinc-400">{{ $entry['device'] }}</span>
                </li>
            @empty
                <li class="py-2 text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</li>
            @endforelse
        </ul>
    </section>

    @if ($actions)
        <section>
            <h3 class="font-semibold">{{ __('account::moderation.nav.journal') }}</h3>
            <ul>
                @foreach ($actions as $entry)
                    <li>{{ $entry['time'] }} · {{ $entry['action'] }} · {{ $entry['actor'] }} @if ($entry['reason'])· {{ $entry['reason'] }}@endif</li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
