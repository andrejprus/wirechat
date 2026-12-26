<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Trait HasAuth
 *
 * Supports configuring and resolving authentication across multiple guards.
 *
 * @method mixed evaluate(mixed $value, array $data = [], array $namedInjections = [])
 */
trait HasAuth
{
    /**
     * Guards used for authenticating users.
     *
     * @var array<string>|Closure
     */
    protected array|Closure $guards = ['web'];

    /**
     * Set the guards to be used.
     *
     * @param  array<string>|Closure  $guards
     */
    public function guards(array|Closure $guards): static
    {
        $this->guards = $guards;

        return $this;
    }

    /**
     * Get the configured guards.
     */
    public function getGuards(): array
    {
        return (array) $this->evaluate($this->guards);
    }

    /**
     * Get the current authenticated user from one of the defined guards.
     */
    public function auth(): ?Authenticatable
    {
        return $this->guardUser($this->authenticatedGuard());
    }

    public function authenticatedGuard(): ?string
    {
        return array_find($this->getGuards(), fn (string $guard): bool => auth($guard)->check());
    }

    private function guardUser(?string $guard): ?Authenticatable
    {
        return $guard === null ? null : auth($guard)->user();
    }

    /** Identify the mounted viewer without putting account attributes in the snapshot. */
    public function authenticatedViewerKey(?string $guard = null): ?string
    {
        $guard ??= $this->authenticatedGuard();
        $user = $this->guardUser($guard);
        if ($user === null) {
            return null;
        }

        $type = $user instanceof Model ? $user->getMorphClass() : $user::class;
        $id = $user instanceof Model ? $user->getKey() : $user->getAuthIdentifier();

        return hash('sha256', serialize([$guard, $type, (string) $id]));
    }

    /**
     * Check if at least one guard has an authenticated user.
     */
    public function authCheck(): bool
    {
        return $this->auth() !== null;
    }
}
