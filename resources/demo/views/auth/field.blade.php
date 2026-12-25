@php
    $type ??= 'text';
    $invalid = $errors->has($name);
    $password = $type === 'password';
    $icon = $password ? 'lock-closed' : ($type === 'email' ? 'envelope' : 'user');
@endphp
<div>
    <label for="{{ $name }}" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">{{ $label }}</label>
    <div class="relative mt-1">
        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-zinc-400">
            @include('demo::auth.icon', ['name' => $icon])
        </span>
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" autocomplete="{{ $autocomplete }}" required
            @if (! $password) value="{{ old($name, $value ?? '') }}" @endif
            @if ($autofocus ?? false) autofocus @endif
            @if ($invalid) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif
            class="block w-full rounded-lg border bg-white py-2 pl-10 {{ $password ? 'pr-11' : 'pr-3' }} text-base text-zinc-900 outline-none focus:ring-2 focus:ring-primary-500 dark:bg-zinc-900 dark:text-zinc-100 {{ $invalid ? 'border-red-500' : 'border-zinc-300 dark:border-zinc-600' }}">
        @if ($password)
            {{-- Hidden without JavaScript, where it could do nothing. --}}
            <button type="button" hidden data-password-toggle aria-controls="{{ $name }}" aria-pressed="false" aria-label="{{ __('demo::auth.show_password') }}: {{ $label }}"
                class="group absolute inset-y-0 right-1 my-auto flex size-9 items-center justify-center rounded-md text-zinc-500 hover:text-zinc-800 focus-visible:outline-2 focus-visible:outline-primary-500 dark:text-zinc-400 dark:hover:text-zinc-100">
                <span class="flex group-aria-pressed:hidden">@include('demo::auth.icon', ['name' => 'eye'])</span>
                <span class="hidden group-aria-pressed:flex">@include('demo::auth.icon', ['name' => 'eye-slash'])</span>
            </button>
        @endif
    </div>
    @error($name)
        <p id="{{ $name }}-error" class="mt-1 flex items-start gap-1.5 text-sm text-red-600 dark:text-red-400">
            @include('demo::auth.icon', ['name' => 'exclamation-circle', 'class' => 'mt-0.5 size-4'])
            <span>{{ $message }}</span>
        </p>
    @enderror
</div>
