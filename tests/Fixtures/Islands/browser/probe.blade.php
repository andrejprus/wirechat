<div id="probe">
    <button id="whole" wire:click="advance">Parent {{ $revision }}</button>
    <button id="linked" wire:click="advance" wire:island="linked">Linked</button>
    <button id="activate" wire:click="$refresh" wire:island="skipped">Activate</button>
    <button id="append" wire:click="advance" wire:island.append="delta">Append</button>
    <button id="prepend" wire:click="advance" wire:island.prepend="delta">Prepend</button>
    <button id="alpine" x-on:click="$wire.$island('delta', {mode: 'prepend'}).advance()">JS prepend</button>
    <button id="explicit" x-on:click="$wire.$island('included').advance()">JS target</button>
    <input id="external" wire:model.live="input" wire:island="editor" aria-label="External">
    @island(name: 'editor')
        @include('island-probe::editor')
    @endisland
    @island(name: 'linked')
        <span id="summary">{{ $this->label }}</span>
    @endisland
    @island(name: 'linked')
        <span id="detail">{{ $this->label }}</span>
    @endisland
    <ul id="delta">
        @island(name: 'delta')
            <li>{{ $revision }}</li>
        @endisland
    </ul>
    @island(name: 'always', always: true)
        <span id="always">{{ $revision }}</span>
    @endisland
    @island(name: 'skipped', skip: true)
        @placeholder
            <span>Waiting</span>
        @endplaceholder
        <span id="skipped">{{ $revision }}</span>
    @endisland
    @island(name: 'outer')
        <section>
            <button id="outer" wire:click="advance">Outer {{ $revision }}</button>
            @island(name: 'inner')
                <button id="inner" wire:click="advance">Inner {{ $revision }}</button>
            @endisland
            @island(name: 'follows', always: true)
                <span id="follows">{{ $revision }}</span>
            @endisland
            @island(name: 'deferred', defer: true)
                @placeholder
                    <span>Loading deferred</span>
                @endplaceholder
                <span id="deferred">{{ $revision }}</span>
            @endisland
            <section id="hidden" hidden>
                @island(name: 'lazy', lazy: true)
                    @placeholder
                        <span>Loading lazy</span>
                    @endplaceholder
                    <span id="lazy">{{ $revision }}</span>
                    @island(name: 'late')
                        <button id="late" wire:click="advance">Late {{ $revision }}</button>
                    @endisland
                @endisland
            </section>
        </section>
    @endisland
    @include('island-probe::included', ['local' => 'partial'])
</div>
