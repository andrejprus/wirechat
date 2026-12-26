<p>Partial {{ $local }}</p>
@island('included', with: ['caption' => 'directive'])
    <span>Included {{ $revision }} {{ $caption }} {{ $local ?? 'isolated' }}</span>
@endisland
