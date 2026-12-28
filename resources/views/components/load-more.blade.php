@props(['action' => 'loadMore', 'page' => null, 'progress' => ''])
{{-- The end of a paged list. It asks for the next page itself when it comes into view. --}}
<div x-data="wirechatAutoLoad" data-wc-action="{{ $action }}" data-wc-page="{{ $page }}" data-wc-progress="{{ $progress }}"
    {{ $attributes->class('flex min-h-8 w-full items-center justify-center py-1') }}>
    <div class="invisible w-full" x-bind:class="{ invisible: !loading }">
        <div class="flex h-5 items-center"><x-wirechat::skeleton shape="line" :count="1" /></div>
    </div>
</div>
