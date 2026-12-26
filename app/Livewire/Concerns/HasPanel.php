<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Database\Eloquent\Model;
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

    #[Locked]
    public ?string $wirechatViewer = null;

    private ?string $previousWirechatGuard = null;

    private ?string $previousWirechatPanel = null;

    /** Set once the component has been restored from a browser request. */
    protected bool $wirechatPanelHydrated = false;

    /** Session attributes run before mount, and need the same guard as the actions. */
    protected function wirechatGuard(): ?string
    {
        $panel = $this->panel instanceof Panel ? $this->panel : $this->panel();

        return ($panel ?? Wirechat::getDefaultPanel())?->authenticatedGuard();
    }

    /** Runs before the component's mount or hydrate, including in an embedded widget. */
    public function bootHasPanel(): void
    {
        $guard = $this->wirechatGuard();
        abort_if($guard === null, 401);

        $user = auth($guard)->user();
        $type = $user instanceof Model ? $user->getMorphClass() : $user::class;
        $viewer = hash('sha256', serialize([$guard, $type, (string) $user->getAuthIdentifier()]));
        abort_if($this->wirechatViewer !== null && $this->wirechatViewer !== $viewer, 403);
        $this->wirechatViewer = $viewer;

        $this->previousWirechatPanel = app(PanelRegistry::class)->getCurrent()?->getId();
        if ($guard !== auth()->getDefaultDriver()) {
            $this->previousWirechatGuard = auth()->getDefaultDriver();
            auth()->shouldUse($guard);
        }
    }

    /** A nested component or another component in the bundle can use a different guard. */
    public function dehydrateHasPanel(): void
    {
        if ($this->previousWirechatGuard !== null) {
            auth()->shouldUse($this->previousWirechatGuard);
        }

        $registry = app(PanelRegistry::class);
        if ($this->previousWirechatPanel !== null && $this->previousWirechatPanel !== $registry->getCurrent()?->getId()) {
            $registry->setCurrent($this->previousWirechatPanel);
        }
    }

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

        $registry = app(PanelRegistry::class);
        abort_unless(is_string($this->panel) && isset($registry->all()[$this->panel]), 403);
        $registry->setCurrent($this->panel);
        $this->authorizePanelAccess();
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

        if (! $id || ! ($panel = Wirechat::getPanel($id))) {
            throw NoPanelProvidedException::make();
        }

        $this->panel = $panel->getId();
        app(PanelRegistry::class)->setCurrent($this->panel);
        $this->authorizePanelAccess();
    }

    #[Computed(cache: false)]
    public function panel(): ?Panel
    {
        return $this->panel ? Wirechat::getPanel($this->panel) : null;
    }
}
