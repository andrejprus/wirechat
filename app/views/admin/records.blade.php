@foreach ($records as $heading => $refs)
    @if ($refs)
        <section>
            <h3 class="font-semibold">{{ $heading }}</h3>
            <ul class="flex flex-col gap-1">
                @foreach ($refs as $ref)
                    <li>@include('app::admin.ref')</li>
                @endforeach
            </ul>
        </section>
    @endif
@endforeach
