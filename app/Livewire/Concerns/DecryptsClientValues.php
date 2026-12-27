<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;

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

    /** A record selector must name one key, even when the host can encrypt other kinds of values. */
    private function decryptRecordKey(string $value, ?Model $model = null): int|string
    {
        $key = $this->decryptClientValue($value);
        if (is_int($key)) {
            return $key;
        }

        abort_unless(is_string($key) && $key !== '', 404);
        abort_unless($model?->getKeyType() === 'string' || (string) (int) $key === $key, 404);

        return $key;
    }
}
