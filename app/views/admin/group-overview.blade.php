<div class="wc-columns @5xl:grid-cols-[minmax(0,1fr)_minmax(0,28rem)]">
    <div class="flex min-w-0 flex-col gap-4">
        <x-wirechat::card>
            <x-wirechat::facts>
                @foreach ($facts as $label => $value)
                    <x-wirechat::fact :label="$label" :icon="$factGlyphs[$label] ?? 'info'" :value="$value" />
                @endforeach
            </x-wirechat::facts>
            <div class="wc-entry">
                @if ($owner)
                    <span class="inline-flex min-w-0 items-center gap-1"><x-wirechat::glyph :name="$fieldGlyphs['owner'] ?? 'star'" flush class="shrink-0" />{{ __('account::admin.roles.owner') }}: @include('app::admin.ref', ['ref' => $owner])</span>
                @endif
                @include('app::admin.ref', ['ref' => $conversation])
            </div>
        </x-wirechat::card>

        @include('app::admin.records')

        @if ($canManage)
            <x-wirechat::card :title="__('account::groups.manage.message')" :icon="$sectionGlyphs['message'] ?? 'megaphone'">
                @include('app::admin.field', ['name' => 'message', 'label' => __('account::groups.manage.text'), 'long' => true])
                <div class="wc-bar">
                    <x-wirechat::button size="sm" icon="warning" wire:click="sendMessage('warning')" wire:loading.attr="disabled" wire:confirm="{{ __('account::groups.manage.warn') }}?">{{ __('account::groups.manage.warn') }}</x-wirechat::button>
                    <x-wirechat::button size="sm" icon="megaphone" wire:click="sendMessage('announcement')" wire:loading.attr="disabled" wire:confirm="{{ __('account::groups.manage.announce') }}?">{{ __('account::groups.manage.announce') }}</x-wirechat::button>
                </div>
            </x-wirechat::card>
        @endif

        @if ($history)
            <x-wirechat::card :title="__('account::moderation.nav.journal')" :icon="$sectionGlyphs['journal'] ?? 'list'">
                <ul class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @foreach ($history as $entry)
                        <li class="wc-entry">
                            <span class="text-zinc-500 tabular-nums dark:text-zinc-400">{{ $entry['time'] }}</span>
                            @include('app::admin.ref', ['ref' => $entry['ref']])
                            @if ($entry['by']) @include('app::admin.ref', ['ref' => $entry['by']]) @else <x-wirechat::line :value="$entry['actor']" /> @endif
                        </li>
                    @endforeach
                </ul>
            </x-wirechat::card>
        @endif

        @if ($canRemove)
            <x-wirechat::disclosure :title="__('account::groups.manage.merge').' / '.__('account::groups.manage.clear')" icon="warning" tone="danger" wire:key="group-danger">
                <p>{{ __('account::groups.manage.dangerous_help') }}</p>
                @include('app::admin.confirm')
                @include('app::admin.field', ['name' => 'confirmName', 'label' => __('account::groups.removal.type_name'), 'long' => false])
                <div class="flex flex-col gap-3 border-t border-zinc-200 pt-3 dark:border-zinc-800">
                    @include('app::admin.field', ['name' => 'mergeInto', 'label' => __('account::groups.manage.merge_into'), 'long' => false, 'inputType' => 'number'])
                    <x-wirechat::button size="sm" variant="danger" icon="forward" class="self-start" wire:click="merge" data-wc-danger wire:loading.attr="disabled" wire:confirm="{{ __('account::groups.manage.merge') }}?">{{ __('account::groups.manage.merge') }}</x-wirechat::button>
                </div>
                <div class="flex flex-col gap-3 border-t border-zinc-200 pt-3 dark:border-zinc-800">
                    <div class="grid gap-3 @lg:grid-cols-2">
                        @include('app::admin.field', ['name' => 'clearFrom', 'label' => __('account::moderation.filters.from'), 'long' => false, 'inputType' => 'date'])
                        @include('app::admin.field', ['name' => 'clearTo', 'label' => __('account::moderation.filters.to'), 'long' => false, 'inputType' => 'date'])
                    </div>
                    <x-wirechat::button size="sm" variant="danger" icon="broom" class="self-start" wire:click="clearMessages" data-wc-danger wire:loading.attr="disabled" wire:confirm="{{ __('account::groups.manage.clear') }}?">{{ __('account::groups.manage.clear') }}</x-wirechat::button>
                </div>
            </x-wirechat::disclosure>
        @endif
    </div>

    @if ($canManage)
        <form wire:submit="save" class="min-w-0">
            <x-wirechat::card>
                @include('app::admin.field', ['name' => 'form.name', 'iconKey' => 'group', 'label' => __('account::groups.fields.name'), 'long' => false])
                @include('app::admin.field', ['name' => 'form.description', 'label' => __('account::groups.fields.description'), 'long' => true])
                <div class="flex min-w-0 items-end gap-2">
                    <x-wirechat::field :label="__('account::users.new_photo')" :icon="$fieldGlyphs['photo'] ?? 'info'" class="min-w-0 flex-1">
                        <x-wirechat::input type="file" wire:model="cover" accept=".jpg,.jpeg,.png,.webp" class="wc-file text-sm" />
                    </x-wirechat::field>
                    @if ($group['avatar']['src'])
                        <x-wirechat::button size="sm" class="shrink-0" icon="trash" wire:click="removeGroupPhoto" data-wc-danger wire:loading.attr="disabled" wire:confirm="{{ __('account::users.remove_photo') }}?">{{ __('account::users.remove_photo') }}</x-wirechat::button>
                    @endif
                </div>
                @error('cover') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror

                <x-wirechat::field :label="__('account::groups.columns.type')" :icon="$fieldGlyphs['type'] ?? 'info'">
                    <x-wirechat::select glyph="users" :glyphs="$adminGlyphs" wire:model="form.type">
                        <option value="private">{{ __('account::groups.states.private') }}</option>
                        <option value="public">{{ __('account::groups.states.public') }}</option>
                    </x-wirechat::select>
                </x-wirechat::field>
                <x-wirechat::field :label="__('account::groups.fields.slow_mode')" :icon="$fieldGlyphs['slow_mode'] ?? 'info'">
                    <x-wirechat::select glyph="clock" :glyphs="$choiceGlyphs['slow_mode'] ?? []" wire:model="form.slow_mode">
                        @foreach ($slowModes as $seconds)
                            <option value="{{ $seconds }}">{{ $seconds === 0 ? __('account::groups.off') : __('account::groups.seconds', ['count' => $seconds]) }}</option>
                        @endforeach
                    </x-wirechat::select>
                </x-wirechat::field>
                <x-wirechat::field :label="__('account::groups.fields.lifetime')" :icon="$fieldGlyphs['lifetime'] ?? 'info'">
                    <x-wirechat::select glyph="calendar" :glyphs="$choiceGlyphs['lifetime'] ?? []" wire:model="form.lifetime">
                        @foreach ($lifetimes as $seconds)
                            <option value="{{ $seconds }}">{{ $seconds === 0 ? __('account::groups.off') : __('account::groups.days', ['count' => intdiv($seconds, 86400)]) }}</option>
                        @endforeach
                    </x-wirechat::select>
                </x-wirechat::field>
                @include('app::admin.field', ['name' => 'form.member_limit', 'label' => __('account::groups.fields.member_limit', ['max' => $maxMembers]), 'long' => false, 'inputType' => 'number'])

                <fieldset class="flex flex-col gap-1">
                    <legend class="mb-2 font-medium"><x-wirechat::glyph :name="$sectionGlyphs['rights'] ?? 'shield'" />{{ __('account::groups.rights') }}</legend>
                    @foreach ([...$rights, 'allow_links', 'allow_files', 'allow_voice', 'verified', 'hidden', 'archived'] as $flag)
                        <x-wirechat::check :icon="$fieldGlyphs[$flag] ?? 'info'" wire:key="flag-{{ $flag }}" wire:model="form.{{ $flag }}">{{ __('account::groups.fields.'.$flag) }}</x-wirechat::check>
                    @endforeach
                </fieldset>

                @include('app::admin.field', ['name' => 'form.announcement', 'label' => __('account::groups.fields.announcement'), 'long' => true])
                @include('app::admin.field', ['name' => 'form.tags', 'label' => __('account::usercard.tags'), 'long' => false])
                @include('app::admin.field', ['name' => 'form.notes', 'label' => __('account::restrictions.note'), 'long' => true])
                <x-wirechat::button type="submit" size="sm" variant="primary" icon="check" class="self-start" wire:loading.attr="disabled">{{ __('account::usercard.save') }}</x-wirechat::button>
            </x-wirechat::card>
        </form>
    @endif
</div>
