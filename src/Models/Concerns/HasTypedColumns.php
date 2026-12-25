<?php

namespace Wirechat\Wirechat\Models\Concerns;

trait HasTypedColumns
{
    /**
     * Added to the casts here, not in `$casts`, so a subclass that redeclares
     * `$casts` keeps them. A cast the model already has under the same name wins.
     */
    public function initializeHasTypedColumns(): void
    {
        $this->casts += $this->typedColumns();
    }

    /**
     * @return array<string, string>
     */
    abstract protected function typedColumns(): array;
}
