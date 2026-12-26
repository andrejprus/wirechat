<div>
    <p>Parent {{ $revision }} {{ $parentData }}</p>
    @island('editor')
        @include('island-probe::editor')
    @endisland

    @island('linked')
        <span>Summary {{ $this->label }}</span>
    @endisland
    @island('linked')
        <span>Detail {{ $this->label }}</span>
    @endisland
    @island
        <span>Unnamed {{ $revision }}</span>
    @endisland

    @island('outer')
        <section>
            Outer {{ $revision }}
            @island('inner')
                <span>Inner {{ $revision }}</span>
            @endisland
        </section>
    @endisland

    @island('lazy', lazy: true)
        @placeholder
            <span>Loading lazy</span>
        @endplaceholder
        <section>
            Lazy {{ $revision }}
            @island('late')
                <span>Late {{ $revision }}</span>
            @endisland
        </section>
    @endisland
    @island('deferred', defer: true)
        @placeholder
            <span>Loading deferred</span>
        @endplaceholder
        <span>Deferred {{ $revision }}</span>
    @endisland
    @island('skipped', skip: true)
        @placeholder
            <span>Waiting</span>
        @endplaceholder
        <span>Skipped {{ $revision }}</span>
    @endisland
    @island('always', always: true)
        <span>Always {{ $revision }}</span>
    @endisland

    @include('island-probe::included', ['local' => 'partial'])
</div>
