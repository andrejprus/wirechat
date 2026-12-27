<?php

namespace Wirechat\Wirechat\Support;

use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelRegistry;

/** Keep a component, layout directive or dialog binding local to its panel. */
final readonly class PanelContext
{
    private PanelRegistry $registry;

    private ?Panel $previousPanel;

    private string $previousGuard;

    public function __construct()
    {
        $this->registry = app(PanelRegistry::class);
        $this->previousPanel = $this->registry->getCurrent();
        $this->previousGuard = auth()->getDefaultDriver();
    }

    public function activate(Panel $panel): ?string
    {
        // The guard list can itself be a callback that reads the current panel.
        if ($panel !== $this->registry->getCurrent()) {
            $this->registry->setCurrent($panel->getId());
        }

        $guard = $panel->authenticatedGuard();
        // Guest layout callbacks must not see the host's signed-in user.
        $selected = $guard ?? array_first($panel->getGuards());
        if ($selected !== null && $selected !== $this->previousGuard) {
            auth()->shouldUse($selected);
        }

        return $guard;
    }

    public function restore(): void
    {
        if ($this->previousGuard !== auth()->getDefaultDriver()) {
            auth()->shouldUse($this->previousGuard);
        }
        if ($this->previousPanel !== $this->registry->getCurrent()) {
            $this->registry->restoreCurrent($this->previousPanel);
        }
    }
}
