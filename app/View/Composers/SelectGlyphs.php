<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;

/**
 * components.select. A dropdown may be handed one map for many lists, so only
 * the pictures of the values it really offers are drawn. A heading of choices has
 * one when its optgroup names it with data-wc-picker-key.
 */
class SelectGlyphs extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $map = (array) ($this->prop($data, 'glyphs') ?? []);

        if ($map === []) {
            return ['pictures' => [], 'headingPictures' => []];
        }

        $slot = (string) ($data['slot'] ?? '');
        preg_match_all('/<option\b[^>]*?\svalue="([^"]*)"/', $slot, $offered);
        preg_match_all('/<optgroup\b[^>]*?\sdata-wc-picker-key="([^"]*)"/', $slot, $headings);

        return ['pictures' => $this->pictures($map, $offered[1]), 'headingPictures' => $this->pictures($map, $headings[1])];
    }

    /**
     * @param  array<array-key, mixed>  $map
     * @param  array<int, string>  $written  values as the slot writes them
     * @return list<array{value: string, name: mixed, colour: mixed}>
     */
    private function pictures(array $map, array $written): array
    {
        $pictures = [];

        foreach (array_unique($written) as $value) {
            $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5);

            if (isset($map[$value])) {
                [$name, $colour] = array_pad((array) $map[$value], 2, '');
                $pictures[] = ['value' => $value, 'name' => $name, 'colour' => $colour];
            }
        }

        return $pictures;
    }
}
