<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Livewire\Chat\Group\Info;

/**
 * The variables a component's own view derives from the component. They are added
 * here, not in render(), so that a subclass with its own render() that returns the
 * package view still has them. What render() passes takes precedence.
 */
class ComponentViewData extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        if ($component === null || ! method_exists($component, 'wirechatViewData')) {
            return [];
        }

        // The method is not public: Livewire would let the browser call it and read the result.
        $missing = array_diff_key((fn (): array => $this->wirechatViewData($data))->call($component), $data);

        // $group is a public property too, which may still hold a group this request has deleted.
        if ($component instanceof Info) {
            $missing['group'] = $component->conversation->group;
        }

        return $missing;
    }
}
