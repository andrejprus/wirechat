<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Support\ClientValues;

trait DecryptsClientValues
{
    /** A value the browser sends back; anything not encrypted by the application names nothing. */
    protected function decryptClientValue(string $value): mixed
    {
        return ClientValues::decrypt($value);
    }

    /** A record selector must name one key, even when the host can encrypt other kinds of values. */
    private function decryptRecordKey(string $value, ?Model $model = null): int|string
    {
        return ClientValues::recordKey($value, $model);
    }
}
