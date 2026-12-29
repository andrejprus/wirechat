@foreach ($records as $heading => $refs)
    @if ($refs)
        <x-wirechat::card :icon="$refs[0]['icon'] ?? 'list'" :title="$heading">
            <ul class="flex flex-col gap-2">
                @foreach ($refs as $ref)
                    <li class="min-w-0">@include('app::admin.ref')</li>
                @endforeach
            </ul>
        </x-wirechat::card>
    @endif
@endforeach
