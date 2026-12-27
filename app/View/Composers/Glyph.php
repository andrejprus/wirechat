<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Support\Glyphs;

/**
 * components.glyph.
 */
class Glyph extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        return ['path' => Glyphs::path((string) $this->prop($data, 'name'))];
    }
}
