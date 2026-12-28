{{-- A link below or beside a sign-in form. --}}
<x-wirechat::link href="{{ $href }}" class="inline-flex items-center gap-1 align-bottom font-medium text-primary-600 hover:underline dark:text-primary-400">@include('app::auth.icon', ['name' => $icon, 'class' => 'size-4']){{ $label }}</x-wirechat::link>
