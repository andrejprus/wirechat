{{-- A request that reads something anew shows its shape; any other one says that it is at work. --}}
@isset($target)
    <div wire:loading.delay wire:target="{{ $target }}" class="w-full">
        <x-wirechat::skeleton shape="table" :count="4" />
    </div>
@else
    <div wire:loading.delay role="status">
        <p class="flex items-center gap-2 text-sm text-zinc-500 dark:text-zinc-400"><x-wirechat::glyph name="clock" />{{ __('account::lists.loading') }}</p>
    </div>
@endisset
