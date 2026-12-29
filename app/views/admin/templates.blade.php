@if ($templates)
    <div class="wc-bar">
        <span class="text-sm text-zinc-500 dark:text-zinc-400"><x-wirechat::glyph :name="$sectionGlyphs['templates'] ?? 'copy'" />{{ __('account::templates.use') }}</span>
        @foreach ($templates as $id => $title)
            <x-wirechat::button wire:key="template-{{ $id }}" size="sm" icon="copy" class="min-w-28 shrink" wire:click="{{ $method }}({{ $id }})" title="{{ $title }}"><span class="truncate" dir="auto">{{ $title }}</span></x-wirechat::button>
        @endforeach
    </div>
@endif
