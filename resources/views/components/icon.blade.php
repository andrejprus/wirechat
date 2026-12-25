@props([
    'icon' => null,
    'default' => null,
    'class' => null,
    'iconAttributes' => [], // array|ComponentAttributeBag
])


@if ($icon instanceof \Illuminate\Contracts\Support\Htmlable)
    {{ $icon }}
@elseif ((is_string($icon) && $icon !== '') || (! $default instanceof \Illuminate\Contracts\Support\Htmlable && is_string($default) && $default !== ''))
    <x-dynamic-component :component="is_string($icon) && $icon !== '' ? $icon : $default" {{ $attributes
        ->merge($iconAttributes instanceof \Illuminate\View\ComponentAttributeBag ? $iconAttributes->getAttributes() : (is_array($iconAttributes) ? $iconAttributes : []))
        ->merge(['class' => filled($class) ? $class : 'size-6 text-zinc-700 dark:text-gray-100 dark:hover:text-gray-200']) }} />
@elseif ($default instanceof \Illuminate\Contracts\Support\Htmlable)
    {{ $default }}
@endif
