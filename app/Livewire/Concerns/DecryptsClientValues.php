<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Contracts\Encryption\DecryptException;

trait DecryptsClientValues
{
    /** A value the browser sends back; anything not encrypted by the application names nothing. */
    protected function decryptClientValue(string $value): mixed
    {
        try {
            return decrypt($value);
        } catch (DecryptException) {
            abort(404);
        }
    }
}
