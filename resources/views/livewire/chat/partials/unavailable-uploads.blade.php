{{-- A panel can stop accepting the selected type before submission. Keep a way
     to cancel each transfer without rendering its contents or sending the caption alone. --}}
<div x-data="wirechatAttachments(@js($field))" class="space-y-2 p-2 text-sm text-zinc-700 dark:text-zinc-200">
    <p role="status">{{ __('wirechat::errors.action_unavailable') }}</p>
    @foreach ($uploads as $upload)
        <div class="relative pe-8" wire:key="unavailable-{{ $field }}-{{ $upload->getFilename() }}">
            <span class="block truncate">{{ $upload->getClientOriginalName() }}</span>
            <x-wirechat::upload-remove :upload="$upload" />
        </div>
    @endforeach
</div>
