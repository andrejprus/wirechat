<div class="flex flex-col gap-5 text-sm wrap-anywhere">
    @include('app::admin.loading')
    <section class="flex flex-col gap-3">
        <div class="flex flex-wrap items-end gap-2">
            @include('app::admin.field', ['name' => 'search', 'label' => __('account::restrictions.reason_search'), 'long' => false, 'live' => true])
            <x-wirechat::label class="flex flex-col gap-1">
                {{ __('account::reasons_admin.category') }}
                <x-wirechat::select wire:model.live="category" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                    @foreach ($categories as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </x-wirechat::select>
            </x-wirechat::label>
            <x-wirechat::label class="flex flex-col gap-1">
                {{ __('account::announcements.language') }}
                <x-wirechat::select wire:model.live="language" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                    @foreach ($locales as $code => $label)
                        <option value="{{ $code }}">{{ $label }}</option>
                    @endforeach
                </x-wirechat::select>
            </x-wirechat::label>
            <x-wirechat::button size="sm" icon="plus" wire:click="edit('')">{{ __('account::reasons_admin.create') }}</x-wirechat::button>
        </div>

        @if ($this->editing !== null)
            <form wire:submit="save" wire:key="reason-form-{{ $this->editing }}" class="flex flex-col gap-3 rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
                <h3 class="flex items-center gap-2 font-semibold"><x-wirechat::glyph name="edit" />{{ $this->editing === '' ? __('account::reasons_admin.create') : $this->editing }}</h3>
                @if ($this->editing === '')
                    @include('app::admin.field', ['name' => 'form.slug', 'label' => __('account::reasons_admin.code'), 'long' => false])
                    <x-wirechat::label class="flex flex-col gap-1">
                        {{ __('account::reasons_admin.category') }}
                        <x-wirechat::select wire:model="form.category" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                            @foreach ($categories as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </x-wirechat::select>
                    </x-wirechat::label>
                @endif
                <div wire:key="reason-texts-{{ $this->language }}" class="flex flex-col gap-3">
                    @include('app::admin.field', ['name' => 'names.'.$this->language, 'label' => __('account::reasons_admin.name'), 'long' => false])
                    @include('app::admin.field', ['name' => 'texts.'.$this->language, 'label' => __('account::reasons_admin.text'), 'long' => true])
                </div>
                @include('app::admin.field', ['name' => 'form.keywords', 'label' => __('account::reasons_admin.keywords'), 'long' => false])
                <div class="flex flex-wrap items-end gap-3">
                    @include('app::admin.field', ['name' => 'form.severity', 'label' => __('account::reasons_admin.severity'), 'long' => false, 'inputType' => 'number'])
                    <x-wirechat::label class="flex flex-col gap-1">
                        {{ __('account::restrictions.type') }}
                        <x-wirechat::select wire:model="form.type" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                            <option value="">{{ __('account::reasons_admin.built_in') }}</option>
                            @foreach ($types as $type)
                                <option value="{{ $type }}">{{ __('account::restrictions.types.'.$type) }}</option>
                            @endforeach
                        </x-wirechat::select>
                    </x-wirechat::label>
                    @include('app::admin.field', ['name' => 'form.days', 'label' => __('account::reasons_admin.days'), 'long' => false, 'inputType' => 'number'])
                    @include('app::admin.field', ['name' => 'form.position', 'label' => __('account::reasons_admin.position'), 'long' => false, 'inputType' => 'number'])
                </div>
                @foreach (['comment_required', 'appealable', 'enabled'] as $flag)
                    <x-wirechat::label wire:key="flag-{{ $flag }}" class="flex items-center gap-2">
                        <x-wirechat::input type="checkbox" wire:model="form.{{ $flag }}" class="size-4 accent-primary-600" />
                        {{ __('account::reasons_admin.'.$flag) }}
                    </x-wirechat::label>
                @endforeach
                <div class="flex gap-2">
                    <x-wirechat::button type="submit" size="sm" icon="check" wire:loading.attr="disabled">{{ __('account::usercard.save') }}</x-wirechat::button>
                    <x-wirechat::button size="sm" icon="x" wire:click="cancel">{{ __('account::announcements.cancel') }}</x-wirechat::button>
                </div>
            </form>
        @endif

        <ul class="flex flex-col divide-y divide-zinc-200 dark:divide-zinc-700">
            @forelse ($rows as $row)
                <li wire:key="reason-{{ $row['code'] }}" class="flex flex-wrap items-center gap-2 py-2">
                    <p class="min-w-0 flex-1">
                        <span class="font-medium" dir="auto">{{ $row['name'] }}</span>
                        <span class="block text-xs text-zinc-500 dark:text-zinc-400">
                            {{ $row['code'] }} · {{ __('account::reasons_admin.uses', ['count' => $row['uses']]) }}
                            @unless ($row['enabled']) · {{ __('account::reasons_admin.off') }} @endunless
                        </span>
                    </p>
                    <x-wirechat::button size="sm" icon="edit" wire:click="edit('{{ $row['code'] }}')">{{ __('account::roles.edit') }}</x-wirechat::button>
                    @if ($row['changed'])
                        <x-wirechat::button size="sm" icon="reset" wire:click="restore('{{ $row['code'] }}')" wire:confirm="{{ __($row['custom'] ? 'account::reasons_admin.delete' : 'account::reasons_admin.restore') }}?">{{ __($row['custom'] ? 'account::reasons_admin.delete' : 'account::reasons_admin.restore') }}</x-wirechat::button>
                    @endif
                </li>
            @empty
                <li class="py-4 text-center text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</li>
            @endforelse
        </ul>
    </section>

    <section class="flex flex-col gap-3">
        <h2 class="flex items-center gap-2 font-semibold"><x-wirechat::glyph name="copy" />{{ __('account::templates.nav') }}</h2>
        <ul class="flex flex-col gap-2">
            @foreach ($templates as $one)
                <li wire:key="saved-{{ $one['id'] }}" class="flex flex-wrap items-center gap-2">
                    <span class="min-w-0 flex-1" dir="auto">{{ $one['title'] }} <span class="text-zinc-500 dark:text-zinc-400">· {{ __('account::templates.kinds.'.$one['kind']) }}</span></span>
                    <x-wirechat::button size="sm" icon="edit" wire:click="editTemplate({{ $one['id'] }})">{{ __('account::roles.edit') }}</x-wirechat::button>
                    <x-wirechat::button size="sm" icon="trash" wire:click="removeTemplate({{ $one['id'] }})" wire:confirm="{{ __('account::templates.delete') }}?">{{ __('account::templates.delete') }}</x-wirechat::button>
                </li>
            @endforeach
        </ul>
        @if ($this->templateId === null)
            <x-wirechat::button size="sm" icon="plus" class="self-start" wire:click="editTemplate(0)">{{ __('account::templates.add') }}</x-wirechat::button>
        @else
            <form wire:submit="saveTemplate" class="flex flex-col gap-3 rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
                <x-wirechat::label class="flex flex-col gap-1">
                    {{ __('account::templates.kind') }}
                    <x-wirechat::select wire:model="template.kind" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                        @foreach ($kinds as $kind)
                            <option value="{{ $kind }}">{{ __('account::templates.kinds.'.$kind) }}</option>
                        @endforeach
                    </x-wirechat::select>
                </x-wirechat::label>
                @include('app::admin.field', ['name' => 'template.title', 'label' => __('account::templates.title'), 'long' => false])
                <div wire:key="template-body-{{ $this->language }}">
                    @include('app::admin.field', ['name' => 'bodies.'.$this->language, 'label' => __('account::templates.body'), 'long' => true])
                </div>
                @error('bodies.'.config('app.fallback_locale', 'en')) <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
                <div class="flex gap-2">
                    <x-wirechat::button type="submit" size="sm" icon="check" wire:loading.attr="disabled">{{ __('account::templates.save') }}</x-wirechat::button>
                    <x-wirechat::button size="sm" icon="x" wire:click="cancel">{{ __('account::announcements.cancel') }}</x-wirechat::button>
                </div>
            </form>
        @endif
    </section>
</div>
