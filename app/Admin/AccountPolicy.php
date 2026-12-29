<?php

namespace App\Admin;

use App\Models\User;

/**
 * Which accounts an administrator may act on, asked with
 * Gate::forUser($administrator). Whether they hold the right to do that kind of
 * thing at all is asked separately (see Abilities).
 */
class AccountPolicy
{
    /** Their own account too; that of another staff member only by an ADMIN_EMAILS administrator. */
    public function edit(User $administrator, User $account): bool
    {
        return $account->is($administrator) || ! $account->isStaff() || $administrator->isAdministrator();
    }

    /** Nobody lifts their own case; that of other staff as for an edit. */
    public function liftCase(User $administrator, User $account): bool
    {
        return ! $account->is($administrator) && $this->edit($administrator, $account);
    }

    /** Never their own account, nor that of any staff member. */
    public function restrict(User $administrator, User $account): bool
    {
        return ! $account->is($administrator) && ! $account->isStaff();
    }

    /** Never their own account, nor that of any staff member. */
    public function remove(User $administrator, User $account): bool
    {
        return $this->restrict($administrator, $account);
    }
}
