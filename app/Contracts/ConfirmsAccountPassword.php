<?php

namespace Wirechat\Wirechat\Contracts;

use Illuminate\Database\Eloquent\Model;

/**
 * Asks a signed-in person for the account password again. An application with
 * its own limits on wrong passwords binds its own implementation.
 */
interface ConfirmsAccountPassword
{
    /**
     * Checks the password of the signed-in account and counts the attempt.
     *
     * @return string|null why it is refused, as the person reads it; null when it is right
     */
    public function refusal(Model $user, #[\SensitiveParameter] string $password): ?string;
}
