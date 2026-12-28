<div id="{{ $this->wirechatElementId('group-info-modal') }}" class="flex min-h-full flex-col gap-3 bg-[var(--wc-light-secondary)] pb-4 dark:bg-[var(--wc-dark-primary)]">
    <x-wirechat::live :config="$this->liveUpdatesConfig()" />

    <x-wirechat::info.header :title="__('wirechat::chat.group.info.heading.label')" :title-id="'wc-title-'.$this->getId()" />

    <header class="-mt-3 min-w-0">
        @include($canEditGroupInfo ? 'wirechat::livewire.chat.group.partials.identity-editable' : 'wirechat::livewire.chat.group.partials.identity')
    </header>

    <x-wirechat::info.actions :conversation="$conversation->getKey()" :search="$canSearch" :danger="$dangerActions" />

    @if ($canEditGroupInfo)
        @include('wirechat::livewire.chat.group.partials.description-editable')
    @elseif (filled($storedDetails['description'] ?? null))
        <x-wirechat::info.card class="px-4 py-2">
            <p class="wrap-anywhere whitespace-pre-line text-[15px] dark:text-white" dir="auto">{{ $storedDetails['description'] }}</p>
            <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('wirechat::chat.group.info.inputs.description.label') }}</p>
        </x-wirechat::info.card>
    @endif

    @include('wirechat::livewire.chat.group.partials.settings')

    @include('wirechat::livewire.chat.partials.important-row')

    @include('wirechat::livewire.chat.partials.shared-media')

    <x-wirechat::info.danger :items="$dangerActions" />
    @include('wirechat::livewire.chat.partials.info-extra')
</div>
