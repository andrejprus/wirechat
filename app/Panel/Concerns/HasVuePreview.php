<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Who may see the Vue screens that are not open to everybody yet. It lasts while the
 * screens move from Livewire to Vue, and goes with the last of them.
 */
trait HasVuePreview
{
    protected ?Closure $vuePreview = null;

    /**
     * @param  Closure|null  $accepts  fn (Authenticatable $account): bool
     */
    public function vuePreview(?Closure $accepts): static
    {
        $this->vuePreview = $accepts;

        return $this;
    }

    /** A guest previews nothing, and the closure is not asked about one. */
    public function previewsVue(?Authenticatable $viewer): bool
    {
        return $viewer !== null && $this->vuePreview !== null && ($this->vuePreview)($viewer) === true;
    }
}
