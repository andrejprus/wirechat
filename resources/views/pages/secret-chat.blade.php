@extends($pageLayout)

@section('content')
    {{-- Drawn by the browser alone. No Livewire here: keys, codes and readable text never become component state. --}}
    <div x-data="wirechatSecretChat" data-config="{{ json_encode($config) }}" class="mx-auto flex h-full w-full max-w-3xl flex-col text-zinc-900 dark:text-zinc-100">
        <header data-wc-topbar class="flex items-center gap-3 border-b border-zinc-200 px-4 py-3 dark:border-zinc-700">
            <x-wirechat::link href="{{ $backUrl }}" aria-label="{{ __('wirechat::secret.back') }}" class="rounded-full p-1 focus-visible:ring-2 focus-visible:ring-primary-500">
                <x-wirechat::icons.chevron-left class="rtl:rotate-180" />
            </x-wirechat::link>
            <x-wirechat::glyph name="lock" bare class="size-5 shrink-0 text-primary-600 dark:text-primary-400" />
            <div class="min-w-0 flex-1">
                <h1 class="truncate text-[15px] font-semibold" dir="auto">{{ $peerName }}</h1>
                <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $subtitle }}</p>
            </div>
            @if ($group)
                {{-- Members, adding, removing and leaving are those of every group. --}}
                <x-wirechat::actions.open-modal component="wirechat.chat.group.info" :conversation="$conversationId" :panel="$panel->getId()" :whole-screen="true">
                    <x-wirechat::button icon="info" size="sm">{{ __('wirechat::secret.group_info') }}</x-wirechat::button>
                </x-wirechat::actions.open-modal>
            @endif
        </header>

        <details class="border-b border-zinc-200 px-4 py-2 text-sm dark:border-zinc-700">
            <summary class="cursor-pointer">{{ __('wirechat::secret.safety_number') }}</summary>
            @if ($group)
                <ul data-secret="members" dir="ltr" class="my-2 max-h-48 space-y-2 overflow-y-auto"></ul>
            @else
                <p data-secret="safety-number" dir="ltr" class="my-2 font-mono break-words select-text"></p>
            @endif
            <p class="text-zinc-500 dark:text-zinc-400">{{ __('wirechat::secret.limits') }}</p>
            @if ($group)
                <p class="mt-1 text-zinc-500 dark:text-zinc-400">{{ __('wirechat::secret.group_limits') }}</p>
            @endif
            <p class="mt-1 text-zinc-500 dark:text-zinc-400">{{ __('wirechat::secret.no_attachments') }}</p>
        </details>

        <p data-secret="notice" role="status" hidden class="bg-zinc-100 px-4 py-2 text-sm dark:bg-zinc-800"></p>
        <p data-secret="failed" role="alert" hidden class="px-4 py-2 text-sm text-red-700 dark:text-red-400">{{ __('wirechat::secret.failed') }}</p>

        <section data-secret="setup" hidden class="space-y-4 overflow-y-auto p-4">
            <p>{{ __('wirechat::secret.setup_intro') }}</p>
            <p data-secret="code" dir="ltr" translate="no" class="rounded-lg bg-zinc-100 p-3 text-center font-mono text-lg break-words select-all dark:bg-zinc-800"></p>
            <x-wirechat::button icon="next" variant="primary" data-secret="setup-next">{{ __('wirechat::secret.setup_continue') }}</x-wirechat::button>
        </section>

        @foreach (['confirm' => ['confirm_intro', 'confirm'], 'restore' => ['restore_intro', 'restore']] as $form => [$intro, $action])
            <form data-secret="{{ $form }}" hidden autocomplete="off" class="space-y-4 p-4">
                <x-wirechat::label class="block space-y-2">
                    <span class="block">{{ __('wirechat::secret.'.$intro) }}</span>
                    {{-- No name and no wire:model: the code cannot be submitted or synchronised. --}}
                    <x-wirechat::input data-secret="{{ $form }}-input" type="text" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="60" dir="ltr"
                        aria-label="{{ __('wirechat::secret.code_label') }}"
                        class="w-full rounded-lg border border-zinc-300 bg-transparent px-3 py-2 font-mono dark:border-zinc-600" />
                </x-wirechat::label>
                <p data-secret="{{ $form }}-error" role="alert" hidden class="text-sm text-red-700 dark:text-red-400">{{ __('wirechat::secret.wrong_code') }}</p>
                <div class="flex flex-wrap gap-2">
                    <x-wirechat::button type="submit" variant="primary" icon="lock">{{ __('wirechat::secret.'.$action) }}</x-wirechat::button>
                    @if ($form === 'restore')
                        <x-wirechat::button icon="reset" variant="link" data-secret="reset">{{ __('wirechat::secret.reset') }}</x-wirechat::button>
                    @endif
                </div>
            </form>
        @endforeach

        <section data-secret="chat" hidden class="flex min-h-0 flex-1 flex-col">
            <div data-secret="warning" role="alert" hidden class="space-y-2 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-100">
                <p data-secret="warning-text">{{ __('wirechat::secret.key_changed') }}</p>
                <x-wirechat::button icon="shield" size="sm" data-secret="trust">{{ __('wirechat::secret.trust') }}</x-wirechat::button>
            </div>
            <div data-secret="locked" hidden class="px-4 py-2 text-sm">
                <x-wirechat::button icon="unlock" variant="link" data-secret="unlock">{{ __('wirechat::secret.restore_intro') }}</x-wirechat::button>
            </div>

            <ol data-secret="list" role="log" aria-live="polite" class="min-h-0 flex-1 space-y-2 overflow-y-auto p-4"></ol>

            <div data-secret="context" hidden class="flex items-center gap-2 px-4 py-1 text-sm text-zinc-500 dark:text-zinc-400">
                <p data-secret="context-text" dir="auto" class="min-w-0 flex-1 truncate"></p>
                <x-wirechat::button icon="x" variant="link" data-secret="cancel">{{ __('wirechat::secret.cancel') }}</x-wirechat::button>
            </div>
            <form data-secret="form" autocomplete="off" class="flex items-end gap-2 border-t border-zinc-200 p-3 dark:border-zinc-700">
                <x-wirechat::textarea data-secret="input" rows="1" disabled maxlength="{{ $config['maxLength'] }}" autocomplete="off" dir="auto"
                    aria-label="{{ __('wirechat::secret.encrypted_message') }}" placeholder="{{ __('wirechat::secret.encrypted_message') }}"
                    class="max-h-40 min-w-0 flex-1 resize-y rounded-2xl border border-zinc-300 bg-transparent px-3 py-2 dark:border-zinc-600"></x-wirechat::textarea>
                <x-wirechat::button icon="send" type="submit" variant="primary" data-secret="send" disabled>{{ __('wirechat::secret.send') }}</x-wirechat::button>
            </form>
        </section>
    </div>
@endsection
