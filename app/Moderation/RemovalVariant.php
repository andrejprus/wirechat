<?php

namespace App\Moderation;

/** What removing an account does with it. The values are stored, and name the journal entries. */
enum RemovalVariant: string
{
    case Deactivate = 'deactivate';
    case Anonymise = 'anonymise';
    case Delete = 'delete';

    /** Carried out from the bin for good; a deactivation only waits to be restored. */
    public function isPurged(): bool
    {
        return $this !== self::Deactivate;
    }

    /** Nothing of the account is left behind. */
    public function removesEverything(): bool
    {
        return $this === self::Delete;
    }
}
