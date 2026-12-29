@isset($target)
    <div wire:loading.delay wire:target="{{ $target }}" class="w-full">
        <x-wirechat::skeleton shape="table" :count="4" />
    </div>
@endisset
@if (isset($except) || ! isset($target))
    <div wire:loading.delay @isset($except) wire:target.except="{{ $except }}" @endisset role="status">
        <p class="wc-gutter flex items-center gap-2 text-sm text-zinc-500 dark:text-zinc-400"><x-wirechat::glyph name="clock" />{{ __('account::lists.loading') }}</p>
    </div>
@endif
