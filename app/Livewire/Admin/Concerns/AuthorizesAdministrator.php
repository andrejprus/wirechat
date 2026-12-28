<?php

namespace App\Livewire\Admin\Concerns;

use App\Admin\AdminAddresses;
use App\Admin\FieldNames;
use App\Models\User;

/**
 * The route middleware does not run again for Livewire updates: every request of
 * the component checks the viewer here, and every action asks once more.
 */
trait AuthorizesAdministrator
{
    public function bootAuthorizesAdministrator(): void
    {
        $this->administrator();
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return FieldNames::all();
    }

    /** The right the page needs (see Abilities). */
    abstract protected function ability(): string;

    /** The viewer, who must hold the page's right, and the one of the action when it has its own. */
    protected function administrator(?string $ability = null): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User && $user->canAdminister($this->ability())
            && ($ability === null || $user->canAdminister($ability))
            && AdminAddresses::allows($user, request()->ip()), 403);

        return $user;
    }

    /** An id sent by the browser. */
    protected function recordId(mixed $id): int
    {
        $id = is_int($id) || is_string($id) ? filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;

        abort_if($id === false, 422);

        return $id;
    }
}
