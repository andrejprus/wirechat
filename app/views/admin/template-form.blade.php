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
        <x-wirechat::label class="flex flex-col gap-1">
            {{ __('account::announcements.language') }}
            <x-wirechat::select wire:model.live="language" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                @foreach ($locales as $code => $label)
                    <option value="{{ $code }}">{{ $label }}</option>
                @endforeach
            </x-wirechat::select>
        </x-wirechat::label>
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
