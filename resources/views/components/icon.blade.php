@props([
    'icon' => null,
    'default' => null,
    'class' => null,
    'iconAttributes' => [], // array|ComponentAttributeBag
])


@if ($iconMarkup)
    {{ $iconMarkup }}
@elseif ($iconName !== null)
    <x-dynamic-component :component="$iconName" {{ $attributes
        ->merge($iconExtra)
        ->merge(['class' => filled($class) ? $class : 'size-6 text-zinc-700 dark:text-gray-100 dark:hover:text-gray-200']) }} />
@endif
