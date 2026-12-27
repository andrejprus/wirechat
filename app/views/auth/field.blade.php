<div>
    <x-wirechat::label for="{{ $name }}" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">{{ $label }}</x-wirechat::label>
    <div class="relative mt-1">
        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-zinc-400">
            @include('app::auth.icon', ['name' => $icon])
        </span>
        <x-wirechat::input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" autocomplete="{{ $autocomplete }}" required
            :value="$password ? null : (old($name, $value ?? '') ?? '')"
            :autofocus="$autofocus ?? false"
            :aria-invalid="$errors->has($name) ? 'true' : null"
            :aria-describedby="$errors->has($name) ? $name.'-error' : null"
            class="wc-gradient-surface block w-full rounded-lg border bg-white py-2 pl-10 {{ $password ? 'pr-11' : 'pr-3' }} text-base text-zinc-900 outline-none focus:ring-2 focus:ring-primary-500 dark:bg-zinc-900 dark:text-zinc-100 {{ $errors->has($name) ? 'border-red-500' : 'border-zinc-300 dark:border-zinc-600' }}" />
        @if ($password)
            {{-- Hidden without JavaScript, where it could do nothing. --}}
            <x-wirechat::button variant="plain" hidden data-password-toggle aria-controls="{{ $name }}" aria-pressed="false" aria-label="{{ __('app::auth.show_password') }}: {{ $label }}"
                class="group absolute inset-y-0 right-1 my-auto flex size-9 items-center justify-center rounded-md text-zinc-500 hover:text-zinc-800 focus-visible:outline-2 focus-visible:outline-primary-500 dark:text-zinc-400 dark:hover:text-zinc-100">
                <span class="flex group-aria-pressed:hidden">@include('app::auth.icon', ['name' => 'eye'])</span>
                <span class="hidden group-aria-pressed:flex">@include('app::auth.icon', ['name' => 'eye-slash'])</span>
            </x-wirechat::button>
        @endif
    </div>
    @error($name)
        <x-wirechat::field-error id="{{ $name }}-error" class="mt-1">{{ $message }}</x-wirechat::field-error>
    @enderror
</div>
