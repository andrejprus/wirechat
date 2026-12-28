{{-- The named values of a record, in as many columns as there is room for. --}}
<dl {{ $attributes->class('grid grid-cols-[repeat(auto-fill,minmax(min(100%,11rem),1fr))] gap-x-6 gap-y-3') }}>{{ $slot }}</dl>
