<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;

/**
 * components.select. A dropdown may be handed one map for many lists, so only
 * the pictures of the values it really offers are drawn.
 */
class SelectGlyphs extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $map = (array) ($this->prop($data, 'glyphs') ?? []);

        if ($map === []) {
            return ['pictures' => []];
        }

        preg_match_all('/<option\b[^>]*?\svalue="([^"]*)"/', (string) ($data['slot'] ?? ''), $found);
        $pictures = [];

        foreach (array_unique($found[1]) as $value) {
            $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5);

            if (isset($map[$value])) {
                [$name, $colour] = array_pad((array) $map[$value], 2, '');
                $pictures[] = ['value' => $value, 'name' => $name, 'colour' => $colour];
            }
        }

        return ['pictures' => $pictures];
    }
}
