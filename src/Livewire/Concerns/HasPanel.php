<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Wirechat\Wirechat\Exceptions\NoPanelProvidedException;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Support\Access;

trait HasPanel
{
    #[Locked]
    public Panel|string|null $panel = null;

    /** Set once the component has been restored from a browser request. */
    protected bool $wirechatPanelHydrated = false;

    /**
     * Resolve and assign the panel during mount.
     */
    public function mountHasPanel(): void
    {
        // If already set by Livewire/public property, use it
        $this->initializePanel($this->panel);
    }

    /**
     * Later requests must use the same panel as the first one, and the user
     * must still be allowed to use it.
     */
    public function hydrateHasPanel(): void
    {
        $this->wirechatPanelHydrated = true;

        if (is_string($this->panel) && filled($this->panel)) {
            app(PanelRegistry::class)->setCurrent($this->panel);
            $this->authorizePanelAccess();
        }
    }

    /**
     * Deny users that the panel's canAccessWirechatPanel() check rejects.
     */
    protected function authorizePanelAccess(): void
    {
        abort_unless($this->hasPanelAccess(), 403);
    }

    protected function hasPanelAccess(): bool
    {
        $user = auth()->user();
        $panel = $this->panel();

        // Guests are refused by each component's own authentication check.
        return ! $user || ! $panel || Access::panel($user, $panel);
    }

    /**
     * Initialize the panel manually (can be called anywhere).
     *
     * @throws NoPanelProvidedException
     */
    public function initializePanel(Panel|string|null $panelId = null): void
    {
        if ($panelId instanceof Panel) {
            $id = $panelId->getId();
        } elseif (is_string($panelId) && filled($panelId)) {
            $id = $panelId;
        } else {
            $id = Wirechat::getDefaultPanel()?->getId();
        }

        // This method can be called from the browser like any public method.
        abort_if($this->wirechatPanelHydrated && $this->panel !== $id, 403);

        $this->panel = $id;

        if (! $this->panel || ! Wirechat::getPanel($this->panel)) {
            throw NoPanelProvidedException::make();
        }

        app(PanelRegistry::class)->setCurrent($this->panel);
        $this->authorizePanelAccess();
    }

    #[Computed(cache: false)]
    public function panel(): ?Panel
    {
        return $this->panel ? Wirechat::getPanel($this->panel) : null;
    }
}
