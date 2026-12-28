@props(['shape' => 'panel', 'count' => 6])

<div {{ $attributes->class('wc-delay-in pointer-events-none overflow-hidden bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)]') }}>
    <x-wirechat::skeleton :shape="$shape" :count="$count" class="h-full" />
</div>
