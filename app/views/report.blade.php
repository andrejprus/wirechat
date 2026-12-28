<div class="wc-gradient-surface flex max-h-[calc(100vh_-_6rem)] flex-col overflow-hidden rounded-2xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900 dark:text-white">
    <header class="flex items-center gap-2 border-b border-zinc-200 p-2 dark:border-zinc-700">
        <x-wirechat::actions.close-modal>
            <x-wirechat::button variant="icon" icon="x" aria-label="{{ __('wirechat::chat.accessibility.close') }}"></x-wirechat::button>
        </x-wirechat::actions.close-modal>
        <h3 data-wc-dialog-title id="wc-title-{{ $this->getId() }}" class="flex items-center gap-2 text-sm font-semibold">
            <x-wirechat::glyph name="flag" />{{ __('account::reports.title') }}
        </h3>
    </header>
    @if ($this->sent)
        <p role="status" class="flex items-center gap-2 p-4 text-sm"><x-wirechat::glyph name="check" />{{ __('account::reports.sent') }}</p>
    @else
        <form wire:submit="send" class="flex min-h-0 flex-col gap-3 overflow-y-auto p-4 text-sm">
            <x-wirechat::label class="flex flex-col gap-1">
                {{ __('account::restrictions.reason') }}
                <x-wirechat::select wire:model="reason" required class="rounded-lg border border-zinc-200 bg-white py-1.5 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                    <option value=""></option>
                    @foreach ($reasons as $category => $items)
                        <optgroup label="{{ $category }}">
                            @foreach ($items as $code => $label)
                                <option value="{{ $code }}">{{ $label }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </x-wirechat::select>
            </x-wirechat::label>
            @error('reason') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
            @include('app::admin.field', ['name' => 'comment', 'label' => __('account::reports.comment'), 'long' => true])
            @if ($this->kind === 'message')
                <x-wirechat::label class="flex items-center gap-2">
                    <x-wirechat::input type="checkbox" wire:model="attach" class="size-4 accent-primary-600" />
                    {{ __('account::reports.attach') }}
                </x-wirechat::label>
            @endif
            <x-wirechat::label class="flex flex-col gap-1">
                <span class="flex items-center gap-1"><x-wirechat::glyph name="photo" />{{ __('account::reports.screenshot') }}</span>
                <x-wirechat::input type="file" wire:model="screenshot" accept=".jpg,.jpeg,.png,.webp" />
            </x-wirechat::label>
            @error('screenshot') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
            <x-wirechat::button type="submit" size="sm" icon="flag" class="self-end" wire:loading.attr="disabled" wire:target="send, screenshot">{{ __('account::reports.send') }}</x-wirechat::button>
        </form>
    @endif
</div>
