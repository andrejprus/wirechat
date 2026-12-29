<?php

declare(strict_types=1);

namespace App\Auth\Concerns;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/** An encrypted column read back for showing: one that cannot be decrypted reads as nothing. */
trait DecryptsColumns
{
    private function clear(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            return null;
        }
    }
}
