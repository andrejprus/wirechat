<div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
    @foreach ($tiles as $name => $tile)
        <div wire:key="tile-{{ $name }}" dusk="admin-statistic-{{ $name }}" class="grid">
            <x-wirechat::stat-tile :label="$tile['label']" :value="$tile['value']" :icon="$tile['icon']" />
        </div>
    @endforeach
</div>
