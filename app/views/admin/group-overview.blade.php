<dl class="grid gap-x-4 gap-y-2 sm:grid-cols-2">
    @foreach ($facts as $label => $value)
        <div>
            <dt class="text-zinc-500 dark:text-zinc-400">{{ $label }}</dt>
            <dd class="font-medium" dir="auto">{{ $value }}</dd>
        </div>
    @endforeach
</dl>

<p class="flex flex-wrap items-center gap-x-4 gap-y-1">
    @if ($owner)
        <span class="inline-flex items-center gap-1">{{ __('account::admin.roles.owner') }}: @include('app::admin.ref', ['ref' => $owner])</span>
    @endif
    @include('app::admin.ref', ['ref' => $conversation])
</p>

@include('app::admin.records')

@if ($canManage)
    <form wire:submit="save" class="flex flex-col gap-3 rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
        @include('app::admin.field', ['name' => 'form.name', 'label' => __('account::groups.fields.name'), 'long' => false])
        @include('app::admin.field', ['name' => 'form.description', 'label' => __('account::groups.fields.description'), 'long' => true])
        <x-wirechat::label class="flex flex-col gap-1">
            <span class="flex items-center gap-1"><x-wirechat::glyph name="photo" />{{ __('account::users.new_photo') }}</span>
            <x-wirechat::input type="file" wire:model="cover" accept=".jpg,.jpeg,.png,.webp" />
        </x-wirechat::label>
        @error('cover') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror

        <div class="flex flex-wrap gap-3">
            <x-wirechat::label class="flex flex-col gap-1">
                {{ __('account::groups.columns.type') }}
                <x-wirechat::select wire:model="form.type" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                    <option value="private">{{ __('account::groups.states.private') }}</option>
                    <option value="public">{{ __('account::groups.states.public') }}</option>
                </x-wirechat::select>
            </x-wirechat::label>
            <x-wirechat::label class="flex flex-col gap-1">
                {{ __('account::groups.fields.slow_mode') }}
                <x-wirechat::select wire:model="form.slow_mode" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                    @foreach ($slowModes as $seconds)
                        <option value="{{ $seconds }}">{{ $seconds === 0 ? __('account::groups.off') : __('account::groups.seconds', ['count' => $seconds]) }}</option>
                    @endforeach
                </x-wirechat::select>
            </x-wirechat::label>
            <x-wirechat::label class="flex flex-col gap-1">
                {{ __('account::groups.fields.lifetime') }}
                <x-wirechat::select wire:model="form.lifetime" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                    @foreach ($lifetimes as $seconds)
                        <option value="{{ $seconds }}">{{ $seconds === 0 ? __('account::groups.off') : __('account::groups.days', ['count' => intdiv($seconds, 86400)]) }}</option>
                    @endforeach
                </x-wirechat::select>
            </x-wirechat::label>
        </div>
        @include('app::admin.field', ['name' => 'form.member_limit', 'label' => __('account::groups.fields.member_limit', ['max' => $maxMembers]), 'long' => false, 'inputType' => 'number'])

        <fieldset class="flex flex-col gap-2">
            <legend class="mb-1 font-medium">{{ __('account::groups.rights') }}</legend>
            @foreach ([...$rights, 'allow_links', 'allow_files', 'allow_voice', 'verified', 'hidden', 'archived'] as $flag)
                <x-wirechat::label wire:key="flag-{{ $flag }}" class="flex items-center gap-2">
                    <x-wirechat::input type="checkbox" wire:model="form.{{ $flag }}" class="size-4 accent-primary-600" />
                    {{ __('account::groups.fields.'.$flag) }}
                </x-wirechat::label>
            @endforeach
        </fieldset>

        @include('app::admin.field', ['name' => 'form.announcement', 'label' => __('account::groups.fields.announcement'), 'long' => true])
        @include('app::admin.field', ['name' => 'form.tags', 'label' => __('account::usercard.tags'), 'long' => false])
        @include('app::admin.field', ['name' => 'form.notes', 'label' => __('account::restrictions.note'), 'long' => true])
        <x-wirechat::button type="submit" size="sm" icon="check" class="self-start" wire:loading.attr="disabled">{{ __('account::usercard.save') }}</x-wirechat::button>
    </form>

    <section class="flex flex-col gap-2 rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
        <h3 class="flex items-center gap-2 font-semibold"><x-wirechat::glyph name="megaphone" />{{ __('account::groups.manage.message') }}</h3>
        @include('app::admin.field', ['name' => 'message', 'label' => __('account::groups.manage.text'), 'long' => true])
        <div class="flex flex-wrap gap-2">
            <x-wirechat::button size="sm" icon="warning" wire:click="sendMessage('warning')" wire:loading.attr="disabled" wire:confirm="{{ __('account::groups.manage.warn') }}?">{{ __('account::groups.manage.warn') }}</x-wirechat::button>
            <x-wirechat::button size="sm" icon="megaphone" wire:click="sendMessage('announcement')" wire:loading.attr="disabled" wire:confirm="{{ __('account::groups.manage.announce') }}?">{{ __('account::groups.manage.announce') }}</x-wirechat::button>
        </div>
    </section>
@endif

@if ($canRemove)
    <details class="rounded-xl border border-red-300 p-3 dark:border-red-800" wire:key="group-danger">
        <summary class="flex cursor-pointer items-center gap-2 font-semibold"><x-wirechat::glyph name="warning" />{{ __('account::groups.manage.merge') }} · {{ __('account::groups.manage.clear') }}</summary>
        <div class="mt-3 flex flex-col gap-3">
            <p>{{ __('account::groups.manage.dangerous_help') }}</p>
            @include('app::admin.confirm')
            @include('app::admin.field', ['name' => 'confirmName', 'label' => __('account::groups.removal.type_name'), 'long' => false])
            @include('app::admin.field', ['name' => 'mergeInto', 'label' => __('account::groups.manage.merge_into'), 'long' => false, 'inputType' => 'number'])
            <x-wirechat::button size="sm" icon="forward" class="self-start !text-red-700 dark:!text-red-400" wire:click="merge" wire:loading.attr="disabled" wire:confirm="{{ __('account::groups.manage.merge') }}?">{{ __('account::groups.manage.merge') }}</x-wirechat::button>
            @include('app::admin.field', ['name' => 'clearFrom', 'label' => __('account::moderation.filters.from'), 'long' => false, 'inputType' => 'date'])
            @include('app::admin.field', ['name' => 'clearTo', 'label' => __('account::moderation.filters.to'), 'long' => false, 'inputType' => 'date'])
            <x-wirechat::button size="sm" icon="broom" class="self-start !text-red-700 dark:!text-red-400" wire:click="clearMessages" wire:loading.attr="disabled" wire:confirm="{{ __('account::groups.manage.clear') }}?">{{ __('account::groups.manage.clear') }}</x-wirechat::button>
        </div>
    </details>
@endif

@if ($history)
    <section>
        <h3 class="flex items-center gap-2 font-semibold"><x-wirechat::glyph name="list" />{{ __('account::moderation.nav.journal') }}</h3>
        <ul>
            @foreach ($history as $entry)
                <li>{{ $entry['time'] }} · @include('app::admin.ref', ['ref' => $entry['ref']]) · @if ($entry['by']) @include('app::admin.ref', ['ref' => $entry['by']]) @else {{ $entry['actor'] }} @endif</li>
            @endforeach
        </ul>
    </section>
@endif
