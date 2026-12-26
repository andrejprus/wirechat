<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

/**
 * A dialog takes its mount arguments from the browser, and #[Locked] does not
 * apply to them, so a page size is bounded when the component is mounted.
 */
trait BoundsPageSize
{
    /** Between 1 and 100, or the property's own default if a subclass raised it above that. */
    protected function boundedPageSize(string $property): int
    {
        $default = (int) (new \ReflectionProperty($this, $property))->getDefaultValue();

        return max(1, min((int) $this->{$property}, max(100, $default)));
    }
}
