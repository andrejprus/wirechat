<?php

declare(strict_types=1);

namespace App\Admin;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** The second sign-in step of one account. */
class TwoFactorSecret extends Model
{
    protected $table = 'two_factor';

    public $timestamps = false;

    /** @param Builder<TwoFactorSecret> $query */
    public function scopeConfirmed(Builder $query): void
    {
        $query->whereNotNull('confirmed_at');
    }
}
