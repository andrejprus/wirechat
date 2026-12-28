<div class="flex flex-col gap-4">
    <div class="flex flex-wrap items-center gap-3">
        <x-wirechat::button size="sm" wire:click="closeCase">{{ __('account::restrictions.back') }}</x-wirechat::button>
        <div class="min-w-0">
            <h2 class="font-semibold wrap-anywhere" dir="auto">{{ $name }}</h2>
            <p class="text-sm text-zinc-500 wrap-anywhere dark:text-zinc-400">{{ $email }}</p>
        </div>
    </div>

    @if ($restrictable)
        @if ($blocked)
            <form wire:submit="lift" class="flex flex-col gap-3 rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
                @include('app::admin.field', ['name' => 'liftReason', 'label' => __('account::restrictions.lift_reason'), 'long' => false])
                <x-wirechat::button type="submit" size="sm" wire:loading.attr="disabled" class="self-start">{{ __('account::restrictions.lift') }}</x-wirechat::button>
            </form>
        @endif

        <form wire:submit="restrict" class="flex flex-col gap-3 rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
            <h3 class="font-semibold">{{ __('account::restrictions.restrict') }}</h3>

            @include('app::admin.field', ['name' => 'reasonSearch', 'label' => __('account::restrictions.reason_search'), 'long' => false, 'live' => true])
            <x-wirechat::label class="flex flex-col gap-1 text-sm">
                {{ __('account::restrictions.reason') }}
                <x-wirechat::select wire:model.live="reason" size="8" class="rounded-lg border border-zinc-200 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-900">
                    @if ($frequent)
                        <optgroup label="{{ __('account::restrictions.frequent') }}">
                            @foreach ($frequent as $code => $label)
                                <option value="{{ $code }}">{{ $label }}</option>
                            @endforeach
                        </optgroup>
                    @endif
                    @foreach ($groups as $category => $items)
                        <optgroup label="{{ $category }}">
                            @foreach ($items as $code => $label)
                                <option value="{{ $code }}">{{ $label }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </x-wirechat::select>
            </x-wirechat::label>
            @error('reason') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror

            @if ($custom)
                @include('app::admin.field', ['name' => 'customReason', 'label' => __('account::restrictions.custom'), 'long' => false])
            @endif

            <div class="flex flex-wrap gap-3">
                <x-wirechat::label class="flex flex-col gap-1 text-sm">
                    {{ __('account::restrictions.type') }}
                    <x-wirechat::select wire:model.live="type" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-900">
                        @foreach ($types as $value)
                            <option value="{{ $value }}">{{ __('account::restrictions.types.'.$value) }}</option>
                        @endforeach
                    </x-wirechat::select>
                </x-wirechat::label>
                @if ($this->type === 'temporary')
                    <x-wirechat::label class="flex flex-col gap-1 text-sm">
                        {{ __('account::restrictions.duration') }}
                        <x-wirechat::select wire:model.live="duration" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-900">
                            @foreach ($durations as $value)
                                <option value="{{ $value }}">{{ __('account::restrictions.durations.'.$value) }}</option>
                            @endforeach
                        </x-wirechat::select>
                    </x-wirechat::label>
                    @if ($this->duration === 'date')
                        @include('app::admin.field', ['name' => 'until', 'label' => __('account::restrictions.durations.date'), 'long' => false, 'inputType' => 'date'])
                    @endif
                @endif
            </div>

            @include('app::admin.field', ['name' => 'comment', 'label' => __('account::restrictions.comment'), 'long' => true])
            @include('app::admin.field', ['name' => 'note', 'label' => __('account::restrictions.note'), 'long' => true])

            <x-wirechat::label class="flex items-center gap-2 text-sm">
                <x-wirechat::input type="checkbox" wire:model="notify" class="size-4 accent-primary-600" />
                {{ __('account::restrictions.notify') }}
            </x-wirechat::label>

            @include('app::admin.field', ['name' => 'password', 'label' => __('account::restrictions.password'), 'long' => false, 'inputType' => 'password'])

            <x-wirechat::button type="submit" size="sm" class="self-start !text-red-700 dark:!text-red-400" wire:loading.attr="disabled"
                wire:confirm="{{ __('account::restrictions.confirm') }}">{{ __('account::restrictions.restrict') }}</x-wirechat::button>
        </form>
    @endif

    <h3 class="font-semibold">{{ __('account::restrictions.history') }}</h3>
    <ul class="flex flex-col divide-y divide-zinc-200 dark:divide-zinc-700">
        @forelse ($cases as $case)
            <li wire:key="case-{{ $case['id'] }}" class="flex flex-col gap-1 py-3 text-sm wrap-anywhere">
                <p class="flex flex-wrap justify-between gap-2 font-medium">
                    <span>{{ __('account::restrictions.case', ['number' => $case['id']]) }} · {{ __('account::restrictions.types.'.$case['type']) }}</span>
                    <span @class(['text-red-600 dark:text-red-400' => $case['state'] === 'active'])>{{ __('account::restrictions.states.'.$case['state']) }}</span>
                </p>
                <p dir="auto">{{ $case['reason'] }}</p>
                <p class="text-zinc-500 dark:text-zinc-400">{{ $case['starts'] }} – {{ $case['ends'] ?? __('account::restrictions.forever') }}</p>
                @if ($case['comment'])
                    <p dir="auto">{{ __('account::restrictions.comment') }}: {{ $case['comment'] }}</p>
                @endif
                @if ($case['note'])
                    <p class="text-zinc-500 dark:text-zinc-400" dir="auto">{{ __('account::restrictions.note') }}: {{ $case['note'] }}</p>
                @endif
                @if ($case['lifted'])
                    <p class="text-zinc-500 dark:text-zinc-400" dir="auto">{{ __('account::restrictions.states.lifted') }}: {{ $case['lifted'] }} {{ $case['liftReason'] }}</p>
                @endif
            </li>
        @empty
            <li class="py-6 text-center text-sm text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</li>
        @endforelse
    </ul>
</div>
