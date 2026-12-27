<?php

namespace Wirechat\Wirechat\View\Composers;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\View\ComponentAttributeBag;
use Livewire\Component;

/**
 * components.icon: a host gives an icon as the name of a Blade component or as markup.
 */
class Icon extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $icon = $this->prop($data, 'icon');
        $default = $this->prop($data, 'default');
        $extra = $this->prop($data, 'iconAttributes');

        $name = match (true) {
            $icon instanceof Htmlable => null,
            is_string($icon) && $icon !== '' => $icon,
            is_string($default) && $default !== '' => $default,
            default => null,
        };

        return [
            'iconMarkup' => match (true) {
                $icon instanceof Htmlable => $icon,
                $name === null && $default instanceof Htmlable => $default,
                default => null,
            },
            'iconName' => $name,
            'iconExtra' => match (true) {
                $extra instanceof ComponentAttributeBag => $extra->getAttributes(),
                is_array($extra) => $extra,
                default => [],
            },
        ];
    }
}
